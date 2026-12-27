<?php

// Hides cancelled (void) sales and purchases from the history lists and the dashboard,
// and makes the dashboard's "Today" sales and purchases net of returns.
// Run from the project root:  php kt-hide-cancelled.php
// Safe to run twice: anything already changed is skipped.

$root = getcwd();

if (! is_file($root . '/artisan')) {
    fwrite(STDERR, "Run this from the king-trader project folder (where artisan is).\n");
    exit(1);
}

$listFind = "            ->when(\$request->filled('status'), fn (\$q) => \$q->where('status', \$request->status))\n";
$listAdd = "            ->when(! \$request->filled('status'), fn (\$q) => \$q->where('status', '!=', 'void'))\n";

$edits = [
    [
        'file' => 'app/Http/Controllers/SaleController.php',
        'find' => $listFind,
        'add' => $listAdd,
        'done' => "where('status', '!=', 'void'))\n            ->latest('invoice_date')",
    ],
    [
        'file' => 'app/Http/Controllers/PurchaseController.php',
        'find' => $listFind,
        'add' => $listAdd,
        'done' => "where('status', '!=', 'void'))\n            ->latest('invoice_date')",
    ],
    [
        'file' => 'app/Http/Controllers/DashboardController.php',
        'find' => "        \$sales = Sale::with('customer')->latest('id')->limit(6)->get()",
        'add' => "        \$sales = Sale::with('customer')->where('status', '!=', 'void')->latest('id')->limit(6)->get()",
        'done' => "Sale::with('customer')->where('status', '!=', 'void')",
    ],
    [
        'file' => 'app/Http/Controllers/DashboardController.php',
        'find' => "        \$purchases = Purchase::with('supplier')->latest('id')->limit(6)->get()",
        'add' => "        \$purchases = Purchase::with('supplier')->where('status', '!=', 'void')->latest('id')->limit(6)->get()",
        'done' => "Purchase::with('supplier')->where('status', '!=', 'void')",
    ],
    [
        'file' => 'app/Http/Controllers/DashboardController.php',
        'find' => "Sale::where('status', 'posted')->whereDate('invoice_date', today())->sum('total'),",
        'add' => "Sale::where('status', 'posted')->whereDate('invoice_date', today())->sum(DB::raw('total - returned')),",
        'done' => "Sale::where('status', 'posted')->whereDate('invoice_date', today())->sum(DB::raw('total - returned'))",
    ],
    [
        'file' => 'app/Http/Controllers/DashboardController.php',
        'find' => "Purchase::where('status', 'posted')->whereDate('invoice_date', today())->sum('total'),",
        'add' => "Purchase::where('status', 'posted')->whereDate('invoice_date', today())->sum(DB::raw('total - returned')),",
        'done' => "Purchase::where('status', 'posted')->whereDate('invoice_date', today())->sum(DB::raw('total - returned'))",
    ],
];

$problems = false;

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

    copy($path, $path . '.bak-hide-cancelled');
    file_put_contents($path, str_replace($e['find'], $e['add'], $code));
    echo "UPDATED      {$e['file']}\n";
}

echo $problems
    ? "Finished with problems. Some edits were not applied.\n"
    : "Done. Now run: php artisan optimize:clear\n";

exit($problems ? 1 : 0);
