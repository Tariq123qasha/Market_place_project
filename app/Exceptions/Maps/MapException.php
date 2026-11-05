<?php

namespace App\Exceptions\Maps;

use RuntimeException;

class MapException extends RuntimeException
{
    public static function providerUnavailable(string $provider): self
    {
        return new self("Map provider [{$provider}] is unavailable or not configured.");
    }

    public static function apiError(string $provider, string $message): self
    {
        return new self("Map provider [{$provider}] error: {$message}");
    }

    public static function rateLimited(string $provider): self
    {
        return new self("Map provider [{$provider}] rate limit exceeded.");
    }
}