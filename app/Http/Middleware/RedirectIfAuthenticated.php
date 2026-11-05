<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * توجيه المستخدم المسجل بالفعل
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();
                
                return redirect($this->redirectTo($user));
            }
        }

        return $next($request);
    }

    /**
     * تحديد وجهة التوجيه حسب نوع المستخدم
     */
    protected function redirectTo($user): string
    {
        return match($user->user_type) {
            'super_admin', 'admin' => route('admin.dashboard'),
            'branch' => route('branch.dashboard'),
            'support' => route('support.dashboard'),
            default => route('dashboard'),
        };
    }
}