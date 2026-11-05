<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockIpAddress
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $blockedIps = $this->settingsService->get('security', 'blocked_ips', []);

        if (!empty($blockedIps) && in_array($request->ip(), (array) $blockedIps)) {
            abort(403, 'تم حظر عنوان IP الخاص بك');
        }

        return $next($request);
    }
}