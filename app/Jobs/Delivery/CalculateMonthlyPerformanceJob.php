<?php

namespace App\Jobs\Delivery;

use App\Models\DeliveryAgent;
use App\Services\Delivery\DeliveryPerformanceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * CalculateMonthlyPerformanceJob — snapshot شهري للأداء.
 *
 * يُشغّل في أول يوم من كل شهر.
 */
class CalculateMonthlyPerformanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 900;

    public function handle(DeliveryPerformanceService $performanceService): void
    {
        $from = now()->subMonth()->startOfMonth()->toDateString();
        $to = now()->subMonth()->endOfMonth()->toDateString();
        $monthKey = now()->subMonth()->format('Y-m');

        $processed = 0;

        DeliveryAgent::query()
            ->where('status', 'active')
            ->orWhereNotNull('total_deliveries')
            ->chunkById(50, function ($agents) use ($performanceService, $from, $to, $monthKey, &$processed) {
                foreach ($agents as $agent) {
                    try {
                        $stats = $performanceService->calculateStats($agent, $from, $to);

                        $snapshots = $agent->monthly_snapshots ?? [];
                        $snapshots[$monthKey] = $stats;
                        $agent->update(['monthly_snapshots' => $snapshots]);

                        $processed++;
                    } catch (\Throwable $e) {
                        Log::error('Monthly performance failed', [
                            'agent_id' => $agent->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        Log::info('Monthly performance snapshot completed', [
            'month' => $monthKey,
            'agents_processed' => $processed,
        ]);
    }
}