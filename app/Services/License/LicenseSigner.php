<?php

namespace App\Services\License;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

class LicenseSigner
{
    /**
     * مسار المفتاح العام.
     */
    protected string $publicKeyPath;

    /**
     * خوارزمية التوقيع.
     */
    protected string $algorithm;

    public function __construct()
    {
        $this->publicKeyPath = config('license.public_key_path');
        $this->algorithm = config('license.algorithm', 'RS256');
    }

    /**
     * فك تشفير JWT والتحقق من التوقيع.
     *
     * @throws RuntimeException
     */
    public function verify(string $jwt): array
    {
        try {
            $publicKey = $this->getPublicKey();
            $decoded = JWT::decode($jwt, new Key($publicKey, $this->algorithm));

            return (array) $decoded;
        } catch (\Firebase\JWT\ExpiredException $e) {
            throw new RuntimeException('التوقيع منتهي الصلاحية: ' . $e->getMessage());
        } catch (\Firebase\JWT\SignatureInvalidException $e) {
            throw new RuntimeException('توقيع غير صالح: ' . $e->getMessage());
        } catch (\Exception $e) {
            throw new RuntimeException('فشل التحقق من التوقيع: ' . $e->getMessage());
        }
    }

    /**
     * قراءة المفتاح العام.
     *
     * @throws RuntimeException
     */
    protected function getPublicKey(): string
    {
        if (!file_exists($this->publicKeyPath)) {
            throw new RuntimeException(
                'المفتاح العام غير موجود في: ' . $this->publicKeyPath
            );
        }

        $key = file_get_contents($this->publicKeyPath);
        if (empty($key)) {
            throw new RuntimeException('المفتاح العام فارغ أو تالف.');
        }

        return $key;
    }

    /**
     * هل المفتاح العام جاهز؟
     */
    public function keysExist(): bool
    {
        return file_exists($this->publicKeyPath);
    }
}
