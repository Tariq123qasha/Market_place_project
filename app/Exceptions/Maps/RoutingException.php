<?php

namespace App\Exceptions\Maps;

class RoutingException extends MapException
{
    public static function routeNotFound(): self
    {
        return new self('No route found between the two points.');
    }
}