<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Customer;
use App\Models\LoginHistory;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        protected VerificationService $verificationService,
        protected SettingsService $settingsService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 📝 Registration — للعملاء فقط
    // ═══════════════════════════════════════════════════════════════

    /**
     * تسجيل عميل جديد.
     *
     * ⚠️ ملاحظة معمارية:
     *   - هذه الدالة تُنشئ **حسابات العملاء فقط**.
     *   - حسابات (branch / delivery_agent / admin / support) تُنشأ
     *     حصرياً من لوحة الإدارة عبر:
     *       App\Services\Admin\UserManagementService::createUser()
     *
     * @param  array  $data  البيانات المُتحقَّق منها من RegisterRequest
     * @return User          المستخدم الجديد
     *
     * @throws ValidationException
     */
    public function register(array $data): User
    {
        // ✅ نوع الحساب مُثبَّت — العميل فقط
        $userType = UserType::CUSTOMER->value;

        // ✅ التحقق من السماح بالتسجيل (يمكن تعطيله من الإعدادات)
        $this->validateRegistrationAllowed($userType);

        // ═══ جلب الإعدادات الافتراضية ═══
        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');
        $defaultLanguage = $this->settingsService->get('general', 'default_language', 'ar');

        // ═══ كل العملية ذرّية (Atomic) ═══
        return DB::transaction(function () use ($data, $userType, $defaultCurrency, $defaultLanguage) {

            // 1) إنشاء المستخدم
            $user = User::create([
                'first_name'         => $data['first_name'],
                'last_name'          => $data['last_name'],
                'email'              => $data['email'] ?? null,
                'phone'              => $data['phone'] ?? null,
                'phone_country_code' => $data['phone_country_code'] ?? '+966',
                'password'           => Hash::make($data['password']),
                'avatar_url'         => $data['avatar_url'] ?? null,

                // ✅ نوع الحساب مُثبَّت — لا يقبله من المستخدم
                'user_type'          => $userType,

                // ✅ قيد المراجعة حتى يتحقق من البريد/الهاتف
                'status'             => UserStatus::PENDING->value,

                'preferred_language' => $data['preferred_language']
                    ?? (app()->getLocale() ?: $defaultLanguage),

                'preferred_currency' => $data['preferred_currency']
                    ?? $defaultCurrency,
            ]);

            // 2) تعيين الدور (Spatie)
            $user->assignRole($userType);

            // 3) إنشاء كيان العميل + المحفظة
            $this->createCustomerAccount($user, $defaultCurrency, $defaultLanguage);

            // 4) إطلاق الحدث (يُستخدم لإرسال بريد التحقق من قِبَل الـ Listener)
            event(new Registered($user));

            return $user;
        });
    }

    /**
     * ✅ التحقق من السماح بالتسجيل حسب النوع.
     *
     * - الآن: النوع الوحيد المسموح هو customer.
     * - يُتحكَّم به من الإعدادات: security.allow_customer_registration
     *
     * ملاحظة: تم إبقاء الدالة عامة (protected) لتسهيل التوسّع مستقبلاً
     * إذا قررت السماح بتسجيل أنواع أخرى من الواجهة العامة.
     */
   /**
 * ✅ التحقق من السماح بالتسجيل حسب النوع.
 *
 * سياسة النظام:
 *   - العميل: مسموح (النوع الوحيد في التسجيل العام).
 *   - الفرع / المندوب / الإداري: يُنشَأ من لوحة الإدارة فقط.
 */
