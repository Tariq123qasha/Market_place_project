<?php

namespace App\Policies\Delivery;

use App\Models\DeliveryAgent;
use App\Models\User;

class DeliveryAgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, DeliveryAgent $agent): bool
    {
        if ($user->isAdmin()) return true;
        return $user->isDeliveryAgent()
            && $user->deliveryAgent?->id === $agent->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, DeliveryAgent $agent): bool
    {
        if ($user->isAdmin()) return true;
        // المندوب يعدّل بيانات محدودة فقط
        return $user->isDeliveryAgent()
            && $user->deliveryAgent?->id === $agent->id;
    }

    public function delete(User $user, DeliveryAgent $agent): bool
    {
        if (!$user->isAdmin()) return false;
        // ممنوع حذف مندوب له مهام نشطة
        return !$agent->tasks()->whereNotIn('status', ['delivered', 'returned_to_origin', 'cancelled'])->exists();
    }

    public function verifyKyc(User $user, DeliveryAgent $agent): bool
    {
        return $user->isAdmin();
    }

    public function suspend(User $user, DeliveryAgent $agent): bool
    {
        return $user->isAdmin();
    }
}