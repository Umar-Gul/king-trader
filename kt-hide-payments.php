<?php

// Hides cancelled (void) receipts and payments from the payment list and the dashboard.
// Receipts tied to a cancelled invoice are already voided when the invoice is cancelled.
// Run from the project root:  php kt-hide-payments.php
// Safe to run twice: anything already changed is skipped.

$root = getcwd();

if (! is_file($root . '/artisan')) {
    fwrite(STDERR, "Run this from the king-trader project folder (where artisan is).\n");
    exit(1);
}

$edits = [
    [
        'file' => 'app/Http/Controllers/PaymentController.php',
        'find' => "            ->latest('payment_date')->latest('id')\n            ->paginate(25)->withQueryString();\n",
        'add' => "            ->when(! \$request->filled('status'), fn (\$q) => \$q->where('status', '!=', 'void'))\n" . "            ->latest('payment_date')->latest('id')\n            ->paginate(25)->withQueryString();\n",
        'done' => "where('status', '!=', 'void'))\n            ->latest('payment_date')",
        'optional' => true,
    ],
    [
        'file' => 'app/Http/Controllers/DashboardController.php',
        'find' => "        \$payments = Payment::with(['customer', 'supplier'])->whereNull('reference_id')->latest('id')",
        'add' => "        \$payments = Payment::with(['customer', 'supplier'])->whereNull('reference_id')->where('status', '!=', 'void')->latest('id')",
        'done' => "whereNull('reference_id')->where('status', '!=', 'void')",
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
        if (! empty($e['optional'])) {
            echo "SKIPPED      {$e['file']} (optional: the payment list filter; send this file to Claude to add it)\n";
            continue;
        }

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
    copy($path, $path . '.bak-hide-payments');
    file_put_contents($path, str_replace($e['find'], $e['add'], file_get_contents($path)));
    echo "UPDATED      {$e['file']}\n";
}

echo "Done. Now run: php artisan optimize:clear\n";
exit(0);
