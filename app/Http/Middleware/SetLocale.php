<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * تعيين لغة التطبيق
     */
    public function handle(Request $request, Closure $next): Response
    {
        // التحقق من اللغة في الجلسة
        if (session()->has('locale')) {
            App::setLocale(session()->get('locale'));
        }
        // التحقق من لغة المستخدم المسجل
        elseif (auth()->check() && auth()->user()->preferred_language) {
            App::setLocale(auth()->user()->preferred_language);
        }
        // التحقق من رأس Accept-Language
        elseif ($request->header('Accept-Language')) {
            $locale = substr($request->header('Accept-Language'), 0, 2);
            if (in_array($locale, ['ar', 'en'])) {
                App::setLocale($locale);
            }
        }

        return $next($request);
    }
}