protected function validateRegistrationAllowed(string $userType): void
{
    // ✅ العميل — مسموح دائماً
    if ($userType === UserType::CUSTOMER->value) {
        return;
    }

    // ❌ أي نوع آخر — مرفوض
    $reasons = [
        UserType::BRANCH->value         => 'تسجيل الفروع يتم عبر الإدارة فقط.',
        UserType::DELIVERY_AGENT->value => 'تسجيل المندوبين يتم عبر الإدارة فقط.',
        UserType::ADMIN->value          => 'غير مسموح.',
        UserType::SUPER_ADMIN->value    => 'غير مسموح.',
        UserType::SUPPORT->value        => 'غير مسموح.',
    ];

    throw ValidationException::withMessages([
        'user_type' => [$reasons[$userType] ?? 'نوع الحساب غير مدعوم للتسجيل العام.'],
    ]);
}

    /**
     * إنشاء كيان العميل + المحفظة الفارغة.
     */
    protected function createCustomerAccount(
        User $user,
        string $defaultCurrency,
        string $defaultLanguage
    ): void {
        // ✅ كيان العميل
        Customer::create([
            'user_id'            => $user->id,
            'status'             => 'active',
            'preferred_currency' => $defaultCurrency,
            'preferred_language' => $defaultLanguage,
        ]);

        // ✅ المحفظة (كانت تُنشأ تلقائياً في User::booted — الآن صراحةً هنا)
        $user->wallet()->create([
            'available_balance' => 0,
            'pending_balance'   => 0,
            'frozen_balance'    => 0,
            'total_deposited'   => 0,
            'total_withdrawn'   => 0,
            'total_earned'      => 0,
            'total_spent'       => 0,
            'status'            => 'active',
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔑 Login
    // ═══════════════════════════════════════════════════════════════

    /**
     * تسجيل الدخول بالبريد.
     */
    public function login(array $credentials, bool $remember = false): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            if ($user) {
                $this->handleFailedLogin($user);
            }

            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $this->validateAccountStatus($user);
        $this->checkForceTwoFactor($user);
        $this->validateDeliveryAgentAccess($user);

        $user->resetLoginAttempts();
        Auth::login($user, $remember);
        session()->regenerate();
        $user->recordLogin();
        LoginHistory::record($user, true);

        $token = $user->createToken('auth_token', ['*'])->plainTextToken;

        return [
            'user'  => $user,
            'token' => $token,
        ];
    }

    /**
     * تسجيل الدخول بالهاتف.
     */
    public function loginWithPhone(string $phone, string $password, bool $remember = false): array
    {
        $user = User::where('phone', $phone)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            if ($user) {
                $this->handleFailedLogin($user);
            }

            throw ValidationException::withMessages([
                'phone' => [__('auth.failed')],
            ]);
        }

        $this->validateAccountStatus($user);
        $this->checkForceTwoFactor($user);
        $this->validateDeliveryAgentAccess($user);

        $user->resetLoginAttempts();
        Auth::login($user, $remember);
        session()->regenerate();
        $user->recordLogin();
        LoginHistory::record($user, true);

        return [
            'user'  => $user,
            'token' => $user->createToken('auth_token', ['*'])->plainTextToken,
        ];
    }

    // ═══════════════════════════════════════════════════════════════
    // 🛵 Delivery Agent Access Check
    // ═══════════════════════════════════════════════════════════════

    /**
     * التحقق من صلاحية المندوب للدخول.
     * يُنفَّذ فقط إذا كان نوع المستخدم delivery_agent.
     */
    protected function validateDeliveryAgentAccess(User $user): void
    {
        if (!$user->isDeliveryAgent()) {
            return;
        }

        $agent = $user->deliveryAgent;

        // ═══ 1. المندوب له ملف ═══
        if (!$agent) {
            throw ValidationException::withMessages([
                'email' => ['حساب المندوب غير مُهيَّأ. تواصل مع الإدارة.'],
            ]);
        }

        // ═══ 2. الحالة النشطة (يدعم enum أو string) ═══
        $agentStatus = $agent->status instanceof \BackedEnum
            ? $agent->status->value
            : (string) $agent->status;

        if ($agentStatus !== 'active') {
            $message = match ($agentStatus) {
                'suspended'   => 'حسابك موقوف مؤقتاً. تواصل مع الإدارة.',
                'on_leave'    => 'أنت في إجازة حالياً. تواصل مع الإدارة للعودة.',
                'blacklisted' => 'حسابك محظور. تواصل مع الإدارة.',
                'terminated'  => 'تم إنهاء خدمتك. شكراً لك.',
                default       => 'حالة حسابك لا تسمح بالدخول.',
            };

            throw ValidationException::withMessages(['email' => [$message]]);
        }

        // ═══ 3. KYC (إذا كان مطلوباً) ═══
        $kycRequired = $this->settingsService->get('agent', 'kyc_required', true);
        if ($kycRequired && $agent->kyc_status !== 'verified') {
            throw ValidationException::withMessages([
                'email' => ['يجب إكمال توثيق الحساب (KYC) قبل استخدام اللوحة.'],
            ]);
        }

        // ═══ 4. 2FA (إذا كان مطلوباً) ═══
        $twoFactorRequired = $this->settingsService->get('agent', 'two_factor_required', false);
        if ($twoFactorRequired && !$user->two_factor_enabled) {
            throw ValidationException::withMessages([
                'email' => ['يجب تفعيل المصادقة الثنائية (2FA) قبل الدخول.'],
            ]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 🚪 Logout
    // ═══════════════════════════════════════════════════════════════

    public function logout(User $user): void
    {
        $lastLogin = LoginHistory::where('user_id', $user->id)
            ->where('session_id', session()->getId())
            ->latest()
            ->first();

        if ($lastLogin) {
            $lastLogin->update(['logged_out_at' => now()]);
        }

        // إذا كان مندوباً — سجّل الحدث فقط (لا نُنهي الوردية تلقائياً)
        if ($user->isDeliveryAgent() && $user->deliveryAgent?->in_shift) {
            try {
                $shift = $user->deliveryAgent->currentShift;
                if ($shift && $shift->isActive()) {
                    \Log::info('Agent logout while in shift', [
                        'agent_id' => $user->deliveryAgent->id,
                        'shift_id' => $shift->id,
                    ]);
                }
            } catch (\Exception $e) {
                \Log::warning('Agent logout shift check failed', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        Auth::logout();
    }

    public function logoutAllDevices(User $user): void
    {
        $user->tokens()->delete();
        $user->terminateAllSessions();
        Auth::logout();
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔐 Password
    // ═══════════════════════════════════════════════════════════════

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (!Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('auth.password_mismatch')],
            ]);
        }

        if (Hash::check($newPassword, $user->password)) {
            throw ValidationException::withMessages([
                'new_password' => [__('auth.password_same')],
            ]);
        }

        $this->validatePasswordStrength($newPassword);

        $user->update(['password' => Hash::make($newPassword)]);

        // احتفظ بالجلسة الحالية، أنهِ الباقي
        $currentTokenId = $user->currentAccessToken()?->id;
        $user->tokens()
            ->when($currentTokenId, fn ($q) => $q->where('id', '!=', $currentTokenId))
            ->delete();
    }

    protected function validatePasswordStrength(string $password): void
    {
        if (strlen($password) < 8) {
            throw ValidationException::withMessages([
                'password' => ['كلمة المرور يجب أن تكون 8 أحرف على الأقل.'],
            ]);
        }

        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            throw ValidationException::withMessages([
                'password' => ['كلمة المرور يجب أن تحتوي على حرف ورقم.'],
            ]);
        }
    }

    public function sendPasswordResetLink(string $email): void
    {
        $status = Password::sendResetLink(['email' => $email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }
    }

    public function resetPassword(array $data): void
    {
        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                $user->update(['password' => Hash::make($password)]);
                $this->logoutAllDevices($user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // ✅ Verification
    // ═══════════════════════════════════════════════════════════════

    public function verifyEmail(string $token): void
    {
        $verificationCode = VerificationCode::byToken($token)
            ->byType('email_verification')
            ->valid()
            ->first();

        if (!$verificationCode) {
            throw new \Exception(__('auth.invalid_verification_link'));
        }

        $verificationCode->markAsUsed();

        $user = $verificationCode->user;
        $updates = ['email_verified_at' => now()];

        // رقّي الحالة فقط إن كانت pending
        if ($user->status === UserStatus::PENDING->value) {
            $updates['status'] = $user->phone_verified_at
                ? UserStatus::ACTIVE->value
                : UserStatus::PENDING->value;
        }

        $user->update($updates);
    }

    public function verifyPhone(User $user, string $code): void
    {
        $verificationCode = VerificationCode::where('user_id', $user->id)
            ->byType('phone_verification')
            ->valid()
            ->first();

        if (!$verificationCode || $verificationCode->code !== $code) {
            throw new \Exception(__('auth.invalid_verification_code'));
        }

        $verificationCode->markAsUsed();

        $user->update([
            'phone_verified_at' => now(),
            'status'            => $user->status === UserStatus::PENDING->value
                ? UserStatus::ACTIVE->value
                : $user->status,
        ]);
    }

    public function resendVerification(User $user, string $type): void
    {
        $lastCode = VerificationCode::where('user_id', $user->id)
            ->where('type', $type)
            ->where('created_at', '>', now()->subSeconds(60))
            ->exists();

        if ($lastCode) {
            throw new \Exception(__('auth.wait_before_resend', ['seconds' => 60]));
        }

        match ($type) {
            'email_verification' => $this->verificationService->sendEmailVerification($user),
            'phone_verification' => $this->verificationService->sendPhoneVerification($user),
            default              => throw new \Exception(__('auth.invalid_verification_type')),
        };
    }

    // ═══════════════════════════════════════════════════════════════
    // 🛡️ Status Validation
    // ═══════════════════════════════════════════════════════════════

    protected function validateAccountStatus(User $user): void
    {
        if ($user->isAccountLocked()) {
            $remainingMinutes = now()->diffInMinutes($user->account_locked_until) + 1;
            throw ValidationException::withMessages([
                'email' => [__('auth.account_locked', ['minutes' => $remainingMinutes])],
            ]);
        }

        if ($user->status === UserStatus::SUSPENDED->value) {
            throw ValidationException::withMessages([
                'email' => [__('auth.account_suspended')],
            ]);
        }

        if ($user->status === UserStatus::INACTIVE->value) {
            throw ValidationException::withMessages([
                'email' => [__('auth.account_inactive')],
            ]);
        }

        if ($user->deleted_at) {
            throw ValidationException::withMessages([
                'email' => [__('auth.account_deleted')],
            ]);
        }
    }

    /**
     * التحقق من 2FA الإجباري للفروع.
     */
    protected function checkForceTwoFactor(User $user): void
    {
        if ($user->isBranch()) {
            $force = $this->settingsService->get('security', 'force_2fa_for_branchs', false);
            if ($force && !$user->two_factor_enabled) {
                throw ValidationException::withMessages([
                    'email' => ['يجب تفعيل المصادقة الثنائية (2FA) قبل الدخول.'],
                ]);
            }
        }
    }

    /**
     * معالجة فشل تسجيل الدخول.
     */
    protected function handleFailedLogin(User $user): void
    {
        $maxAttempts = (int) $this->settingsService->get('security', 'max_login_attempts', 5);

        $user->increment('failed_login_attempts');

        // ⚠️ increment() لا يُحدّث القيمة في الـ model → نقرأ القيمة المحدَّثة
        $user->refresh();

        if ($user->failed_login_attempts >= $maxAttempts) {
            $user->update([
                'account_locked_until'  => now()->addMinutes(15),
                'failed_login_attempts' => 0,
            ]);

            \Log::warning('Account locked due to too many failed attempts', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'ip'      => request()->ip(),
            ]);
        }

        LoginHistory::record($user, false, 'بيانات دخول خاطئة');
    }

    // ═══════════════════════════════════════════════════════════════
    // 🧭 Redirect
    // ═══════════════════════════════════════════════════════════════

    /**
     * توجيه المستخدم حسب نوعه بعد الدخول.
     */
    public function redirectTo(User $user): string
    {
        return match ($user->user_type) {
            UserType::SUPER_ADMIN->value,
            UserType::ADMIN->value          => route('admin.dashboard'),
            UserType::BRANCH->value         => route('branch.dashboard'),
            UserType::SUPPORT->value        => route('support.dashboard'),
            UserType::DELIVERY_AGENT->value => route('agent.dashboard'),
            default                         => route('frontend.dashboard'), // ✅ العميل
        };
    }
}