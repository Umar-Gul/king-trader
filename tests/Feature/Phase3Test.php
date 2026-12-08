<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\ReturnService;
use App\Services\SaleService;
use Tests\TestCase;

/**
 * Runs only on an in-memory SQLite database (see phpunit.xml) and skips itself otherwise,
 * so it can never touch your MySQL data. It deliberately does not use RefreshDatabase.
 */
class Phase3Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = config('database.connections.' . config('database.default') . '.database');
        if ($db !== ':memory:') {
            $this->markTestSkipped('Phase 3 tests only run on an in-memory test database (see phpunit.xml).');
        }

        $this->withoutVite();
        $this->artisan('migrate');
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret123', 'role' => 'admin']);
    }

    /** Buys 10 units at 100 and sells 4 at 150 for cash. Returns [sale, product, customer]. */
    private function trade(): array
    {
        $supplier = Supplier::create(['name' => 'Pharma Co', 'credit_days' => 0, 'opening_balance' => 0, 'balance' => 0]);
        $customer = Customer::create(['name' => 'City Hospital', 'credit_days' => 0, 'credit_limit' => 0, 'opening_balance' => 0, 'balance' => 0]);
        $product = Product::create([
            'category_id' => Category::firstOrCreate(['name' => 'Medicines'])->id, 'name' => 'Paracetamol', 'sku' => 'KT-1', 'unit' => 'Box',
            'purchase_price' => 100, 'wholesale_price' => 150, 'reorder_level' => 20, 'has_expiry' => true,
        ]);

        app(PurchaseService::class)->create([
            'supplier_id' => $supplier->id, 'invoice_date' => today()->toDateString(), 'payment_type' => 'cash', 'method' => 'cash',
            'lines' => [['product_id' => $product->id, 'batch_no' => 'B1', 'expiry_date' => now()->addYear()->toDateString(), 'quantity' => 10, 'unit_cost' => 100]],
        ]);
        $sale = app(SaleService::class)->create([
            'customer_id' => $customer->id, 'invoice_date' => today()->toDateString(), 'payment_type' => 'cash', 'method' => 'cash',
            'lines' => [['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 150]],
        ]);

        return [$sale, $product, $customer];
    }

    public function test_profit_report_uses_batch_cost_and_deducts_returns(): void
    {
        [$sale] = $this->trade();
        $service = app(ReportService::class);

        $report = $service->run('profit', []);
        $this->assertEquals(600, $report['totals']['revenue']);
        $this->assertEquals(400, $report['totals']['cost']);
        $this->assertEquals(200, $report['totals']['profit']);

        app(ReturnService::class)->saleReturn($sale, [$sale->items()->first()->id => 1], 0, today()->toDateString(), null);

        $report = $service->run('profit', []);
        $this->assertEquals(450, $report['totals']['revenue']); // 3 units left sold
        $this->assertEquals(300, $report['totals']['cost']);
        $this->assertEquals(150, $report['totals']['profit']);
    }

    public function test_discount_reduces_profit_revenue(): void
    {
        [, $product, $customer] = $this->trade();
        app(SaleService::class)->create([
            'customer_id' => $customer->id, 'invoice_date' => today()->toDateString(), 'payment_type' => 'cash', 'method' => 'cash', 'discount' => 60,
            'lines' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 150]], // 300 - 60 = 240
        ]);

        $report = app(ReportService::class)->run('profit', []);
        $this->assertEquals(600 + 240, $report['totals']['revenue']);
        $this->assertEquals(6 * 100, $report['totals']['cost']);
    }

    public function test_every_report_opens_and_exports_csv(): void
    {
        $this->trade();
        Batch::query()->update(['expiry_date' => now()->addDays(10)->toDateString()]);
        Customer::query()->update(['balance' => 250]);
        Supplier::query()->update(['balance' => 400]);
        $this->actingAs($this->admin());

        $this->get('/reports')->assertOk();
        foreach (array_keys(ReportService::REPORTS) as $key) {
            $this->get("/reports/{$key}")->assertOk();

            $csv = $this->get("/reports/{$key}?export=csv");
            $csv->assertOk();
            $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
            $this->assertNotEmpty($csv->streamedContent());
        }
    }

    public function test_expiry_and_dues_reports_list_the_right_rows(): void
    {
        $this->trade();
        Batch::query()->update(['expiry_date' => now()->subDay()->toDateString()]);
        Customer::query()->update(['balance' => 250]);
        $service = app(ReportService::class);

        $expiry = $service->run('expiry', []);
        $this->assertCount(1, $expiry['rows']);
        $this->assertSame('Expired', $expiry['rows'][0]['status']);
        $this->assertEquals(600, $expiry['rows'][0]['value']);

        $dues = $service->run('customer-dues', []);
        $this->assertCount(1, $dues['rows']);
        $this->assertEquals(250, $dues['totals']['balance']);

        $low = $service->run('low-stock', []); // 6 left, alert level 20
        $this->assertCount(1, $low['rows']);
        $this->assertSame('Low', $low['rows'][0]['status']);
    }

    public function test_admin_can_create_staff_and_staff_are_limited(): void
    {
        $this->actingAs($this->admin());

        $this->post('/users', [
            'name' => 'Counter Staff', 'email' => 'staff@example.test', 'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'staff', 'permissions' => ['sales', 'customers'], 'is_active' => 1,
        ])->assertRedirect('/users');

        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $this->assertSame(['sales', 'customers'], $staff->permissions);

        $this->actingAs($staff);
        $this->get('/sales')->assertOk();
        $this->get('/customers')->assertOk();
        $this->get('/purchases')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->get('/settings')->assertForbidden();
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put("/users/{$admin->id}", ['name' => 'Admin', 'email' => $admin->email, 'role' => 'staff', 'is_active' => 1])
            ->assertSessionHasErrors('role');
        $this->put("/users/{$admin->id}", ['name' => 'Admin', 'email' => $admin->email, 'role' => 'admin', 'is_active' => 0])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_deactivated_user_is_signed_out(): void
    {
        $staff = User::create(['name' => 'S', 'email' => 's@example.test', 'password' => 'secret123', 'role' => 'staff', 'permissions' => ['sales']]);
        $this->actingAs($staff)->get('/dashboard')->assertOk();

        $staff->update(['is_active' => false]);

        $this->actingAs($staff->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_change_own_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put('/account', ['current_password' => 'wrong-one', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertSessionHasErrors('current_password');

        $this->put('/account', ['current_password' => 'secret123', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpassword1', $admin->fresh()->password));
    }

    public function test_business_settings_appear_on_printed_invoice(): void
    {
        [$sale] = $this->trade();
        $this->actingAs($this->admin());

        $this->put('/settings', ['business_name' => 'King Trader Test House', 'business_phone' => '0300-1234567'])->assertRedirect('/settings');

        $this->get("/sales/{$sale->id}/print")->assertOk()
            ->assertSee('King Trader Test House')->assertSee('0300-1234567')->assertSee('INV-000001');
    }
}
