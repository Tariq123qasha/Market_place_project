<?php

namespace App\Policies\Delivery;

use App\Models\DeliveryProof;
use App\Models\User;

class DeliveryProofPolicy
{
    public function view(User $user, DeliveryProof $proof): bool
    {
        if ($user->isAdmin()) return true;

        $task = $proof->task;
        if (!$task) return false;

        if ($user->isDeliveryAgent()) {
            return $task->agent_id === $user->deliveryAgent?->id;
        }
        if ($user->isCustomer()) {
            return $task->customer_id === $user->customer?->id;
        }
        return false;
    }

    public function create(User $user, DeliveryProof $proof): bool
    {
        $task = $proof->task;
        return $user->isDeliveryAgent()
            && $task
            && $task->agent_id === $user->deliveryAgent?->id
            && $proof->status === 'pending';
    }

    public function verify(User $user, DeliveryProof $proof): bool
    {
        return $user->isAdmin();
    }
}