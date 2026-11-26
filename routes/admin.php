<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\BranchManagementController;
use App\Http\Controllers\Admin\ProductManagementController;
use App\Http\Controllers\Admin\CustomerManagementController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\ShippingCarrierController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\FeaturedProductController;
use App\Http\Controllers\Admin\FeaturedStoreController;
use App\Http\Controllers\Admin\AdvertisingPackageController;
use App\Http\Controllers\Admin\ReviewManagementController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\ReturnController;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

// Dashboard
Route::get('/', function () {
    return view('admin.dashboard');
})->name('dashboard');

// ==================== Branches Management ====================
Route::get('/branches', [BranchManagementController::class, 'index'])->name('branches.index');
Route::get('/branches/{branch}', [BranchManagementController::class, 'show'])->name('branches.show');
Route::post('/branches/{branch}/approve', [BranchManagementController::class, 'approve'])->name('branches.approve');
Route::post('/branches/{branch}/reject', [BranchManagementController::class, 'reject'])->name('branches.reject');
Route::post('/branches/{branch}/suspend', [BranchManagementController::class, 'suspend'])->name('branches.suspend');
Route::post('/branches/{branch}/ban', [BranchManagementController::class, 'ban'])->name('branches.ban');
Route::post('/branches/{branch}/reactivate', [BranchManagementController::class, 'reactivate'])->name('branches.reactivate');

// ==================== Products Management ====================
Route::get('/products', [ProductManagementController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductManagementController::class, 'show'])->name('products.show');
Route::post('/products/{product}/approve', [ProductManagementController::class, 'approve'])->name('products.approve');
Route::post('/products/{product}/reject', [ProductManagementController::class, 'reject'])->name('products.reject');
Route::get('/products/{product}/edit', [ProductManagementController::class, 'edit'])->name('products.edit');
Route::put('/products/{product}', [ProductManagementController::class, 'update'])->name('products.update');
Route::delete('/products/{product}', [ProductManagementController::class, 'destroy'])->name('products.destroy');

// ==================== Customers Management ====================
Route::get('/customers', [CustomerManagementController::class, 'index'])->name('customers.index');
Route::get('/customers/{customer}', [CustomerManagementController::class, 'show'])->name('customers.show');
Route::post('/customers/{customer}/suspend', [CustomerManagementController::class, 'suspend'])->name('customers.suspend');
Route::post('/customers/{customer}/reactivate', [CustomerManagementController::class, 'reactivate'])->name('customers.reactivate');

// ==================== Categories Management ====================
Route::resource('categories', CategoryController::class);
Route::get('/categories/{category}/attributes', [CategoryController::class, 'attributes'])->name('categories.attributes');
Route::put('/categories/{category}/attributes', [CategoryController::class, 'updateAttributes'])->name('categories.attributes.update');

// ==================== Attributes Management ====================
Route::resource('attributes', AttributeController::class);

// ==================== Brands Management ====================
Route::resource('brands', BrandController::class);

// ==================== Orders Management ====================
Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
Route::get('/orders/export', [OrderManagementController::class, 'export'])->name('orders.export');
Route::get('/orders/{order}', [OrderManagementController::class, 'show'])->name('orders.show');
Route::get('/orders/{order}/edit', [OrderManagementController::class, 'edit'])->name('orders.edit');
Route::put('/orders/{order}', [OrderManagementController::class, 'update'])->name('orders.update');
Route::post('/orders/{order}/update-status', [OrderManagementController::class, 'updateStatus'])->name('orders.update-status');
Route::post('/orders/{order}/cancel', [OrderManagementController::class, 'cancel'])->name('orders.cancel');
Route::get('/orders/invoice/{subOrder}', [OrderManagementController::class, 'invoice'])->name('orders.invoice');

// ==================== Payment Gateways ====================
Route::resource('payment-gateways', PaymentGatewayController::class)->except(['show']);
Route::post('/payment-gateways/{paymentGateway}/toggle', [PaymentGatewayController::class, 'toggle'])->name('payment-gateways.toggle');

