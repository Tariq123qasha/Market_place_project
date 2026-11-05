<?php

namespace App\Exceptions;

use Exception;

class InsufficientBalanceException extends Exception
{
    protected $message = 'الرصيد غير كافٍ لإتمام العملية';
}