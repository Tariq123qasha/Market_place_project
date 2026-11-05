<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyDynamicConfig
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            // تطبيق اللغة
            $locale = $this->settingsService->get('general', 'default_language', 'ar');
            if ($locale && in_array($locale, ['ar', 'en'])) {
                app()->setLocale($locale);
            }

            // تطبيق المنطقة الزمنية
            $timezone = $this->settingsService->get('general', 'timezone', 'Asia/Riyadh');
            if ($timezone) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }
        } catch (\Exception $e) {
            // تجاهل بصمت قبل اكتمال الإعدادات
        }

        return $next($request);
    }
}