<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;

class DeliveryTaskAssigned
{
    use Dispatchable;

    public function __construct(
        public DeliveryTask $task,
        public int $agentId,
        public string $method = 'manual',
    ) {}
}