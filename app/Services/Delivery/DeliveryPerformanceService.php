<?php

namespace App\Services\Delivery;

use App\Models\DeliveryAgent;
use App\Models\DeliveryTask;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * DeliveryPerformanceService — الأداء والإحصاءات.
 */
class DeliveryPerformanceService
{
    public function updateDaily(DeliveryAgent $agent, ?string $date = null): array
    {
        $date = $date ?? today()->toDateString();

        $tasks = DeliveryTask::where('agent_id', $agent->id)
            ->whereDate('created_at', $date);

        $stats = [
            'date'              => $date,
            'total_tasks'       => (clone $tasks)->count(),
            'delivered'         => (clone $tasks)->where('status', 'delivered')->count(),
            'failed'            => (clone $tasks)->where('status', 'failed')->count(),
            'rto'               => (clone $tasks)->where('is_rto', true)->count(),
            'self_assigned'     => (clone $tasks)->where('assignment_method', 'self')->count(),
            'avg_minutes'       => (clone $tasks)->where('status', 'delivered')->avg('total_minutes') ?? 0,
            'sla_breached'      => (clone $tasks)->where('sla_breached', true)->count(),
            'commission_total'  => (clone $tasks)->sum(DB::raw('base_commission + bonus_commission')),
        ];

        $stats['success_rate'] = $stats['total_tasks'] > 0
            ? round(($stats['delivered'] / $stats['total_tasks']) * 100, 2)
            : 0;

        // تحديث snapshot على المندوب
        $snapshots = $agent->monthly_snapshots ?? [];
        $monthKey = substr($date, 0, 7); // YYYY-MM
        $snapshots[$monthKey] = array_merge(
            $snapshots[$monthKey] ?? [],
            ['last_daily' => $stats],
        );
        $agent->update(['monthly_snapshots' => $snapshots]);

        Cache::forget("agent:{$agent->id}:performance");

        return $stats;
    }

    public function calculateStats(DeliveryAgent $agent, string $from, string $to): array
    {
        $cacheKey = "agent:{$agent->id}:performance:{$from}:{$to}";

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($agent, $from, $to) {
            $tasks = DeliveryTask::where('agent_id', $agent->id)
                ->whereBetween('created_at', [$from, $to]);

            $total = (clone $tasks)->count();
            $delivered = (clone $tasks)->where('status', 'delivered')->count();

            return [
                'total'           => $total,
                'delivered'       => $delivered,
                'failed'          => (clone $tasks)->where('status', 'failed')->count(),
                'rto'             => (clone $tasks)->where('is_rto', true)->count(),
                'success_rate'    => $total > 0 ? round(($delivered / $total) * 100, 2) : 0,
                'avg_minutes'     => (clone $tasks)->where('status', 'delivered')->avg('total_minutes') ?? 0,
                'on_time_rate'    => $delivered > 0
                    ? round(((clone $tasks)->where('status', 'delivered')->where('sla_breached', false)->count() / $delivered) * 100, 2)
                    : 0,
                'commission'      => (clone $tasks)->sum(DB::raw('base_commission + bonus_commission')),
                'self_assigned'   => (clone $tasks)->where('assignment_method', 'self')->count(),
            ];
        });
    }

    public function getRanking(string $from, string $to, int $limit = 10): array
    {
        return Cache::remember("delivery:ranking:{$from}:{$to}", now()->addMinutes(15), function () use ($from, $to, $limit) {
            return DeliveryAgent::query()
                ->select('delivery_agents.*')
                ->selectSub(function ($q) use ($from, $to) {
                    $q->from('delivery_tasks')
                        ->whereColumn('delivery_tasks.agent_id', 'delivery_agents.id')
                        ->whereBetween('created_at', [$from, $to])
                        ->where('status', 'delivered')
                        ->selectRaw('count(*)');
                }, 'delivered_count')
                ->orderByDesc('delivered_count')
                ->take($limit)
                ->get()
                ->map(fn($agent) => [
                    'agent_id'        => $agent->id,
                    'name'            => $agent->short_name ?: $agent->full_name,
                    'rating'          => $agent->rating_avg,
                    'delivered_count' => (int) $agent->delivered_count,
                    'total_deliveries'=> $agent->total_deliveries,
                ])
                ->toArray();
        });
    }
}