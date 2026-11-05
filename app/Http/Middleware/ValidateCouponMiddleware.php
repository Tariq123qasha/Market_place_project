<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ValidateCouponMiddleware
{
    /**
     * منع تخمين الأكواد عبر Rate Limiting.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'coupon-attempts:' . $request->ip();

        // الحد الأقصى 5 محاولات في الدقيقة
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->with('error', "محاولات كثيرة جداً. حاول بعد {$seconds} ثانية");
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}