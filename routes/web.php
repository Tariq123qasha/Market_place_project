<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BadgeCountController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\DashboardController;
use App\Http\Controllers\Frontend\ProductController as FrontendProductController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Customer\ShipmentController as CustomerShipmentController;
use App\Http\Controllers\BannerTrackingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\Customer\ReturnController as ReturnController; 
use App\Http\Controllers\WalletController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportScheduleController;
use App\Http\Controllers\SavedReportController;
use App\Http\Controllers\Frontend\PageController as FrontendPageController;
use App\Http\Controllers\Frontend\BlogController as FrontendBlogController;
use App\Http\Controllers\Frontend\FaqController as FrontendFaqController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ==================== الصفحة الرئيسية ====================
Route::get('/', [HomeController::class, 'index'])->name('home');

// ==================== صفحات ثابتة ====================
Route::view('/about', 'frontend.pages.about')->name('about');
Route::view('/contact', 'frontend.pages.contact')->name('contact');
Route::view('/privacy', 'frontend.pages.privacy')->name('privacy');
Route::view('/terms', 'frontend.pages.terms')->name('terms');

// ==================== المصادقة ====================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

    Route::get('/login/phone', [AuthController::class, 'showPhoneLoginForm'])->name('login.phone');
    Route::post('/login/phone', [AuthController::class, 'loginWithPhone'])->name('login.phone.submit');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// ==================== التحقق من البريد الإلكتروني ====================
