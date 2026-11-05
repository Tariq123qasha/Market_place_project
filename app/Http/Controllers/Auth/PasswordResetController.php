<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * عرض نموذج نسيان كلمة المرور
     */
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * إرسال رابط استعادة كلمة المرور
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح',
            'email.exists' => 'البريد الإلكتروني غير مسجل',
        ]);

        try {
            $this->authService->sendPasswordResetLink($request->email);
            
            return back()->with('status', __('auth.password_reset_sent'));
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['email' => $e->getMessage()]);
        }
    }

    /**
     * عرض نموذج إعادة تعيين كلمة المرور
     */
    public function showResetForm(string $token): View
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    /**
     * إعادة تعيين كلمة المرور
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ], [
            'token.required' => 'رمز التحقق مطلوب',
            'email.required' => 'البريد الإلكتروني مطلوب',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.confirmed' => 'كلمة المرور غير متطابقة',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',
        ]);

        try {
            $this->authService->resetPassword($request->only('email', 'password', 'password_confirmation', 'token'));

            return redirect()->route('login')
                ->with('status', __('auth.password_reset_success'));
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['email' => $e->getMessage()]);
        }
    }
}