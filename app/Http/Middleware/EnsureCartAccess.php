<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCartAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // ✅ الزوار (غير المسجلين) مسموح لهم بالتسوق
        if (!$user) {
            return $next($request);
        }

        // ✅ العملاء فقط (role = customer) مسموح لهم
        if ($user->hasRole('customer')) {
            return $next($request);
        }

        // ❌ أي دور آخر (admin, branch, support) → منع
        abort(403, 'السلة متاحة للعملاء فقط. أنت تستخدم حساباً إدارياً.');
    }
}