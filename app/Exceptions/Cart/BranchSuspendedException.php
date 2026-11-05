<?php

namespace App\Exceptions\Cart;

class BranchSuspendedException extends CartException
{
    public static function make(?string $branchName = null): self
    {
        $message = $branchName
            ? "متجر {$branchName} غير متاح حالياً. الرجاء إزالة منتجاته من السلة."
            : 'هذا الفرع غير متاح حالياً.';

        return new self($message);
    }
}<?php

namespace App\Exceptions\Cart;

class BranchSuspendedException extends CartException
{
    public static function make(?string $branchName = null): self
    {
        $message = $branchName
            ? "متجر {$branchName} غير متاح حالياً. الرجاء إزالة منتجاته من السلة."
            : 'هذا الفرع غير متاح حالياً.';

        return new self($message);
    }
}<?php

namespace App\Exceptions\Cart;

class BranchSuspendedException extends CartException
{
    public static function make(?string $branchName = null): self
    {
        $message = $branchName
            ? "متجر {$branchName} غير متاح حالياً. الرجاء إزالة منتجاته من السلة."
            : 'هذا الفرع غير متاح حالياً.';

        return new self($message);
    }
}