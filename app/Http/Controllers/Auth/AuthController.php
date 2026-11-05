<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use App\Services\SettingsService;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Auth\Events\Registered;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService,
        protected VerificationService $verificationService,
        protected SettingsService $settingsService
    ) {}

    /**
     * عرض صفحة تسجيل الدخول
     */
    /**
 * عرض صفحة تسجيل الدخول.
 *
 * ✅ نحقن الإعدادات العامة (اسم المنصة، الشعار، التواصل) لعرضها في الصفحة.
 */
public function showLoginForm(): View
{
    // سحب كل إعدادات المجموعة العامة (مع كاش داخلي)
    $general = app(\App\Services\SettingsService::class)->getGroup('general');

    return view('auth.login', [
        'siteName'        => $general['site_name']        ?? config('app.name', 'منصتي'),
        'siteDescription' => $general['site_description'] ?? 'منصة تجارة إلكترونية',
        'siteLogo'        => $general['site_logo']        ?? null,
        'siteLogoDark'    => $general['site_logo_dark']   ?? null,
        'siteFavicon'     => $general['site_favicon']     ?? null,
        'contactEmail'    => $general['contact_email']    ?? null,
        'contactPhone'    => $general['contact_phone']    ?? null,
        'contactAddress'  => $general['contact_address']  ?? null,
        'facebookUrl'     => $general['facebook_url']     ?? null,
        'twitterUrl'      => $general['twitter_url']      ?? null,
        'instagramUrl'    => $general['instagram_url']    ?? null,
        'whatsappNumber'  => $general['whatsapp_number']  ?? null,
    ]);
}

    /**
     * معالجة تسجيل الدخول
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        try {
            $result = $this->authService->login(
                $request->validated(),
                $request->boolean('remember')
            );

            $request->session()->regenerate();

            // دمج سلة الزائر مع سلة المستخدم
            if (session()->has('cart_session_id')) {
                $guestSessionId = session()->get('cart_session_id');
                if ($guestSessionId && auth()->check()) {
                    app(\App\Services\CartService::class)->mergeGuestCart($guestSessionId, auth()->id());
                    session()->forget('cart_session_id');
                }
            }

            return redirect()->intended($this->authService->redirectTo($result['user']))
                ->with('success', __('auth.login_success', ['name' => $result['user']->first_name]));
        } catch (\Illuminate\Validation\ValidationException $e) {
            // إعادة توجيه أخطاء التحقق كما هي
            throw $e;
        } catch (\Exception $e) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => $e->getMessage()]);
        }
    }

    /**
     * عرض صفحة التسجيل
     */
   /**
 * عرض صفحة التسجيل.
 *
 * ✅ نحقن الإعدادات العامة (اسم المنصة، الشعار، التواصل) لعرضها في الصفحة.
 */
public function showRegisterForm(): View
{
    // سحب كل إعدادات المجموعة العامة (مع كاش داخلي)
    $general = app(\App\Services\SettingsService::class)->getGroup('general');

    return view('auth.register', [
        'siteName'        => $general['site_name']        ?? config('app.name', 'منصتي'),
        'siteDescription' => $general['site_description'] ?? 'منصة تجارة إلكترونية',
        'siteLogo'        => $general['site_logo']        ?? null,
        'siteLogoDark'    => $general['site_logo_dark']   ?? null,
        'siteFavicon'     => $general['site_favicon']     ?? null,
        'contactEmail'    => $general['contact_email']    ?? null,
        'contactPhone'    => $general['contact_phone']    ?? null,
        'contactAddress'  => $general['contact_address']  ?? null,
        'facebookUrl'     => $general['facebook_url']     ?? null,
        'twitterUrl'      => $general['twitter_url']      ?? null,
        'instagramUrl'    => $general['instagram_url']    ?? null,
        'whatsappNumber'  => $general['whatsapp_number']  ?? null,
    ]);
}

    /**
     * معالجة التسجيل
     */
    public function register(RegisterRequest $request): RedirectResponse
    {

        $data = $request->validated();
        // ✅ التحقق المبكر من السماح بتسجيل الفروع
        $requestedType = $data['user_type'] ?? 'customer';
        if ($requestedType === 'branch') {
            $allowBranchRegistration = $this->settingsService->get('security', 'allow_branch_registration', true);
            if (!$allowBranchRegistration) {
                return back()
                    ->withInput()
                    ->withErrors(['user_type' => 'تسجيل الفروع الجدد معطل حالياً']);
            }
        }

        // التأكد من user_type
        if (empty($data['user_type'])) {
            $data['user_type'] = 'customer';
        }

        // --- رفع الصورة الشخصية (إن وجدت) ---
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('avatars'), $filename);
            $data['avatar_url'] = asset('avatars/' . $filename);
        } else {
            $data['avatar_url'] = null;
        }

        try {
            $user = $this->authService->register($data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        event(new Registered($user));

        Auth::login($user);

        if (session()->has('cart_session_id')) {
            $guestSessionId = session()->get('cart_session_id');
            if ($guestSessionId) {
                app(\App\Services\CartService::class)->mergeGuestCart($guestSessionId, $user->id);
                session()->forget('cart_session_id');
            }
        }

        // --- التوجيه بعد التسجيل ---
        if ($user->isBranch()) {
            return redirect()->route('branch.onboarding')
                ->with('success', 'تم إنشاء حسابك! أكمل بيانات متجرك الآن.');
        }

        if ($user->email) {
            return redirect()->route('verification.notice')
                ->with('success', __('auth.register_success'));
        }

        return redirect()->route('dashboard')
            ->with('success', __('auth.register_success'));
    }

    /**
     * تسجيل الخروج
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request->user());

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', __('auth.logout_success'));
    }

    /**
     * تسجيل الخروج من جميع الأجهزة
     */
    public function logoutAllDevices(Request $request): RedirectResponse
    {
        $this->authService->logoutAllDevices($request->user());

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'تم تسجيل الخروج من جميع الأجهزة');
    }

    /**
     * التحقق من البريد الإلكتروني
     */
    public function verifyEmail(string $token): RedirectResponse
    {
        try {
            $this->authService->verifyEmail($token);
            return redirect()->route('dashboard')
                ->with('success', __('auth.email_verified'));
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * عرض صفحة إشعار التحقق من البريد
     */
    public function showVerificationNotice(): View
    {
        return view('auth.verify-email');
    }

    /**
     * إعادة إرسال رمز التحقق من البريد الإلكتروني
     */
    public function resendVerification(Request $request): RedirectResponse
    {
        try {
            $this->authService->resendVerification($request->user(), 'email_verification');
            return back()->with('success', __('auth.verification_sent'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض صفحة التحقق من رقم الهاتف
     */
    public function showPhoneVerification(): View
    {
        return view('auth.verify-phone');
    }

    /**
     * التحقق من رقم الهاتف
     */
    public function verifyPhone(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'رمز التحقق مطلوب',
            'code.size' => 'رمز التحقق يجب أن يكون 6 أرقام',
        ]);

        try {
            $this->authService->verifyPhone($request->user(), $request->code);
            return redirect()->route('dashboard')
                ->with('success', __('auth.phone_verified'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * إعادة إرسال رمز التحقق لرقم الهاتف
     */
    public function resendPhoneVerification(Request $request): RedirectResponse
    {
        try {
            $this->authService->resendVerification($request->user(), 'phone_verification');
            return back()->with('success', __('auth.verification_sent'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}