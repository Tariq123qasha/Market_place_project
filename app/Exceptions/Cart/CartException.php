<?php

namespace App\Exceptions\Cart;

use Exception;

class CartException extends Exception
{
    public static function notWritable(string $status): self
    {
        return new self("السلة في حالة ({$status}) ولا يمكن التعديل عليها.");
    }

    public static function empty(): self
    {
        return new self('السلة فارغة.');
    }
}