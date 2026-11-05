<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Super Admin يتخطى كل الفحوصات.
     */
    public function before(User $actor, string $ability): ?bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    // ═══════════════════════════════════════════════════════════════
    // 👁️ العرض
    // ═══════════════════════════════════════════════════════════════

    public function viewAny(User $actor): Response
    {
        // الأدمن (غير السوبر) يمكنه رؤية القائمة
        if ($actor->isAdmin()) {
            return Response::allow();
        }

        return Response::deny('ليس لديك صلاحية لعرض المستخدمين.');
    }

    public function view(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لعرض هذا المستخدم.');
        }

        // الأدمن العادي لا يرى super_admin
        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك عرض حساب مدير النظام.');
        }

        return Response::allow();
    }

    // ═══════════════════════════════════════════════════════════════
    // ➕ الإنشاء
    // ═══════════════════════════════════════════════════════════════

    public function create(User $actor): Response
    {
        if ($actor->isAdmin()) {
            return Response::allow();
        }

        return Response::deny('ليس لديك صلاحية لإنشاء مستخدمين.');
    }

    // ═══════════════════════════════════════════════════════════════
    // ✏️ التعديل
    // ═══════════════════════════════════════════════════════════════

    public function update(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لتعديل هذا المستخدم.');
        }

        // حماية: لا يمكن تعديل super_admin
        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك تعديل حساب مدير النظام.');
        }

        return Response::allow();
    }

    // ═══════════════════════════════════════════════════════════════
    // 🗑️ الحذف
    // ═══════════════════════════════════════════════════════════════

    public function delete(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لحذف هذا المستخدم.');
        }

        // حماية: لا يحذف نفسه
        if ($actor->id === $target->id) {
            return Response::deny('لا يمكنك حذف حسابك الشخصي.');
        }

        // حماية: لا يحذف super_admin
        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك حذف حساب مدير النظام.');
        }

        return Response::allow();
    }

    public function restore(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لاسترجاع المستخدمين.');
        }

        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك استرجاع حساب مدير النظام.');
        }

        return Response::allow();
    }

    public function forceDelete(User $actor, User $target): Response
    {
        // الحذف النهائي متاح فقط لـ Super Admin
        // (الـ before() يسمح بذلك، لكن نضع هنا للتوثيق)
        return Response::deny('لا يمكن الحذف النهائي للمستخدمين. استخدم الحذف الناعم.');
    }

    // ═══════════════════════════════════════════════════════════════
    // 🎛️ إجراءات الحالة
    // ═══════════════════════════════════════════════════════════════

    public function activate(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لتنشيط المستخدمين.');
        }

        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك تنشيط مدير نظام.');
        }

        if ($target->status === UserStatus::ACTIVE->value) {
            return Response::deny('الحساب نشط بالفعل.');
        }

        return Response::allow();
    }

    public function suspend(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لإيقاف المستخدمين.');
        }

        // لا يوقف نفسه
        if ($actor->id === $target->id) {
            return Response::deny('لا يمكنك إيقاف حسابك الشخصي.');
        }

        // لا يوقف super_admin
        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك إيقاف حساب مدير النظام.');
        }

        return Response::allow();
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔑 كلمة المرور
    // ═══════════════════════════════════════════════════════════════

    public function resetPassword(User $actor, User $target): Response
    {
        if (!$actor->isAdmin()) {
            return Response::deny('ليس لديك صلاحية لتغيير كلمات المرور.');
        }

        if ($target->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return Response::deny('لا يمكنك تغيير كلمة مرور مدير النظام.');
        }

        return Response::allow();
    }
}