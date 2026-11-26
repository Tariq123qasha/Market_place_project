<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Branch\BranchController;
use App\Http\Controllers\Branch\OnboardingController;
use App\Http\Controllers\Branch\ProductController;
use App\Http\Controllers\Branch\WarehouseController;
use App\Http\Controllers\Branch\InventoryController;
use App\Http\Controllers\Branch\VariantController;
use App\Http\Controllers\Branch\OrderController as BranchOrderController;
use App\Http\Controllers\Branch\ShippingController;
use App\Http\Controllers\Branch\BranchBannerController;
use App\Http\Controllers\Branch\ShipmentController;
use App\Http\Controllers\Branch\PromotionController;
use App\Http\Controllers\Branch\AdvertisingController;
use App\Http\Controllers\Branch\ReviewController;
use App\Http\Controllers\Branch\ReturnController;

/*
|--------------------------------------------------------------------------
| Branch Routes
|--------------------------------------------------------------------------
*/

// ==================== Onboarding ====================
Route::get('/onboarding', [OnboardingController::class, 'showForm'])->name('onboarding');
Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

// ==================== Dashboard & Settings ====================
Route::get('/dashboard', [BranchController::class, 'dashboard'])->name('dashboard');
Route::get('/settings', [BranchController::class, 'settings'])->name('settings');
Route::put('/settings', [BranchController::class, 'updateSettings'])->name('settings.update');
Route::get('/pending', [BranchController::class, 'pending'])->name('pending');

// ==================== Products ====================
Route::resource('products', ProductController::class);

// ==================== Variants ====================
Route::delete('/variants/{variant}', [VariantController::class, 'destroy'])->name('variants.destroy');

// ==================== Warehouses ====================
Route::resource('warehouses', WarehouseController::class)->except(['show']);

// ==================== Inventory ====================
Route::prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::get('/create', [InventoryController::class, 'create'])->name('create');
    Route::post('/', [InventoryController::class, 'store'])->name('store');
    Route::get('/{inventory}/movements', [InventoryController::class, 'movements'])->name('movements');
    Route::get('/product/{product}/movements', [InventoryController::class, 'productMovements'])->name('product-movements');
    Route::get('/search-ajax', [\App\Http\Controllers\Branch\InventoryController::class, 'search'])->name('search');
});

// ==================== Orders ====================
Route::prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [BranchOrderController::class, 'index'])->name('index');
    Route::get('/export', [BranchOrderController::class, 'export'])->name('export');
    Route::get('/{subOrder}', [BranchOrderController::class, 'show'])->name('show');
    Route::post('/{subOrder}/update-status', [BranchOrderController::class, 'updateStatus'])->name('update-status');
    Route::post('/{subOrder}/reject', [BranchOrderController::class, 'reject'])->name('reject');
    Route::get('/{subOrder}/invoice', [BranchOrderController::class, 'invoice'])->name('invoice');
});

// ==================== Shipping Settings & Zones & Methods ====================
Route::prefix('shipping')->name('shipping.')->group(function () {
    Route::get('/settings', [ShippingController::class, 'settings'])->name('settings');
    Route::put('/settings', [ShippingController::class, 'updateSettings'])->name('settings.update');

    Route::get('/zones', [ShippingController::class, 'zones'])->name('zones.index');
    Route::get('/zones/create', [ShippingController::class, 'createZone'])->name('zones.create');
    Route::post('/zones', [ShippingController::class, 'storeZone'])->name('zones.store');
    Route::get('/zones/{zone}/edit', [ShippingController::class, 'editZone'])->name('zones.edit');
    Route::put('/zones/{zone}', [ShippingController::class, 'updateZone'])->name('zones.update');
    Route::delete('/zones/{zone}', [ShippingController::class, 'destroyZone'])->name('zones.destroy');

    Route::post('/zones/{zone}/methods', [ShippingController::class, 'storeMethod'])->name('methods.store');
    Route::put('/methods/{method}', [ShippingController::class, 'updateMethod'])->name('methods.update');
    Route::delete('/methods/{method}', [ShippingController::class, 'destroyMethod'])->name('methods.destroy');
});

