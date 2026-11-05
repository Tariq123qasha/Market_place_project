<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;

class DeliveryTaskCreated
{
    use Dispatchable;

    public function __construct(public DeliveryTask $task) {}
}