<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // تجاهل مسارات الأدمن والـ API الداخلية
        if ($request->is('admin/*') || $request->is('_debugbar/*')) {
            return $next($request);
        }

        $maintenanceMode = $this->settingsService->get('general', 'maintenance_mode', false);

        if (!$maintenanceMode) {
            return $next($request);
        }

        // السماح للمشرفين
        if (auth()->check() && auth()->user()->isAdmin()) {
            return $next($request);
        }

        // السماح لـ IPs محددة
        $allowedIps = array_filter(array_map(
            'trim',
            explode(',', $this->settingsService->get('general', 'maintenance_allowed_ips', '') ?? '')
        ));

        if (!empty($allowedIps) && in_array($request->ip(), $allowedIps)) {
            return $next($request);
        }

        return response()->view('maintenance', [
            'message' => $this->settingsService->get('general', 'maintenance_message', 'المنصة قيد الصيانة حالياً، سنعود قريباً'),
        ], 503);
    }
}