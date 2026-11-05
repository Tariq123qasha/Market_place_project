<?php

namespace App\Exceptions;

use Exception;

class WalletFrozenException extends Exception
{
    protected $message = 'المحفظة مجمدة ولا يمكنها استقبال أو إرسال أموال';
}