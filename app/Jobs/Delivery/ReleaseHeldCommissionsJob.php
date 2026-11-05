<?php

namespace App\Jobs\Delivery;

use App\Models\DeliveryAgent;
use App\Services\Delivery\DeliveryCommissionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ReleaseHeldCommissionsJob — تحرير العمولات المعلقة.
 *
 * يُشغّل يومياً — يحرر العمولات التي تجاوزت فترة الاحتفاظ.
 */
class ReleaseHeldCommissionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function handle(DeliveryCommissionService $commissionService): void
    {
        $totalReleased = 0;
        $totalAgents = 0;

        DeliveryAgent::query()
            ->where('status', 'active')
            ->chunkById(100, function ($agents) use ($commissionService, &$totalReleased, &$totalAgents) {
                foreach ($agents as $agent) {
                    try {
                        $released = $commissionService->releaseHeldCommissions($agent);
                        if ($released > 0) {
                            $totalReleased += $released;
                            $totalAgents++;
                        }
                    } catch (\Throwable $e) {
                        Log::error('Commission release failed for agent', [
                            'agent_id' => $agent->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        Log::info('ReleaseHeldCommissions completed', [
            'agents_processed' => $totalAgents,
            'commissions_released' => $totalReleased,
        ]);
    }
}