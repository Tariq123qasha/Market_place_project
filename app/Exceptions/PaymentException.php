<?php
// app/Exceptions/PaymentException.php

namespace App\Exceptions;

use Exception;

class PaymentException extends Exception
{
    protected array $context = [];

    public function __construct(string $message = '', array $context = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public static function gatewayUnavailable(): self
    {
        return new self('بوابة الدفع غير متاحة حالياً. يرجى المحاولة لاحقاً.');
    }

    public static function invalidAmount(): self
    {
        return new self('المبلغ غير صالح.');
    }

    public static function transactionNotFound(): self
    {
        return new self('المعاملة غير موجودة.');
    }

    public static function duplicateWebhook(): self
    {
        return new self('تمت معالجة هذا الطلب مسبقاً.');
    }

    public static function insufficientWalletBalance(): self
    {
        return new self('رصيد المحفظة غير كافٍ.');
    }
}