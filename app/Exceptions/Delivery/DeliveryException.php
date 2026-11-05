<?php

namespace App\Exceptions\Delivery;

use RuntimeException;

class DeliveryException extends RuntimeException
{
    public static function generic(string $message): self
    {
        return new self($message);
    }

    public static function agentNotActive(): self
    {
        return new self('المندوب غير نشط — لا يمكن تنفيذ العملية.');
    }

    public static function taskNotFound(int $id): self
    {
        return new self("المهمة رقم {$id} غير موجودة.");
    }
}