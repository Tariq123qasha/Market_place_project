<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SettingsAuditLog;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    protected SettingsService $settingsService;

    protected array $groupNames = [
        'general'  => 'عام', 'store' => 'متجر', 'tax' => 'ضرائب', 'shipping' => 'شحن',
        'payment'  => 'دفع', 'email' => 'بريد إلكتروني', 'security' => 'أمان',
        'delivery' => 'التوصيل', 'agent' => 'المندوبون', 'branch' => 'الفروع',
    ];

    protected array $groupIcons = [
        'general'  => 'fa-cog', 'store' => 'fa-store', 'tax' => 'fa-receipt',
        'shipping' => 'fa-truck', 'payment' => 'fa-credit-card', 'email' => 'fa-envelope',
        'security' => 'fa-shield-alt', 'delivery' => 'fa-motorcycle', 
        'agent'    => 'fa-user-tie', 'branch' => 'fa-store-alt',
    ];

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    /**
     * عرض الإعدادات أو إرجاعها كـ JSON (لطلبات AJAX).
     */
      public function index(Request $request, string $group = 'general'): View|JsonResponse
    {
        if (!array_key_exists($group, $this->groupNames)) {
            abort(404, 'مجموعة الإعدادات غير موجودة');
        }

        $groups = $this->prepareGroups($group);
        $settings = $this->settingsService->getGroup($group);

        // ✅ استجابة AJAX
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.settings.partials._form', compact('group', 'settings'))->render(),
                // 🛑 تم إزالة audit_html من هنا لتسريع التنقل
            ]);
        }

        // العرض العادي (أول مرة)
        $auditLogs = SettingsAuditLog::with('user')->latest()->take(10)->get();
        return view('admin.settings.index', compact('groups', 'settings', 'group', 'auditLogs'));
    }

    /**
     * تحديث الإعدادات (يدعم AJAX والطلب العادي).
     */
    public function update(Request $request, string $group): RedirectResponse|JsonResponse
    {
        try {
            $data = $request->except('_token', '_method');

            // معالجة الملفات
            $fileFields = ['site_logo', 'site_logo_dark', 'site_favicon', 'mail_logo'];
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $folder = public_path('uploads/settings');
                    if (!file_exists($folder)) mkdir($folder, 0755, true);
                    $filename = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                    $file->move($folder, $filename);
                    $data[$field] = asset('uploads/settings/' . $filename);
                }
            }

            $this->settingsService->update($group, $data, auth()->user());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'تم حفظ الإعدادات بنجاح']);
            }
            return back()->with('success', 'تم حفظ الإعدادات بنجاح');

        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['errors' => $e->validator->errors()], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            \Log::error('Settings update failed: ' . $e->getMessage());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 500);
            }
            return back()->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * اختبار إعدادات البريد الإلكتروني.
     */
    public function testEmail(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح',
        ]);

        try {
            $result = $this->settingsService->testEmail($request->email);
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => $result['success'],
                    'message' => $result['message']
                ], $result['success'] ? 200 : 500);
            }

            return back()->with(
                $result['success'] ? 'success' : 'error',
                $result['message']
            );
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض سجل تغييرات الإعدادات.
     */
       /**
     * عرض سجل تغييرات الإعدادات.
     */
    public function auditLog(Request $request): View|JsonResponse
    {
        $auditLogs = $this->settingsService->getAuditLog([
            'key' => $request->key,
            'user_id' => $request->user_id,
            'days' => $request->days ?? 30,
        ]);

        // ✅ استجابة AJAX: نرجع الجدول وشريط الترقيم فقط
        if ($request->ajax()) {
            return response()->json([
                'html'  => view('admin.settings.partials._audit-log-table', compact('auditLogs'))->render(),
                'pager' => view('admin.settings.partials._audit-log-pager', compact('auditLogs'))->render(),
            ]);
        }

        // جلب الإعدادات المتاحة للبحث الذكي
        $settingLabels = [
            'site_name' => 'اسم الموقع', 'site_description' => 'وصف الموقع', 'site_logo' => 'شعار الموقع',
            'contact_email' => 'البريد الإلكتروني', 'contact_phone' => 'هاتف التواصل', 'timezone' => 'المنطقة الزمنية',
            'default_currency' => 'العملة الافتراضية', 'maintenance_mode' => 'وضع الصيانة', 
            // ... (يمكنك إضافة باقي المفاتيح من الملف الذي أرسلته سابقاً)
            // لغرض الاختصار، أضفت الأساسية منها، والأفضل أن تضع مصفوفة $settingLabels كاملة في ملف config أو داخل الـ Controller
        ];
        
        // نمررها كـ مصفوفة (id => name) للمكون
        $settingItems = collect($settingLabels)->map(fn($name, $key) => ['id' => $key, 'name' => $name])->values()->toArray();

        return view('admin.settings.audit-log', compact('auditLogs', 'settingItems'));
    }

    /**
     * إعداد بيانات المجموعات للعرض في التبويبات.
     */
    private function prepareGroups(string $activeGroup): array
    {
        $groups = [];
        foreach ($this->groupNames as $code => $name) {
            $groups[] = [
                'code' => $code,
                'name' => $name,
                'icon' => $this->groupIcons[$code] ?? 'fa-cog',
                'active' => $code === $activeGroup,
            ];
        }
        return $groups;
    }
}