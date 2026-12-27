<?php

// Adds a "Sell again" button to sale invoices. It opens the new-sale form with the same
// products and quantities (current prices, today's date, which you can change on the form).
// Run from the project root:  php kt-sell-again.php
// Safe to run twice: anything already changed is skipped.

$root = getcwd();

if (! is_file($root . '/artisan')) {
    fwrite(STDERR, "Run this from the king-trader project folder (where artisan is).\n");
    exit(1);
}

$prefillBlock = <<<'PHP'
        if ($request->filled('from_sale')) {
            $source = Sale::with('items.product')->find($request->integer('from_sale'));

            if ($source && ! $source->isVoid()) {
                $oldLines = $source->items
                    ->filter(fn ($item) => $item->product && $item->product->is_active)
                    ->sortBy(fn ($item) => mb_strtolower($item->product->name))
                    ->map(function ($item) {
                        $sellable = (int) DB::table('batches')
                            ->where('product_id', $item->product_id)
                            ->where('quantity', '>', 0)
                            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
                            ->sum('quantity');
                        $qty = min((int) $item->quantity, $sellable);

                        return $qty > 0 ? ['product_id' => $item->product_id, 'quantity' => $qty, 'unit_price' => null] : null;
                    })
                    ->filter()->values();
            }
        }

PHP;

$buttonBlock = <<<'BLADE'
    @if (auth()->user()->hasPermission('sales'))
        <a href="{{ route('sales.create', ['from_sale' => $sale->id, 'customer' => $sale->customer_id]) }}" class="btn btn-gold"><x-icon name="cart" class="h-4 w-4" /> Sell again</a>
    @endif
BLADE;

$edits = [
    [
        'file' => 'app/Http/Controllers/SaleController.php',
        'find' => "        \$productData = Product::where('is_active', true)\n",
        'add' => $prefillBlock . "        \$productData = Product::where('is_active', true)\n",
        'done' => "'from_sale'",
    ],
    [
        'file' => 'resources/views/sales/show.blade.php',
        'find' => "    @if (! \$sale->isVoid() && auth()->user()->hasPermission('returns'))\n",
        'add' => $buttonBlock . "\n" . "    @if (! \$sale->isVoid() && auth()->user()->hasPermission('returns'))\n",
        'done' => "route('sales.create', ['from_sale'",
    ],
];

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
        echo "SKIP         {$e['file']} (already done)\n";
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
    copy($path, $path . '.bak-sell-again');
    file_put_contents($path, str_replace($e['find'], $e['add'], file_get_contents($path)));
    echo "UPDATED      {$e['file']}\n";
}

echo "Done. Now run: php artisan optimize:clear\n";
exit(0);
