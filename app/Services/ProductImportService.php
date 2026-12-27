<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\PriceHistoryService;
use Illuminate\Support\Facades\DB;

/**
 * Imports new products from a CSV file. Existing products are reported and skipped;
 * validation errors on new rows keep the import atomic and prevent partial writes.
 */
class ProductImportService
{
    public const COLUMNS = ['name', 'sku', 'category', 'unit', 'purchase_price', 'wholesale_price', 'reorder_level', 'has_expiry', 'manufacturer', 'opening_qty', 'batch_no', 'expiry_date', 'notes'];

    /** Columns shown in the template and on the import page. Other columns are still read if present. */
    public const TEMPLATE_COLUMNS = ['name', 'purchase_price', 'opening_qty'];

    private const ALIASES = [
        'item' => 'name', 'product' => 'name', 'product_name' => 'name', 'item_name' => 'name',
        'unit_price' => 'purchase_price', 'cost' => 'purchase_price', 'cost_price' => 'purchase_price', 'purchase' => 'purchase_price',
        'sale_price' => 'wholesale_price', 'selling_price' => 'wholesale_price',
        'expiry' => 'expiry_date', 'batch' => 'batch_no',
        'qty' => 'opening_qty', 'quantity' => 'opening_qty', 'price' => 'purchase_price',
        'alert_level' => 'reorder_level', 'remarks' => 'notes', 'description' => 'notes',
    ];

    private const MAX_ROWS = 2000;

    public function __construct(private StockService $stock)
    {
    }

