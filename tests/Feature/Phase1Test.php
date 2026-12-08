<?php

namespace Tests\Feature;

use App\Exceptions\StockException;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Tests\TestCase;

/**
 * Deliberately does NOT use RefreshDatabase: it only runs against an in-memory
 * SQLite database and skips itself otherwise, so it can never touch your MySQL data.
 */
class Phase1Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = config('database.connections.' . config('database.default') . '.database');
        if ($db !== ':memory:') {
            $this->markTestSkipped('Phase 1 tests only run on an in-memory test database (see phpunit.xml).');
        }

        $this->withoutVite();
        $this->artisan('migrate');
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'secret123', 'role' => 'admin']);
    }

    private function product(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(['name' => 'Medicines']);

        return Product::create($overrides + [
            'category_id' => $category->id, 'name' => 'Paracetamol 500mg', 'unit' => 'Box',
            'purchase_price' => 100, 'wholesale_price' => 120, 'reorder_level' => 10, 'has_expiry' => true,
        ]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_open_dashboard_and_lists(): void
    {
        $this->actingAs($this->admin());

        foreach (['/dashboard', '/products', '/categories', '/suppliers', '/customers', '/inventory', '/inventory/movements'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_staff_need_permission(): void
    {
        $staff = User::create(['name' => 'S', 'email' => 's@example.test', 'password' => 'secret123', 'role' => 'staff', 'permissions' => ['customers']]);
        $this->actingAs($staff);

        $this->get('/customers')->assertOk();
        $this->get('/products')->assertForbidden();
    }

    public function test_product_with_opening_stock_creates_batch_movement_and_sku(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Medicines']);

        $this->post('/products', [
            'name' => 'Amoxicillin', 'category_id' => $category->id, 'unit' => 'Box',
            'purchase_price' => 50, 'wholesale_price' => 65, 'reorder_level' => 5,
            'has_expiry' => 1, 'is_active' => 1,
            'opening_qty' => 40, 'opening_batch_no' => 'B-001', 'opening_expiry' => now()->addYear()->toDateString(),
        ])->assertRedirect();

        $product = Product::firstOrFail();
        $this->assertStringStartsWith('KT-', $product->sku);
        $this->assertSame(40, $product->stock);
        $this->assertSame(1, StockMovement::where('type', 'opening')->count());
    }

    public function test_expired_opening_stock_is_rejected(): void
    {
        $this->actingAs($this->admin());
        $category = Category::create(['name' => 'Medicines']);

        $this->post('/products', [
            'name' => 'Old stock', 'category_id' => $category->id, 'unit' => 'Box',
            'purchase_price' => 10, 'wholesale_price' => 12, 'reorder_level' => 0,
            'has_expiry' => 1, 'is_active' => 1,
            'opening_qty' => 5, 'opening_batch_no' => 'X', 'opening_expiry' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('opening_expiry');

        $this->assertSame(0, Product::count());
    }

    public function test_stock_can_never_go_negative(): void
    {
        $product = $this->product();
        $service = app(StockService::class);
        $batch = $service->receive($product, 'B1', now()->addYear()->toDateString(), 10, 100);

        try {
            $service->adjust($batch, -11, 'too many');
            $this->fail('Expected StockException');
        } catch (StockException) {
        }

        $this->assertSame(10, $batch->fresh()->quantity);
        $service->adjust($batch, -10, 'all gone');
        $this->assertSame(0, $batch->fresh()->quantity);
        $this->assertSame(2, StockMovement::count());
    }

    public function test_same_batch_with_different_expiry_is_refused(): void
    {
        $product = $this->product();
        $service = app(StockService::class);
        $service->receive($product, 'B1', now()->addYear()->toDateString(), 10, 100);

        $this->expectException(StockException::class);
        $service->receive($product, 'B1', now()->addYears(2)->toDateString(), 5, 100);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product();

        $this->delete('/categories/' . $product->category_id)->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_product_with_stock_history_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product();
        app(StockService::class)->receive($product, 'B1', now()->addYear()->toDateString(), 3, 100);

        $this->delete('/products/' . $product->id)->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertSame(1, Batch::count());
    }

    public function test_customer_with_opening_balance_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());

        $this->post('/customers', [
            'name' => 'City Hospital', 'credit_days' => 30, 'credit_limit' => 100000,
            'opening_balance' => 2500, 'is_active' => 1,
        ])->assertRedirect();

        $customer = \App\Models\Customer::firstOrFail();
        $this->assertEquals(2500, $customer->balance);

        $this->delete('/customers/' . $customer->id)->assertSessionHas('error');
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }
}
