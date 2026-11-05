<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Observers\CartItemObserver;
use App\Observers\UserObserver;
use App\Observers\WarehouseObserver;
use App\Policies\UserPolicy;
use App\Services\License\LicenseService;
use App\Services\License\LicenseSigner;
use App\Services\License\LicenseValidator;
use App\Models\Category;
use App\Models\Brand;
use App\Services\Maps\MapsManager;
use App\Services\SettingsService;
use App\Services\Sms\SmsService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    protected bool $dynamicSettingsApplied = false;

    protected array $settingGroups = [
        'general', 'store', 'tax', 'shipping', 'payment',
        'email', 'security', 'delivery', 'agent', 'branch',
    ];

    public function register(): void
    {
        // ✅ نقلناها هنا (أفضل من boot)
        Schema::defaultStringLength(191);
$this->app->singleton(\App\Services\Navigation\MenuBuilder::class);
        // ═══ Core Services ═══
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(LicenseSigner::class);
        $this->app->singleton(LicenseValidator::class);
        $this->app->singleton(LicenseService::class);
        $this->app->singleton(SmsService::class);

        // ═══ Maps Manager ═══
        $this->app->singleton(MapsManager::class, function ($app) {
            return new MapsManager(
                config: $app['config']->get('maps', []),
            );
        });

        // ═══ Stage 18 — Delivery Services ═══
        $this->app->singleton(\App\Services\Delivery\AssignmentEngine::class);
        $this->app->singleton(\App\Services\Delivery\DeliveryTaskService::class);
        $this->app->singleton(\App\Services\Navigation\NavigationDataService::class);
        $this->app->singleton(\App\Services\Delivery\PodService::class);
        $this->app->singleton(\App\Services\Delivery\DeliveryCommissionService::class);
        $this->app->singleton(\App\Services\Delivery\DeliveryTrackingService::class);
        $this->app->singleton(\App\Services\Delivery\DeliveryRtoService::class);
        $this->app->singleton(\App\Services\Delivery\DeliveryPerformanceService::class);
    }

    public function boot(): void
    {
        // ═══ HTTPS ═══
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
View::share('appSettings', $this->loadSettings());
        // ═══ Policies ═══
        Gate::policy(User::class, UserPolicy::class);

        // ═══ Observers ═══
        User::observe(UserObserver::class);
        CartItem::observe(CartItemObserver::class);
        Warehouse::observe(WarehouseObserver::class);
Brand::observe(\App\Observers\BrandObserver::class);
        // ═══ Pagination ═══
        Paginator::defaultView('components.ui.pagination');
        Paginator::defaultSimpleView('components.ui.simple-pagination');

        // ═══ Dynamic Settings ═══
        $this->applyDynamicSettings();

        // ═══ Blade Directives ═══
        $this->registerBladeDirectives();
Category::observe(\App\Observers\CategoryObserver::class);
        // ═══ View Composers ═══
        $this->registerViewComposers();
    }

    protected function registerBladeDirectives(): void
    {
        Blade::directive('money', fn ($e) =>
            "<?php echo number_format((float) ($e), 2) . ' ر.س'; ?>"
        );

        Blade::directive('dateArabic', fn ($e) =>
            "<?php echo \Carbon\Carbon::parse($e)->locale('ar')->translatedFormat('d F Y'); ?>"
        );

        Blade::directive('timeAgo', fn ($e) =>
            "<?php echo \Carbon\Carbon::parse($e)->locale('ar')->diffForHumans(); ?>"
        );

        Blade::if('role',       fn ($role)       => auth()->check() && auth()->user()->hasRole($role));
        Blade::if('permission', fn ($permission) => auth()->check() && auth()->user()->can($permission));
        Blade::if('userType',   fn ($type)       => auth()->check() && auth()->user()->user_type === $type);
        Blade::if('admin',      fn ()            => auth()->check() && auth()->user()->isAdmin());
        Blade::if('branch',     fn ()            => auth()->check() && auth()->user()->isBranch());
        Blade::if('customer',   fn ()            => auth()->check() && auth()->user()->isCustomer());
        Blade::if('agent',      fn ()            => auth()->check() && auth()->user()->isDeliveryAgent());
    }
