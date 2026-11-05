<?php

namespace App\Exceptions;

use Exception;

class UserManagementException extends Exception
{
    /**
     * رمز الحالة HTTP المناسب.
     */
    protected int $statusCode = 422;

    public function __construct(string $message = '', int $statusCode = 422)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * عرض الخطأ في الواجهة (رسالة عربية واضحة).
     */
    public function render($request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
            ], $this->statusCode);
        }

        return back()->withErrors(['error' => $this->getMessage()]);
    }
}