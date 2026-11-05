<?php

namespace App\Exceptions;

use Exception;

class LicenseException extends Exception
{
    /**
     * أنواع الأخطاء المتاحة.
     */
    public const MISSING_KEY = 'missing_key';
    public const INVALID_KEY = 'invalid_key';
    public const INVALID_SIGNATURE = 'invalid_signature';
    public const DOMAIN_MISMATCH = 'domain_mismatch';
    public const EXPIRED = 'expired';
    public const GRACE_PERIOD_ENDED = 'grace_period_ended';
    public const REVOKED = 'revoked';
    public const CORRUPTED = 'corrupted';

    /**
     * نوع الخطأ.
     */
    protected string $errorType;

    /**
     * بيانات إضافية عن الخطأ.
     */
    protected array $context;

    public function __construct(string $type, string $message = '', array $context = [])
    {
        $this->errorType = $type;
        $this->context = $context;

        parent::__construct($message ?: $this->getDefaultMessage($type));
    }

    /**
     * الحصول على نوع الخطأ.
     */
    public function getErrorType(): string
    {
        return $this->errorType;
    }

    /**
     * الحصول على بيانات إضافية.
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * الحصول على رسالة افتراضية حسب نوع الخطأ.
     */
    protected function getDefaultMessage(string $type): string
    {
        return match ($type) {
            self::MISSING_KEY => 'مفتاح الترخيص غير موجود. يرجى التواصل مع الدعم.',
            self::INVALID_KEY => 'مفتاح الترخيص غير صالح.',
            self::INVALID_SIGNATURE => 'توقيع الترخيص غير صالح. قد يكون المفتاح تم التلاعب به.',
            self::DOMAIN_MISMATCH => 'هذا الترخيص غير مسجّل لهذا النطاق.',
            self::EXPIRED => 'انتهت صلاحية الترخيص.',
            self::GRACE_PERIOD_ENDED => 'انتهت فترة السماح. يرجى تجديد الترخيص.',
            self::REVOKED => 'تم إلغاء هذا الترخيص.',
            self::CORRUPTED => 'ملف الترخيص تالف.',
            default => 'خطأ في التحقق من الترخيص.',
        };
    }

    /**
     * عرض الخطأ كـ JSON.
     */
    public function toArray(): array
    {
        return [
            'error' => $this->errorType,
            'message' => $this->getMessage(),
            'context' => $this->context,
        ];
    }
}