Route::middleware('auth')->group(function () {
    Route::get('/verify-email', [AuthController::class, 'showVerificationNotice'])->name('verification.notice');
    Route::get('/verify-email/{token}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
    Route::post('/verify-email/resend', [AuthController::class, 'resendVerification'])
        ->name('verification.resend')->middleware('throttle:1,1');

    Route::get('/verify-phone', [AuthController::class, 'showPhoneVerification'])->name('verification.phone.notice');
    Route::post('/verify-phone', [AuthController::class, 'verifyPhone'])->name('verification.phone.verify');
    Route::post('/verify-phone/resend', [AuthController::class, 'resendPhoneVerification'])
        ->name('verification.phone.resend')->middleware('throttle:1,1');
});

// ==================== المستخدمين المسجلين ====================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/logout/all', [AuthController::class, 'logoutAllDevices'])->name('logout.all');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // الملف الشخصي
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ═══════════════════════════════════════════════════════════
// ✅ Fallback: GET /logout → redirect (بدون 405)
// ═══════════════════════════════════════════════════════════
Route::get('/logout', function () {
    if (auth()->check()) {
        return redirect()
            ->route('dashboard')
            ->with('info', 'يرجى استخدام زر "تسجيل الخروج" من القائمة');
    }

    return redirect()
        ->route('home')
        ->with('info', 'أنت غير مسجل الدخول');
})->name('logout.fallback');

// ==================== لوحة المشرف ====================
Route::middleware(['auth', 'verified', 'role:super_admin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(base_path('routes/admin.php'));

// ==================== لوحة البائع ====================
Route::middleware(['auth', 'verified', 'role:branch'])
    ->prefix('branch')
    ->name('branch.')
    ->group(base_path('routes/branch.php'));

// ==================== لوحة الدعم الفني ====================
Route::middleware(['auth', 'verified', 'role:support'])
    ->prefix('support')
    ->name('support.')
    ->group(base_path('routes/support.php'));

// ==================== مسارات العميل ====================
Route::middleware(['auth', 'verified'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::resource('addresses', \App\Http\Controllers\Customer\AddressController::class);
        Route::put('addresses/{address}/default', [\App\Http\Controllers\Customer\AddressController::class, 'setDefault'])
            ->name('addresses.default');
    });

// ================================================================
// ✅ مسارات السلة (مُحدَّثة بالكامل - الدفعة 8)
// ================================================================
Route::prefix('cart')->name('cart.')  ->middleware(['cart.access'])->group(function () {

    // ═══════════════════════════════════════════════════════════
    // 1) Routes ثابتة أولاً (Static Routes)
    // ═══════════════════════════════════════════════════════════
    Route::get('/', [CartController::class, 'index'])->name('index');

    Route::post('/clear', [CartController::class, 'clear'])->name('clear');
  Route::post('/update-shipping', [CartController::class, 'updateShipping'])
        ->name('update-shipping');
    // ═══════════════════════════════════════════════════════════
    // 2) Coupons (Static)
    // ═══════════════════════════════════════════════════════════
    Route::post('/coupon', [CartController::class, 'applyCoupon'])
        ->middleware('coupon.throttle')
        ->name('coupon.apply');

    Route::post('/coupon/remove', [CartController::class, 'removeCoupon'])
        ->name('coupon.remove');

    // ═══════════════════════════════════════════════════════════
    // 3) Wallet & Loyalty (Static + Auth)
    // ═══════════════════════════════════════════════════════════
    Route::middleware('auth')->group(function () {
        Route::post('/apply-wallet', [CartController::class, 'applyWallet'])->name('apply-wallet');
        Route::post('/apply-loyalty', [CartController::class, 'applyLoyalty'])->name('apply-loyalty');
    });

    // ═══════════════════════════════════════════════════════════
    // 4) Add to Cart (Static prefix "add")
    // ═══════════════════════════════════════════════════════════
 Route::match(['get', 'post'], '/add/{product}', [CartController::class, 'add'])
    ->middleware('throttle.cart:30')
    ->name('add');

    // ═══════════════════════════════════════════════════════════
    // 5) Branch Operations (prefix "branch")
    // ═══════════════════════════════════════════════════════════
    Route::delete('/branch/{branch}', [CartController::class, 'removeBranch'])
        ->whereNumber('branch')
        ->name('remove-branch');

    // ═══════════════════════════════════════════════════════════
    // 6) Items Operations (prefix "items")
    // ═══════════════════════════════════════════════════════════
    Route::post('/items/{cartItem}/save-for-later', [CartController::class, 'saveForLater'])
        ->whereNumber('cartItem')
        ->name('save-for-later');

    Route::post('/items/{cartItem}/move-to-cart', [CartController::class, 'moveToCart'])
        ->whereNumber('cartItem')
        ->name('move-to-cart');

    // ═══════════════════════════════════════════════════════════
    // 7) Update Quantity + Fallback GET
    // ═══════════════════════════════════════════════════════════
    Route::post('/{cartItem}/update', [CartController::class, 'update'])
        ->whereNumber('cartItem')
        ->name('update');

    // ✅ Fallback: GET → تحويل لصفحة السلة
    Route::get('/{cartItem}/update', function () {
        return redirect()->route('cart.index');
    })->whereNumber('cartItem')->name('update.fallback');

    // ═══════════════════════════════════════════════════════════
    // 8) Remove Item (آخر Route — الأقل أولوية)
    // ═══════════════════════════════════════════════════════════
    Route::delete('/{cartItem}', [CartController::class, 'remove'])
        ->whereNumber('cartItem')
        ->name('remove');
});

// ==================== المنتجات ====================
Route::get('/products', [FrontendProductController::class, 'index'])->name('products.index');
 // ✅ جديد — يستخدم slug
Route::get('/products/{product:slug}', [FrontendProductController::class, 'show'])
    ->name('products.show');

// ==================== المفضلة والمقارنة ====================
Route::middleware(['auth', 'verified'])->group(function () {
    // المفضلة
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/{item}', [WishlistController::class, 'remove'])->name('wishlist.remove');

    // المقارنة
    Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
    Route::post('/compare/toggle/{product}', [CompareController::class, 'toggle'])->name('compare.toggle');
    Route::delete('/compare/{product}', [CompareController::class, 'remove'])->name('compare.remove');
    Route::post('/compare/clear', [CompareController::class, 'clear'])->name('compare.clear');
});

Route::get('/wishlist/create', fn() => redirect()->route('wishlist.index'))->name('wishlist.create');
Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
Route::get('/wishlist/{wishlist}', [WishlistController::class, 'show'])->name('wishlist.show');
Route::put('/wishlist/{wishlist}', [WishlistController::class, 'update'])->name('wishlist.update');
Route::delete('/wishlist/{wishlist}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

// ==================== المحادثات والإشعارات ====================
Route::middleware(['auth', 'verified'])->group(function () {
    // المحادثات
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/send', [ChatController::class, 'sendMessage'])->name('chat.send');
    Route::post('/chat/start/product/{product}', [ChatController::class, 'startFromProduct'])->name('chat.start.product');
    Route::post('/chat/start/store/{branch}', [ChatController::class, 'startFromStore'])->name('chat.start.store');
    Route::post('/chat/{conversation}/block', [ChatController::class, 'block'])->name('chat.block');
    Route::post('/chat/{conversation}/unblock', [ChatController::class, 'unblock'])->name('chat.unblock');

    // الإشعارات
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/notification-settings', [NotificationPreferenceController::class, 'edit'])->name('notifications.settings');
    Route::put('/notification-settings', [NotificationPreferenceController::class, 'update'])->name('notifications.settings.update');
});

// ================================================================
// ✅ الطلبات + الدفع (مع validate.cart على checkout)
// ================================================================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');

    // ✅ checkout مع validate.cart
    Route::get('/checkout', [OrderController::class, 'checkout'])
        ->middleware('validate.cart')
        ->name('orders.checkout');

    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
    Route::get('/orders/{order}/invoice', [OrderController::class, 'downloadInvoice'])
    ->name('orders.invoice');
});

// ==================== الدفع ====================
// ═══════════════════════════════════════════════════════════
// 💳 مسارات الدفع
// ═══════════════════════════════════════════════════════════
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/payment/{order}', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/payment/{order}/process', [PaymentController::class, 'process'])->name('payment.process');
    Route::get('/payment/{order}/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/{order}/failed', [PaymentController::class, 'failed'])->name('payment.failed');
});