// ==================== Shipping Carriers ====================
Route::prefix('shipping')->name('shipping.')->group(function () {
    Route::get('/carriers', [ShippingCarrierController::class, 'index'])->name('carriers.index');
    Route::get('/carriers/create', [ShippingCarrierController::class, 'create'])->name('carriers.create');
    Route::post('/carriers', [ShippingCarrierController::class, 'store'])->name('carriers.store');
    Route::get('/carriers/{carrier}/edit', [ShippingCarrierController::class, 'edit'])->name('carriers.edit');
    Route::put('/carriers/{carrier}', [ShippingCarrierController::class, 'update'])->name('carriers.update');
    Route::post('/carriers/{carrier}/toggle', [ShippingCarrierController::class, 'toggle'])->name('carriers.toggle');
    Route::delete('/carriers/{carrier}', [ShippingCarrierController::class, 'destroy'])->name('carriers.destroy');
});

// ==================== Promotions ====================
Route::resource('promotions', PromotionController::class);
Route::post('/promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');
Route::post('/promotions/{promotion}/bulk-generate', [PromotionController::class, 'generateBulk'])->name('promotions.bulk-generate');

// ==================== Banners ====================
Route::resource('banners', BannerController::class)->except(['show']);
Route::post('/banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle');
Route::get('/banners/{banner}/stats', [BannerController::class, 'stats'])->name('banners.stats');

// ==================== Featured Products ====================
Route::get('/featured-products', [FeaturedProductController::class, 'index'])->name('featured-products.index');
Route::post('/featured-products', [FeaturedProductController::class, 'store'])->name('featured-products.store');
Route::get('/featured-products/{featuredProduct}/edit', [FeaturedProductController::class, 'edit'])->name('featured-products.edit');
Route::put('/featured-products/{featuredProduct}', [FeaturedProductController::class, 'update'])->name('featured-products.update');
Route::delete('/featured-products/{featuredProduct}', [FeaturedProductController::class, 'destroy'])->name('featured-products.destroy');

// ==================== Featured Stores ====================
Route::get('/featured-stores', [FeaturedStoreController::class, 'index'])->name('featured-stores.index');
Route::post('/featured-stores', [FeaturedStoreController::class, 'store'])->name('featured-stores.store');
Route::get('/featured-stores/{featuredStore}/edit', [FeaturedStoreController::class, 'edit'])->name('featured-stores.edit');
Route::put('/featured-stores/{featuredStore}', [FeaturedStoreController::class, 'update'])->name('featured-stores.update');
Route::delete('/featured-stores/{featuredStore}', [FeaturedStoreController::class, 'destroy'])->name('featured-stores.destroy');

