<?php

namespace App\Http\Controllers;

use App\Models\DemandList;
use App\Models\Product;
use App\Services\ProductMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Imports the hospital's demand sheet (CSV) into a demand list.
 * Step 1 uploads and checks the file. Step 2 saves it, only after the user confirms.
 * Names that are not in the product list are reported and never created.
 */
class DemandImportController extends Controller
{
    private const NAME_HEADERS = ['tradename', 'name', 'product', 'item', 'medicine'];
    private const QTY_HEADERS = ['requiredunitqty', 'unitqty', 'quantity', 'qty'];
    private const PACK_HEADERS = ['requiredpackqty', 'packqty', 'pack'];

    public function show(DemandList $list): View
    {
        $token = session('demand_import_token');
        $preview = null;

        if (is_string($token) && Str::isUuid($token) && Storage::disk('local')->exists($this->path($token))) {
            $preview = $this->preview($list, Storage::disk('local')->path($this->path($token)));
        }

        return view('purchases.demand-import', ['list' => $list, 'preview' => $preview]);
    }

    public function store(Request $request, DemandList $list)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [
            'file.mimes' => 'Upload a .csv file. In Excel use Save As > CSV (Comma delimited).',
        ]);

        $this->forgetToken($request);

        $token = (string) Str::uuid();
        $stored = $request->file('file')->storeAs('demand-imports', $token . '.csv', 'local');
        if (! $stored) {
            return back()->with('error', 'The file could not be saved. Try again.');
        }

        $request->session()->put('demand_import_token', $token);

        return redirect()->route('demand-lists.import', $list);
    }

    public function commit(Request $request, DemandList $list)
    {
        $token = (string) session('demand_import_token');
        if (! Str::isUuid($token) || ! Storage::disk('local')->exists($this->path($token))) {
            return redirect()->route('demand-lists.import', $list)
                ->with('error', 'This import has expired. Upload the sheet again.');
        }

        // Checked again from the saved file, so the page cannot change what gets saved.
        $preview = $this->preview($list, Storage::disk('local')->path($this->path($token)));
        if ($preview['errors'] || ! $preview['matched']) {
            return redirect()->route('demand-lists.import', $list)
                ->with('error', 'Nothing was imported. Fix the problems shown, then upload the sheet again.');
        }

        DB::transaction(function () use ($list, $preview) {
            foreach ($preview['matched'] as $m) {
                $item = $list->items()->firstOrNew(['product_id' => $m['product_id']]);
                $item->quantity = $m['qty'];
                $item->pack_qty = $m['pack'];
                $item->save();
            }
            $list->touch();
        });

        Storage::disk('local')->delete($this->path($token));
        $request->session()->forget('demand_import_token');

        $message = count($preview['matched']) . ' product(s) imported to the list.';
        if ($preview['unmatched']) {
            $message .= ' ' . count($preview['unmatched']) . ' name(s) were not in the product list and were skipped.';
        }

        return redirect()->route('demand-lists.show', $list)->with('success', $message);
    }

    /** Reads and checks every row. Saves nothing. */
    private function preview(DemandList $list, string $path): array
    {
        $result = ['matched' => [], 'unmatched' => [], 'errors' => []];

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $result['errors'][] = 'The file could not be read.';

            return $result;
        }

        $existing = $list->items()->get()->keyBy('product_id');
        $columns = null;
        $seen = [];
        $row = 0;

        while (($cells = fgetcsv($handle)) !== false) {
            $row++;
            if ($row === 1 && isset($cells[0])) {
                $cells[0] = preg_replace('/^\x{FEFF}/u', '', $cells[0]);
            }

            if (trim(implode('', $cells)) === '') {
                continue;
            }

            if ($columns === null) {
                $columns = $this->columns($cells);
                if ($columns === null) {
                    $result['errors'][] = 'The header row needs "Trade Name" and "Required Unit Qty" columns. Check the first row of the sheet.';
                    break;
                }
                continue;
            }

            $name = trim((string) ($cells[$columns['name']] ?? ''));
            if ($name === '' || strtolower($name) === 'total') {
                continue;
            }

            $rawQty = trim((string) ($cells[$columns['qty']] ?? ''));
            if (! ctype_digit($rawQty) || (int) $rawQty < 1) {
                $result['errors'][] = "Row {$row} ({$name}): the unit qty must be a whole number of 1 or more.";
                continue;
            }

            $rawPack = isset($columns['pack']) ? trim((string) ($cells[$columns['pack']] ?? '')) : '';
            if ($rawPack !== '' && ! ctype_digit($rawPack)) {
                $result['errors'][] = "Row {$row} ({$name}): the pack qty must be a whole number.";
                continue;
            }

            $qty = (int) $rawQty;
            $pack = $rawPack === '' ? null : (int) $rawPack;

            $product = ProductMatcher::findByName($name);
            $active = $product !== null && Product::whereKey($product->id)->where('is_active', true)->exists();
            if (! $active) {
                $result['unmatched'][] = ['row' => $row, 'name' => $name, 'qty' => $qty, 'pack' => $pack];
                continue;
            }

            if (isset($seen[$product->id])) {
                $result['errors'][] = "Row {$row}: {$product->name} is also in row {$seen[$product->id]}. Keep one row per product.";
                continue;
            }
            $seen[$product->id] = $row;

            $cost = (float) $product->purchase_price;
            $result['matched'][] = [
                'row' => $row,
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'qty' => $qty,
                'pack' => $pack,
                'old' => isset($existing[$product->id]) ? (int) $existing[$product->id]->quantity : null,
                'cost' => $cost,
                'line' => $qty * $cost,
            ];
        }

        fclose($handle);

        return $result;
    }

    /** Finds the name, quantity and pack columns by header text. Spaces, case and punctuation are ignored. */
    private function columns(array $cells): ?array
    {
        $map = [];
        foreach ($cells as $i => $cell) {
            $key = preg_replace('/[^a-z]/', '', strtolower((string) $cell));
            if (in_array($key, self::NAME_HEADERS, true) && ! isset($map['name'])) {
                $map['name'] = $i;
            } elseif (in_array($key, self::QTY_HEADERS, true) && ! isset($map['qty'])) {
                $map['qty'] = $i;
            } elseif (in_array($key, self::PACK_HEADERS, true) && ! isset($map['pack'])) {
                $map['pack'] = $i;
            }
        }

        return isset($map['name'], $map['qty']) ? $map : null;
    }

    /** Blank sheet with the columns the importer expects, and one example line to replace. */
    public function template(DemandList $list): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['S.No', 'Trade Name', 'Required Unit Qty', 'Required Pack Qty']);
            fputcsv($out, [1, 'Example medicine - replace this row', 10, 1]);
            fclose($out);
        }, 'king-trader-demand-sheet-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function forgetToken(Request $request): void
    {
        $old = $request->session()->get('demand_import_token');
        if (is_string($old) && Str::isUuid($old)) {
            Storage::disk('local')->delete($this->path($old));
        }
        $request->session()->forget('demand_import_token');
    }

    private function path(string $token): string
    {
        return 'demand-imports/' . $token . '.csv';
    }
}
