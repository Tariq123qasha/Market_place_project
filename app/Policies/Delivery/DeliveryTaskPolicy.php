<?php

namespace App\Policies\Delivery;

use App\Models\DeliveryTask;
use App\Models\User;

class DeliveryTaskPolicy
{
    /**
     * عرض المهمة.
     */
    public function view(User $user, DeliveryTask $task): bool
    {
        if ($user->isAdmin()) return true;
        if ($user->isDeliveryAgent()) {
            return $task->agent_id === $user->deliveryAgent?->id
                || $task->current_offered_agent_id === $user->deliveryAgent?->id;
        }
        if ($user->isCustomer()) {
            return $task->customer_id === $user->customer?->id;
        }
        return false;
    }

    /**
     * قبول المهمة.
     */
    public function accept(User $user, DeliveryTask $task): bool
    {
        if ($user->isAdmin()) return true;
        if (!$user->isDeliveryAgent()) return false;

        $agent = $user->deliveryAgent;

        return $agent && (
            $task->agent_id === $agent->id
            || $task->current_offered_agent_id === $agent->id
        );
    }

    /**
     * رفض المهمة.
     */
    public function reject(User $user, DeliveryTask $task): bool
    {
        return $this->accept($user, $task);
    }

    /**
     * تحديث حالة المهمة.
     */
    public function updateStatus(User $user, DeliveryTask $task): bool
    {
        if ($user->isAdmin()) return true;
        return $user->isDeliveryAgent()
            && $task->agent_id === $user->deliveryAgent?->id;
    }

    /**
     * إسناد يدوي (Admin only).
     */
    public function assign(User $user, DeliveryTask $task): bool
    {
        return $user->isAdmin();
    }

    /**
     * الإسناد الذاتي.
     */
    public function selfAssign(User $user, DeliveryTask $task): bool
    {
        if (!$user->isDeliveryAgent()) return false;
        if ($task->agent_id !== null) return false;
        return in_array($task->status->value, ['pending_assignment', 'rejected', 'expired_offer']);
    }

    /**
     * إلغاء المهمة.
     */
    public function cancel(User $user, DeliveryTask $task): bool
    {
        return $user->isAdmin();
    }

    /**
     * رفع POD.
     */
    /**
 * ✅ رفع POD.
 *
 * القواعد:
 *  1. المستخدم مندوب
 *  2. مُسند لهذه المهمة (بمقارنة آمنة)
 *  3. المهمة غير منتهية
 *  4. الحالة تسمح بـ POD
 *  5. لو proof موجود — اسمح فقط إذا لم يكن "verified" بعد
 */
public function submitPod(User $user, DeliveryTask $task): bool
{
    // ═══ 1) مندوب؟ ═══
    if (!$user->isDeliveryAgent()) {
        return false;
    }

    $agent = $user->deliveryAgent;
    if (!$agent) {
        return false;
    }

    // ═══ 2) مُسند لهذه المهمة؟ (cast صريح) ═══
    if ((int) $task->agent_id !== (int) $agent->id) {
        return false;
    }

    // ═══ 3) المهمة منتهية؟ ═══
    if ($task->status->isTerminal()) {
        return false;
    }

    // ═══ 4) الحالة تسمح بـ POD؟ ═══
    $allowedStatuses = [
        'heading_to_customer',
        'arrived_at_customer',
        'delivery_attempted',
    ];

    if (!in_array($task->status->value, $allowedStatuses, true)) {
        return false;
    }

    // ═══ 5) ✅ التعديل الحاسم ═══
    // لو proof موجود — اسمح فقط إذا لم يكن مُتحققاً بعد
    if ($task->proof && $task->proof->status === 'verified') {
        return false;
    }

    return true;
}
}