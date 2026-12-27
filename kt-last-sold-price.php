<?php

// On the sale form, shows the last price each product was sold at (and when),
// in the search results and on the product line. Cancelled sales are ignored.
// Run from the project root:  php kt-last-sold-price.php, then php artisan optimize:clear and npm run build
// Safe to run twice: anything already changed is skipped.

$root = getcwd();

if (! is_file($root . '/artisan')) {
    fwrite(STDERR, "Run this from the king-trader project folder (where artisan is).\n");
    exit(1);
}

$prelude = <<<'PHP'
        $lastSold = collect();

        if ($request->query('for') === 'sale' && $products->isNotEmpty()) {
            $lastSold = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->whereIn('sale_items.product_id', $products->pluck('id'))
                ->where('sales.status', '!=', 'void')
                ->orderByDesc('sales.invoice_date')
                ->orderByDesc('sales.id')
                ->get(['sale_items.product_id', 'sale_items.unit_price', 'sales.invoice_date'])
                ->unique('product_id')
                ->keyBy('product_id');
        }

PHP;

$edits = [
    [
        'file' => 'app/Http/Controllers/LookupController.php',
        'find' => "use Illuminate\\Http\\Request;\n",
        'add' => "use Illuminate\\Http\\Request;\nuse Illuminate\\Support\\Facades\\DB;\n",
        'done' => 'use Illuminate\Support\Facades\DB;',
    ],
    [
        'file' => 'app/Http/Controllers/LookupController.php',
        'find' => "        return response()->json(\$products->map(fn (\$p) => [\n",
        'add' => $prelude . "        return response()->json(\$products->map(fn (\$p) => [\n",
        'done' => '$lastSold = collect();',
    ],
    [
        'file' => 'app/Http/Controllers/LookupController.php',
        'find' => "            'price' => (float) (\$request->query('for') === 'purchase' ? \$p->purchase_price : \$p->wholesale_price),\n        ]));\n",
        'add' => "            'price' => (float) (\$request->query('for') === 'purchase' ? \$p->purchase_price : \$p->wholesale_price),\n"
            . "            'last_sold' => \$lastSold->has(\$p->id) ? [\n"
            . "                'unit_price' => (float) \$lastSold->get(\$p->id)->unit_price,\n"
            . "                'invoice_date' => \\Carbon\\Carbon::parse(\$lastSold->get(\$p->id)->invoice_date)->format('d M Y'),\n"
            . "            ] : null,\n"
            . "        ]));\n",
        'done' => "'last_sold' =>",
    ],
    [
        'file' => 'resources/js/invoice.js',
        'find' => "                <div class=\"text-xs text-slate-500\">\${esc(p.sku)}\${kind === 'sale' ? ` · Available: \${Number(p.stock ?? 0)} \${esc(p.unit)}` : ''}</div>\n",
        'add' => "                <div class=\"text-xs text-slate-500\">\${esc(p.sku)}\${kind === 'sale' ? ` · Available: \${Number(p.stock ?? 0)} \${esc(p.unit)}` : ''}</div>\n"
            . "                \${kind === 'sale' && p.last_sold ? `<div class=\"text-xs font-medium text-slate-700\">Last sold: \${money(p.last_sold.unit_price)} on \${esc(p.last_sold.invoice_date)}</div>` : ''}\n",
        'done' => 'Last sold: ${money(p.last_sold.unit_price)}',
    ],
    [
        'file' => 'resources/js/invoice.js',
        'find' => "· \${money(p.price)}</span>`;",
        'add' => "· \${money(p.price)}\${kind === 'sale' && p.last_sold ? ` · last sold \${money(p.last_sold.unit_price)}` : ''}</span>`;",
        'done' => 'last sold ${money(p.last_sold.unit_price)}',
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
    copy($path, $path . '.bak-last-sold');
    file_put_contents($path, str_replace($e['find'], $e['add'], file_get_contents($path)));
    echo "UPDATED      {$e['file']}\n";
}

echo "Done. Now run:\n  php artisan optimize:clear\n  npm run build\n";
exit(0);
