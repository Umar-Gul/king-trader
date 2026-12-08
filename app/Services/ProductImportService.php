<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Imports products from a CSV file. All-or-nothing: if any row has a problem, nothing is saved
 * and every problem is reported, so the file can be fixed and uploaded again.
 */
class ProductImportService
{
    public const COLUMNS = ['name', 'sku', 'category', 'unit', 'purchase_price', 'wholesale_price', 'reorder_level', 'has_expiry', 'manufacturer', 'opening_qty', 'batch_no', 'expiry_date', 'notes'];

    private const ALIASES = [
        'item' => 'name', 'product' => 'name', 'product_name' => 'name', 'item_name' => 'name',
        'unit_price' => 'purchase_price', 'cost' => 'purchase_price', 'cost_price' => 'purchase_price', 'purchase' => 'purchase_price',
        'sale_price' => 'wholesale_price', 'selling_price' => 'wholesale_price',
        'expiry' => 'expiry_date', 'batch' => 'batch_no', 'qty' => 'opening_qty', 'opening_stock' => 'opening_qty',
        'alert_level' => 'reorder_level', 'remarks' => 'notes', 'description' => 'notes',
    ];

    private const MAX_ROWS = 2000;

    public function __construct(private StockService $stock)
    {
    }

    /** @return array{created:int, stocked:int, errors:array, warnings:array} */
    public function import(string $path): array
    {
        $parsed = self::parse($path);
        if ($parsed['fatal']) {
            return ['created' => 0, 'stocked' => 0, 'errors' => [['row' => 1, 'name' => '', 'messages' => [$parsed['fatal']]]], 'warnings' => $parsed['warnings']];
        }

        $lookups = [
            'categories' => Category::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id])->all(),
            'units' => collect(config('kingtrader.units'))->mapWithKeys(fn ($u) => [mb_strtolower($u) => $u])->all(),
            'names' => Product::pluck('name')->mapWithKeys(fn ($n) => [mb_strtolower(trim($n)) => true])->all(),
            'skus' => Product::whereNotNull('sku')->pluck('sku')->mapWithKeys(fn ($s) => [mb_strtolower($s) => true])->all(),
            'today' => today()->toDateString(),
        ];

        $checked = self::validate($parsed['rows'], $lookups);
        $warnings = array_merge($parsed['warnings'], $checked['warnings']);

        if ($checked['errors']) {
            return ['created' => 0, 'stocked' => 0, 'errors' => $checked['errors'], 'warnings' => $warnings];
        }

        $stocked = 0;
        DB::transaction(function () use ($checked, &$stocked) {
            foreach ($checked['clean'] as $c) {
                $product = Product::create([
                    'category_id' => $c['category_id'], 'name' => $c['name'], 'sku' => $c['sku'], 'manufacturer' => $c['manufacturer'],
                    'unit' => $c['unit'], 'purchase_price' => $c['purchase_price'], 'wholesale_price' => $c['wholesale_price'],
                    'reorder_level' => $c['reorder_level'], 'has_expiry' => $c['has_expiry'], 'is_active' => true, 'description' => $c['notes'],
                ]);
                if (blank($product->sku)) {
                    $product->update(['sku' => 'KT-' . str_pad((string) $product->id, 6, '0', STR_PAD_LEFT)]);
                }
                if ($c['opening_qty'] > 0) {
                    $this->stock->receive($product, $c['batch_no'], $c['expiry_date'], $c['opening_qty'], $c['purchase_price'], StockMovement::OPENING, null, null, 'Imported opening stock');
                    $stocked++;
                }
            }
        });

        return ['created' => count($checked['clean']), 'stocked' => $stocked, 'errors' => [], 'warnings' => $warnings];
    }

    /** Reads the CSV into rows keyed by canonical column names. No database access. */
    public static function parse(string $path): array
    {
        $out = ['rows' => [], 'fatal' => null, 'warnings' => []];
        $h = fopen($path, 'r');
        if (! $h) {
            $out['fatal'] = 'The file could not be read.';

            return $out;
        }

        $header = fgetcsv($h);
        if (! $header) {
            fclose($h);
            $out['fatal'] = 'The file is empty.';

            return $out;
        }

        $map = [];
        $ignored = [];
        foreach ($header as $i => $label) {
            $key = trim(mb_strtolower(preg_replace('/^\xEF\xBB\xBF/', '', (string) $label)));
            $key = preg_replace('/[\s\-\.]+/', '_', $key);
            $key = trim($key, '_');
            $key = self::ALIASES[$key] ?? $key;
            if (in_array($key, self::COLUMNS, true) && ! in_array($key, $map, true)) {
                $map[$i] = $key;
            } elseif ($key !== '') {
                $ignored[] = trim((string) $label);
            }
        }

        $missing = array_diff(['name', 'category', 'purchase_price'], $map);
        if ($missing) {
            fclose($h);
            $out['fatal'] = 'These required columns are missing: ' . implode(', ', $missing) . '. Download the template to see the expected columns.';

            return $out;
        }
        if ($ignored) {
            $out['warnings'][] = 'Ignored columns that the system does not use: ' . implode(', ', $ignored) . '.';
        }

        $line = 1;
        while (($cells = fgetcsv($h)) !== false) {
            $line++;
            if (! array_filter($cells, fn ($c) => trim((string) $c) !== '')) {
                continue; // blank line
            }
            $row = array_fill_keys(self::COLUMNS, '');
            foreach ($map as $i => $key) {
                $row[$key] = trim((string) ($cells[$i] ?? ''));
            }
            if (mb_strtolower($row['name']) === 'total' && $row['category'] === '') {
                $out['warnings'][] = "Row {$line} looks like a TOTAL line and was skipped.";
                continue;
            }
            $row['_line'] = $line;
            $out['rows'][] = $row;
            if (count($out['rows']) > self::MAX_ROWS) {
                fclose($h);
                $out['fatal'] = 'The file has more than ' . self::MAX_ROWS . ' rows. Split it into smaller files.';

                return $out;
            }
        }
        fclose($h);

        if (! $out['rows']) {
            $out['fatal'] = 'The file has a header but no product rows.';
        }

        return $out;
    }

    /**
     * Checks every row. No database access: lookups are passed in.
     *
     * @param array{categories:array<string,int>, units:array<string,string>, names:array<string,bool>, skus:array<string,bool>, today:string} $lookups
     */
    public static function validate(array $rows, array $lookups): array
    {
        $errors = [];
        $clean = [];
        $warnings = [];
        $seenNames = $lookups['names'];
        $seenSkus = $lookups['skus'];
        $defaulted = 0;

        foreach ($rows as $r) {
            $m = [];

            $name = $r['name'];
            if ($name === '') {
                $m[] = 'Name is required.';
            } elseif (mb_strlen($name) > 200) {
                $m[] = 'Name is longer than 200 characters.';
            } elseif (isset($seenNames[mb_strtolower($name)])) {
                $m[] = 'A product with this name already exists (or appears twice in the file).';
            }

            $categoryId = $lookups['categories'][mb_strtolower($r['category'])] ?? null;
            if ($r['category'] === '') {
                $m[] = 'Category is required.';
            } elseif (! $categoryId) {
                $m[] = "Unknown category '{$r['category']}'. Add it under Categories first, or correct the spelling.";
            }

            $unit = 'Piece';
            if ($r['unit'] !== '') {
                $unit = $lookups['units'][mb_strtolower($r['unit'])] ?? null;
                if (! $unit) {
                    $m[] = "Unknown unit '{$r['unit']}'. Use one of: " . implode(', ', array_values($lookups['units'])) . '.';
                }
            }

            $purchase = self::number($r['purchase_price']);
            if ($purchase === null || $purchase < 0) {
                $m[] = 'Purchase price must be a number of 0 or more.';
            }

            $wholesale = null;
            if ($r['wholesale_price'] === '') {
                $wholesale = $purchase; // blank: start at cost so nothing is sold below it by accident
                $defaulted++;
            } else {
                $wholesale = self::number($r['wholesale_price']);
                if ($wholesale === null || $wholesale < 0) {
                    $m[] = 'Wholesale price must be a number of 0 or more.';
                }
            }

            $reorder = 0;
            if ($r['reorder_level'] !== '') {
                $n = self::number($r['reorder_level']);
                if ($n === null || $n < 0 || floor($n) != $n) {
                    $m[] = 'Reorder level must be a whole number of 0 or more.';
                } else {
                    $reorder = (int) $n;
                }
            }

            $hasExpiry = true;
            if ($r['has_expiry'] !== '') {
                $v = mb_strtolower($r['has_expiry']);
                if (in_array($v, ['yes', 'y', 'true', '1'], true)) {
                    $hasExpiry = true;
                } elseif (in_array($v, ['no', 'n', 'false', '0'], true)) {
                    $hasExpiry = false;
                } else {
                    $m[] = "has_expiry must be yes or no, not '{$r['has_expiry']}'.";
                }
            }

            $sku = $r['sku'] !== '' ? $r['sku'] : null;
            if ($sku !== null) {
                if (mb_strlen($sku) > 50) {
                    $m[] = 'SKU is longer than 50 characters.';
                } elseif (isset($seenSkus[mb_strtolower($sku)])) {
                    $m[] = "SKU '{$sku}' already exists (or appears twice in the file).";
                }
            }

            $qty = 0;
            $expiry = null;
            if ($r['opening_qty'] !== '') {
                $n = self::number($r['opening_qty']);
                if ($n === null || $n < 0 || floor($n) != $n) {
                    $m[] = 'Opening quantity must be a whole number of 0 or more.';
                } else {
                    $qty = (int) $n;
                }
            }
            if ($qty > 0) {
                if ($r['batch_no'] === '') {
                    $m[] = 'Batch number is required when there is an opening quantity.';
                }
                if ($r['expiry_date'] !== '') {
                    $expiry = self::date($r['expiry_date']);
                    if (! $expiry) {
                        $m[] = "Expiry date '{$r['expiry_date']}' is not valid. Use YYYY-MM-DD.";
                    } elseif ($expiry < $lookups['today']) {
                        $m[] = 'Expired stock cannot be added. Enter a future expiry date.';
                    }
                } elseif ($hasExpiry) {
                    $m[] = 'Expiry date is required for products that expire.';
                }
            }

            if (mb_strlen($r['notes']) > 1000) {
                $m[] = 'Notes are longer than 1000 characters.';
            }

            if ($m) {
                $errors[] = ['row' => $r['_line'], 'name' => $name, 'messages' => $m];
                continue;
            }

            $seenNames[mb_strtolower($name)] = true;
            if ($sku !== null) {
                $seenSkus[mb_strtolower($sku)] = true;
            }
            $clean[] = [
                'category_id' => $categoryId, 'name' => $name, 'sku' => $sku, 'manufacturer' => $r['manufacturer'] ?: null,
                'unit' => $unit, 'purchase_price' => $purchase, 'wholesale_price' => $wholesale, 'reorder_level' => $reorder,
                'has_expiry' => $hasExpiry, 'notes' => $r['notes'] ?: null,
                'opening_qty' => $qty, 'batch_no' => $r['batch_no'], 'expiry_date' => $expiry,
            ];
        }

        if ($defaulted && ! $errors) {
            $warnings[] = "{$defaulted} product(s) had no wholesale price, so it was set equal to the purchase price. Update those prices before selling.";
        }

        return ['clean' => $clean, 'errors' => $errors, 'warnings' => $warnings];
    }

    private static function number(string $v): ?float
    {
        $v = str_replace([',', ' '], '', trim($v));

        return $v !== '' && is_numeric($v) ? (float) $v : null;
    }

    private static function date(string $v): ?string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $d = \DateTime::createFromFormat('!' . $format, $v);
            $errs = \DateTime::getLastErrors();
            if ($d && (! $errs || ($errs['warning_count'] === 0 && $errs['error_count'] === 0))) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }
}
