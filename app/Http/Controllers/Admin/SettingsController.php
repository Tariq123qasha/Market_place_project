<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SettingGroup;
use App\Models\SettingsAuditLog;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * خدمة الإعدادات.
     */
    protected SettingsService $settingsService;

  protected array $groupNames = [
    'general'  => 'عام',
    'store'    => 'متجر',
    'tax'      => 'ضرائب',
    'shipping' => 'شحن',
    'payment'  => 'دفع',
    'email'    => 'بريد إلكتروني',
    'security' => 'أمان',
    // ═══ جديد ═══
    'delivery' => 'التوصيل',
    'agent'    => 'المندوبون',
    'branch'   => 'الفروع',
];

protected array $groupIcons = [
    'general'  => 'fa-cog',
    'store'    => 'fa-store',
    'tax'      => 'fa-receipt',
    'shipping' => 'fa-truck',
    'payment'  => 'fa-credit-card',
    'email'    => 'fa-envelope',
    'security' => 'fa-shield-alt',
    // ═══ جديد ═══
    'delivery' => 'fa-motorcycle',
    'agent'    => 'fa-user-tie',
    'branch'   => 'fa-store-alt',
];

    /**
     * إنشاء وحدة التحكم مع حقن الخدمة.
     */
    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    /**
     * عرض صفحة الإعدادات مع التبويبات.
     */
    public function index(string $group = 'general'): View
    {
        // التحقق من وجود المجموعة
        if (!array_key_exists($group, $this->groupNames)) {
            abort(404, 'مجموعة الإعدادات غير موجودة');
        }

        $groups = $this->prepareGroups($group);
        $settings = $this->settingsService->getGroup($group);
        $auditLogs = SettingsAuditLog::with('user')->latest()->take(10)->get();

        return view('admin.settings.index', compact(
            'groups',
            'settings',
            'group',
            'auditLogs'
        ));
    }

    /**
     * تحديث إعدادات مجموعة.
     */
public function update(Request $request, string $group): RedirectResponse
{
    try {
        $data = $request->except('_token', '_method');

        // معالجة الملفات المرفوعة (logo, favicon, ...)
        $fileFields = ['site_logo', 'site_logo_dark', 'site_favicon', 'mail_logo'];
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                
                // إنشاء المجلد إن لم يكن موجودًا
                $folder = public_path('uploads/settings');
                if (!file_exists($folder)) {
                    mkdir($folder, 0755, true);
                }

                // توليد اسم فريد
                $filename = time() . '_' . $field . '.' . $file->getClientOriginalExtension();
                
                // نقل الملف إلى public/uploads/settings
                $file->move($folder, $filename);

                // حفظ الرابط الكامل
                $data[$field] = asset('uploads/settings/' . $filename);
            }
        }

        $this->settingsService->update($group, $data, auth()->user());

        return back()->with('success', 'تم حفظ الإعدادات بنجاح');
    } catch (\InvalidArgumentException $e) {
        return back()->with('error', $e->getMessage());
    } catch (\Exception $e) {
        \Log::error('Settings update failed: ' . $e->getMessage());
        return back()->with('error', 'حدث خطأ: ' . $e->getMessage());
    }
}

    /**
     * اختبار إعدادات البريد الإلكتروني.
     */
    public function testEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح',
        ]);

        $result = $this->settingsService->testEmail($request->email);

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }

    /**
     * عرض سجل تغييرات الإعدادات.
     */
    public function auditLog(Request $request): View
    {
        $auditLogs = $this->settingsService->getAuditLog([
            'key' => $request->key,
            'user_id' => $request->user_id,
            'days' => $request->days ?? 30,
        ]);

        return view('admin.settings.audit-log', compact('auditLogs'));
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