    /** Inspect the import without writing products or stock. */
    public function preview(string $path): array
    {
        $parsed = self::parse($path);
        if ($parsed['fatal']) {
            return ['clean' => [], 'errors' => [['row' => 1, 'name' => '', 'messages' => [$parsed['fatal']]]], 'warnings' => $parsed['warnings'], 'duplicates' => []];
        }

        $existingProducts = Product::get(['id', 'name', 'sku', 'purchase_price', 'wholesale_price']);
        $productsByName = $existingProducts->keyBy(fn ($product) => ProductMatcher::key($product->name));
        $productsBySku = $existingProducts->filter(fn ($product) => filled($product->sku))
            ->keyBy(fn ($product) => mb_strtolower(trim($product->sku)));
        $newRows = [];
        $duplicates = [];
        $conflicts = [];
        $seenNames = [];
        $seenSkus = [];

        foreach ($parsed['rows'] as $row) {
            $nameKey = ProductMatcher::key($row['name']);
            $skuKey = $row['sku'] !== '' ? mb_strtolower(trim($row['sku'])) : null;

            // Missing names still need normal row validation rather than being
            // mistaken for duplicate empty values.
            if ($nameKey === '') {
                $newRows[] = $row;

                continue;
            }

            $byName = $productsByName->get($nameKey);
            $bySku = $skuKey ? $productsBySku->get($skuKey) : null;
            if ($byName && $bySku && $byName->id !== $bySku->id) {
                $conflicts[] = [
                    'row' => $row['_line'], 'name' => $row['name'],
                    'messages' => ['The product name and SKU match different existing products. Correct one before importing.'],
                ];

                continue;
            }

            // Same name at a different price: keep it as a separate product rather than treating it as a duplicate.
            $keepSeparate = $byName && ! $bySku && ! $this->samePrice($byName, $row);
            $existing = $keepSeparate ? null : ($bySku ?? $byName);
            if ($existing) {
                $duplicates[] = $this->duplicateReport($row, [
                    'id' => $existing->id, 'name' => $existing->name,
                    'purchase_price' => $existing->purchase_price, 'wholesale_price' => $existing->wholesale_price,
                ], $bySku ? 'SKU' : 'Name');

                continue;
            }

            // Same name at the same price is one product. The same name at another price is another product.
            $priceKey = $nameKey . '|' . (self::number($row['purchase_price']) ?? '');
            $prior = $seenNames[$priceKey] ?? ($skuKey ? ($seenSkus[$skuKey] ?? null) : null);
            if ($prior) {
                $duplicates[] = $this->duplicateReport($row, [
                    'id' => null, 'name' => $prior['name'],
                    'purchase_price' => $prior['purchase_price'], 'wholesale_price' => $prior['wholesale_price'],
                ], 'Earlier CSV row ' . $prior['row']);

                continue;
            }

            $seenNames[$priceKey] = [
                'row' => $row['_line'], 'name' => $row['name'],
                'purchase_price' => $row['purchase_price'], 'wholesale_price' => $row['wholesale_price'],
            ];
            if ($skuKey) {
                $seenSkus[$skuKey] = $seenNames[$priceKey];
            }
            $newRows[] = $row;
        }

        $lookups = [
            'categories' => Category::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id])->all(),
            'units' => collect(config('kingtrader.units'))->mapWithKeys(fn ($u) => [mb_strtolower($u) => $u])->all(),
            'names' => [],
            'skus' => [],
            'today' => today()->toDateString(),
        ];

        $checked = self::validate($newRows, $lookups);
        $warnings = array_merge($parsed['warnings'], $checked['warnings']);
        $errors = array_merge($conflicts, $checked['errors']);

        return ['clean' => $checked['clean'], 'errors' => $errors, 'warnings' => $warnings, 'duplicates' => $duplicates];
    }

    /**
     * Same product as one already in the catalogue (or earlier in this file): never created again.
     * When its prices differ, the import updates them and records the change in price history.
     *
     * @return array{created:int, stocked:int, prices_updated:int, errors:array, warnings:array, duplicates:array}
     */
    public function import(string $path): array
    {
        $preview = $this->preview($path);
        $warnings = $preview['warnings'];
        $duplicates = $preview['duplicates'];
        if ($preview['errors']) {
            return ['created' => 0, 'stocked' => 0, 'prices_updated' => 0, 'errors' => $preview['errors'], 'warnings' => $warnings, 'duplicates' => $duplicates, 'purchase_lines' => []];
        }

        $purchaseLines = [];
        $pricesUpdated = 0;
        DB::transaction(function () use ($preview, &$purchaseLines, &$pricesUpdated) {
            foreach ($preview['clean'] as $c) {
                $product = Product::create([
                    'category_id' => $c['category_id'] ?? Category::firstOrCreate(['name' => $c['category_name']], ['is_active' => true])->id, 'name' => $c['name'], 'sku' => $c['sku'], 'manufacturer' => $c['manufacturer'],
                    'unit' => $c['unit'], 'purchase_price' => $c['purchase_price'], 'wholesale_price' => $c['wholesale_price'],
                    'reorder_level' => $c['reorder_level'], 'has_expiry' => $c['has_expiry'], 'is_active' => true, 'description' => $c['notes'],
                ]);
                if (blank($product->sku)) {
                    $n = $product->id;
                    do {
                        $sku = 'KT-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
                        $n++;
                    } while (Product::where('sku', $sku)->where('id', '!=', $product->id)->exists());
                    $product->update(['sku' => $sku]);
                }
                // Products only: stock is received later through Purchase All, so it is counted once.
                if ($c['opening_qty'] > 0) {
                    $purchaseLines[] = [
                        'product_id' => $product->id, 'name' => $product->name, 'quantity' => (int) $c['opening_qty'],
                        'unit_cost' => (float) $c['purchase_price'], 'batch_no' => (string) $c['batch_no'], 'expiry_date' => $c['expiry_date'],
                    ];
                }
            }

            foreach ($preview['duplicates'] as $d) {
                // Existing product in this list: not created again, but still bought so the whole list is one purchase.
                $qty = self::number((string) $d['opening_qty']);
                if (! empty($d['product_id']) && $qty !== null && $qty > 0 && floor($qty) == $qty && $d['new_cost'] !== null) {
                    $purchaseLines[] = [
                        'product_id' => $d['product_id'], 'name' => $d['name'], 'quantity' => (int) $qty,
                        'unit_cost' => (float) $d['new_cost'], 'batch_no' => (string) $d['batch_no'], 'expiry_date' => null,
                    ];
                }

                if (empty($d['product_id']) || ! $d['price_changed']) {
                    continue;
                }
                $product = Product::find($d['product_id']);
                if ($product && PriceHistoryService::applyPrices($product, $d['new_cost'], $d['new_wholesale'], 'csv import')) {
                    $pricesUpdated++;
                }
            }
        });

        return ['created' => count($preview['clean']), 'stocked' => count($purchaseLines), 'prices_updated' => $pricesUpdated, 'errors' => [], 'warnings' => $warnings, 'duplicates' => $duplicates, 'purchase_lines' => $purchaseLines];
    }

    /** True when the CSV purchase price equals the saved purchase price of an existing product. */
    private function samePrice($existing, array $row): bool
    {
        $incoming = self::number($row['purchase_price']);
        if ($incoming === null) {
            return true;
        }

        return round($incoming, 2) === round((float) $existing->purchase_price, 2);
    }

    /** @param array{id:?int, name:string, purchase_price:mixed, wholesale_price:mixed} $existing */
    private function duplicateReport(array $row, array $existing, string $matchedBy): array
    {
        $newCost = self::number($row['purchase_price']);
        $newWholesale = $row['wholesale_price'] === '' ? null : self::number($row['wholesale_price']);
        $costChanged = $newCost !== null && round($newCost, 2) !== round((float) $existing['purchase_price'], 2);
        $wholesaleChanged = $newWholesale !== null && round($newWholesale, 2) !== round((float) $existing['wholesale_price'], 2);

        return [
            'row' => $row['_line'],
            'product_id' => $existing['id'],
            'name' => $existing['name'],
            'incoming_name' => $row['name'],
            'matched_by' => $matchedBy,
            'existing_purchase_price' => $existing['purchase_price'],
            'incoming_purchase_price' => $row['purchase_price'],
            'existing_wholesale_price' => $existing['wholesale_price'],
            'incoming_wholesale_price' => $row['wholesale_price'],
            'new_cost' => $newCost,
            'new_wholesale' => $newWholesale,
            'opening_qty' => $row['opening_qty'],
            'batch_no' => $row['batch_no'],
            'price_changed' => $existing['id'] !== null && ($costChanged || $wholesaleChanged),
        ];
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
        $headerKeys = [];
        foreach ($header as $i => $label) {
            $key = trim(mb_strtolower(preg_replace('/^\xEF\xBB\xBF/', '', (string) $label)));
            $key = preg_replace('/[\s\-\.]+/', '_', $key);
            $key = trim($key, '_');
            $headerKeys[] = $key;
            $key = self::ALIASES[$key] ?? $key;
            if (in_array($key, self::COLUMNS, true) && ! in_array($key, $map, true)) {
                $map[$i] = $key;
            } elseif ($key !== '') {
                $ignored[] = trim((string) $label);
            }
        }

        $missing = array_diff(['name', 'purchase_price'], $map);
        if ($missing) {
            fclose($h);
            if (in_array('product_name', $headerKeys, true)
                && in_array('quantity', $headerKeys, true)
                && in_array('unit_cost', $headerKeys, true)) {
                $out['fatal'] = 'This is a purchase-list CSV, not a product-import CSV. Upload it from Purchases > New purchase > Upload purchase list.';

                return $out;
            }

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
        $newCategories = [];

        foreach ($rows as $r) {
            $m = [];

            $name = $r['name'];
            if ($name === '') {
                $m[] = 'Name is required.';
            } elseif (mb_strlen($name) > 200) {
                $m[] = 'Name is longer than 200 characters.';
            } elseif (isset($seenNames[mb_strtolower($name) . '|' . (self::number($r['purchase_price']) ?? '')])) {
                $m[] = 'A product with this name and price already exists (or appears twice in the file).';
            }

            // Category is optional: blank means General. A category that does not exist yet is created on import.
            $category = $r['category'] !== '' ? $r['category'] : 'General';
            $categoryId = $lookups['categories'][mb_strtolower($category)] ?? null;
            if (! $categoryId) {
                $newCategories[mb_strtolower($category)] = $category;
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

            $hasExpiry = false;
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

            $seenNames[mb_strtolower($name) . '|' . (self::number($r['purchase_price']) ?? '')] = true;
            if ($sku !== null) {
                $seenSkus[mb_strtolower($sku)] = true;
            }
            $clean[] = [
                'category_id' => $categoryId, 'category_name' => $category, 'name' => $name, 'sku' => $sku, 'manufacturer' => $r['manufacturer'] ?: null,
                'unit' => $unit, 'purchase_price' => $purchase, 'wholesale_price' => $wholesale, 'reorder_level' => $reorder,
                'has_expiry' => $hasExpiry, 'notes' => $r['notes'] ?: null,
                'opening_qty' => $qty, 'batch_no' => $r['batch_no'], 'expiry_date' => $expiry,
            ];
        }

        unset($newCategories['general']);

        if ($newCategories) {
            $warnings[] = 'These categories are new and will be created: ' . implode(', ', array_values($newCategories)) . '.';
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
