<?php

namespace App\Exceptions\Maps;

class GeocodingException extends MapException
{
    public static function addressNotFound(string $address): self
    {
        return new self("Address not found: {$address}");
    }

    public static function invalidCoordinates(float $lat, float $lng): self
    {
        return new self("Invalid coordinates: ({$lat}, {$lng})");
    }
}