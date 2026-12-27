<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductList;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $purchases = Purchase::with('supplier')
            ->select('purchases.*')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('purchases.invoice_no', 'like', $s)->orWhere('purchases.supplier_ref', 'like', $s)
                    ->orWhere('suppliers.name', 'like', $s));
            })
            ->when($request->filled('supplier'), fn ($q) => $q->where('purchases.supplier_id', $request->supplier))
            ->when($request->filled('status'), fn ($q) => $q->where('purchases.status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('purchases.invoice_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('purchases.invoice_date', '<=', $request->to))
            ->orderByRaw('suppliers.name IS NULL')
            ->orderByRaw('LOWER(suppliers.name)')
            ->orderByDesc('purchases.invoice_date')
            ->orderByDesc('purchases.id')
            ->paginate(20)->withQueryString();

        return view('purchases.index', ['purchases' => $purchases]);
    }

    public function create(Request $request)
    {
        $source = old('lines') ?? ($request->boolean('from_import') ? $this->importedLines($request) : []);
        $oldLines = collect($source)->map(function ($l) {
            $p = Product::find($l['product_id'] ?? 0);

            return $p ? [
                'product_id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit, 'has_expiry' => (bool) $p->has_expiry,
                'quantity' => $l['quantity'] ?? 1, 'unit_cost' => $l['unit_cost'] ?? $p->purchase_price,
                'batch_no' => $l['batch_no'] ?? '', 'expiry_date' => $l['expiry_date'] ?? '',
            ] : null;
        })->filter()->values();

        return view('purchases.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'selectedSupplier' => old('supplier_id', $request->query('supplier')),
            'oldLines' => $oldLines,
            'productLists' => ProductList::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, PurchaseService $service)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'supplier_ref' => ['nullable', 'string', 'max:60'],
            'payment_type' => ['required', 'in:cash,credit,partial'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:50'],
            'lines.*.expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'lines.required' => 'Add at least one product to the purchase.',
            'lines.*.expiry_date.after_or_equal' => 'Expired stock cannot be received. Check the expiry dates.',
        ]);

        try {
            $purchase = $service->create($data);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['invoice' => $e->getMessage()]);
        }

        $request->session()->forget('import_purchase_lines');

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase ' . $purchase->invoice_no . ' posted and stock received.');
    }

    /** Create a product from the purchase form and add it to a reusable product list. */
    public function quickProduct(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'list_id' => ['nullable', 'required_without:new_list', 'exists:product_lists,id'],
            'new_list' => ['nullable', 'required_without:list_id', 'string', 'max:100', Rule::unique('product_lists', 'name')],
        ], [
            'list_id.required_without' => 'Choose a product list or enter a new list name.',
            'new_list.required_without' => 'Choose a product list or enter a new list name.',
        ]);

        $product = DB::transaction(function () use ($data) {
            $category = Category::where('is_active', true)->orderBy('id')->first();
            if (! $category) {
                $category = Category::create(['name' => 'General', 'is_active' => true]);
            }

            $product = Product::create([
                'category_id' => $category->id,
                'name' => $data['name'],
                'unit' => 'Piece',
                'purchase_price' => $data['unit_cost'],
                'wholesale_price' => 0,
                'reorder_level' => 0,
                'has_expiry' => false,
                'is_active' => true,
            ]);
            $product->update(['sku' => 'KT-' . str_pad((string) $product->id, 6, '0', STR_PAD_LEFT)]);

            $list = filled($data['new_list'] ?? null)
                ? ProductList::create(['name' => trim($data['new_list'])])
                : ProductList::findOrFail($data['list_id']);
            $list->products()->attach($product->id);

            return $product;
        });

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit,
                'stock' => 0,
                'price' => (float) $product->purchase_price,
                'quantity' => (int) $data['quantity'],
                'unit_cost' => (float) $data['unit_cost'],
            ],
        ], 201);
    }

    /** Lines from the last product CSV import, used by Purchase All. */
    private function importedLines(Request $request): array
    {
        return collect($request->session()->get('import_purchase_lines', []))->map(fn ($l) => [
            'product_id' => $l['product_id'], 'quantity' => $l['quantity'], 'unit_cost' => $l['unit_cost'],
            'batch_no' => trim((string) $l['batch_no']) !== '' ? $l['batch_no'] : 'B' . strtoupper(\Illuminate\Support\Str::random(6)), 'expiry_date' => $l['expiry_date'] ?? '',
        ])->values()->all();
    }

    /** Validate a purchase CSV and map every line to an existing product. */
    public function importCsv(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return response()->json(['message' => 'The CSV file could not be read.'], 422);
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return response()->json(['message' => 'The CSV file is empty.'], 422);
        }

        $aliases = [
            'name' => 'product_name', 'product' => 'product_name', 'item' => 'product_name',
            'qty' => 'quantity', 'price' => 'unit_cost', 'cost' => 'unit_cost',
            'purchase_price' => 'unit_cost', 'purchase_cost' => 'unit_cost', 'unit_price' => 'unit_cost',
            'batch' => 'batch_no', 'expiry' => 'expiry_date',
        ];
        $columns = [];
        $headerKeys = [];
        foreach ($header as $index => $label) {
            $key = trim(mb_strtolower(preg_replace('/^\xEF\xBB\xBF/', '', (string) $label)));
            $key = trim(preg_replace('/[\s\-\.]+/', '_', $key), '_');
            $headerKeys[] = $key;
            $key = $aliases[$key] ?? $key;
            if (in_array($key, ['product_name', 'quantity', 'unit_cost', 'batch_no', 'expiry_date'], true) && ! in_array($key, $columns, true)) {
                $columns[$index] = $key;
            }
        }

        $missing = array_diff(['product_name', 'quantity', 'unit_cost'], $columns);
        if ($missing) {
            fclose($handle);

            if (in_array('quantity', $missing, true)
                && in_array('category', $headerKeys, true)
                && in_array('purchase_price', $headerKeys, true)) {
                return response()->json([
                    'message' => 'This is a product-catalog CSV. To add products without receiving stock, upload it under Products > Import CSV. Purchase lists require quantity so the invoice total and received stock can be recorded.',
                ], 422);
            }

            if (in_array('quantity', $missing, true)) {
                return response()->json([
                    'message' => 'Quantity is required for a purchase so the invoice total and received stock can be recorded. To add products without stock, use Products > Import CSV.',
                ], 422);
            }

            return response()->json([
                'message' => 'Required columns are missing: ' . implode(', ', $missing) . '.',
            ], 422);
        }

        $products = Product::where('is_active', true)->get(['id', 'name', 'sku', 'unit', 'has_expiry', 'purchase_price'])
            ->keyBy(fn ($product) => mb_strtolower(trim($product->name)));
        $rows = [];
        $errors = [];
        $lineNumber = 1;

        while (($cells = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if (! array_filter($cells, fn ($cell) => trim((string) $cell) !== '')) {
                continue;
            }
            if (count($rows) + count($errors) >= 2000) {
                fclose($handle);

                return response()->json(['message' => 'The CSV has more than 2,000 rows. Split it into smaller files.'], 422);
            }

            $line = array_fill_keys(['product_name', 'quantity', 'unit_cost', 'batch_no', 'expiry_date'], '');
            foreach ($columns as $index => $key) {
                $line[$key] = trim((string) ($cells[$index] ?? ''));
            }

            $messages = [];
            $product = $line['product_name'] !== '' ? $products->get(mb_strtolower($line['product_name'])) : null;
            if ($line['product_name'] === '') {
                $messages[] = 'Product name is required.';
            } elseif (! $product) {
                $messages[] = "No active product matches '{$line['product_name']}'. Product names must match the catalog.";
            }

            $quantity = filter_var($line['quantity'], FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1 || $quantity > 10000000) {
                $messages[] = 'Quantity must be a whole number greater than zero.';
            }

            $costValue = str_replace([',', ' '], '', $line['unit_cost']);
            $unitCost = $costValue !== '' && is_numeric($costValue) ? (float) $costValue : null;
            if ($unitCost === null || ! is_finite($unitCost) || $unitCost < 0 || $unitCost > 99999999) {
                $messages[] = 'Unit cost must be a number from 0 to 99,999,999.';
            }

            if (mb_strlen($line['batch_no']) > 50) {
                $messages[] = 'Batch number cannot exceed 50 characters.';
            }

            $expiry = null;
            if ($line['expiry_date'] !== '') {
                foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
                    $date = \DateTime::createFromFormat('!' . $format, $line['expiry_date']);
                    $dateErrors = \DateTime::getLastErrors();
                    if ($date && (! $dateErrors || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))) {
                        $expiry = $date->format('Y-m-d');
                        break;
                    }
                }
                if (! $expiry) {
                    $messages[] = 'Expiry date must use YYYY-MM-DD, DD/MM/YYYY, or DD-MM-YYYY.';
                } elseif ($expiry < today()->toDateString()) {
                    $messages[] = 'Expired stock cannot be received.';
                }
            }

            if ($messages) {
                $errors[] = ['row' => $lineNumber, 'product' => $line['product_name'], 'messages' => $messages];

                continue;
            }

            $rows[] = [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit,
                'has_expiry' => (bool) $product->has_expiry,
                'stock' => 0,
                'price' => $unitCost,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'batch_no' => $line['batch_no'],
                'expiry_date' => $expiry ?? '',
            ];
        }
        fclose($handle);

        if ($errors) {
            return response()->json([
                'message' => 'Nothing was loaded. Fix the listed CSV rows and upload the file again.',
                'row_errors' => $errors,
            ], 422);
        }
        if (! $rows) {
            return response()->json(['message' => 'The CSV has a header but no purchase rows.'], 422);
        }

        return response()->json(['rows' => $rows, 'count' => count($rows)]);
    }

    public function importTemplate()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['product_name', 'quantity', 'unit_cost', 'batch_no', 'expiry_date']);
            fclose($out);
        }, 'king-trader-purchase-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'user', 'items.product', 'returns', 'payments']);

        return view('purchases.show', ['purchase' => $purchase]);
    }

    public function print(Purchase $purchase)
    {
        $purchase->load(['supplier', 'user', 'items.product']);

        return view('purchases.print', ['purchase' => $purchase]);
    }

    public function changeDate(Request $request, Purchase $purchase)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can change a purchase date.');
        $data = $request->validate(['invoice_date' => ['required', 'date', 'before_or_equal:today']]);

        if ($purchase->isVoid()) {
            return back()->with('error', 'A cancelled purchase cannot be changed.');
        }

        $purchase->invoice_date = $data['invoice_date'];
        $purchase->save();

        return back()->with('success', 'Purchase date changed to ' . $data['invoice_date'] . '.');
    }
    public function void(Request $request, Purchase $purchase, PurchaseService $service)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can cancel a purchase.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $service->void($purchase, $data['reason']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase cancelled. Stock and balance were reversed.');
    }
}