// ✅ Callback من Moyasar (بدون auth — يعود العميل من 3DS)
Route::get('/payment/callback/{gateway}', [PaymentController::class, 'callback'])
    ->name('payment.callback');

// ✅ Webhook (بدون auth — server-to-server)
Route::post('/payment/webhook/{gateway}', [PaymentController::class, 'webhook'])
    ->name('payment.webhook');

// ═══════════════════════════════════════════════════════════
// 🧪 3DS وهمي (للتطوير فقط)
// ═══════════════════════════════════════════════════════════
if (app()->environment(['local', 'testing', 'development'])) {
    Route::middleware('auth')->group(function () {
        Route::get('/payment/mock-3ds/{transaction}', [PaymentController::class, 'mock3ds'])
            ->name('payment.mock-3ds');
        Route::post('/payment/mock-3ds/{transaction}/verify', [PaymentController::class, 'mockVerify3ds'])
            ->name('payment.mock-3ds.verify');
    });
}

// Webhook (بدون مصادقة - مع توقيع)
Route::post('/payment/webhook/{gateway}', [PaymentController::class, 'webhook'])->name('payment.webhook');

// ==================== تتبع الشحنات ====================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/shipment/track/{shipment}', [CustomerShipmentController::class, 'track'])->name('shipment.track');
});

// ==================== Banners ====================
Route::post('/banners/{banner}/track-click', [BannerTrackingController::class, 'trackClick'])->name('banners.track-click');

// ==================== المراجعات ====================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::post('/reviews/{review}/vote', [ReviewController::class, 'vote'])->name('reviews.vote');
    Route::post('/reviews/{review}/report', [ReviewController::class, 'report'])->name('reviews.report');
});

// ==================== التذاكر ====================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    Route::post('/tickets/{ticket}/reopen', [TicketController::class, 'reopen'])->name('tickets.reopen');
    Route::post('/tickets/{ticket}/rate', [TicketController::class, 'rate'])->name('tickets.rate');
});
// ==================== المرتجعات ====================
Route::middleware(['auth', 'verified'])->group(function () {
    // تم تغيير البادئة هنا من returns إلى my-returns
    Route::prefix('my-returns')->name('customer.returns.')->group(function () {
        // القائمة
        Route::get('/', [ReturnController::class, 'index'])->name('index');

        // إنشاء
        Route::get('/orders/{order}/items/{orderItem}/create',
            [ReturnController::class, 'create'])->name('create');

        Route::post('/orders/{order}/items/{orderItem}',
            [ReturnController::class, 'store'])->name('store');

        // عرض/إجراءات
        Route::get('/{returnRequest}', [ReturnController::class, 'show'])->name('show');

        Route::post('/{returnRequest}/cancel',
            [ReturnController::class, 'cancel'])->name('cancel');

        // تسجيل شحن الإرجاع
        Route::post('/{returnRequest}/ship',
            [ReturnController::class, 'ship'])->name('ship');

        // اختيار منتج بديل
        Route::post('/{returnRequest}/select-replacement',
            [ReturnController::class, 'selectReplacement'])->name('select-replacement');

        // تصعيد
        Route::post('/{returnRequest}/escalate',
            [ReturnController::class, 'escalate'])->name('escalate');
    });
});

// ==================== المحفظة ====================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::get('/wallet/deposit', [WalletController::class, 'showDepositForm'])->name('wallet.deposit');
    Route::post('/wallet/deposit', [WalletController::class, 'deposit'])->name('wallet.deposit.submit');
    Route::get('/wallet/withdraw', [WalletController::class, 'showWithdrawForm'])->name('wallet.withdraw');
    Route::post('/wallet/withdraw', [WalletController::class, 'withdraw'])->name('wallet.withdraw.submit');
});

// ==================== التقارير ====================
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');

    Route::get('/reports/schedules', [ReportScheduleController::class, 'index'])->name('reports.schedules.index');
    Route::get('/reports/schedules/create', [ReportScheduleController::class, 'create'])->name('reports.schedules.create');
    Route::post('/reports/schedules', [ReportScheduleController::class, 'store'])->name('reports.schedules.store');
    Route::delete('/reports/schedules/{schedule}', [ReportScheduleController::class, 'destroy'])->name('reports.schedules.destroy');

    Route::get('/reports/saved', [SavedReportController::class, 'index'])->name('reports.saved.index');
    Route::get('/reports/saved/{savedReport}/download', [SavedReportController::class, 'download'])->name('reports.saved.download');
});

