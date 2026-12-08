<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Runs only on an in-memory SQLite database and skips itself otherwise (never touches MySQL data). */
class ProductImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = config('database.connections.' . config('database.default') . '.database');
        if ($db !== ':memory:') {
            $this->markTestSkipped('Import tests only run on an in-memory test database (see phpunit.xml).');
        }

        $this->withoutVite();
        $this->artisan('migrate');
        Category::create(['name' => 'Medicines']);
        Category::create(['name' => 'Surgical Disposables']);
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.test', 'password' => 'secret123', 'role' => 'admin']));
    }

    private function upload(string $csv)
    {
        return $this->post('/products/import', ['file' => UploadedFile::fake()->createWithContent('products.csv', $csv)]);
    }

    public function test_valid_file_creates_products_with_sku_and_default_wholesale_price(): void
    {
        $this->upload("name,category,unit,purchase_price\nChest Tube 24,Surgical Disposables,Piece,210\nLiquid Paraffin,medicines,Bottle,\"1,320.50\"\n")
            ->assertRedirect('/products/import');

        $this->assertSame(2, Product::count());
        $tube = Product::where('name', 'Chest Tube 24')->firstOrFail();
        $this->assertStringStartsWith('KT-', $tube->sku);
        $this->assertEquals(210, $tube->wholesale_price);
        $this->assertEquals(1320.50, Product::where('name', 'Liquid Paraffin')->value('purchase_price'));
    }

    public function test_original_sheet_headers_are_understood_when_a_category_column_is_added(): void
    {
        $this->upload("S.NO,ITEM,category,UNIT PRICE,REMARKS\n1,Sanitary Pad,Surgical Disposables,80,Inv 1\nTOTAL,,,,\n")->assertRedirect();

        $this->assertSame(1, Product::count());
        $this->assertEquals(80, Product::first()->purchase_price);
        $this->assertSame('Inv 1', Product::first()->description);
    }

    public function test_opening_stock_creates_batch_and_movement(): void
    {
        $expiry = now()->addYear()->toDateString();
        $this->upload("name,category,purchase_price,opening_qty,batch_no,expiry_date\nKetamine,Medicines,600,10,K1,{$expiry}\n");

        $this->assertSame(10, Product::firstOrFail()->stock);
        $this->assertSame(1, Batch::count());
        $this->assertSame(1, StockMovement::where('type', 'opening')->count());
    }

    public function test_one_bad_row_imports_nothing(): void
    {
        $this->upload("name,category,purchase_price\nGood item,Medicines,10\nBad item,No such category,10\n")
            ->assertSessionHas('error');

        $this->assertSame(0, Product::count());
    }

    public function test_existing_names_are_not_duplicated_on_reupload(): void
    {
        $csv = "name,category,purchase_price\nChest Tube 24,Surgical Disposables,210\n";
        $this->upload($csv);
        $this->upload($csv)->assertSessionHas('error');

        $this->assertSame(1, Product::count());
    }

    public function test_pages_open(): void
    {
        $this->get('/products/import')->assertOk();
        $this->get('/products/import/template')->assertOk();
    }
}
