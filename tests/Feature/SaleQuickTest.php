<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\SaleService;
use App\Services\StockService;
use Tests\TestCase;

class SaleQuickTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.connections.' . config('database.default') . '.database') !== ':memory:') {
            $this->markTestSkipped('Runs on the in-memory test database only.');
        }

        $this->withoutVite();
        $this->artisan('migrate');
    }

    private function category(): Category
    {
        return Category::firstOrCreate(['name' => 'Quick Sale Test Category']);
    }

    private function admin(): User
    {
        return User::firstOrCreate(
            ['email' => 'sale-quick@test.local'],
            ['name' => 'Sale Quick', 'password' => bcrypt('password'), 'role' => 'admin', 'is_active' => true]
        );
    }

    public function test_lookup_returns_stock_and_last_price_for_this_customer(): void
    {
        $user = $this->admin();
        $this->actingAs($user);

        $product = Product::create([
            'category_id' => $this->category()->id, 'name' => 'Quick Sale Test Item', 'sku' => 'QST-1', 'unit' => 'strip',
            'purchase_price' => 50, 'wholesale_price' => 70, 'is_active' => true, 'has_expiry' => false,
        ]);
        app(StockService::class)->receive($product, 'QST-B1', null, 100, 50);

        $customer = Customer::create(['name' => 'Quick Customer', 'is_active' => true, 'credit_limit' => 0, 'credit_days' => 0, 'balance' => 0, 'opening_balance' => 0]);
        $other = Customer::create(['name' => 'Other Customer', 'is_active' => true, 'credit_limit' => 0, 'credit_days' => 0, 'balance' => 0, 'opening_balance' => 0]);

        app(SaleService::class)->create([
            'customer_id' => $customer->id,
            'invoice_date' => today()->toDateString(),
            'payment_type' => 'cash',
            'method' => 'cash',
            'lines' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 65]],
        ]);

        $mine = $this->getJson(route('lookup.products', ['for' => 'sale', 'customer' => $customer->id, 'ids' => (string) $product->id]))
            ->assertOk()
            ->json();

        $this->assertCount(1, $mine);
        $this->assertSame(98, $mine[0]['stock']);
        $this->assertSame(70.0, $mine[0]['wholesale']);
        $this->assertSame(65.0, $mine[0]['last_price']);

        $theirs = $this->getJson(route('lookup.products', ['for' => 'sale', 'customer' => $other->id, 'ids' => (string) $product->id]))
            ->assertOk()
            ->json();

        $this->assertNull($theirs[0]['last_price']);
    }

    public function test_sale_page_renders_the_product_list_and_customer_data(): void
    {
        $this->actingAs($this->admin());

        Product::create([
            'category_id' => $this->category()->id, 'name' => 'Page Test Item', 'sku' => 'PTI-1', 'unit' => 'box',
            'purchase_price' => 10, 'wholesale_price' => 15, 'is_active' => true, 'has_expiry' => false,
        ]);
        Customer::create(['name' => 'Page Customer', 'is_active' => true, 'credit_limit' => 500, 'credit_days' => 0, 'balance' => 0, 'opening_balance' => 0]);

        $this->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Page Test Item (PTI-1)', false)
            ->assertSee('data-limit="500', false)
            ->assertSee('id="sale-form"', false);
    }
}