// ==================== CMS Public Routes ====================
Route::get('/pages/{slug}', [FrontendPageController::class, 'show'])->name('page.show');
Route::get('/blog', [FrontendBlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [FrontendBlogController::class, 'show'])->name('blog.show');
Route::get('/faq', [FrontendFaqController::class, 'index'])->name('faq.index');

// ==================== 🔐 License Routes ====================
Route::prefix('license')->name('license.')->group(function () {
    Route::get('/', function () {
        $info = app(\App\Services\License\LicenseService::class)->getInfo();
        return view('license.show', compact('info'));
    })->name('show');

    Route::get('/setup', [\App\Http\Controllers\LicenseSetupController::class, 'show'])->name('setup.show');
    Route::post('/setup/authenticate', [\App\Http\Controllers\LicenseSetupController::class, 'authenticate'])->name('setup.authenticate');
    Route::post('/setup/update', [\App\Http\Controllers\LicenseSetupController::class, 'updateKey'])->name('setup.update');
    Route::delete('/setup/clear', [\App\Http\Controllers\LicenseSetupController::class, 'clearKey'])->name('setup.clear');
    Route::post('/setup/logout', [\App\Http\Controllers\LicenseSetupController::class, 'logout'])->name('setup.logout');

    Route::get('/expired', fn() => view('license.expired', [
        'type' => 'expired',
        'message' => 'انتهت صلاحية الترخيص.',
        'context' => [],
    ]))->name('expired');

    Route::get('/missing', fn() => view('license.missing', [
        'type' => 'missing_key',
        'message' => 'مفتاح الترخيص غير موجود.',
    ]))->name('missing');

    Route::get('/invalid', fn() => view('license.invalid', [
        'type' => 'invalid',
        'message' => 'الترخيص غير صالح.',
    ]))->name('invalid');

    Route::get('/domain-mismatch', fn() => view('license.domain-mismatch', [
        'type' => 'domain_mismatch',
        'message' => 'النطاق غير مطابق.',
        'context' => [],
    ]))->name('domain-mismatch');
});
// ═══════════════════════════════════════════════════════════════
// Delivery Tracking (Public — بدون auth)
// ═══════════════════════════════════════════════════════════════
Route::prefix('track/delivery')->name('delivery.track.')->group(function () {
    Route::get('/{token}', [\App\Http\Controllers\Public\DeliveryTrackingController::class, 'show'])
        ->name('public');
    Route::get('/{token}/live', [\App\Http\Controllers\Public\DeliveryTrackingController::class, 'live'])
        ->name('live');
});
/*
|--------------------------------------------------------------------------
| Geocoding API (Internal)
|--------------------------------------------------------------------------
| نستخدم throttle لمنع تجاوز حد Nominatim (1 req/sec)
| 20 طلب في الدقيقة كافٍ للتجربة العادية
*/
Route::middleware(['auth', 'throttle:20,1'])
    ->prefix('api/geo')
    ->name('api.geo.')
    ->group(function () {
        Route::get('/geocode', [\App\Http\Controllers\Api\GeocodingController::class, 'geocode'])
            ->name('geocode');

        Route::get('/reverse', [\App\Http\Controllers\Api\GeocodingController::class, 'reverse'])
            ->name('reverse');
    });
use App\Http\Controllers\Frontend\PromotionController;

// مسار صفحة الكوبونات
Route::get('/coupons', [PromotionController::class, 'index'])->name('coupons.index');
use App\Http\Controllers\Api\SearchController;

// 🔍 Search Routes (عبر الـ Web لدعم الجلسات والـ CSRF)
Route::prefix('api/search')->name('api.search.')->group(function () {
    Route::get('/suggest',  [SearchController::class, 'suggest'])->name('suggest');
    Route::get('/',         [SearchController::class, 'search'])->name('full');
    Route::post('/record',  [SearchController::class, 'record'])->name('record');
    Route::get('/history',  [SearchController::class, 'history'])->name('history');
    Route::delete('/history', [SearchController::class, 'clearHistory'])->name('history.clear');
    Route::get('/popular',  [SearchController::class, 'popular'])->name('popular');
});
Route::get('/admin/users/list-ajax', [App\Http\Controllers\Admin\UserController::class, 'getUsersListAjax'])->name('admin.users.list-ajax');
// ═══════════════════════════════════════════════════════════════
// 🔔 Badge Counts API — تحديث العدادات بدون reload
// ═══════════════════════════════════════════════════════════════
Route::get('/api/badge-counts', [BadgeCountController::class, 'index'])
    ->name('api.badge-counts');
