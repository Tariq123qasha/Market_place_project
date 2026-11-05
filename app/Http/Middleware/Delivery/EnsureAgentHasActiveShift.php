<?php

namespace App\Http\Middleware\Delivery;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureAgentHasActiveShift — التحقق من وجود وردية نشطة.
 *
 * يُستخدم في:
 *  - تغيير الحالة إلى Online.
 *  - قبول مهام جديدة.
 *
 * لا يُستخدم في:
 *  - عرض المهام الحالية.
 *  - إنهاء المهام الحالية.
 */
class EnsureAgentHasActiveShift
{
    public function handle(Request $request, Closure $next): Response
    {
        $agent = $request->user()?->deliveryAgent;

        if (!$agent || !$agent->in_shift) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يجب بدء وردية أولاً.',
                    'action'  => 'start_shift',
                ], 422);
            }

            return redirect()->route('agent.shifts.index')
                ->with('warning', 'يرجى بدء الوردية أولاً.');
        }

        return $next($request);
    }
}