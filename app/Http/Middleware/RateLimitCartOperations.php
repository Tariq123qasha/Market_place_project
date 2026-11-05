<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RateLimitCartOperations
{
    public function __construct(protected RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next, int $maxAttempts = 20): Response
    {
        $key = 'cart-ops:' . ($request->user()?->id ?? $request->ip());

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->limiter->availableIn($key);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "لقد تجاوزت الحد الأقصى للعمليات. حاول بعد {$retryAfter} ثانية.",
                ], 429);
            }

            return back()->with('error', "لقد تجاوزت الحد الأقصى للعمليات. حاول بعد {$retryAfter} ثانية.");
        }

        $this->limiter->hit($key, 60);

        return $next($request);
    }
}