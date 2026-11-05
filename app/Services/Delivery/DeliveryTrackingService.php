<?php

namespace App\Services\Delivery;
use App\Models\DeliveryAgent;      // ← ✅ أضف هذا
use App\Models\DeliveryAgentLocation;
use App\Models\DeliveryTask;
use App\Services\Maps\MapsManager;
use App\Support\Maps\DTO\Coordinate;
use Illuminate\Support\Facades\Cache;

/**
 * DeliveryTrackingService — التتبع المباشر.
 */
class DeliveryTrackingService
{
    public function __construct(
        protected MapsManager $maps,
    ) {}

    /**
     * تسجيل نقطة GPS.
     */
    public function record(DeliveryTask $task, float $lat, float $lng, array $meta = []): DeliveryAgentLocation
    {
        $location = DeliveryAgentLocation::create([
            'agent_id'        => $task->agent_id,
            'task_id'         => $task->id,
            'lat'             => $lat,
            'lng'             => $lng,
            'accuracy_m'      => $meta['accuracy'] ?? null,
            'speed_kmh'       => $meta['speed'] ?? null,
            'heading'         => $meta['heading'] ?? null,
            'battery_percent' => $meta['battery'] ?? null,
            'source'          => $meta['source'] ?? 'gps',
            'recorded_at'     => now(),
        ]);

        // تحديث cache الموقع الحالي
        if ($task->agent) {
            $task->agent->update([
                'last_lat'     => $lat,
                'last_lng'     => $lng,
                'last_ping_at' => now(),
            ]);

            Cache::put(
                "agent:{$task->agent_id}:location",
                ['lat' => $lat, 'lng' => $lng, 'at' => now()->timestamp],
                now()->addMinutes(5),
            );
        }

        return $location;
    }

    /**
     * الحصول على بيانات التتبع المباشر لمهمة.
     */
    /**
 * الحصول على بيانات التتبع المباشر لمهمة
 */
public function getLiveData(DeliveryTask $task): array
{
    $agent = $task->agent;

    // ═══════════════════════════════════════════════════════════
    // معلومات المهمة الأساسية
    // ═══════════════════════════════════════════════════════════
    $taskInfo = [
        'id'           => $task->id,
        'number'       => $task->task_number,
        'status'       => $task->status->value,
        'status_label' => $task->status->label(),
        'status_color' => $task->status->color(),
        'status_icon'  => $task->status->icon(),
        'is_terminal'  => $task->status->isTerminal(),
        'updated_at'   => $task->updated_at?->toIso8601String(),
    ];

    // ═══════════════════════════════════════════════════════════
    // 1. المهمة انتهت (delivered / cancelled / rto)
    // ═══════════════════════════════════════════════════════════
    if ($task->status->isTerminal()) {
        return [
            'available' => false,
            'completed' => true,
            'task'      => $taskInfo,
            'message'   => $task->status->value === 'delivered'
                ? '🎉 تم تسليم طلبك بنجاح. شكراً لك!'
                : 'انتهت رحلة الطلب.',
        ];
    }

    // ═══════════════════════════════════════════════════════════
    // 2. لا يوجد مندوب بعد
    // ═══════════════════════════════════════════════════════════
    if (!$agent) {
        return [
            'available' => false,
            'waiting'   => true,
            'task'      => $taskInfo,
            'message'   => 'جاري تعيين مندوب لطلبك...',
        ];
    }

    // ═══════════════════════════════════════════════════════════
    // 3. المندوب موجود لكن لم يُرسل موقعه بعد
    // ═══════════════════════════════════════════════════════════
    if (!$agent->last_lat || !$agent->last_lng) {
        return [
            'available'        => false,
            'waiting_location' => true,
            'task'             => $taskInfo,
            'agent'            => $this->formatAgent($agent),
            'message'          => 'جاري تحديد موقع المندوب...',
        ];
    }

    // ═══════════════════════════════════════════════════════════
    // 4. الحالة الطبيعية: مندوب بموقع معروف
    // ═══════════════════════════════════════════════════════════
    $agentPoint  = new Coordinate((float) $agent->last_lat, (float) $agent->last_lng);
    $destination = new Coordinate((float) $task->delivery_lat, (float) $task->delivery_lng);

    $distance = $this->maps->distance($agentPoint, $destination);

    // جلب موقع المستودع
    $origin = null;
    if ($task->pickup_warehouse_id) {
        $warehouse = \App\Models\Warehouse::find($task->pickup_warehouse_id);

        if ($warehouse && $warehouse->latitude && $warehouse->longitude) {
            $origin = [
                'lat'  => (float) $warehouse->latitude,
                'lng'  => (float) $warehouse->longitude,
                'name' => $warehouse->name,
            ];
        }
    }

    // Snapshot العنوان
    $snapshot = $task->delivery_address_snapshot ?? [];

    return [
        'available' => true,
        'task'      => $taskInfo,

        'agent' => $this->formatAgent($agent),

        'location' => [
            'lat'           => round($agentPoint->latitude, 7),
            'lng'           => round($agentPoint->longitude, 7),
            'updated_at'    => $agent->last_ping_at?->toIso8601String(),
            'updated_human' => $agent->last_ping_at?->diffForHumans() ?? 'الآن',
            'is_recent'     => $agent->last_ping_at && $agent->last_ping_at->diffInMinutes(now()) < 5,
        ],

        'origin' => $origin,

        'destination' => [
            'lat'      => round($destination->latitude, 7),
            'lng'      => round($destination->longitude, 7),
            'city'     => data_get($snapshot, 'city'),
            'district' => data_get($snapshot, 'district'),
            'street'   => data_get($snapshot, 'street'),
        ],

        'route' => [
            'distance_km'     => round($distance->distanceKm, 2),
            'distance_meters' => (int) $distance->getDistanceMeters(),
            'eta_minutes'     => $distance->durationMinutes,
            'eta_seconds'     => $distance->getDurationSeconds(),
            'provider'        => $distance->provider,
        ],
    ];
}

/**
 * تنسيق بيانات المندوب
 */
protected function formatAgent(DeliveryAgent $agent): array
{
    return [
        'name'         => $agent->short_name ?: $agent->full_name,
        'full_name'    => $agent->full_name,
        'phone_display' => $this->maskPhone($agent->phone),
        'phone_full'   => $agent->phone,
        'whatsapp'     => $agent->whatsapp,
        'rating'       => round((float) $agent->rating_avg, 1),
        'rating_count' => (int) $agent->rating_count,
        'avatar'       => $agent->avatar_url,
        'vehicle'      => $agent->vehicle,
    ];
}

    /**
     * توليد رابط تتبع عام.
     */
    public function generateTrackingLink(DeliveryTask $task): string
    {
        if (!$task->tracking_token) {
            $task->update([
                'tracking_token'      => hash('sha256', $task->id . microtime() . config('app.key')),
                'tracking_expires_at' => now()->addDays(7),
            ]);
        }

        return route('delivery.track.public', ['token' => $task->tracking_token]);
    }

    /**
     * جلب بيانات التتبع عبر token (عام — بدون auth).
     */
    public function getByToken(string $token): ?DeliveryTask
    {
        $task = DeliveryTask::where('tracking_token', $token)
            ->where('tracking_expires_at', '>', now())
            ->first();

        if ($task) {
            $task->increment('tracking_views');
            $task->update(['tracking_last_viewed_at' => now()]);
        }

        return $task;
    }

    protected function maskPhone(string $phone): string
    {
        if (strlen($phone) < 7) return $phone;
        return substr($phone, 0, 4) . '***' . substr($phone, -3);
    }
}