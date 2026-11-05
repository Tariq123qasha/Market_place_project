<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryTaskStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeliveryTask $task,
        public readonly string $oldStatus,
        public readonly string $newStatus,
        public readonly ?string $comment = null,
    ) {}

    public function isStatusChange(): bool
    {
        return $this->oldStatus !== $this->newStatus;
    }
}