// ==================== Shipments ====================
Route::prefix('shipments')->name('shipments.')->group(function () {
    Route::get('/', [ShipmentController::class, 'index'])->name('index');
    Route::get('/create/{subOrder}', [ShipmentController::class, 'create'])->name('create');
    Route::post('/{subOrder}', [ShipmentController::class, 'store'])->name('store');
    Route::get('/{shipment}', [ShipmentController::class, 'show'])->name('show');
    Route::post('/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('update-status');
    Route::post('/{shipment}/sync', [ShipmentController::class, 'syncTracking'])->name('sync');
});

// ==================== Promotions ====================
Route::resource('promotions', PromotionController::class)->except(['show']);
Route::post('/promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');
Route::post('/promotions/{promotion}/bulk-generate', [PromotionController::class, 'generateBulk'])->name('promotions.bulk-generate');

// ==================== Advertising ====================
Route::prefix('advertising')->name('advertising.')->group(function () {
    Route::get('/packages', [AdvertisingController::class, 'packages'])->name('packages');
    Route::get('/purchase/{package}', [AdvertisingController::class, 'purchaseForm'])->name('purchase');
    Route::post('/purchase/{package}', [AdvertisingController::class, 'purchase'])->name('purchase.store');
    Route::get('/my-ads', [AdvertisingController::class, 'myAds'])->name('my-ads');

    // ✅ المسارات الجديدة لإضافة المنتجات
    Route::get('/my-ads/{purchase}/add-products', [AdvertisingController::class, 'addProductsForm'])
        ->name('add-products.form');
    Route::post('/my-ads/{purchase}/add-products', [AdvertisingController::class, 'addProducts'])
        ->name('add-products');

    // ✅ مسار التجديد
    Route::post('/my-ads/{purchase}/renew', [AdvertisingController::class, 'renew'])
        ->name('renew');
});

// ==================== Reviews ====================
Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply'])->name('reviews.reply');
Route::post('/reviews/{review}/report', [ReviewController::class, 'report'])->name('reviews.report');

// ==================== Returns & Replacements ====================
Route::prefix('returns')->name('returns.')->group(function () {
    Route::get('/', [ReturnController::class, 'index'])->name('index');
    Route::get('/{returnRequest}', [ReturnController::class, 'show'])->name('show');
    Route::post('/{returnRequest}/approve', [ReturnController::class, 'approve'])->name('approve');
    Route::post('/{returnRequest}/reject', [ReturnController::class, 'reject'])->name('reject');
    Route::post('/{returnRequest}/receive', [ReturnController::class, 'receive'])->name('receive');
    Route::post('/{returnRequest}/inspect', [ReturnController::class, 'inspect'])->name('inspect');
});
use App\Http\Controllers\Branch\CommissionController;

Route::prefix('commissions')->name('commissions.')->group(function () {
    Route::get('/', [CommissionController::class, 'index'])->name('index');
    Route::get('/export', [CommissionController::class, 'export'])->name('export');
});
use App\Http\Controllers\Branch\SubscriptionController;

Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
    Route::get('/', [SubscriptionController::class, 'index'])->name('index');
    Route::post('/subscribe/{plan}', [SubscriptionController::class, 'subscribe'])->name('subscribe');
    Route::post('/cancel', [SubscriptionController::class, 'cancel'])->name('cancel');
});
Route::prefix('banners')->name('banners.')->group(function () {
    Route::get('/', [BranchBannerController::class, 'index'])->name('index');
    Route::get('/create/{purchase?}', [BranchBannerController::class, 'create'])->name('create');
    Route::post('/', [BranchBannerController::class, 'store'])->name('store');
    Route::get('/{banner}/edit', [BranchBannerController::class, 'edit'])->name('edit');
    Route::put('/{banner}', [BranchBannerController::class, 'update'])->name('update');
    Route::delete('/{banner}', [BranchBannerController::class, 'destroy'])->name('destroy');
});
use App\Http\Controllers\Branch\ReportsDashboardController;

Route::get('/reports-dashboard', [ReportsDashboardController::class, 'dashboard'])->name('reports.dashboard');
// routes/branch.php

// ⚠️ مهم: نضع pricing routes قبل Route::resource لتفادي تعارض products/{product}
Route::prefix('pricing')->name('pricing.')->group(function () {
    Route::get('/',            [ProductController::class, 'pricing'])->name('index');
    Route::get('/rows',        [ProductController::class, 'pricingRows'])->name('rows');
    Route::post('/batch-save', [ProductController::class, 'pricingBatchSave'])->name('batch-save'); // ✅ جديد
});

Route::get('/products/search-variants', [ProductController::class, 'searchVariants'])
    ->name('products.search-variants');

// ثم (كما هو):
Route::resource('products', ProductController::class);