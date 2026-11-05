<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\NotificationPreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class NotificationPreferenceController extends Controller
{
    public function __construct(
        protected NotificationPreferenceService $preferenceService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // أنواع الإشعارات المتاحة (Grouped)
    // ═══════════════════════════════════════════════════════════════

    /**
     * قائمة أنواع الإشعارات مع الوصف والافتراضية
     */
    protected const NOTIFICATION_TYPES = [
    'new_message' => [
        'label'    => 'الرسائل الجديدة',
        'desc'     => 'عند استلام رسالة جديدة من مستخدم آخر',
        'icon'     => 'fa-envelope',
        'group'    => 'الرسائل',
        'important' => false,
    ],
    'new_review' => [
        'label'    => 'المراجعات الجديدة',
        'desc'     => 'عند إضافة مراجعة على منتجاتك',
        'icon'     => 'fa-star',
        'group'    => 'المراجعات',
        'important' => false,
    ],
    'payment_success' => [
        'label'    => 'الدفع الناجح',
        'desc'     => 'عند إتمام عملية دفع بنجاح',
        'icon'     => 'fa-check-circle',
        'group'    => 'المالية',
        'important' => true,
    ],
    'payment_failed' => [
        'label'    => 'فشل الدفع',
        'desc'     => 'عند فشل عملية دفع',
        'icon'     => 'fa-times-circle',
        'group'    => 'المالية',
        'important' => true,
    ],

        'order_updates' => [
            'label'    => 'تحديثات الطلبات',
            'desc'     => 'عند تغيير حالة طلبك',
            'icon'     => 'fa-shopping-bag',
            'group'    => 'الطلبات',
            'important' => true,
        ],
        'delivery_status' => [
            'label'    => 'حالة التوصيل',
            'desc'     => 'تحديثات رحلة المندوب',
            'icon'     => 'fa-motorcycle',
            'group'    => 'الطلبات',
            'important' => false,
        ],
        'delivery_agent_approaching' => [
            'label'    => 'المندوب قادم',
            'desc'     => 'عند اقتراب المندوب (1 كم)',
            'icon'     => 'fa-bell',
            'group'    => 'الطلبات',
            'important' => true,
        ],
        'agent_arrived' => [
            'label'    => 'المندوب وصل',
            'desc'     => 'عند وصول المندوب إليك',
            'icon'     => 'fa-map-marker-alt',
            'group'    => 'الطلبات',
            'important' => true,
        ],
        'order_delivered' => [
            'label'    => 'تم التسليم',
            'desc'     => 'عند تسليم طلبك بنجاح',
            'icon'     => 'fa-check-double',
            'group'    => 'الطلبات',
            'important' => false,
        ],

        // ═══ العروض والتسويق ═══
        'promotions' => [
            'label'    => 'العروض والخصومات',
            'desc'     => 'عروض خاصة وتخفيضات',
            'icon'     => 'fa-percent',
            'group'    => 'التسويق',
            'important' => false,
        ],
        'price_drops' => [
            'label'    => 'انخفاض الأسعار',
            'desc'     => 'عند انخفاض سعر منتج في مفضلتك',
            'icon'     => 'fa-arrow-down',
            'group'    => 'التسويق',
            'important' => false,
        ],
        'back_in_stock' => [
            'label'    => 'عودة التوفر',
            'desc'     => 'عند توفر منتج نفد',
            'icon'     => 'fa-boxes',
            'group'    => 'التسويق',
            'important' => false,
        ],

        // ═══ الحساب والأمان ═══
        'security_alerts' => [
            'label'    => 'تنبيهات الأمان',
            'desc'     => 'تنبيهات الأمان وتسجيل الدخول',
            'icon'     => 'fa-shield-alt',
            'group'    => 'الحساب',
            'important' => true,
        ],
        'account_updates' => [
            'label'    => 'تحديثات الحساب',
            'desc'     => 'تغييرات البيانات والكلمة',
            'icon'     => 'fa-user-cog',
            'group'    => 'الحساب',
            'important' => true,
        ],
        'wishlist_activity' => [
            'label'    => 'نشاط المفضلة',
            'desc'     => 'تحديثات قوائم المفضلة',
            'icon'     => 'fa-heart',
            'group'    => 'الحساب',
            'important' => false,
        ],

        // ═══ المرتجعات والتقييمات ═══
        'returns' => [
            'label'    => 'المرتجعات',
            'desc'     => 'تحديثات طلبات الإرجاع',
            'icon'     => 'fa-undo',
            'group'    => 'الطلبات',
            'important' => false,
        ],
        'review_reminders' => [
            'label'    => 'تذكير بالتقييم',
            'desc'     => 'تذكير بتقييم المنتجات',
            'icon'     => 'fa-star',
            'group'    => 'التسويق',
            'important' => false,
        ],

        // ═══ الإشعارات الجماعية ═══
        'bulk_notification' => [
            'label'    => 'إشعارات المنصة',
            'desc'     => 'إعلانات مهمة من الإدارة',
            'icon'     => 'fa-bullhorn',
            'group'    => 'عام',
            'important' => false,
        ],
        'newsletter' => [
            'label'    => 'النشرة البريدية',
            'desc'     => 'أخبار وتحديثات المنصة',
            'icon'     => 'fa-newspaper',
            'group'    => 'عام',
            'important' => false,
        ],
    ];

    // ═══════════════════════════════════════════════════════════════
    // EDIT — عرض إعدادات الإشعارات
    // ═══════════════════════════════════════════════════════════════

    /**
     * عرض إعدادات الإشعارات
     *
     * GET /notification-settings
     */
    public function edit(): View
    {
        $user = auth()->user();

        // ═══ جلب إعدادات المستخدم ═══
        $userSettings = $this->preferenceService->getUserSettings($user)
            ->keyBy('notification_type');

        // ═══ دمج مع الإعدادات الافتراضية ═══
        $settings = collect();
        foreach (self::NOTIFICATION_TYPES as $type => $config) {
            $existing = $userSettings->get($type);

            $settings->put($type, (object) [
                'notification_type' => $type,
                'label'             => $config['label'],
                'desc'              => $config['desc'],
                'icon'              => $config['icon'],
                'group'             => $config['group'],
                'important'         => $config['important'],

                'in_app_enabled'    => $existing?->in_app_enabled ?? true,
                'email_enabled'     => $existing?->email_enabled  ?? true,
                'sms_enabled'       => $existing?->sms_enabled    ?? false,
                'push_enabled'      => $existing?->push_enabled   ?? true,
            ]);
        }

        // ═══ تجميع حسب group ═══
        $groupedSettings = $settings->groupBy('group');

        // ═══ ملخّص عام ═══
        $summary = $this->preferenceService->getSummary($user);

        return view('notifications.settings', compact(
            'settings',
            'groupedSettings',
            'summary'
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    // UPDATE — تحديث الإعدادات
    // ═══════════════════════════════════════════════════════════════

    /**
     * تحديث إعدادات الإشعارات
     *
     * PUT /notification-settings
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        // ═══ التحقق من صحة المدخلات ═══
        $validated = $request->validate([
            'settings'                    => ['required', 'array'],
            'settings.*'                  => ['array'],
            'settings.*.in_app'           => ['nullable', 'boolean'],
            'settings.*.email'            => ['nullable', 'boolean'],
            'settings.*.sms'              => ['nullable', 'boolean'],
            'settings.*.push'             => ['nullable', 'boolean'],
        ]);

        try {
            // ═══ تحويل القيم إلى bool صريح ═══
            $normalized = [];
            foreach ($validated['settings'] as $type => $channels) {
                // تحقق أن النوع معروف
                if (!array_key_exists($type, self::NOTIFICATION_TYPES)) {
                    continue;
                }

                $normalized[$type] = [
                    'in_app' => (bool) ($channels['in_app'] ?? false),
                    'email'  => (bool) ($channels['email']  ?? false),
                    'sms'    => (bool) ($channels['sms']    ?? false),
                    'push'   => (bool) ($channels['push']   ?? false),
                ];
            }

            // ═══ Batch Update ═══
            $updatedCount = $this->preferenceService->updateMany($user, $normalized);

            Log::info('User notification preferences updated', [
                'user_id' => $user->id,
                'types'   => array_keys($normalized),
                'count'   => $updatedCount,
            ]);

            // ═══ استجابة AJAX ═══
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "✅ تم حفظ إعدادات {$updatedCount} نوع إشعار",
                    'count'   => $updatedCount,
                ]);
            }

            return back()->with('success', "✅ تم حفظ إعدادات {$updatedCount} نوع إشعار");

        } catch (\Throwable $e) {
            Log::error('Failed to update notification preferences', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل الحفظ: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'فشل الحفظ: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // BULK ACTIONS
    // ═══════════════════════════════════════════════════════════════

    /**
     * تعطيل كل الإشعارات (عدا الإلزامية)
     *
     * POST /notification-settings/disable-all
     */
    public function disableAll(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $count = $this->preferenceService->disableAll($user);

            Log::info('User disabled all optional notifications', [
                'user_id' => $user->id,
                'count'   => $count,
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'count' => $count]);
            }

            return back()->with('success', "✅ تم تعطيل {$count} إشعار (احتفظنا بالإشعارات المهمة)");

        } catch (\Throwable $e) {
            Log::error('Failed to disable all notifications', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'فشل التعطيل'], 500);
            }

            return back()->with('error', 'فشل التعطيل');
        }
    }

    /**
     * تفعيل كل الإشعارات
     *
     * POST /notification-settings/enable-all
     */
    public function enableAll(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $count = $this->preferenceService->enableAll($user);

            Log::info('User enabled all notifications', [
                'user_id' => $user->id,
                'count'   => $count,
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'count' => $count]);
            }

            return back()->with('success', "✅ تم تفعيل الإشعارات");

        } catch (\Throwable $e) {
            Log::error('Failed to enable all notifications', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'فشل التفعيل'], 500);
            }

            return back()->with('error', 'فشل التفعيل');
        }
    }

    /**
     * استعادة الإعدادات الافتراضية
     *
     * POST /notification-settings/reset
     */
    public function reset(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $count = $this->preferenceService->resetToDefaults($user);

            // ✅ إعادة تهيئة الافتراضية
            $this->preferenceService->initializeDefaults(
                $user,
                array_keys(self::NOTIFICATION_TYPES)
            );

            Log::info('User reset notification preferences', [
                'user_id' => $user->id,
                'count'   => $count,
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'count' => $count]);
            }

            return back()->with('success', '✅ تم استعادة الإعدادات الافتراضية');

        } catch (\Throwable $e) {
            Log::error('Failed to reset notification preferences', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'فشل الاستعادة'], 500);
            }

            return back()->with('error', 'فشل الاستعادة');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // API — Get/Set JSON
    // ═══════════════════════════════════════════════════════════════

    /**
     * الحصول على الإعدادات كـ JSON (للـ API)
     */
    public function show(): JsonResponse
    {
        $user = auth()->user();
        $settings = $this->preferenceService->getUserSettings($user);

        return response()->json([
            'success'  => true,
            'settings' => $settings,
            'summary'  => $this->preferenceService->getSummary($user),
        ]);
    }
}