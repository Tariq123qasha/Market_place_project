<?php

namespace App\Http\Middleware\Delivery;

use App\Enums\Delivery\AgentStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgentIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isDeliveryAgent()) {
            abort(403, 'هذه الصفحة مخصصة للمندوبين فقط.');
        }

        $agent = $user->deliveryAgent;

        if (!$agent) {
            abort(403, 'لم يتم إنشاء ملف المندوب. تواصل مع الإدارة.');
        }

        if ($agent->status !== AgentStatus::ACTIVE) {
            return match ($agent->status) {
                AgentStatus::SUSPENDED   => redirect()->route('agent.suspended'),
                AgentStatus::ON_LEAVE    => redirect()->route('agent.on-leave'),
                AgentStatus::BLACKLISTED,
                AgentStatus::TERMINATED  => abort(403, 'حسابك موقوف. تواصل مع الإدارة.'),
            };
        }

        return $next($request);
    }
}