protected function registerViewComposers(): void
{
    // ✅ License — admin.dashboard فقط
    View::composer('admin.dashboard', function ($view) {
        try {
            $view->with('licenseInfo', app(LicenseService::class)->getInfo());
        } catch (\Throwable $e) {
            Log::warning('License info failed', ['error' => $e->getMessage()]);
            $view->with('licenseInfo', [
                'valid'   => false,
                'status'  => 'unknown',
                'message' => 'License check failed',
            ]);
        }
    });

    // ✅ counts مشتركة بين navbar و mobile-nav
    View::composer(['partials.navbar', 'partials.mobile-nav'], function ($view) {
        $view->with('sharedCounts', app(\App\Services\Navigation\NavigationDataService::class)->getCounts());
    });

    // ✅ بيانات Navbar — على layouts.app فقط
    View::composer('layouts.app', function ($view) {
        $navbarData = Cache::remember('navbar_data_v3', 3600, function () {
            $categories = Category::where('is_active', true)
                ->whereNull('parent_id')
                ->with([
                    'children' => function($q) {
                        $q->where('is_active', true)->orderBy('position')->select('id', 'parent_id', 'name', 'slug');
                    },
                    'children.children' => function($q) {
                        $q->where('is_active', true)->orderBy('position')->select('id', 'parent_id', 'name', 'slug');
                    }
                ])
                ->orderBy('position')
                ->take(12)
                ->get(['id', 'name', 'slug', 'image_url']);

            return [
                'navCategories' => $categories->toArray(),
                'navBrands' => Brand::where('is_active', true)
                    ->orderBy('position')
                    ->take(20)
                    ->get(['id', 'name', 'slug', 'logo_url'])
                    ->toArray(),
            ];
        });

        $view->with($navbarData);
    });
}

    protected function loadSettings(): array
    {
        // ✅ فحص الجدول داخل الكاش (يمنع 30 استعلام information_schema في كل صفحة)
        return Cache::remember('app.dynamic_settings.v2', 3600, function () {
            try {
                if (! Schema::hasTable('settings')) {
                    return array_fill_keys($this->settingGroups, []);
                }

                $service = app(SettingsService::class);
                $out = [];

                foreach ($this->settingGroups as $group) {
                    try {
                        $out[$group] = (array) ($service->getGroup($group) ?? []);
                    } catch (\Throwable $e) {
                        Log::warning("Settings group [{$group}] failed", ['error' => $e->getMessage()]);
                        $out[$group] = [];
                    }
                }

                return $out;
            } catch (\Throwable $e) {
                Log::warning('loadSettings failed completely', ['error' => $e->getMessage()]);
                return array_fill_keys($this->settingGroups, []);
            }
        });
    }

    protected function applyDynamicSettings(): void
    {
        if ($this->dynamicSettingsApplied) {
            return;
        }
        $this->dynamicSettingsApplied = true;

        try {
            $settings = $this->loadSettings();

            $g   = $settings['general']  ?? [];
            $st  = $settings['store']    ?? [];
            $t   = $settings['tax']      ?? [];
            $sh  = $settings['shipping'] ?? [];
            $p   = $settings['payment']  ?? [];
            $e   = $settings['email']    ?? [];
            $sec = $settings['security'] ?? [];
            $d   = $settings['delivery'] ?? [];
            $ag  = $settings['agent']    ?? [];
            $br  = $settings['branch']   ?? [];

            // ═══ General ═══
            config([
                'app.name'                    => $g['site_name']               ?? config('app.name'),
                'app.timezone'                => $g['timezone']                ?? config('app.timezone'),
                'app.locale'                  => $g['default_language']        ?? config('app.locale'),
                'app.currency'                => $g['default_currency']        ?? 'SAR',
                'app.date_format'             => $g['date_format']             ?? 'Y-m-d',
                'app.maintenance_mode'        => $g['maintenance_mode']        ?? false,
                'app.maintenance_message'     => $g['maintenance_message']     ?? null,
                'app.maintenance_allowed_ips' => $g['maintenance_allowed_ips'] ?? null,
                'app.site_slogan'             => $g['site_slogan']             ?? null,
                'app.site_description'        => $g['site_description']        ?? null,
            ]);

            // ═══ Store ═══
            config([
                'store.products_per_page'           => $st['products_per_page']           ?? 24,
                'store.price_display'               => $st['price_display']               ?? 'including_tax',
                'store.guest_checkout'              => $st['guest_checkout']              ?? true,
                'store.min_order_amount'            => $st['min_order_amount']            ?? 0,
                'store.max_order_amount'            => $st['max_order_amount']            ?? null,
                'store.payment_timeout_minutes'     => $st['payment_timeout_minutes']     ?? 30,
                'store.cart_expiry_hours'           => $st['cart_expiry_hours']           ?? 24,
                'store.out_of_stock_behavior'       => $st['out_of_stock_behavior']       ?? 'hide',
                'store.enable_compare'              => $st['enable_compare']              ?? true,
                'store.enable_wishlist'             => $st['enable_wishlist']             ?? true,
                'store.return_window_days'          => $st['return_window_days']          ?? 15,
                'store.allow_change_of_mind_return' => $st['allow_change_of_mind_return'] ?? true,
                'store.change_of_mind_fee'          => $st['change_of_mind_fee']          ?? 10.00,
                'store.refund_processing_days'      => $st['refund_processing_days']      ?? 7,
            ]);

            // ═══ Tax ═══
            config([
                'tax.enabled'            => $t['tax_enabled']          ?? true,
                'tax.rate'               => $t['tax_rate']             ?? 15.00,
                'tax.name'               => $t['tax_name']             ?? 'ضريبة القيمة المضافة',
                'tax.number'             => $t['tax_number']           ?? null,
                'tax.prices_include_tax' => $t['prices_include_tax']   ?? true,
                'tax.exempt_charities'   => $t['tax_exempt_charities'] ?? false,
            ]);

            // ═══ Shipping ═══
            config([
                'shipping.platform_country'       => $sh['platform_country']       ?? 'SA',
                'shipping.allowed_countries'      => $sh['allowed_countries']      ?? [],
                'shipping.default_weight_kg'      => $sh['default_weight_kg']      ?? 0.5,
                'shipping.default_box_length_cm'  => $sh['default_box_length_cm']  ?? 30,
                'shipping.default_box_width_cm'   => $sh['default_box_width_cm']   ?? 20,
                'shipping.default_box_height_cm'  => $sh['default_box_height_cm']  ?? 15,
                'shipping.international_shipping' => $sh['international_shipping'] ?? true,
                'shipping.policy_text'            => $sh['shipping_policy_text']   ?? null,
            ]);

            // ═══ Payment ═══
            config([
                'payment.supported_currencies' => $p['supported_currencies'] ?? ['SAR'],
                'payment.cod_enabled'          => $p['cod_enabled']          ?? true,
                'payment.cod_fee'              => $p['cod_fee']              ?? 0,
                'payment.cod_min_amount'       => $p['cod_min_amount']       ?? null,
                'payment.cod_max_amount'       => $p['cod_max_amount']       ?? null,
                'payment.cod_allowed_cities'   => $p['cod_allowed_cities']   ?? [],
            ]);

            // ═══ Email ═══
            config([
                'mail.default'                 => $e['mail_driver']       ?? config('mail.default'),
                'mail.mailers.smtp.host'       => $e['mail_host']         ?? config('mail.mailers.smtp.host'),
                'mail.mailers.smtp.port'       => $e['mail_port']         ?? config('mail.mailers.smtp.port'),
                'mail.mailers.smtp.username'   => $e['mail_username']     ?? config('mail.mailers.smtp.username'),
                'mail.mailers.smtp.password'   => $e['mail_password']     ?? config('mail.mailers.smtp.password'),
                'mail.mailers.smtp.encryption' => $e['mail_encryption']   ?? config('mail.mailers.smtp.encryption'),
                'mail.from.address'            => $e['mail_from_address'] ?? config('mail.from.address'),
                'mail.from.name'               => $e['mail_from_name']    ?? config('mail.from.name'),
                'mail.signature'               => $e['mail_signature']    ?? null,
                'mail.logo'                    => $e['mail_logo']         ?? null,
            ]);

            // ═══ Security ═══
            config([
                'session.lifetime'                   => $sec['session_lifetime_minutes']   ?? config('session.lifetime'),
                'security.max_login_attempts'        => $sec['max_login_attempts']         ?? 5,
                'security.force_2fa_for_branchs'     => $sec['force_2fa_for_branchs']      ?? false,
                'security.allow_branch_registration' => $sec['allow_branch_registration']  ?? true,
                'security.blocked_ips'               => $sec['blocked_ips']                ?? [],
                'security.cors_allowed_origins'      => $sec['cors_allowed_origins']       ?? '*',
                'security.csp_policy'                => $sec['csp_policy']                 ?? null,
            ]);

            // ═══ Stage 18 — Delivery ═══
            config([
                'delivery.offer_timeout_seconds'            => $d['offer_timeout_seconds']            ?? 300,
                'delivery.auto_assign_enabled'              => $d['auto_assign_enabled']              ?? true,
                'delivery.auto_assign_sla_seconds'          => $d['auto_assign_sla_seconds']          ?? 30,
                'delivery.max_attempts'                     => $d['max_attempts']                     ?? 3,
                'delivery.max_daily_tasks'                  => $d['max_daily_tasks']                  ?? 50,
                'delivery.max_self_assign_daily'            => $d['max_self_assign_daily']            ?? 30,
                'delivery.max_concurrent_tasks'             => $d['max_concurrent_tasks']             ?? 5,
                'delivery.max_assignment_radius_km'         => $d['max_assignment_radius_km']         ?? 20,
                'delivery.available_tasks_limit'            => $d['available_tasks_limit']            ?? 50,
                'delivery.recommended_tasks_limit'          => $d['recommended_tasks_limit']          ?? 6,
                'delivery.zone_expand_km_step'              => $d['zone_expand_km_step']              ?? 5,
                'delivery.max_zone_expand_attempts'         => $d['max_zone_expand_attempts']         ?? 3,
                'delivery.max_rejections_before_review'     => $d['max_rejections_before_review']     ?? 3,
                'delivery.max_rejections_before_escalation' => $d['max_rejections_before_escalation'] ?? 5,
                'delivery.pod_otp_threshold'                => $d['pod_otp_threshold']                ?? 1000,
                'delivery.pod_id_verify_threshold'          => $d['pod_id_verify_threshold']          ?? 5000,
                'delivery.pod_otp_ttl_minutes'              => $d['pod_otp_ttl_minutes']              ?? 5,
                'delivery.pod_max_distance_meters'          => $d['pod_max_distance_meters']          ?? 500,
                'delivery.holding_period_days'              => $d['holding_period_days']              ?? 7,
                'delivery.min_withdrawal_amount'            => $d['min_withdrawal_amount']            ?? 100,
                'delivery.self_assign_bonus_per_task'       => $d['self_assign_bonus_per_task']       ?? 5,
                'delivery.rto_compensation'                 => $d['rto_compensation']                 ?? 10,
                'delivery.default_due_hours'                => $d['default_due_hours']                ?? 24,
                'delivery.location_retention_days'          => $d['location_retention_days']          ?? 90,
                'delivery.tracking_link_ttl_days'           => $d['tracking_link_ttl_days']           ?? 7,
            ]);

            // ═══ Stage 18 — Agent ═══
            config([
                'agent.kyc_required'                  => $ag['kyc_required']                  ?? true,
                'agent.two_factor_required'           => $ag['two_factor_required']           ?? false,
                'agent.shift_required'                => $ag['shift_required']                ?? true,
                'agent.gps_required'                  => $ag['gps_required']                  ?? true,
                'agent.default_shift_hours'           => $ag['default_shift_hours']           ?? 8,
                'agent.max_shift_hours'               => $ag['max_shift_hours']               ?? 12,
                'agent.break_minutes_per_shift'       => $ag['break_minutes_per_shift']       ?? 60,
                'agent.weekly_days_off'               => $ag['weekly_days_off']               ?? 1,
                'agent.allow_shift_swap'              => $ag['allow_shift_swap']              ?? true,
                'agent.default_commission_type'       => $ag['default_commission_type']       ?? 'per_task',
                'agent.default_commission_value'      => $ag['default_commission_value']      ?? 15.00,
                'agent.speed_bonus_threshold_minutes' => $ag['speed_bonus_threshold_minutes'] ?? 30,
                'agent.speed_bonus_amount'            => $ag['speed_bonus_amount']            ?? 3.00,
                'agent.attendance_bonus_amount'       => $ag['attendance_bonus_amount']       ?? 100.00,
                'agent.no_complaint_bonus_amount'     => $ag['no_complaint_bonus_amount']     ?? 200.00,
                'agent.milestone_deliveries'          => $ag['milestone_deliveries']          ?? 100,
                'agent.milestone_bonus_amount'        => $ag['milestone_bonus_amount']        ?? 50.00,
                'agent.late_penalty_per_minute'       => $ag['late_penalty_per_minute']       ?? 0.50,
                'agent.failure_penalty'               => $ag['failure_penalty']               ?? 5.00,
                'agent.absence_penalty'               => $ag['absence_penalty']               ?? 50.00,
                'agent.complaint_penalty'             => $ag['complaint_penalty']             ?? 25.00,
                'agent.min_rating_threshold'          => $ag['min_rating_threshold']          ?? 3.5,
                'agent.max_complaints_before_review'  => $ag['max_complaints_before_review']  ?? 3,
                'agent.max_absences_before_suspend'   => $ag['max_absences_before_suspend']   ?? 5,
                'agent.tasks_per_page'                => $ag['tasks_per_page']                ?? 15,
            ]);

            // ═══ Stage 18 — Branch ═══
            config([
                'branch.allow_registration'              => $br['allow_registration']              ?? true,
                'branch.require_admin_approval'          => $br['require_admin_approval']          ?? true,
                'branch.require_documents'               => $br['require_documents']               ?? true,
                'branch.require_tax_number'              => $br['require_tax_number']              ?? false,
                'branch.require_commercial_registration' => $br['require_commercial_registration'] ?? true,
                'branch.auto_approve_products'           => $br['auto_approve_products']           ?? false,
                'branch.require_product_review'          => $br['require_product_review']          ?? true,
                'branch.max_products_per_branch'         => $br['max_products_per_branch']         ?? 500,
                'branch.max_images_per_product'          => $br['max_images_per_product']          ?? 10,
                'branch.max_variants_per_product'        => $br['max_variants_per_product']        ?? 50,
                'branch.default_commission_rate'         => $br['default_commission_rate']         ?? 10.00,
                'branch.default_commission_type'         => $br['default_commission_type']         ?? 'percentage',
                'branch.require_subscription'            => $br['require_subscription']            ?? false,
                'branch.default_plan'                    => $br['default_plan']                    ?? 'basic',
                'branch.trial_days'                      => $br['trial_days']                      ?? 14,
                'branch.allow_vacation_mode'             => $br['allow_vacation_mode']             ?? true,
                'branch.max_vacation_days_per_year'      => $br['max_vacation_days_per_year']      ?? 30,
                'branch.allow_orders_during_vacation'    => $br['allow_orders_during_vacation']    ?? false,
                'branch.max_warehouses_per_branch'       => $br['max_warehouses_per_branch']       ?? 5,
                'branch.max_zones_per_branch'            => $br['max_zones_per_branch']            ?? 10,
                'branch.min_withdrawal_amount'           => $br['min_withdrawal_amount']           ?? 100,
                'branch.holding_period_days'             => $br['holding_period_days']             ?? 7,
                'branch.max_name_changes_per_year'       => $br['max_name_changes_per_year']       ?? 2,
                'branch.name_change_cooldown_days'       => $br['name_change_cooldown_days']       ?? 90,
            ]);

        } catch (\Throwable $e) {
            Log::warning('applyDynamicSettings failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if (app()->environment('local')) {
                throw $e;
            }
        }
    }
}