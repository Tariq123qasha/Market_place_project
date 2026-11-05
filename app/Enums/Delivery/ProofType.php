<?php

namespace App\Enums\Delivery;

enum ProofType: string
{
    case SIGNATURE       = 'signature';
    case PHOTO           = 'photo';
    case OTP             = 'otp';
    case ID_VERIFICATION = 'id_verification';
    case QR_SCAN         = 'qr_scan';
    case NEIGHBOR        = 'neighbor';
    case COMPANY         = 'company';

    public function label(): string
    {
        return match($this) {
            self::SIGNATURE       => 'توقيع',
            self::PHOTO           => 'صورة',
            self::OTP             => 'رمز OTP',
            self::ID_VERIFICATION => 'تحقق هوية',
            self::QR_SCAN         => 'مسح QR',
            self::NEIGHBOR        => 'تسليم لجار',
            self::COMPANY         => 'تسليم لشركة',
        };
    }
}