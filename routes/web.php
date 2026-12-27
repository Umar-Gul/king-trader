<?php
use App\Http\Controllers\DemandListController;
use App\Http\Controllers\DemandImportController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\QuickPurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureUserActive;
use App\Services\ReportService;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PriceListController;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.attempt');
});

Route::middleware(['auth', EnsureUserActive::class])->group(function () {
    $can = fn (string $permission) => CheckPermission::class . ':' . $permission;

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/lookup/products', [LookupController::class, 'products'])->name('lookup.products');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // ---- Phase 1 ----
    Route::middleware($can('products'))->group(function () {
        Route::resource('categories', CategoryController::class)->except(['create', 'show']);
        Route::get('products/import', [ProductImportController::class, 'index'])->name('products.import');
        Route::post('products/import', [ProductImportController::class, 'store'])->name('products.import.store');
        Route::post('products/import/commit', [ProductImportController::class, 'commit'])->name('products.import.commit');
        Route::get('products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::get('products/{product}/history', [ProductController::class, 'history'])->name('products.history');
        Route::resource('products', ProductController::class);
           Route::get('price-list', [PriceListController::class, 'index'])->name('price-list.index');
   Route::put('price-list', [PriceListController::class, 'update'])->name('price-list.update');
   Route::get('price-list/export', [PriceListController::class, 'export'])->name('price-list.export');
   Route::get('price-list/print', [PriceListController::class, 'print'])->name('price-list.print');
   Route::post('products/quick', [ProductController::class, 'quickStore'])->name('products.quick');
    });
    Route::middleware($can('suppliers'))->group(function () {
        Route::resource('suppliers', SupplierController::class);
    });
    Route::middleware($can('customers'))->group(function () {
        Route::resource('customers', CustomerController::class);
    });
    Route::middleware($can('inventory'))->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('/movements', [InventoryController::class, 'movements'])->name('movements');
        Route::get('/stock/create', [InventoryController::class, 'create'])->name('create');
        Route::post('/stock', [InventoryController::class, 'store'])->name('store');
        Route::get('/batches/{batch}/adjust', [InventoryController::class, 'adjust'])->name('adjust');
        Route::post('/batches/{batch}/adjust', [InventoryController::class, 'adjustStore'])->name('adjust.store');
    });

    // ---- Phase 2 ----
    Route::middleware($can('sales'))->group(function () {
        Route::get('sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');
        Route::post('sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
        Route::post('sales/{sale}/date', [SaleController::class, 'changeDate'])->name('sales.date');
        Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::middleware($can('purchases'))->group(function () {
        // Quick buy must come before the purchase resource, or "quick" is read as a purchase ID.
        Route::get('purchases/quick', [QuickPurchaseController::class, 'create'])->name('purchases.quick');
        Route::post('purchases/quick', [QuickPurchaseController::class, 'store'])->name('purchases.quick.store');

        Route::get('purchases/{purchase}/print', [PurchaseController::class, 'print'])->name('purchases.print');
        Route::post('purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');
        Route::post('purchases/{purchase}/date', [PurchaseController::class, 'changeDate'])->name('purchases.date');
        Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
        Route::post('purchases/import-csv', [PurchaseController::class, 'importCsv'])->name('purchases.import-csv');
        Route::get('purchases/import-template', [PurchaseController::class, 'importTemplate'])->name('purchases.import-template');
        Route::post('purchases/products/quick', [PurchaseController::class, 'quickProduct'])->name('purchases.products.quick');
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

                Route::get('demand-lists', [DemandListController::class, 'index'])->name('demand-lists.index');
        Route::post('demand-lists', [DemandListController::class, 'store'])->name('demand-lists.store');
        Route::get('demand-lists/{list}', [DemandListController::class, 'show'])->name('demand-lists.show');
        Route::post('demand-lists/{list}/items', [DemandListController::class, 'addItem'])->name('demand-lists.items.add');
        Route::post('demand-lists/{list}/lines', [DemandListController::class, 'addLines'])->name('demand-lists.lines.add');
        Route::get('demand-lists/{list}/import', [DemandImportController::class, 'show'])->name('demand-lists.import');
        Route::post('demand-lists/{list}/import', [DemandImportController::class, 'store'])->name('demand-lists.import.store');
        Route::post('demand-lists/{list}/import/commit', [DemandImportController::class, 'commit'])->name('demand-lists.import.commit');
    Route::get('demand-lists/{list}/import/template', [DemandImportController::class, 'template'])->name('demand-lists.import.template');
        Route::put('demand-lists/{list}/items', [DemandListController::class, 'updateItems'])->name('demand-lists.items.update');
        Route::delete('demand-lists/{list}/items/{item}', [DemandListController::class, 'removeItem'])->name('demand-lists.items.remove');
        Route::get('demand-lists/{list}/export', [DemandListController::class, 'export'])->name('demand-lists.export');
        Route::get('demand-lists/{list}/sheet', [DemandListController::class, 'sheet'])->name('demand-lists.sheet');
    });

    Route::middleware($can('payments'))->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/new/{type}', [PaymentController::class, 'create'])->whereIn('type', ['receipt', 'payment'])->name('payments.create');
        Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
    });

    Route::middleware($can('returns'))->group(function () {
        Route::post('sale-returns/{saleReturn}/cancel', [SaleReturnController::class, 'cancel'])->name('sale-returns.cancel');
        Route::resource('sale-returns', SaleReturnController::class)->only(['index', 'create', 'store', 'show']);
        Route::resource('purchase-returns', PurchaseReturnController::class)->only(['index', 'create', 'store', 'show']);
    });

    // ---- Phase 3 ----
    Route::middleware($can('reports'))->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}', [ReportController::class, 'show'])
            ->whereIn('report', array_keys(ReportService::REPORTS))->name('reports.show');
    });

    // Administrator only (no staff permission key exists for it)
    Route::middleware($can('settings'))->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });




    
});












