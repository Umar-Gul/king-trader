<?php

// Lets an administrator correct the invoice date of a sale or purchase.
// Stock, payments and balances are not changed; reports and the dashboard follow the new date.
// Run from the project root:  php kt-invoice-date.php
// Safe to run twice: anything already changed is skipped.

$root = getcwd();

if (! is_file($root . '/artisan')) {
    fwrite(STDERR, "Run this from the king-trader project folder (where artisan is).\n");
    exit(1);
}

$saleMethod = <<<'PHP'
    public function changeDate(Request $request, Sale $sale)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can change an invoice date.');
        $data = $request->validate(['invoice_date' => ['required', 'date', 'before_or_equal:today']]);

        if ($sale->isVoid()) {
            return back()->with('error', 'A cancelled invoice cannot be changed.');
        }

        $sale->invoice_date = $data['invoice_date'];
        $sale->save();

        return back()->with('success', 'Invoice date changed to ' . $data['invoice_date'] . '.');
    }

PHP;

$purchaseMethod = <<<'PHP'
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

PHP;

$saleForm = <<<'BLADE'
@if (! $sale->isVoid() && auth()->user()->isAdmin())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-slate-700">Change invoice date (administrator)</summary>
    <form method="POST" action="{{ route('sales.date', $sale) }}" class="card-body flex flex-wrap items-end gap-3 border-t border-slate-200">
        @csrf
        <div><label for="invoice_date" class="label">Correct date</label><input id="invoice_date" type="date" name="invoice_date" value="{{ $sale->invoice_date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required class="input"></div>
        <button type="submit" class="btn btn-outline">Save date</button>
    </form>
</details>
@endif
BLADE;

$purchaseForm = <<<'BLADE'
@if (! $purchase->isVoid() && auth()->user()->isAdmin())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-slate-700">Change purchase date (administrator)</summary>
    <form method="POST" action="{{ route('purchases.date', $purchase) }}" class="card-body flex flex-wrap items-end gap-3 border-t border-slate-200">
        @csrf
        <div><label for="invoice_date" class="label">Correct date</label><input id="invoice_date" type="date" name="invoice_date" value="{{ $purchase->invoice_date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required class="input"></div>
        <button type="submit" class="btn btn-outline">Save date</button>
    </form>
</details>
@endif
BLADE;

$edits = [
    [
        'file' => 'routes/web.php',
        'find' => "        Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');\n",
        'add' => "        Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');\n        Route::post('sales/{sale}/date', [SaleController::class, 'changeDate'])->name('sales.date');\n",
        'done' => "'sales.date'",
    ],
    [
        'file' => 'routes/web.php',
        'find' => "        Route::post('purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');\n",
        'add' => "        Route::post('purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');\n        Route::post('purchases/{purchase}/date', [PurchaseController::class, 'changeDate'])->name('purchases.date');\n",
        'done' => "'purchases.date'",
    ],
    [
        'file' => 'app/Http/Controllers/SaleController.php',
        'find' => "    public function void(Request \$request, Sale \$sale, SaleService \$service)\n",
        'add' => $saleMethod . "    public function void(Request \$request, Sale \$sale, SaleService \$service)\n",
        'done' => 'function changeDate(Request $request, Sale $sale)',
    ],
    [
        'file' => 'app/Http/Controllers/PurchaseController.php',
        'find' => "    public function void(Request \$request, Purchase \$purchase, PurchaseService \$service)\n",
        'add' => $purchaseMethod . "    public function void(Request \$request, Purchase \$purchase, PurchaseService \$service)\n",
        'done' => 'function changeDate(Request $request, Purchase $purchase)',
    ],
    [
        'file' => 'resources/views/sales/show.blade.php',
        'find' => "@if (! \$sale->isVoid() && auth()->user()->isAdmin() && \$sale->returns->isEmpty())\n",
        'add' => $saleForm . "\n" . "@if (! \$sale->isVoid() && auth()->user()->isAdmin() && \$sale->returns->isEmpty())\n",
        'done' => "route('sales.date', \$sale)",
    ],
    [
        'file' => 'resources/views/purchases/show.blade.php',
        'find' => "@if (! \$purchase->isVoid() && auth()->user()->isAdmin() && \$purchase->returns->isEmpty())\n",
        'add' => $purchaseForm . "\n" . "@if (! \$purchase->isVoid() && auth()->user()->isAdmin() && \$purchase->returns->isEmpty())\n",
        'done' => "route('purchases.date', \$purchase)",
    ],
];

// Check every file first, so nothing is changed unless all edits can be applied.
$problems = false;
$plan = [];

foreach ($edits as $e) {
    $path = $root . '/' . $e['file'];

    if (! is_file($path)) {
        echo "MISSING      {$e['file']}\n";
        $problems = true;
        continue;
    }

    $code = file_get_contents($path);

    if (str_contains($code, $e['done'])) {
        echo "SKIP         {$e['file']} (already done: {$e['done']})\n";
        continue;
    }

    $count = substr_count($code, $e['find']);

    if ($count !== 1) {
        echo "NOT CHANGED  {$e['file']} (expected 1 match, found $count). Send this output to Claude.\n";
        $problems = true;
        continue;
    }

    $plan[] = $e;
}

if ($problems) {
    echo "Nothing was changed because some files did not match. Send this output to Claude.\n";
    exit(1);
}

foreach ($plan as $e) {
    $path = $root . '/' . $e['file'];
    $code = file_get_contents($path);
    copy($path, $path . '.bak-invoice-date');
    file_put_contents($path, str_replace($e['find'], $e['add'], $code));
    echo "UPDATED      {$e['file']}\n";
}

echo "Done. Now run: php artisan optimize:clear\n";
exit(0);
