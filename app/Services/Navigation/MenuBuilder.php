<?php

namespace App\Services\Navigation;

use App\Models\DeliveryTask;
use App\Models\User;
use App\Services\License\LicenseService;
use Illuminate\Support\Facades\Cache;

class MenuBuilder
{
    /* ═══════════════════════════════════════════════════════════════════
       🎯 نقطة الدخول — بناء القائمة في كل طلب (بدون cache للقائمة)
       
       لماذا لا نُخزّن القائمة؟
       - القائمة مجرد array من ~40 عنصر (تكلفة حسابها < 1ms)
       - العدادات يجب أن تكون حيّة دائماً (React-like)
       - عمليات DB المكلفة مخزّنة منفصلة (counts: 5s, license: 6h, tasks: 60s)
       ═══════════════════════════════════════════════════════════════════ */
    public function build(User $user): array
    {
        // 1) بناء البنية الأساسية
        $groups = $this->buildFresh($user);

        // 2) حقن العدادات الحيّة
        return $this->injectLiveCounts($groups, $user);
    }

    /* ═══════════════════════════════════════════════════════════════════
       🏗️ بناء البنية الأساسية (بدون عدادات ديناميكية)
       ═══════════════════════════════════════════════════════════════════ */
    protected function buildFresh(User $user): array
    {
        if ($user->isAdmin()) {
            return $this->buildAdminMenu($user);
        }
        if ($user->isBranch()) {
            return $this->buildBranchMenu($user);
        }
        return $this->buildCustomerMenu($user);
    }