// ==================== Advertising Packages ====================
Route::prefix('advertising')->name('advertising.')->group(function () {
    Route::get('/packages', [AdvertisingPackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/create', [AdvertisingPackageController::class, 'create'])->name('packages.create');
    Route::post('/packages', [AdvertisingPackageController::class, 'store'])->name('packages.store');
    Route::get('/packages/{package}', [AdvertisingPackageController::class, 'show'])->name('packages.show');
    Route::get('/packages/{package}/edit', [AdvertisingPackageController::class, 'edit'])->name('packages.edit');
    Route::put('/packages/{package}', [AdvertisingPackageController::class, 'update'])->name('packages.update');
    Route::post('/packages/{package}/toggle', [AdvertisingPackageController::class, 'toggle'])->name('packages.toggle');
    Route::delete('/packages/{package}', [AdvertisingPackageController::class, 'destroy'])->name('packages.destroy');
});

// ==================== Reviews Management ====================
Route::get('/reviews', [ReviewManagementController::class, 'index'])->name('reviews.index');
Route::post('/reviews/{review}/approve', [ReviewManagementController::class, 'approve'])->name('reviews.approve');
Route::post('/reviews/{review}/reject', [ReviewManagementController::class, 'reject'])->name('reviews.reject');
Route::post('/reviews/{review}/hide', [ReviewManagementController::class, 'hide'])->name('reviews.hide');
Route::delete('/reviews/{review}', [ReviewManagementController::class, 'destroy'])->name('reviews.destroy');
Route::get('/reviews/reports', [ReviewManagementController::class, 'reports'])->name('reviews.reports');
Route::post('/reviews/reports/{report}', [ReviewManagementController::class, 'handleReport'])->name('reviews.handle-report');
// ==================== Notifications ====================
Route::prefix('notifications')->name('notifications.')->group(function () {
    
    // ═══════════════════════════════════════════════════════════════
    // 1️⃣ المسارات الثابتة أولاً (لتجنب تعارضها مع {bulkNotification})
    // ═══════════════════════════════════════════════════════════════
    Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])
        ->name('mark-all-read');
        
    Route::delete('/cleanup', [NotificationController::class, 'cleanup'])
        ->name('cleanup');
        
    Route::post('/preview-recipients', [NotificationController::class, 'previewRecipients'])
        ->name('preview-recipients');
        
    Route::get('/create', [NotificationController::class, 'create'])
        ->name('create');

    // ═══════════════════════════════════════════════════════════════
    // 2️⃣ المسارات الأساسية
    // ═══════════════════════════════════════════════════════════════
    Route::get('/', [NotificationController::class, 'index'])
        ->name('index');
        
    Route::post('/', [NotificationController::class, 'store'])
        ->name('store');

    // ═══════════════════════════════════════════════════════════════
    // 3️⃣ إشعار فردي (Static path 'single' لتجنب تعارضه مع {bulkNotification})
    // ═══════════════════════════════════════════════════════════════
    Route::get('/single/{notificationId}', [NotificationController::class, 'showSingle'])
        ->name('single');

    // ═══════════════════════════════════════════════════════════════
    // 4️⃣ المسارات الديناميكية (يجب أن تكون في النهاية)
    // ═══════════════════════════════════════════════════════════════
    Route::get('/{bulkNotification}', [NotificationController::class, 'show'])
        ->whereNumber('bulkNotification')
        ->name('show');
        
    Route::post('/{bulkNotification}/send', [NotificationController::class, 'send'])
        ->whereNumber('bulkNotification')
        ->name('send');
        
    Route::post('/{bulkNotification}/cancel', [NotificationController::class, 'cancel'])
        ->whereNumber('bulkNotification')
        ->name('cancel');
        
    Route::delete('/{bulkNotification}', [NotificationController::class, 'destroy'])
        ->whereNumber('bulkNotification')
        ->name('destroy');
});
// ==================== Support ====================
Route::prefix('support')->name('support.')->group(function () {
    Route::get('/dashboard', [SupportController::class, 'dashboard'])->name('dashboard');
    Route::get('/tickets', [SupportController::class, 'tickets'])->name('tickets');
    Route::get('/tickets/{ticket}', [SupportController::class, 'show'])->name('tickets.show');
    Route::get('/agents', [SupportController::class, 'agents'])->name('agents');
    Route::post('/agents', [SupportController::class, 'storeAgent'])->name('agents.store');
    Route::post('/agents/{agent}/toggle', [SupportController::class, 'toggleAgent'])->name('agents.toggle');
    Route::get('/departments', [SupportController::class, 'departments'])->name('departments');
    Route::post('/departments', [SupportController::class, 'storeDepartment'])->name('departments.store');
});

