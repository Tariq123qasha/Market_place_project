<?php

namespace App\Services\Admin;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\UserManagementException;
use App\Models\Branch;
use App\Models\DeliveryAgent;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserManagementService
{
    // ═══════════════════════════════════════════════════════════════
    // 📋 القراءة — مع الفلاتر الكاملة
    // ═══════════════════════════════════════════════════════════════

    /**
     * جلب المستخدمين مع الفلاتر والـ pagination.
     *
     * @param array $filters  (من IndexUserRequest::filters())
     * @param User  $actor    (المستخدم الذي يقوم بالعملية — للتحقق من الصلاحيات)
     */
    public function getFilteredUsers(array $filters, User $actor): LengthAwarePaginator
    {
        $query = User::query()
            ->with(['branch', 'deliveryAgent'])
            ->whereNull('deleted_at');

        // ═══════════════════════════════════════════════════════════
        // 🔒 القيود حسب صلاحيات المستخدم الحالي
        // ═══════════════════════════════════════════════════════════

        // Admin عادي: لا يرى super_admin
        if (!$actor->isSuperAdmin()) {
            $query->where('user_type', '!=', UserType::SUPER_ADMIN->value);
        }

        // استبعاد العملاء دائماً من هذه الشاشة (لهم شاشة منفصلة)
        $query->where('user_type', '!=', UserType::CUSTOMER->value);

        // ═══════════════════════════════════════════════════════════
        // 🔎 البحث النصي (name, email, phone)
        // ═══════════════════════════════════════════════════════════
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'LIKE', "%{$search}%")
                  ->orWhere('last_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
            });
        }

        // ═══════════════════════════════════════════════════════════
        // 🎛️ فلاتر مباشرة
        // ═══════════════════════════════════════════════════════════
        if (!empty($filters['user_type'])) {
            $query->where('user_type', $filters['user_type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['email_verified'])) {
            $query->whereNotNull('email_verified_at');
        }

        if (!empty($filters['phone_verified'])) {
            $query->whereNotNull('phone_verified_at');
        }

        // ═══════════════════════════════════════════════════════════
        // 🔗 فلاتر العلاقات
        // ═══════════════════════════════════════════════════════════
        if (!empty($filters['has_branch'])) {
            $query->whereHas('branch');
        }

        if (!empty($filters['has_agent'])) {
            $query->whereHas('deliveryAgent');
        }

        // ═══════════════════════════════════════════════════════════
        // 📅 نطاقات التاريخ
        // ═══════════════════════════════════════════════════════════
        if (!empty($filters['created_from'])) {
            $query->whereDate('created_at', '>=', $filters['created_from']);
        }

        if (!empty($filters['created_to'])) {
            $query->whereDate('created_at', '<=', $filters['created_to']);
        }

        if (!empty($filters['last_login_from'])) {
            $query->whereDate('last_login_at', '>=', $filters['last_login_from']);
        }

        if (!empty($filters['last_login_to'])) {
            $query->whereDate('last_login_at', '<=', $filters['last_login_to']);
        }

        // ═══════════════════════════════════════════════════════════
        // ↕️ الترتيب
        // ═══════════════════════════════════════════════════════════
        $sort = $filters['sort'] ?? 'created_at';
        $order = $filters['order'] ?? 'desc';
        $query->orderBy($sort, $order);

        // ترتيب ثانوي لضمان نتائج ثابتة
        if ($sort !== 'id') {
            $query->orderBy('id', 'desc');
        }

        // ═══════════════════════════════════════════════════════════
        // 📄 Pagination
        // ═══════════════════════════════════════════════════════════
        $perPage = (int) ($filters['per_page'] ?? 20);

        return $query->paginate($perPage)->withQueryString();
    }

    // ═══════════════════════════════════════════════════════════════
    // ➕ الإنشاء
    // ═══════════════════════════════════════════════════════════════

    /**
     * إنشاء مستخدم جديد + الكيانات المرتبطة (branch/agent).
     *
     * @param array $data     (من StoreUserRequest — validated)
     * @param User  $actor    (السوبر أدمن أو الأدمن الذي يُنشئ)
     */
    public function createUser(array $data, User $actor): User
{
    $this->guardCanCreateType($data['user_type'], $actor);

    return DB::transaction(function () use ($data, $actor) {
        // ═══════════════════════════════════════════════════════════
        // 1) إنشاء المستخدم الأساسي
        // ═══════════════════════════════════════════════════════════
        $user = User::create([
            'first_name'         => $data['first_name'],
            'last_name'          => $data['last_name'],
            'email'              => $data['email'] ?? null,
            'phone'              => $data['phone'] ?? null,
            'phone_country_code' => $data['phone_country_code'] ?? '+966',
            'password'           => Hash::make($data['password']),
            'user_type'          => $data['user_type'],
            'status'             => $data['status'],
            'avatar_url'         => $data['avatar_url'] ?? null,
            'preferred_language' => $data['preferred_language'] ?? 'ar',
            'preferred_currency' => $data['preferred_currency'] ?? 'SAR',
            'email_verified_at'  => !empty($data['email']) ? now() : null,
            'phone_verified_at'  => !empty($data['phone']) ? now() : null,
        ]);

        // ═══════════════════════════════════════════════════════════
        // 2) تعيين الدور (Spatie)
        // ═══════════════════════════════════════════════════════════
        $user->assignRole($data['user_type']);

        // ═══════════════════════════════════════════════════════════
        // 3) ✨ إنشاء المحفظة (للأنواع التي تحتاجها فقط)
        // ═══════════════════════════════════════════════════════════
        if ($this->userTypeNeedsWallet($data['user_type'])) {
            $this->createWallet($user);
        }

        // ═══════════════════════════════════════════════════════════
        // 4) إنشاء الكيانات المرتبطة حسب النوع
        // ═══════════════════════════════════════════════════════════
        match ($data['user_type']) {
            UserType::BRANCH->value         => $this->createBranchEntity($user, $data),
            default                          => null,
        };

        // ═══════════════════════════════════════════════════════════
        // 5) Logging
        // ═══════════════════════════════════════════════════════════
        Log::info('User created by admin', [
            'created_user_id' => $user->id,
            'created_type'    => $user->user_type,
            'has_wallet'      => $user->wallet()->exists(),
            'has_branch'      => $user->branch()->exists(),
            'has_store'       => $user->branch?->store()->exists() ?? false,
            'has_agent'       => $user->deliveryAgent()->exists(),
            'by_actor_id'     => $actor->id,
        ]);

        return $user->fresh(['branch.store', 'deliveryAgent', 'wallet']);
    });
}

    /**
     * إنشاء كيان الفرع + المتجر.
     */
        /**
     * إنشاء كيان الفرع + المتجر.
     * ✅ تم التعديل: حالة الفرع والمتجر ترث حالة المستخدم مباشرة.
     */
    protected function createBranchEntity(User $user, array $data): void
    {
        $branchData = $data['branch'] ?? [];
        
        // التحقق مما إذا كان المستخدم نشطاً
        $isActive = $user->status === UserStatus::ACTIVE->value || $user->status === 'active';

        $branch = Branch::create([
            'user_id'         => $user->id,
            'status'          => $user->status, // ✅ حالة الفرع تأخذ حالة المستخدم
            'plan'            => $branchData['plan'] ?? 'basic',
            'commission_rate' => $branchData['commission_rate'] ?? 10,
            'commission_type' => $branchData['commission_type'] ?? 'percentage',
            'approved_at'     => $isActive ? now() : null, // ✅ لا يُسجل تاريخ الموافقة إلا إذا كان نشطاً
            'approved_by'     => $isActive ? $user->id : null,
        ]);

        // إنشاء متجر افتراضي
        $storeData = $data['store'] ?? [];
        Store::create([
            'branch_id'   => $branch->id,
            'name'        => $storeData['name'] ?? ('متجر ' . $user->first_name),
            'slug'        => 'store-' . $branch->id . '-' . Str::lower(Str::random(6)),
            'description' => $storeData['description'] ?? null,
            'status'      => $isActive ? 'active' : 'inactive', // ✅ حالة المتجر ترتبط بحالة المستخدم
        ]);
    }

    /**
     * إنشاء كيان المندوب.
     */
    

    // ═══════════════════════════════════════════════════════════════
    // ✏️ التعديل
    // ═══════════════════════════════════════════════════════════════

    /**
     * تعديل بيانات مستخدم.
     */
    public function updateUser(User $user, array $data, User $actor): User
    {
        $this->guardCanManage($user, $actor);

        return DB::transaction(function () use ($user, $data, $actor) {
            $updateData = [
                'first_name'         => $data['first_name'],
                'last_name'          => $data['last_name'],
                'email'              => $data['email'] ?? null,
                'phone'              => $data['phone'] ?? null,
                'phone_country_code' => $data['phone_country_code'] ?? $user->phone_country_code,
                'status'             => $data['status'],
                'avatar_url'         => $data['avatar_url'] ?? $user->avatar_url,
                'preferred_language' => $data['preferred_language'] ?? $user->preferred_language,
                'preferred_currency' => $data['preferred_currency'] ?? $user->preferred_currency,
            ];

            // ⚠️ كلمة المرور فقط إذا كانت مُمرَّرة
            if (!empty($data['password'])) {
                $updateData['password'] = Hash::make($data['password']);
            }

            $user->update($updateData);

            // ═══════════════════════════════════════════════════════
            // تحديث الكيانات المرتبطة
            // ═══════════════════════════════════════════════════════
            if ($user->isBranch() && !empty($data['branch'])) {
                $this->updateBranchEntity($user, $data);
            }

            if ($user->isDeliveryAgent() && !empty($data['agent'])) {
                $this->updateAgentEntity($user, $data);
            }

            Log::info('User updated by admin', [
                'user_id'  => $user->id,
                'by_actor' => $actor->id,
            ]);

            return $user->fresh(['branch', 'deliveryAgent']);
        });
    }

    protected function updateBranchEntity(User $user, array $data): void
    {
        $branch = $user->branch;
        if (!$branch) return;

        $branchData = $data['branch'];
        $branch->update(array_filter([
            'plan'            => $branchData['plan'] ?? null,
            'commission_rate' => $branchData['commission_rate'] ?? null,
            'commission_type' => $branchData['commission_type'] ?? null,
        ], fn ($v) => $v !== null));

        if (!empty($data['store'])) {
            $store = $branch->store;
            if ($store) {
                $store->update(array_filter([
                    'name'        => $data['store']['name'] ?? null,
                    'description' => $data['store']['description'] ?? null,
                ], fn ($v) => $v !== null));
            }
        }
    }

    protected function updateAgentEntity(User $user, array $data): void
    {
        $agent = $user->deliveryAgent;
        if (!$agent) return;

        $agentData = $data['agent'];
        $agent->update(array_filter([
            'branch_id'             => $agentData['branch_id'] ?? null,
            'employee_number'       => $agentData['employee_number'] ?? null,
            'agent_type'            => $agentData['agent_type'] ?? null,
            'phone'                 => $agentData['phone'] ?? null,
            'national_id'           => $agentData['national_id'] ?? null,
            'driver_license_number' => $agentData['driver_license_number'] ?? null,
        ], fn ($v) => $v !== null));
    }

    // ═══════════════════════════════════════════════════════════════
    // 🗑️ الحذف
    // ═══════════════════════════════════════════════════════════════

    /**
     * حذف ناعم للمستخدم.
     */
    public function deleteUser(User $user, User $actor): void
    {
        // ✅ حماية: لا تحذف نفسك
        if ($user->id === $actor->id) {
            throw new UserManagementException('لا يمكنك حذف حسابك الشخصي.');
        }

        // ✅ حماية: لا تحذف آخر super_admin
        if ($user->isSuperAdmin() && $this->isLastSuperAdmin($user)) {
            throw new UserManagementException('لا يمكن حذف آخر مدير نظام في المنصة.');
        }

        // ✅ صلاحية عامة
        $this->guardCanManage($user, $actor);

        DB::transaction(function () use ($user, $actor) {
            $user->update(['deleted_reason' => 'حذف بواسطة ' . $actor->full_name]);
            $user->delete();

            Log::warning('User deleted by admin', [
                'deleted_user_id' => $user->id,
                'deleted_email'   => $user->email,
                'by_actor_id'     => $actor->id,
            ]);
        });
    }

    /**
     * استرجاع مستخدم محذوف (Soft delete).
     */
    public function restoreUser(int $userId, User $actor): User
    {
        $user = User::withTrashed()->findOrFail($userId);

        if (!$user->trashed()) {
            throw new UserManagementException('هذا المستخدم غير محذوف.');
        }

        $this->guardCanManage($user, $actor);

        $user->restore();
        $user->update(['deleted_reason' => null]);

        return $user;
    }

    // ═══════════════════════════════════════════════════════════════
    // 🎛️ إجراءات الحالة
    // ═══════════════════════════════════════════════════════════════

    public function activate(User $user, User $actor): User
    {
        $this->guardCanManage($user, $actor);
        $user->update(['status' => UserStatus::ACTIVE->value]);
        return $user->fresh();
    }

    public function suspend(User $user, User $actor, ?string $reason = null): User
    {
        if ($user->id === $actor->id) {
            throw new UserManagementException('لا يمكنك إيقاف حسابك الشخصي.');
        }

        if ($user->isSuperAdmin() && $this->isLastSuperAdmin($user)) {
            throw new UserManagementException('لا يمكن إيقاف آخر مدير نظام.');
        }

        $this->guardCanManage($user, $actor);

        DB::transaction(function () use ($user, $reason) {
            $user->update([
                'status'           => UserStatus::SUSPENDED->value,
                'suspended_reason' => $reason,
                'suspended_at'     => now(),
            ]);
            // إنهاء كل الجلسات
            $user->tokens()->delete();
        });

        return $user->fresh();
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔑 كلمة المرور
    // ═══════════════════════════════════════════════════════════════

    /**
     * تعيين كلمة مرور جديدة (بدون بريد).
     */
    public function setPassword(User $user, string $newPassword, User $actor): void
    {
        $this->guardCanManage($user, $actor);

        $user->update(['password' => Hash::make($newPassword)]);
        $user->tokens()->delete(); // إنهاء الجلسات
    }

    // ═══════════════════════════════════════════════════════════════
    // 🛡️ الحمايات
    // ═══════════════════════════════════════════════════════════════

    /**
     * التحقق من صلاحية الإدارة العامة.
     */
    protected function guardCanManage(User $target, User $actor): void
    {
        // Super Admin: يمكنه إدارة الجميع
        if ($actor->isSuperAdmin()) {
            return;
        }

        // Admin: يمكنه إدارة الجميع ما عدا super_admin
        if ($actor->isAdmin() && !$target->isSuperAdmin()) {
            return;
        }

        throw new UserManagementException('ليس لديك صلاحية لإدارة هذا المستخدم.');
    }

    /**
     * التحقق من صلاحية إنشاء نوع معين.
     */
    protected function guardCanCreateType(string $userType, User $actor): void
    {
        // لا أحد يستطيع إنشاء customer من هنا
        if ($userType === UserType::CUSTOMER->value) {
            throw new UserManagementException('لا يمكن إنشاء حساب عميل من لوحة الإدارة.');
        }

        // فقط Super Admin يمكنه إنشاء super_admin آخر
        if ($userType === UserType::SUPER_ADMIN->value && !$actor->isSuperAdmin()) {
            throw new UserManagementException('فقط مدير النظام يمكنه إنشاء مدير نظام آخر.');
        }
    }

    /**
     * هل هذا آخر super_admin في المنصة؟
     */
    protected function isLastSuperAdmin(User $user): bool
    {
        if (!$user->isSuperAdmin()) {
            return false;
        }

        return User::where('user_type', UserType::SUPER_ADMIN->value)
            ->where('id', '!=', $user->id)
            ->whereNull('deleted_at')
            ->count() === 0;
    }
   

/**
 * ✨ هل هذا النوع من المستخدمين يحتاج محفظة؟
 *
 * أنواع تحتاج محفظة:
 *   - customer       (للدفع، الاسترجاع، نقاط الولاء)
 *   - branch         (للاستلام الأرباح والعمولات)
 *   - delivery_agent (لعمولات التوصيل)
 *
 * أنواع لا تحتاج:
 *   - super_admin, admin, support (موظفون داخليون)
 */
protected function userTypeNeedsWallet(string $userType): bool
{
    return in_array($userType, [
        UserType::CUSTOMER->value,
        UserType::BRANCH->value,
        UserType::DELIVERY_AGENT->value,
    ], true);
}

/**
 * ✨ إنشاء محفظة فارغة للمستخدم.
 */
protected function createWallet(User $user): void
{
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
}