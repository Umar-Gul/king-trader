<?php

namespace Tests\Feature;

use App\Exceptions\BusinessException;
use App\Exceptions\StockException;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Services\PurchaseService;
use App\Services\ReturnService;
use App\Services\SaleService;
use Tests\TestCase;

/**
 * Runs only on an in-memory SQLite database (see phpunit.xml) and skips itself otherwise,
 * so it can never touch your MySQL data. It deliberately does not use RefreshDatabase.
 */
class Phase2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = config('database.connections.' . config('database.default') . '.database');
        if ($db !== ':memory:') {
            $this->markTestSkipped('Phase 2 tests only run on an in-memory test database (see phpunit.xml).');
        }

        $this->withoutVite();
        $this->artisan('migrate');
    }

    private function product(string $name = 'Paracetamol', array $o = []): Product
    {
        return Product::create($o + [
            'category_id' => Category::firstOrCreate(['name' => 'Medicines'])->id, 'name' => $name, 'unit' => 'Box',
            'purchase_price' => 100, 'wholesale_price' => 150, 'reorder_level' => 0, 'has_expiry' => true,
        ]);
    }

    private function supplier(float $opening = 0): Supplier
    {
        return Supplier::create(['name' => 'Pharma Co', 'credit_days' => 30, 'opening_balance' => $opening, 'balance' => $opening]);
    }

    private function customer(array $o = []): Customer
    {
        return Customer::create($o + ['name' => 'City Hospital', 'credit_days' => 30, 'credit_limit' => 0, 'opening_balance' => 0, 'balance' => 0]);
    }

    /** Buys one batch and returns the purchase. */
    private function buy(Supplier $s, Product $p, string $batch, int $qty, string $expiry, float $cost = 100, string $type = 'credit', ?float $paid = null)
    {
        return app(PurchaseService::class)->create([
            'supplier_id' => $s->id, 'invoice_date' => today()->toDateString(), 'payment_type' => $type, 'paid' => $paid, 'method' => 'cash',
            'lines' => [['product_id' => $p->id, 'batch_no' => $batch, 'expiry_date' => $expiry, 'quantity' => $qty, 'unit_cost' => $cost]],
        ]);
    }

    private function sell(Customer $c, Product $p, int $qty, float $price = 150, string $type = 'credit', ?float $paid = null, float $discount = 0)
    {
        return app(SaleService::class)->create([
            'customer_id' => $c->id, 'invoice_date' => today()->toDateString(), 'payment_type' => $type, 'paid' => $paid,
            'method' => 'cash', 'discount' => $discount,
            'lines' => [['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $price]],
        ]);
    }

    public function test_purchase_receives_stock_and_updates_supplier_balance(): void
    {
        $s = $this->supplier(1000);
        $p = $this->product();

        $purchase = $this->buy($s, $p, 'B1', 10, now()->addYear()->toDateString(), 100, 'partial', 400);

        $this->assertSame('PUR-000001', $purchase->invoice_no);
        $this->assertSame(10, $p->fresh()->stock);
        $this->assertEquals(1000 + 1000 - 400, $s->fresh()->balance); // opening 1000 + invoice 1000 - paid 400
        $this->assertDatabaseHas('payments', ['type' => 'payment', 'amount' => 400, 'supplier_id' => $s->id]);
    }

    public function test_sale_takes_stock_first_expiry_first_and_skips_expired_batches(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $this->buy($s, $p, 'LATE', 10, now()->addMonths(10)->toDateString());
        $this->buy($s, $p, 'SOON', 10, now()->addMonths(2)->toDateString());
        $this->buy($s, $p, 'EXPIRED', 10, now()->addDay()->toDateString());
        \App\Models\Batch::where('batch_no', 'EXPIRED')->update(['expiry_date' => now()->subDay()->toDateString()]);

        $sale = $this->sell($this->customer(), $p, 15);

        $this->assertSame(5, \App\Models\Batch::where('batch_no', 'LATE')->value('quantity'));  // took 10 from SOON, then 5 from LATE
        $this->assertSame(0, \App\Models\Batch::where('batch_no', 'SOON')->value('quantity'));
        $this->assertSame(10, \App\Models\Batch::where('batch_no', 'EXPIRED')->value('quantity')); // never touched
        $this->assertSame(2, $sale->items()->count());
    }

    public function test_sale_is_refused_when_only_expired_stock_remains_and_nothing_is_saved(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $this->buy($s, $p, 'OLD', 10, now()->addDay()->toDateString());
        \App\Models\Batch::query()->update(['expiry_date' => now()->subDay()->toDateString()]);
        $c = $this->customer();

        try {
            $this->sell($c, $p, 1);
            $this->fail('Expected StockException');
        } catch (StockException) {
        }

        $this->assertSame(0, Sale::count());
        $this->assertEquals(0, $c->fresh()->balance);
        $this->assertSame(10, $p->fresh()->stock);
    }

    public function test_credit_limit_is_enforced(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $this->buy($s, $p, 'B1', 100, now()->addYear()->toDateString());
        $c = $this->customer(['credit_limit' => 1000]);

        $this->sell($c, $p, 6); // 900 on credit - fine
        $this->expectException(BusinessException::class);
        $this->sell($c, $p, 1); // 900 + 150 > 1000
    }

    public function test_cancelling_a_sale_restores_stock_and_balance(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $this->buy($s, $p, 'B1', 10, now()->addYear()->toDateString());
        $c = $this->customer();

        $sale = $this->sell($c, $p, 4, 150, 'partial', 200);   // total 600, paid 200
        $this->assertEquals(400, $c->fresh()->balance);
        $this->assertSame(6, $p->fresh()->stock);

        app(SaleService::class)->void($sale, 'Entered by mistake');

        $this->assertEquals(0, $c->fresh()->balance);
        $this->assertSame(10, $p->fresh()->stock);
        $this->assertSame('void', $sale->fresh()->status);
        $this->assertDatabaseHas('payments', ['reference_id' => $sale->id, 'status' => 'void']);
    }

    public function test_sale_return_credits_the_customer_and_restores_the_batch(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $this->buy($s, $p, 'B1', 10, now()->addYear()->toDateString());
        $c = $this->customer();
        $sale = $this->sell($c, $p, 5, 150, 'partial', 300, 75); // subtotal 750, discount 75, total 675, owes 375
        $item = $sale->items()->first();

        $this->assertEquals(375, $c->fresh()->balance);

        // Return 2 units. Net price per unit = 150 * (675/750) = 135, so credit = 270. Refund 100 cash.
        $return = app(ReturnService::class)->saleReturn($sale, [$item->id => 2], 100, today()->toDateString(), 'Damaged');

        $this->assertEquals(270, $return->total);
        $this->assertEquals(375 - 270 + 100, $c->fresh()->balance);
        $this->assertSame(7, $p->fresh()->stock);

        $this->expectException(BusinessException::class); // only 3 left to return
        app(ReturnService::class)->saleReturn($sale->fresh(), [$item->id => 4], 0, today()->toDateString(), null);
    }

    public function test_purchase_cannot_be_cancelled_after_stock_was_sold(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $purchase = $this->buy($s, $p, 'B1', 10, now()->addYear()->toDateString());
        $this->sell($this->customer(), $p, 3);

        try {
            app(PurchaseService::class)->void($purchase, 'Wrong supplier');
            $this->fail('Expected StockException');
        } catch (StockException) {
        }

        $this->assertSame('posted', $purchase->fresh()->status);
        $this->assertSame(7, $p->fresh()->stock);
        $this->assertEquals(1000, $s->fresh()->balance);
    }

    public function test_purchase_return_cannot_take_out_stock_that_was_already_sold(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $purchase = $this->buy($s, $p, 'B1', 10, now()->addYear()->toDateString());
        $this->sell($this->customer(), $p, 8);
        $item = $purchase->items()->first();

        $this->expectException(StockException::class);
        app(ReturnService::class)->purchaseReturn($purchase, [$item->id => 5], 0, today()->toDateString(), null);
    }

    public function test_payments_cannot_exceed_balance_and_can_be_reversed(): void
    {
        $c = $this->customer(['opening_balance' => 500, 'balance' => 500]);
        $service = app(PaymentService::class);

        try {
            $service->record('receipt', $c, 600, 'cash', today(), null, null, true);
            $this->fail('Expected BusinessException');
        } catch (BusinessException) {
        }

        $payment = $service->record('receipt', $c, 200, 'cash', today(), null, null, true);
        $this->assertEquals(300, $c->fresh()->balance);

        $service->void($payment, 'Wrong customer');
        $this->assertEquals(500, $c->fresh()->balance);
    }

    public function test_statement_ends_at_the_stored_balance(): void
    {
        $s = $this->supplier();
        $p = $this->product();
        $this->buy($s, $p, 'B1', 20, now()->addYear()->toDateString());
        $c = $this->customer(['opening_balance' => 250, 'balance' => 250]);

        $sale = $this->sell($c, $p, 4, 150, 'partial', 100);
        app(PaymentService::class)->record('receipt', $c, 150, 'bank', today());
        app(ReturnService::class)->saleReturn($sale, [$sale->items()->first()->id => 1], 50, today()->toDateString(), null);

        $statement = app(LedgerService::class)->statement($c->fresh());
        $this->assertEquals((float) $c->fresh()->balance, $statement->last()['balance']);
    }

    public function test_staff_without_permission_cannot_open_sales_and_documents_print(): void
    {
        $staff = User::create(['name' => 'S', 'email' => 's@example.test', 'password' => 'secret123', 'role' => 'staff', 'permissions' => ['products']]);
        $this->actingAs($staff)->get('/sales')->assertForbidden();

        $admin = User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'secret123', 'role' => 'admin']);
        $s = $this->supplier();
        $p = $this->product();
        $purchase = $this->buy($s, $p, 'B1', 10, now()->addYear()->toDateString(), 100, 'cash');
        $sale = $this->sell($this->customer(), $p, 2, 150, 'cash');

        $this->actingAs($admin);
        foreach (['/dashboard', '/sales', '/sales/create', "/sales/{$sale->id}", "/sales/{$sale->id}/print",
                  '/purchases', '/purchases/create', "/purchases/{$purchase->id}", "/purchases/{$purchase->id}/print",
                  '/payments', '/payments/new/receipt', '/payments/new/payment', '/sale-returns', '/purchase-returns',
                  "/sale-returns/create?sale={$sale->id}", "/purchase-returns/create?purchase={$purchase->id}",
                  '/settings', "/customers/{$sale->customer_id}", "/suppliers/{$s->id}", '/lookup/products?q=para&for=sale'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