// ==================== Returns ====================
Route::prefix('returns')->name('returns.')->group(function () {
    
    // ═══════════════════════════════════════════════════════════════
    // 1️⃣ المسارات الثابتة أولاً (Static Routes) — يجب أن تكون في الأعلى
    // ═══════════════════════════════════════════════════════════════
    Route::get('/reasons', [ReturnController::class, 'reasons'])->name('reasons');
    Route::post('/reasons', [ReturnController::class, 'storeReason'])->name('reasons.store');
    Route::post('/reasons/{reason}/toggle', [ReturnController::class, 'toggleReason'])->name('reasons.toggle');
    Route::get('/reasons/create', [ReturnController::class, 'createReason'])->name('reasons.create');
    Route::get('/reasons/{reason}/edit', [ReturnController::class, 'editReason'])->name('reasons.edit');
    Route::put('/reasons/{reason}', [ReturnController::class, 'updateReason'])->name('reasons.update');

    // ═══════════════════════════════════════════════════════════════
    // 2️⃣ المسارات الديناميكية بعدها (Dynamic Routes)
    // ═══════════════════════════════════════════════════════════════
    Route::get('/', [ReturnController::class, 'index'])->name('index');
    Route::get('/reports', [ReturnController::class, 'reports'])->name('reports');
    
    // 💡 أضفنا whereNumber لمنع أي تعارض مستقبلي مع الكلمات النصية
    Route::get('/{returnRequest}', [ReturnController::class, 'show'])
        ->whereNumber('returnRequest')
        ->name('show');
        
    Route::post('/{returnRequest}/decision', [ReturnController::class, 'decision'])
        ->whereNumber('returnRequest')
        ->name('decision');
        
    Route::post('/{returnRequest}/force-refund', [ReturnController::class, 'forceRefund'])
        ->whereNumber('returnRequest')
        ->name('force-refund');
});
use App\Http\Controllers\Admin\AdminWalletController;

Route::prefix('wallets')->name('wallets.')->group(function () {
    Route::get('/', [AdminWalletController::class, 'index'])->name('index');
    Route::get('/{wallet}', [AdminWalletController::class, 'show'])->name('show');
    Route::post('/{wallet}/credit', [AdminWalletController::class, 'credit'])->name('credit');
    Route::post('/{wallet}/debit', [AdminWalletController::class, 'debit'])->name('debit');
    Route::post('/{wallet}/freeze', [AdminWalletController::class, 'freeze'])->name('freeze');
    Route::post('/{wallet}/unfreeze', [AdminWalletController::class, 'unfreeze'])->name('unfreeze');
});

Route::prefix('withdrawals')->name('withdrawals.')->group(function () {
    Route::get('/', [AdminWalletController::class, 'withdrawals'])->name('index');
    Route::post('/{withdrawal}/review', [AdminWalletController::class, 'reviewWithdrawal'])->name('review');
});

Route::prefix('deposits')->name('deposits.')->group(function () {
    Route::get('/', [AdminWalletController::class, 'deposits'])->name('index');
    Route::post('/{deposit}/review', [AdminWalletController::class, 'reviewDeposit'])->name('review');
});
use App\Http\Controllers\Admin\CommissionStructureController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\CommissionReportController;

// ==================== Commissions ====================

Route::prefix('commissions')->name('commissions.')->group(function () {

    // Commission Structures
    Route::get('/structures', [CommissionStructureController::class, 'index'])
        ->name('structures.index');

    Route::get('/structures/create', [CommissionStructureController::class, 'create'])
        ->name('structures.create');

    Route::post('/structures', [CommissionStructureController::class, 'store'])
        ->name('structures.store');

    Route::get('/structures/{structure}/edit', [CommissionStructureController::class, 'edit'])
        ->name('structures.edit');

    Route::put('/structures/{structure}', [CommissionStructureController::class, 'update'])
        ->name('structures.update');

    Route::delete('/structures/{structure}', [CommissionStructureController::class, 'destroy'])
        ->name('structures.destroy');


    // Commission Reports
    Route::get('/reports', [CommissionReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/export', [CommissionReportController::class, 'export'])
        ->name('reports.export');

});


// ==================== Subscriptions ====================


Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
    Route::get('/plans', [SubscriptionPlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/create', [SubscriptionPlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [SubscriptionPlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [SubscriptionPlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [SubscriptionPlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{plan}', [SubscriptionPlanController::class, 'destroy'])->name('plans.destroy');
});
use App\Http\Controllers\Admin\BranchSubscriptionController;

Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
    // ... مسارات الخطط
    Route::get('/branches', [BranchSubscriptionController::class, 'index'])->name('branches');
    Route::post('/branches/{subscription}/cancel', [BranchSubscriptionController::class, 'cancel'])->name('cancel');
    Route::post('/branches/{subscription}/retry', [BranchSubscriptionController::class, 'retry'])->name('retry');
});
use App\Http\Controllers\Admin\ReportsDashboardController;

