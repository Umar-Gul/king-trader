<?php

// Lets an administrator cancel a sale return. Cancelling takes the returned stock back out,
// reverses the customer balance and refund, and hides the return from history and the dashboard.
// Run from the project root:  php kt-cancel-return.php
// Then run the migration it prints. Safe to run twice: anything already changed is skipped.

$root = getcwd();

if (! is_file($root . '/artisan')) {
    fwrite(STDERR, "Run this from the king-trader project folder (where artisan is).\n");
    exit(1);
}

$migrationName = '2026_12_25_100000_add_void_to_sale_returns.php';
$migration = <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            $table->string('status', 20)->default('posted');
            $table->string('void_reason')->nullable();
            $table->timestamp('voided_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropColumn(['status', 'void_reason', 'voided_at']);
        });
    }
};

PHP;

$isVoidMethod = "    public function isVoid(): bool { return \$this->status === 'void'; }\n";

$serviceMethod = <<<'PHP'
    /** Cancels a sale return: takes the returned stock back out, reverses the balance and refund, and hides it from history. */
    public function cancelSaleReturn(SaleReturn $return, string $reason): SaleReturn
    {
        return DB::transaction(function () use ($return, $reason) {
            $locked = SaleReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'void') {
                throw new BusinessException('This return is already cancelled.');
            }

            $sale = Sale::whereKey($locked->sale_id)->lockForUpdate()->firstOrFail();

            foreach ($locked->items()->get() as $row) {
                $item = SaleItem::whereKey($row->sale_item_id)->lockForUpdate()->firstOrFail();
                $this->stock->withdraw($item->batch, (int) $row->quantity, StockMovement::SALE_VOID, $locked, 'Return ' . $locked->return_no . ' cancelled');
                $item->decrement('returned_qty', (int) $row->quantity);
            }

            $sale->decrement('returned', (float) $locked->total);
            $sale->decrement('refunded', (float) $locked->refund_amount);
            Customer::whereKey($locked->customer_id)->lockForUpdate()->firstOrFail()
                ->decrement('balance', round((float) $locked->refund_amount - (float) $locked->total, 2));

            $locked->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now()]);

            return $locked;
        });
    }

PHP;

$controllerMethod = <<<'PHP'
    public function cancel(Request $request, SaleReturn $saleReturn, ReturnService $service)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can cancel a return.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $service->cancelSaleReturn($saleReturn, $data['reason']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $saleReturn->sale_id)->with('success', 'Return cancelled. Stock and balance were reversed.');
    }

PHP;

$returnBlock = <<<'BLADE'
@if (auth()->user()->isAdmin() && $sale->returns->where('status', '!=', 'void')->isNotEmpty())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-red-700">Cancel a return (administrator)</summary>
    @foreach ($sale->returns->where('status', '!=', 'void') as $r)
    <form method="POST" action="{{ route('sale-returns.cancel', $r) }}" data-confirm="Cancel return {{ $r->return_no }}? The returned stock is taken back out and the customer balance and refund are reversed." class="card-body flex flex-wrap items-end gap-3 border-t border-slate-200">
        @csrf
        <div class="grow"><label class="label">{{ $r->return_no }}: reason</label><input name="reason" required maxlength="255" class="input"></div>
        <button type="submit" class="btn btn-danger">Cancel return</button>
    </form>
    @endforeach
</details>
@endif

BLADE;

$edits = [
    [
        'file' => 'app/Models/SaleReturn.php',
        'find' => "    public function sale(): BelongsTo { return \$this->belongsTo(Sale::class); }\n",
        'add' => $isVoidMethod . "    public function sale(): BelongsTo { return \$this->belongsTo(Sale::class); }\n",
        'done' => 'function isVoid()',
    ],
    [
        'file' => 'app/Services/ReturnService.php',
        'find' => "    /** @param array<int,int|string> \$quantities  purchase_item_id => quantity to return */\n",
        'add' => $serviceMethod . "    /** @param array<int,int|string> \$quantities  purchase_item_id => quantity to return */\n",
        'done' => 'function cancelSaleReturn(',
    ],
    [
        'file' => 'app/Http/Controllers/SaleReturnController.php',
        'find' => "    public function show(SaleReturn \$saleReturn)\n",
        'add' => $controllerMethod . "    public function show(SaleReturn \$saleReturn)\n",
        'done' => 'function cancel(Request',
    ],
    [
        'file' => 'app/Http/Controllers/SaleReturnController.php',
        'find' => "            ->latest('return_date')->latest('id')->paginate(20)->withQueryString();\n",
        'add' => "            ->where('status', '!=', 'void')\n" . "            ->latest('return_date')->latest('id')->paginate(20)->withQueryString();\n",
        'done' => "where('status', '!=', 'void')\n            ->latest('return_date')",
        'optional' => true,
    ],
    [
        'file' => 'routes/web.php',
        'find' => "        Route::resource('sale-returns', SaleReturnController::class)->only(['index', 'create', 'store', 'show']);\n",
        'add' => "        Route::post('sale-returns/{saleReturn}/cancel', [SaleReturnController::class, 'cancel'])->name('sale-returns.cancel');\n" . "        Route::resource('sale-returns', SaleReturnController::class)->only(['index', 'create', 'store', 'show']);\n",
        'done' => "'sale-returns.cancel'",
    ],
    [
        'file' => 'app/Services/SaleService.php',
        'find' => "            if (\$locked->returns()->exists()) {\n",
        'add' => "            if (\$locked->returns()->where('status', '!=', 'void')->exists()) {\n",
        'done' => "returns()->where('status', '!=', 'void')->exists()",
    ],
    [
        'file' => 'resources/views/sales/show.blade.php',
        'find' => "        @forelse (\$sale->returns as \$r)\n",
        'add' => "        @forelse (\$sale->returns->where('status', '!=', 'void') as \$r)\n",
        'done' => "returns->where('status', '!=', 'void') as",
    ],
    [
        'file' => 'resources/views/sales/show.blade.php',
        'find' => "@if (! \$sale->isVoid() && auth()->user()->isAdmin() && \$sale->returns->isEmpty())\n",
        'add' => $returnBlock . "@if (! \$sale->isVoid() && auth()->user()->isAdmin() && \$sale->returns->where('status', '!=', 'void')->isEmpty())\n",
        'done' => "route('sale-returns.cancel'",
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
            echo "SKIPPED      {$e['file']} (optional: the Returns list filter; send this file to Claude to add it)\n";
            continue;
        }

        echo "NOT CHANGED  {$e['file']} (expected 1 match, found $count). Send this output to Claude.\n";
        $problems = true;
        continue;
    }

    $plan[] = $e;
}

$migrationPath = $root . '/database/migrations/' . $migrationName;
$migrationNeeded = ! is_file($migrationPath);

if ($problems) {
    echo "Nothing was changed because some files did not match. Send this output to Claude.\n";
    exit(1);
}

foreach ($plan as $e) {
    $path = $root . '/' . $e['file'];
    copy($path, $path . '.bak-cancel-return');
    file_put_contents($path, str_replace($e['find'], $e['add'], file_get_contents($path)));
    echo "UPDATED      {$e['file']}\n";
}

if ($migrationNeeded) {
    file_put_contents($migrationPath, $migration);
    echo "CREATED      database/migrations/$migrationName\n";
} else {
    echo "SKIP         database/migrations/$migrationName (already there)\n";
}

echo "Done. Next run:\n";
echo "  php artisan migrate --path=database/migrations/$migrationName\n";
echo "  php artisan optimize:clear\n";
exit(0);
