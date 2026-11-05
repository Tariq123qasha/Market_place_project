<?php

namespace App\Http\Middleware\Delivery;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgentKycVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $agent = $request->user()?->deliveryAgent;

        if (!$agent || $agent->kyc_status !== 'verified') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب إكمال توثيق الحساب (KYC) أولاً.',
                    'kyc_status' => $agent?->kyc_status,
                ], 403);
            }

            return redirect()->route('agent.profile.edit')
                ->with('warning', 'يجب إكمال توثيق الحساب أولاً.');
        }

        return $next($request);
    }
}