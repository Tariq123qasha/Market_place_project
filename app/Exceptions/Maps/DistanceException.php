<?php

namespace App\Exceptions\Maps;

class DistanceException extends MapException
{
    public static function invalidPoints(): self
    {
        return new self('Origin or destination point is invalid.');
    }
}