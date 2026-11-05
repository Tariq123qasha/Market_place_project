<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifiedEmail
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && !auth()->user()->isEmailVerified()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'يرجى التحقق من بريدك الإلكتروني أولاً'], 403);
            }
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}