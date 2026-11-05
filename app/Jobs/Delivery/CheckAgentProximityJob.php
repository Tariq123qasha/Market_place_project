<?php

namespace App\Jobs\Delivery;

use App\Models\DeliveryTask;
use App\Notifications\Delivery\AgentApproachingNotification;
use App\Notifications\Delivery\AgentArrivedNotification;
use App\Services\Maps\MapsManager;
use App\Support\Maps\DTO\Coordinate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CheckAgentProximityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    // الحدود (كم)
    private const APPROACHING_THRESHOLD_KM = 1.0;
    private const ARRIVED_THRESHOLD_KM = 0.2;

    // مدة منع التكرار (ساعات)
    private const APPROACHING_COOLDOWN_HOURS = 1;
    private const ARRIVED_COOLDOWN_HOURS = 24;

    public function handle(MapsManager $maps): void
    {
        $startTime = microtime(true);

        // ═══════════════════════════════════════════════════════════
        // جلب المهام النشطة مع مندوب وموقع حديث
        // ═══════════════════════════════════════════════════════════
        $tasks = DeliveryTask::query()
            ->whereNotNull('agent_id')
            ->whereNotNull('delivery_lat')
            ->whereNotNull('delivery_lng')
            ->whereIn('status', [
                'accepted',
                'heading_to_warehouse',
                'at_warehouse',
                'picked_up',
                'heading_to_customer',
            ])
            ->whereHas('agent', function ($q) {
                $q->whereNotNull('last_lat')
                  ->whereNotNull('last_lng')
                  ->where('last_ping_at', '>=', now()->subMinutes(10));
            })
            ->with([
                'agent:id,last_lat,last_lng,short_name,full_name,phone',
                'customer.user:id,first_name,last_name,email,phone',
            ])
            ->limit(500)
            ->get();

        if ($tasks->isEmpty()) {
            Log::debug('CheckAgentProximityJob: no active tasks');
            return;
        }

        $processed = 0;
        $notified = 0;

        foreach ($tasks as $task) {
            try {
                $result = $this->checkProximity($task, $maps);
                $processed++;
                if ($result) $notified++;
            } catch (\Throwable $e) {
                Log::warning('Proximity check failed for task', [
                    'task_id' => $task->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $duration = round(microtime(true) - $startTime, 2);

        Log::info('CheckAgentProximityJob completed', [
            'processed' => $processed,
            'notified'  => $notified,
            'duration'  => "{$duration}s",
        ]);
    }

    /**
     * فحص القرب لمهمة واحدة
     */
    protected function checkProximity(DeliveryTask $task, MapsManager $maps): bool
    {
        $agent    = $task->agent;
        $customer = $task->customer?->user;

        if (!$agent || !$customer) {
            return false;
        }

        // ═══════════════════════════════════════════════════════════
        // حساب المسافة
        // ═══════════════════════════════════════════════════════════
        try {
            $agentPoint = new Coordinate((float) $agent->last_lat, (float) $agent->last_lng);
            $destPoint  = new Coordinate((float) $task->delivery_lat, (float) $task->delivery_lng);

            $distance = $maps->distance($agentPoint, $destPoint);
            $km = $distance->distanceKm;
        } catch (\Throwable $e) {
            Log::warning('Distance calculation failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
            return false;
        }

        // ═══════════════════════════════════════════════════════════
        // وصل (200 م)
        // ═══════════════════════════════════════════════════════════
        if ($km <= self::ARRIVED_THRESHOLD_KM) {
            $key = "agent_arrived:task:{$task->id}";

            if (!Cache::has($key)) {
                try {
                    $customer->notify(new AgentArrivedNotification($task, $km));
                    Cache::put($key, true, now()->addHours(self::ARRIVED_COOLDOWN_HOURS));

                    Log::info('📲 Arrived notification sent', [
                        'task_id'    => $task->id,
                        'customer'   => $customer->id,
                        'distance_km' => round($km, 3),
                    ]);

                    return true;
                } catch (\Throwable $e) {
                    Log::warning('Failed to send arrived notification', [
                        'task_id' => $task->id,
                        'error'   => $e->getMessage(),
                    ]);
                }
            }
            return false;
        }

        // ═══════════════════════════════════════════════════════════
        // اقترب (1 كم)
        // ═══════════════════════════════════════════════════════════
        if ($km <= self::APPROACHING_THRESHOLD_KM) {
            $key = "agent_approaching:task:{$task->id}";

            if (!Cache::has($key)) {
                try {
                    $customer->notify(new AgentApproachingNotification($task, $km));
                    Cache::put($key, true, now()->addHours(self::APPROACHING_COOLDOWN_HOURS));

                    Log::info('📲 Approaching notification sent', [
                        'task_id'    => $task->id,
                        'customer'   => $customer->id,
                        'distance_km' => round($km, 3),
                    ]);

                    return true;
                } catch (\Throwable $e) {
                    Log::warning('Failed to send approaching notification', [
                        'task_id' => $task->id,
                        'error'   => $e->getMessage(),
                    ]);
                }
            }
        }

        return false;
    }
}
