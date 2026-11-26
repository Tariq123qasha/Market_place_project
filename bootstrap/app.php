<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // ==================== Admin Routes ====================
            Route::middleware(['web', 'auth', 'verified', 'role:super_admin,admin'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', 'auth', 'verified', 'role:branch'])
                ->prefix('branch')
                ->name('branch.')
                ->group(base_path('routes/branch.php'));

            // ==================== Support Routes ====================
            Route::middleware(['web', 'auth', 'verified', 'role:support'])
                ->prefix('support')
                ->name('support.')
                ->group(base_path('routes/support.php'));

            Route::middleware([
                'web', 'auth', 'verified',
                'role:delivery_agent',
                'agent.active',
            ])
            ->prefix('agent')
            ->name('agent.')
            ->group(base_path('routes/agent.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ==================== Middleware Aliases ====================
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckUserType::class,
            'verified' => \App\Http\Middleware\VerifiedEmail::class,
            'locale' => \App\Http\Middleware\SetLocale::class,
            'payment.webhook' => \App\Http\Middleware\VerifyPaymentWebhook::class,

            // ✅ إعدادات المنصة
            'maintenance.check' => \App\Http\Middleware\CheckMaintenanceMode::class,
            'block.ip' => \App\Http\Middleware\BlockIpAddress::class,
            'dynamic.config' => \App\Http\Middleware\ApplyDynamicConfig::class,

            'coupon.throttle' => \App\Http\Middleware\ValidateCouponMiddleware::class,

            // ✅ جديد: middleware السلة
            'throttle.cart' => \App\Http\Middleware\RateLimitCartOperations::class,
            'validate.cart' => \App\Http\Middleware\ValidateCartBeforeCheckout::class,

            // 🔐 Middleware الترخيص
            'license' => \App\Http\Middleware\VerifyLicense::class,
           
            'cart.access' => \App\Http\Middleware\EnsureCartAccess::class,
            'agent.active' => \App\Http\Middleware\Delivery\EnsureAgentIsActive::class,
            'agent.shift'  => \App\Http\Middleware\Delivery\EnsureAgentHasActiveShift::class,
            'agent.kyc'    => \App\Http\Middleware\Delivery\EnsureAgentKycVerified::class,
        ]);

        // ==================== 🔐 License Middleware (GLOBAL) ====================
        // ⛔ تم تعليق الترخيص مؤقتاً بناءً على طلبك
        // $middleware->prepend(\App\Http\Middleware\VerifyLicense::class);

        // ==================== Settings Middleware (Web Group) ====================
        // ✅ باقي Middleware الإعدادات تعمل بعده
        $middleware->web(append: [
            \App\Http\Middleware\BlockIpAddress::class,
            \App\Http\Middleware\ApplyDynamicConfig::class,
            \App\Http\Middleware\CheckMaintenanceMode::class,
        ]);

        // ==================== Rate Limiting ====================
        $middleware->throttleApi('60,1');

        // ==================== Trust Proxies ====================
        // ✅ تم التعديل إلى '*' ليعمل بشكل صحيح مع Cloudflare Tunnel
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // ==================== Custom Exception Handling ====================

        // 🔐 LicenseException
        $exceptions->render(function (\App\Exceptions\LicenseException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'license_error',
                    'type' => $e->getErrorType(),
                    'message' => $e->getMessage(),
                ], 503);
            }

            return null;
        });

        // PaymentException
        $exceptions->render(function (\App\Exceptions\PaymentException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }

            return back()->with('error', $e->getMessage());
        });

        // ValidationException
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل التحقق من البيانات',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        });

        // ModelNotFoundException
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'المورد غير موجود',
                ], 404);
            }

            abort(404);
        });

        // AuthenticationException
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح. يرجى تسجيل الدخول',
                ], 401);
            }

            return redirect()->route('login');
        });

        // AuthorizationException
        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بهذا الإجراء',
                ], 403);
            }

            abort(403, 'غير مصرح لك بهذا الإجراء');
        });

        // CouponException
        $exceptions->render(function (\App\Exceptions\CouponException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }

            return back()->with('error', $e->getMessage());
        });

        // ✅ CartException (جديد)
        $exceptions->render(function (\App\Exceptions\Cart\CartException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }

            return back()->with('error', $e->getMessage());
        });

        // MaintenanceModeException
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() === 503 && view()->exists('maintenance')) {
                return response()->view('maintenance', [
                    'message' => app(\App\Services\SettingsService::class)
                        ->get('general', 'maintenance_message', 'المنصة قيد الصيانة حالياً'),
                ], 503);
            }
        });
    })->create();