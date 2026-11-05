<?php

namespace App\Http\Controllers;

use App\Exceptions\LicenseException;
use App\Services\License\LicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LicenseSetupController extends Controller
{
    /**
     * مفتاح الجلسة لتتبع المصادقة.
     */
    protected const SESSION_KEY = 'license_setup_authenticated';

    public function __construct(
        protected LicenseService $licenseService
    ) {}

    /**
     * عرض صفحة إعداد الترخيص.
     * - إذا لم يصادق بعد → نموذج كلمة المرور
     * - إذا صادق → صفحة الإعداد الكاملة
     */
    public function show(Request $request): View
    {
        $authenticated = $request->session()->get(self::SESSION_KEY, false);

        if (!$authenticated) {
            return view('license.setup-login');
        }

        // جلب حالة الترخيص الحالية
        $currentInfo = null;
        try {
            $currentInfo = $this->licenseService->getInfo();
        } catch (\Exception $e) {
            $currentInfo = [
                'valid' => false,
                'status' => 'unknown',
                'message' => $e->getMessage(),
            ];
        }

        return view('license.setup', [
            'authenticated' => true,
            'currentInfo' => $currentInfo,
        ]);
    }

    /**
     * معالجة كلمة المرور.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => 'required|string',
        ], [
            'password.required' => 'كلمة المرور مطلوبة',
        ]);

        $expectedPassword = (string) config('license.setup_password', '');

        if (empty($expectedPassword)) {
            return back()->with('error', 'لم يتم ضبط كلمة مرور الإعداد. تواصل مع الدعم.');
        }

        if (!hash_equals($expectedPassword, (string) $request->input('password'))) {
            return back()->with('error', 'كلمة المرور غير صحيحة.');
        }

        $request->session()->put(self::SESSION_KEY, true);
        $request->session()->regenerate();

        return redirect()->route('license.setup.show')
            ->with('success', 'تم تسجيل الدخول. يمكنك الآن إدارة الترخيص.');
    }

    /**
     * تسجيل الخروج من صفحة الإعداد.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('license.setup.show')
            ->with('success', 'تم تسجيل الخروج.');
    }

    /**
     * حفظ مفتاح جديد.
     */
    public function updateKey(Request $request): RedirectResponse
    {
        if (!$request->session()->get(self::SESSION_KEY, false)) {
            return redirect()->route('license.setup.show')
                ->with('error', 'انتهت الجلسة. يرجى تسجيل الدخول مرة أخرى.');
        }

        $request->validate([
            'license_key' => 'required|string',
        ], [
            'license_key.required' => 'مفتاح الترخيص مطلوب',
        ]);

        try {
            $result = $this->licenseService->setKey($request->input('license_key'));

            return redirect()->route('license.setup.show')
                ->with('success', '✅ تم تفعيل الترخيص بنجاح!')
                ->with('license_result', [
                    'customer' => $result['payload']['customer'] ?? null,
                    'expires_at' => $result['expires_at']->format('Y-m-d'),
                    'days_until_expiry' => $result['days_until_expiry'],
                    'license_id' => $result['payload']['license_id'] ?? null,
                ]);

        } catch (LicenseException $e) {
            return back()
                ->withInput()
                ->with('error', $this->translateError($e));
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'حدث خطأ غير متوقع: ' . $e->getMessage());
        }
    }

    /**
     * حذف المفتاح الحالي.
     */
    public function clearKey(Request $request): RedirectResponse
    {
        if (!$request->session()->get(self::SESSION_KEY, false)) {
            return redirect()->route('license.setup.show')
                ->with('error', 'انتهت الجلسة.');
        }

        $this->licenseService->clearKey();

        return redirect()->route('license.setup.show')
            ->with('success', 'تم حذف المفتاح. المنصة الآن غير مفعّلة.');
    }

    /**
     * ترجمة رسائل الأخطاء.
     */
    protected function translateError(LicenseException $e): string
    {
        return match ($e->getErrorType()) {
            LicenseException::MISSING_KEY =>
                'المفتاح فارغ أو غير مُدخَل.',

            LicenseException::INVALID_SIGNATURE,
            LicenseException::INVALID_KEY,
            LicenseException::CORRUPTED =>
                'المفتاح غير صالح. تأكد من نسخه كاملاً بدون مسافات أو أخطاء.',

            LicenseException::DOMAIN_MISMATCH =>
                'النطاق الحالي غير مطابق للنطاق المسجّل في الترخيص. ' .
                'النطاق المسجّل: ' . ($e->getContext()['licensed_domain'] ?? 'غير معروف') . ' | ' .
                'النطاق الحالي: ' . ($e->getContext()['current_domain'] ?? 'غير معروف'),

            LicenseException::EXPIRED,
            LicenseException::GRACE_PERIOD_ENDED =>
                'هذا الترخيص منتهي الصلاحية. يرجى التواصل مع الدعم للتجديد.',

            LicenseException::REVOKED =>
                'هذا الترخيص تم إلغاؤه. تواصل مع الدعم.',

            default => $e->getMessage(),
        };
    }
}