Route::get('/reports-dashboard', [ReportsDashboardController::class, 'dashboard'])->name('reports.dashboard');
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\BlogTagController;
use App\Http\Controllers\Admin\FaqSectionController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\SettingController;

/*
|--------------------------------------------------------------------------
| CMS Routes
|--------------------------------------------------------------------------
*/

Route::prefix('cms')->name('cms.')->group(function () {

    // ==================== Pages ====================
    Route::get('/pages', [PageController::class, 'index'])->name('pages.index');
    Route::get('/pages/create', [PageController::class, 'create'])->name('pages.create');
    Route::post('/pages', [PageController::class, 'store'])->name('pages.store');
    Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('/pages/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

    // ==================== Menus ====================
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

    // Menu Items
    Route::post('/menus/{menu}/items', [MenuController::class, 'addItem'])->name('menus.items.store');
    Route::put('/menus/items/{item}', [MenuController::class, 'updateItem'])->name('menus.items.update');
    Route::delete('/menus/items/{item}', [MenuController::class, 'destroyItem'])->name('menus.items.destroy');

    // ==================== Blog Categories ====================
    Route::get('/blog/categories', [BlogCategoryController::class, 'index'])->name('blog.categories.index');
    Route::get('/blog/categories/create', [BlogCategoryController::class, 'create'])->name('blog.categories.create');
    Route::post('/blog/categories', [BlogCategoryController::class, 'store'])->name('blog.categories.store');
    Route::get('/blog/categories/{category}/edit', [BlogCategoryController::class, 'edit'])->name('blog.categories.edit');
    Route::put('/blog/categories/{category}', [BlogCategoryController::class, 'update'])->name('blog.categories.update');
    Route::delete('/blog/categories/{category}', [BlogCategoryController::class, 'destroy'])->name('blog.categories.destroy');

    // ==================== Blog Posts ====================
    Route::get('/blog/posts', [BlogPostController::class, 'index'])->name('blog.posts.index');
    Route::get('/blog/posts/create', [BlogPostController::class, 'create'])->name('blog.posts.create');
    Route::post('/blog/posts', [BlogPostController::class, 'store'])->name('blog.posts.store');
    Route::get('/blog/posts/{post}/edit', [BlogPostController::class, 'edit'])->name('blog.posts.edit');
    Route::put('/blog/posts/{post}', [BlogPostController::class, 'update'])->name('blog.posts.update');
    Route::delete('/blog/posts/{post}', [BlogPostController::class, 'destroy'])->name('blog.posts.destroy');

    // ==================== Blog Tags ====================
    Route::get('/blog/tags', [BlogTagController::class, 'index'])->name('blog.tags.index');
    Route::get('/blog/tags/create', [BlogTagController::class, 'create'])->name('blog.tags.create');
    Route::post('/blog/tags', [BlogTagController::class, 'store'])->name('blog.tags.store');
    Route::get('/blog/tags/{tag}/edit', [BlogTagController::class, 'edit'])->name('blog.tags.edit');
    Route::put('/blog/tags/{tag}', [BlogTagController::class, 'update'])->name('blog.tags.update');
    Route::delete('/blog/tags/{tag}', [BlogTagController::class, 'destroy'])->name('blog.tags.destroy');

    // ==================== FAQ Sections ====================
    Route::get('/faq/sections', [FaqSectionController::class, 'index'])->name('faq.sections.index');
    Route::get('/faq/sections/create', [FaqSectionController::class, 'create'])->name('faq.sections.create');
    Route::post('/faq/sections', [FaqSectionController::class, 'store'])->name('faq.sections.store');
    Route::get('/faq/sections/{section}/edit', [FaqSectionController::class, 'edit'])->name('faq.sections.edit');
    Route::put('/faq/sections/{section}', [FaqSectionController::class, 'update'])->name('faq.sections.update');
    Route::delete('/faq/sections/{section}', [FaqSectionController::class, 'destroy'])->name('faq.sections.destroy');

    // ==================== FAQs ====================
    Route::get('/faq/sections/{section}/faqs', [FaqController::class, 'index'])->name('faq.index');
    Route::get('/faq/sections/{section}/faqs/create', [FaqController::class, 'create'])->name('faq.create');
    Route::post('/faq/sections/{section}/faqs', [FaqController::class, 'store'])->name('faq.store');
    Route::get('/faq/{faq}/edit', [FaqController::class, 'edit'])->name('faq.edit');
    Route::put('/faq/{faq}', [FaqController::class, 'update'])->name('faq.update');
    Route::delete('/faq/{faq}', [FaqController::class, 'destroy'])->name('faq.destroy');

    // ==================== Media ====================
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media/upload', [MediaController::class, 'upload'])->name('media.upload');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    // ==================== Settings ====================
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
use App\Http\Controllers\Admin\SettingsController;

/*
|--------------------------------------------------------------------------
| Settings Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['maintenance.check'])->group(function () {

    
/*
|--------------------------------------------------------------------------
| Settings Routes
|--------------------------------------------------------------------------
*/

Route::prefix('settings')->name('settings.')->group(function () {

    // ═══════════════════════════════════════════════════════════════
    // ✅ مسارات ثابتة — يجب أن تكون قبل {group}
    // ═══════════════════════════════════════════════════════════════

    // سجل التغييرات
    Route::get('/audit-log', [SettingsController::class, 'auditLog'])
        ->name('audit-log');

    // اختبار البريد
    Route::post('/test-email', [SettingsController::class, 'testEmail'])
        ->name('test-email');

    // ═══════════════════════════════════════════════════════════════
    // ✅ مسارات المجموعات الديناميكية — بعد الثابتة
    // ═══════════════════════════════════════════════════════════════

    // عرض مجموعة (general, store, ..., delivery, agent, branch)
    Route::get('/{group?}', [SettingsController::class, 'index'])
        ->where('group', 'general|store|tax|shipping|payment|email|security|delivery|agent|branch')
        ->name('index');

    // تحديث مجموعة
    Route::put('/{group}', [SettingsController::class, 'update'])
        ->where('group', 'general|store|tax|shipping|payment|email|security|delivery|agent|branch')
        ->name('update');
});});
use App\Http\Controllers\Admin\{
    DeliveryAgentController, DeliveryTaskController,
    DeliveryAssignmentController, DeliveryRtoController,
    DeliveryReportsController,
};

Route::prefix('delivery')->name('delivery.')->group(function () {
    // ✅ 1. المسارات الثابتة أولاً (قبل {agent})
    Route::get('agents/ajax/branch-data', [DeliveryAgentController::class, 'getBranchData'])
        ->name('agents.branch-data');

    // ✅ 2. Resource (ينشئ 7 مسارات تلقائياً: index/create/store/show/edit/update/destroy)
    Route::resource('agents', DeliveryAgentController::class);

    // ✅ 3. المسارات الإضافية
    Route::post('agents/{agent}/verify-kyc', [DeliveryAgentController::class, 'verifyKyc'])
        ->name('agents.verify-kyc');
    Route::post('agents/{agent}/suspend', [DeliveryAgentController::class, 'suspend'])
        ->name('agents.suspend');
    Route::post('agents/{agent}/reactivate', [DeliveryAgentController::class, 'reactivate'])
        ->name('agents.reactivate');

    // Tasks
    Route::get('tasks', [DeliveryTaskController::class, 'index'])->name('tasks.index');
    Route::get('tasks/{task}', [DeliveryTaskController::class, 'show'])->name('tasks.show');
    Route::post('tasks/{task}/cancel', [DeliveryTaskController::class, 'cancel'])->name('tasks.cancel');

    // Assignments
    Route::get('assignments', [DeliveryAssignmentController::class, 'index'])->name('assignments.index');
    Route::get('assignments/{task}/suggest', [DeliveryAssignmentController::class, 'suggest'])->name('assignments.suggest');
    Route::post('assignments/{task}/assign', [DeliveryAssignmentController::class, 'assign'])->name('assignments.assign');
    Route::post('assignments/bulk', [DeliveryAssignmentController::class, 'bulkAssign'])->name('assignments.bulk');
    Route::post('assignments/{task}/reassign', [DeliveryAssignmentController::class, 'reassign'])->name('assignments.reassign');

    // RTO
    Route::get('rto', [DeliveryRtoController::class, 'index'])->name('rto.index');
    Route::get('rto/{rto}', [DeliveryRtoController::class, 'show'])->name('rto.show');
    Route::post('rto/{rto}/receive', [DeliveryRtoController::class, 'receive'])->name('rto.receive');
    Route::post('rto/{rto}/review', [DeliveryRtoController::class, 'review'])->name('rto.review');

    // Reports
    Route::get('reports', [DeliveryReportsController::class, 'dashboard'])->name('reports.dashboard');
    Route::get('reports/agents', [DeliveryReportsController::class, 'agents'])->name('reports.agents');
});
use App\Http\Controllers\Admin\UserController;

/*
|--------------------------------------------------------------------------
| User Management
|--------------------------------------------------------------------------
*/

Route::prefix('users')->name('users.')->group(function () {
    // ═══════════════ عرض القائمة + CRUD أساسي ═══════════════
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('/create', [UserController::class, 'create'])->name('create');
    Route::post('/', [UserController::class, 'store'])->name('store');

    // ═══════════════ استرجاع (يجب أن يكون قبل {user}) ═══════════════
    Route::post('/{userId}/restore', [UserController::class, 'restore'])
        ->where('userId', '[0-9]+')
        ->name('restore');

    // ═══════════════ عرض/تعديل/حذف ═══════════════
    Route::get('/{user}', [UserController::class, 'show'])
        ->where('user', '[0-9]+')
        ->name('show');

    Route::get('/{user}/edit', [UserController::class, 'edit'])
        ->where('user', '[0-9]+')
        ->name('edit');

    Route::put('/{user}', [UserController::class, 'update'])
        ->where('user', '[0-9]+')
        ->name('update');

    Route::delete('/{user}', [UserController::class, 'destroy'])
        ->where('user', '[0-9]+')
        ->name('destroy');

    // ═══════════════ إجراءات الحالة ═══════════════
    Route::post('/{user}/activate', [UserController::class, 'activate'])
        ->where('user', '[0-9]+')
        ->name('activate');

    Route::post('/{user}/suspend', [UserController::class, 'suspend'])
        ->where('user', '[0-9]+')
        ->name('suspend');

    // ═══════════════ كلمة المرور ═══════════════
    Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->where('user', '[0-9]+')
        ->name('reset-password');
});
// ==================== Options Library Management (مكتبة الخيارات) ====================
use App\Http\Controllers\Admin\OptionLibraryController;
// ==================== Options Library (مكتبة الخيارات) ====================
Route::prefix('options-library')->name('options.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\OptionLibraryController::class, 'index'])->name('index');
    Route::post('/save', [\App\Http\Controllers\Admin\OptionLibraryController::class, 'save'])->name('save');
    Route::delete('/{id}', [\App\Http\Controllers\Admin\OptionLibraryController::class, 'destroy'])->name('destroy');
    Route::get('/options/{option}', [OptionLibraryController::class, 'show'])->name('show');
});