    /* ═══════════════════════════════════════════════════════════════════
       💉 حقن العدادات الحيّة في القائمة
       
       لكل عنصر:
       - badge_key     → يُستبدل بقيمة حيّة من NavigationDataService
       - condition_key → إن كانت قيمته 0، يُخفى العنصر كاملاً
       
       هذا هو "القلب" الذي يجعل القائمة تتحدّث تلقائياً.
       ═══════════════════════════════════════════════════════════════════ */
    protected function injectLiveCounts(array $groups, User $user): array
    {
        $counts = app(NavigationDataService::class)->getCounts($user);

        $result = [];

        foreach ($groups as $group) {
            if (empty($group['items'])) {
                $result[] = $group;
                continue;
            }

            $items = [];

            foreach ($group['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                // ═══ شرط الظهور (condition_key) ═══
                if (!empty($item['condition_key'])) {
                    $condValue = $counts[$item['condition_key']] ?? 0;
                    if ($condValue <= 0) {
                        continue; // ← يُخفى العنصر تماماً
                    }
                }

                // ═══ حقن العداد (badge_key) ═══
                if (!empty($item['badge_key'])) {
                    $badgeValue = $counts[$item['badge_key']] ?? 0;

                    $item['badge'] = $badgeValue > 0
                        ? ($badgeValue > 99 ? '99+' : (string) $badgeValue)
                        : null;
                }

                // حذف المفاتيح المساعدة (لا نحتاجها في الـ View)
                unset($item['badge_key'], $item['condition_key']);

                $items[] = $item;
            }

            if (!empty($items)) {
                $group['items'] = $items;
                $result[]       = $group;
            }
        }

        return $result;
    }

    /* ═══════════════════════════════════════════════════════════════════
       👑 ADMIN MENU
       ═══════════════════════════════════════════════════════════════════ */
    protected function buildAdminMenu(User $user): array
    {
        $groups = [];

        // ═══ الإدارة ═══
        $groups[] = ['label' => 'الإدارة', 'items' => [
            ['route' => 'admin.dashboard',     'icon' => 'fa-tachometer-alt', 'title' => 'لوحة التحكم',      'color' => 'indigo'],
            ['route' => 'notifications.index', 'icon' => 'fa-bell',           'title' => 'الإشعارات',        'color' => 'amber',  'badge_key' => 'unread'],
            ['route' => 'admin.users.index',   'icon' => 'fa-users-cog',      'title' => 'إدارة المستخدمين', 'color' => 'indigo'],
        ]];

        // ═══ التوصيل (للمناديب فقط) ═══
        if ($user->isDeliveryAgent()) {
            $availableTasks = Cache::remember(
                'delivery_tasks.available_count',
                60,
                fn () => (int) DeliveryTask::where('status', 'pending_assignment')
                    ->whereNull('agent_id')
                    ->count()
            );

            $groups[] = ['label' => 'التوصيل', 'items' => [
                ['route' => 'agent.dashboard',       'icon' => 'fa-motorcycle',  'title' => 'لوحة المندوب', 'color' => 'indigo'],
                ['route' => 'agent.tasks.available', 'icon' => 'fa-plus-circle', 'title' => 'مهام متاحة',   'color' => 'emerald',
                 'badge' => $availableTasks > 0 ? (string) $availableTasks : null,
                ],
            ]];
        }

        // ═══ التجارة ═══
        $groups[] = ['label' => 'التجارة', 'items' => [
            ['route' => 'admin.branches.index',  'icon' => 'fa-store',         'title' => 'إدارة البائعين',  'color' => 'blue'],
            ['route' => 'admin.products.index',  'icon' => 'fa-box',           'title' => 'إدارة المنتجات', 'color' => 'emerald'],
            ['route' => 'admin.orders.index',    'icon' => 'fa-shopping-cart', 'title' => 'إدارة الطلبات',   'color' => 'purple'],
            ['route' => 'admin.customers.index', 'icon' => 'fa-users',         'title' => 'إدارة العملاء',  'color' => 'cyan'],
            ['route' => 'admin.returns.index',   'icon' => 'fa-undo-alt',      'title' => 'إدارة المرتجعات','color' => 'orange'],
        ]];

        // ═══ المالية ═══
        $groups[] = ['label' => 'المالية', 'items' => [
            ['route' => 'admin.wallets.index',                'icon' => 'fa-wallet',      'title' => 'إدارة المحافظ',    'color' => 'emerald'],
            ['route' => 'admin.commissions.structures.index', 'icon' => 'fa-percent',     'title' => 'هياكل العمولات',   'color' => 'indigo'],
            ['route' => 'admin.commissions.reports.index',          'icon' => 'fa-chart-bar',   'title' => 'تقرير العمولات',   'color' => 'emerald'],
            ['route' => 'admin.subscriptions.plans.index',    'icon' => 'fa-crown',       'title' => 'خطط الاشتراك',     'color' => 'amber'],
            ['route' => 'admin.subscriptions.branches',       'icon' => 'fa-credit-card', 'title' => 'اشتراكات البائعين', 'color' => 'rose'],
            ['route' => 'admin.payment-gateways.index',       'icon' => 'fa-credit-card', 'title' => 'بوابات الدفع',     'color' => 'orange'],
        ]];

        // ═══ التسويق والمحتوى ═══
        $groups[] = ['label' => 'التسويق والمحتوى', 'items' => [
            ['route' => 'admin.categories.index',           'icon' => 'fa-list',      'title' => 'التصنيفات',        'color' => 'teal'],
            ['route' => 'admin.brands.index',               'icon' => 'fa-tag',       'title' => 'العلامات التجارية','color' => 'amber'],
            ['route' => 'admin.attributes.index',           'icon' => 'fa-cubes',     'title' => 'الخصائص',          'color' => 'rose'],
            ['route' => 'admin.promotions.index',           'icon' => 'fa-ticket-alt','title' => 'العروض والكوبونات','color' => 'pink'],
            ['route' => 'admin.banners.index',              'icon' => 'fa-image',     'title' => 'البنرات',          'color' => 'orange'],
            ['route' => 'admin.featured-products.index',    'icon' => 'fa-star',      'title' => 'المنتجات المميزة', 'color' => 'amber'],
            ['route' => 'admin.featured-stores.index',      'icon' => 'fa-store-alt', 'title' => 'المتاجر المميزة',  'color' => 'pink'],
            ['route' => 'admin.advertising.packages.index', 'icon' => 'fa-ad',        'title' => 'الباقات الإعلانية','color' => 'orange'],
            ['route' => 'admin.reviews.index',              'icon' => 'fa-star',      'title' => 'إدارة المراجعات',  'color' => 'amber'],
        ]];

        // ═══ الشحن ═══
        $groups[] = ['label' => 'الشحن', 'items' => [
            ['route' => 'admin.shipping.carriers.index', 'icon' => 'fa-truck', 'title' => 'شركات الشحن', 'color' => 'cyan'],
        ]];

        // ═══ النظام (الترخيص + الإعدادات) ═══
        $groups[] = ['label' => 'النظام', 'items' => $this->buildLicenseItems()];

        return $groups;
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔐 عناصر الترخيص (كاش منفصل 6 ساعات)
       ═══════════════════════════════════════════════════════════════════ */
    protected function buildLicenseItems(): array
    {
        $info = Cache::remember('license.info.primitives', now()->addHours(6), function () {
            try {
                $raw = app(LicenseService::class)->getInfo();
                return [
                    'valid'             => (bool) ($raw['valid'] ?? $raw->valid ?? false),
                    'days_until_expiry' => (int)  ($raw['days_until_expiry'] ?? $raw->days_until_expiry ?? 0),
                ];
            } catch (\Throwable) {
                return ['valid' => false, 'days_until_expiry' => 0];
            }
        });

        $valid = $info['valid'] ?? false;
        $days  = $info['days_until_expiry'] ?? 0;

        $color = match (true) {
            $valid && $days > 30 => 'green',
            $valid && $days > 7  => 'amber',
            $valid               => 'orange',
            default              => 'red',
        };

        return [
            [
                'route' => 'license.setup.show',
                'icon'  => 'fa-shield-alt',
                'title' => 'إدارة الترخيص',
                'color' => $color,
                'badge' => ($valid && $days > 0) ? $days . ' يوم' : null,
            ],
            ['route' => 'license.show',         'icon' => 'fa-info-circle', 'title' => 'حالة الترخيص',     'color' => 'blue'],
            ['route' => 'admin.settings.index', 'icon' => 'fa-cog',         'title' => 'الإعدادات العامة', 'color' => 'slate'],
        ];
    }

    /* ═══════════════════════════════════════════════════════════════════
       🏪 BRANCH MENU
       ═══════════════════════════════════════════════════════════════════ */
    protected function buildBranchMenu(User $user): array
    {
        return [
            ['label' => 'الرئيسية', 'items' => [
                ['route' => 'branch.dashboard',       'icon' => 'fa-tachometer-alt', 'title' => 'لوحة التحكم', 'color' => 'indigo'],
                ['route' => 'branch.products.index',  'icon' => 'fa-box',            'title' => 'منتجاتي',     'color' => 'emerald'],
                ['route' => 'branch.products.create', 'icon' => 'fa-plus-circle',    'title' => 'إضافة منتج',  'color' => 'blue'],
            ]],
            ['label' => 'المتجر', 'items' => [
                ['route' => 'branch.orders.index',     'icon' => 'fa-clipboard-list', 'title' => 'طلبات المتجر',      'color' => 'purple'],
                ['route' => 'branch.inventory.index',  'icon' => 'fa-boxes',          'title' => 'المخزون',           'color' => 'lime'],
                ['route' => 'branch.pricing.index',    'icon' => 'fa-tags',           'title' => 'إدارة الأسعار',     'color' => 'violet', 'badge_key' => 'missing_cost'], // ✅ جديد
                ['route' => 'branch.warehouses.index', 'icon' => 'fa-warehouse',      'title' => 'المستودعات',        'color' => 'amber'],
                ['route' => 'branch.promotions.index', 'icon' => 'fa-ticket-alt',     'title' => 'العروض والكوبونات', 'color' => 'pink'],
                ['route' => 'branch.reviews.index',    'icon' => 'fa-star',           'title' => 'مراجعات منتجاتي',   'color' => 'amber'],
            ]],
            ['label' => 'الشحن والتوصيل', 'items' => [
                ['route' => 'branch.shipments.index',   'icon' => 'fa-truck',    'title' => 'الشحنات',       'color' => 'amber'],
                ['route' => 'branch.shipping.settings', 'icon' => 'fa-cog',      'title' => 'إعدادات الشحن', 'color' => 'slate'],
                ['route' => 'branch.returns.index',     'icon' => 'fa-undo-alt', 'title' => 'طلبات الإرجاع', 'color' => 'orange'],
            ]],
            ['label' => 'المالية', 'items' => [
                ['route' => 'wallet.index',                'icon' => 'fa-wallet',    'title' => 'محفظتي',            'color' => 'emerald'],
                ['route' => 'branch.commissions.index',    'icon' => 'fa-chart-pie', 'title' => 'الأرباح والعمولات', 'color' => 'emerald'],
                ['route' => 'branch.advertising.packages', 'icon' => 'fa-ad',        'title' => 'الإعلانات والباقات','color' => 'orange'],
            ]],
            ['label' => 'الإعدادات', 'items' => [
                ['route' => 'tickets.index',   'icon' => 'fa-headset',   'title' => 'تذاكر الدعم',    'color' => 'cyan'],
                ['route' => 'branch.settings', 'icon' => 'fa-store-alt', 'title' => 'إعدادات المتجر', 'color' => 'slate'],
            ]],
        ];
    }

    /* ═══════════════════════════════════════════════════════════════════
       👤 CUSTOMER MENU (العدادات الديناميكية)
       ═══════════════════════════════════════════════════════════════════ */
    protected function buildCustomerMenu(User $user): array
    {
        $store = config('store', []);

        return [
            // ═══ الرئيسية ═══
            ['label' => 'الرئيسية', 'items' => array_filter([
                ['route' => 'dashboard',    'icon' => 'fa-th-large',      'title' => 'لوحة التحكم', 'color' => 'indigo'],
                ['route' => 'orders.index', 'icon' => 'fa-shopping-bag',  'title' => 'طلباتي',      'color' => 'blue'],
                ['route' => 'cart.index',   'icon' => 'fa-shopping-cart', 'title' => 'سلة التسوق',  'color' => 'emerald', 'badge_key' => 'cart'],

                // شحناتي — تظهر فقط عند وجود شحنات نشطة (condition_key)
                [
                    'route'         => 'orders.index',
                    'query'         => ['filter' => 'active'],
                    'icon'          => 'fa-motorcycle',
                    'title'         => 'شحناتي النشطة',
                    'color'         => 'indigo',
                    'badge_key'     => 'shipments',
                    'condition_key' => 'shipments',
                ],
            ])],

            // ═══ حسابي ═══
            ['label' => 'حسابي', 'items' => array_filter([
                ['route' => 'customer.addresses.index', 'icon' => 'fa-map-marker-alt', 'title' => 'عناويني', 'color' => 'red'],
                ['route' => 'wallet.index',             'icon' => 'fa-wallet',         'title' => 'محفظتي',  'color' => 'emerald'],

                ($store['enable_wishlist'] ?? true)
                    ? ['route' => 'wishlist.index', 'icon' => 'fa-heart',        'title' => 'المفضلة', 'color' => 'pink',   'badge_key' => 'wishlist']
                    : null,

                ($store['enable_compare'] ?? true)
                    ? ['route' => 'compare.index',  'icon' => 'fa-exchange-alt', 'title' => 'المقارنة', 'color' => 'purple', 'badge_key' => 'compare']
                    : null,
            ])],

            // ═══ التفاعل ═══
            ['label' => 'التفاعل', 'items' => [
                ['route' => 'chat.index',             'icon' => 'fa-comments',  'title' => 'المحادثات',         'color' => 'indigo', 'badge_key' => 'messages'],
                ['route' => 'notifications.index',    'icon' => 'fa-bell',      'title' => 'الإشعارات',         'color' => 'amber',  'badge_key' => 'unread'],
                ['route' => 'notifications.settings', 'icon' => 'fa-sliders-h', 'title' => 'إعدادات الإشعارات', 'color' => 'slate'],
                ['route' => 'customer.returns.index', 'icon' => 'fa-undo-alt',  'title' => 'طلبات الإرجاع',     'color' => 'orange'],
                ['route' => 'tickets.index',          'icon' => 'fa-headset',   'title' => 'تذاكر الدعم',       'color' => 'cyan'],
            ]],
        ];
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔄 إبطال كل الكاشات المتعلقة بالقائمة
       ═══════════════════════════════════════════════════════════════════ */
    public function invalidate(int $userId): void
    {
        NavigationDataService::bustCache($userId);
        Cache::forget('license.info.primitives');
        Cache::forget('delivery_tasks.available_count');
    }
}