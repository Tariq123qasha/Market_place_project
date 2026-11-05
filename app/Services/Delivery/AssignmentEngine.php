<?php

namespace App\Services\Delivery;

use App\Enums\Delivery\AgentStatus;
use App\Enums\Delivery\AvailabilityState;
use App\Enums\Delivery\TaskStatus;
use App\Enums\Delivery\WorkloadState;
use App\Exceptions\Delivery\AssignmentException;
use Illuminate\Support\Facades\Cache;
use App\Models\DeliveryAgent;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskLog;
use App\Services\Maps\MapsManager;
use App\Support\Maps\DTO\Coordinate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AssignmentEngine — محرك الإسناد الثلاثي.
 *
 * يدعم:
 *  - الإسناد اليدوي (Admin)
 *  - الإسناد التلقائي (System)
 *  - الإسناد الذاتي (Agent)
 */
class AssignmentEngine
{
    public function __construct(
        protected MapsManager $maps,
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 1) الإسناد التلقائي
    // ═══════════════════════════════════════════════════════════════

    public function autoAssign(DeliveryTask $task): ?DeliveryAgent
    {
        $task = DeliveryTask::lockForUpdate()->find($task->id);
        if (!$task || $task->status->isTerminal()) return null;
// ═══════════════════════════════════════════════════════════════
// ✅ 1. تحقق من تفعيل الإسناد التلقائي
// ═══════════════════════════════════════════════════════════════
$autoAssignEnabled = (bool) config('delivery.auto_assign_enabled', true);

if (!$autoAssignEnabled) {
    \Log::info('Auto-assign disabled — skipped', ['task_id' => $task->id]);
    return null;
}

// ═══════════════════════════════════════════════════════════════
// ✅ 2. تجنّب إعادة العرض إذا كان هناك عرض ساري (لمنع التكرار)
// ═══════════════════════════════════════════════════════════════
if ($task->status === TaskStatus::OFFERED_TO_AGENT
    && $task->current_offer_expires_at
    && $task->current_offer_expires_at->isFuture()
) {
    \Log::info('Auto-assign skipped — active offer exists', [
        'task_id' => $task->id,
        'agent_id' => $task->current_offered_agent_id,
        'expires_at' => $task->current_offer_expires_at,
    ]);
    return null;
}
        if ($task->status === TaskStatus::OFFERED_TO_AGENT
            && $task->current_offer_expires_at
            && $task->current_offer_expires_at->isFuture()
        ) {
            // عرض قائم — لا نتدخل
            return null;
        }

        // البحث عن مرشحين
        $candidates = $this->findCandidatesForAuto($task);
        if ($candidates->isEmpty()) {
            Log::info('Auto-assign: لا يوجد مندوبون', ['task_id' => $task->id]);
            return null;
        }

        $chosen = $candidates->first();
        $this->offerTo($task, $chosen, 'auto');

        return $chosen;
    }

   protected function findCandidatesForAuto(DeliveryTask $task): Collection
{
    $deliveryPoint = new Coordinate(
        (float) $task->delivery_lat,
        (float) $task->delivery_lng,
    );

    // ═══════════════════════════════════════════════════════════════
    // 1. جلب المندوبين المؤهّلين أساسياً
    // ═══════════════════════════════════════════════════════════════
    $agents = DeliveryAgent::query()
        ->where('status', AgentStatus::ACTIVE->value)
        ->where('presence', AvailabilityState::ONLINE->value)
        ->where('workload', WorkloadState::AVAILABLE->value)
        ->where('in_shift', true)
        ->whereColumn('current_load', '<', 'daily_limit')
        ->with(['zones', 'user'])
        ->get();

    if ($agents->isEmpty()) {
        \Log::info('Auto-assign: لا يوجد مندوبون متاحون', ['task_id' => $task->id]);
        return collect();
    }

    // ═══════════════════════════════════════════════════════════════
    // 2. ✅ فلترة صارمة: فقط من يغطي منطقة العميل
    // ═══════════════════════════════════════════════════════════════
    $inZone = $agents->filter(function (DeliveryAgent $agent) use ($task) {
        return $this->agentCoversTask($agent, $task);
    });

    // ═══════════════════════════════════════════════════════════════
    // 3. ✅ إذا لا يوجد مندوب يغطي — لا نُسند لأحد
    //    (بدلاً من fallback خاطئ لكل المندوبين)
    // ═══════════════════════════════════════════════════════════════
    if ($inZone->isEmpty()) {
        \Log::warning('Auto-assign: لا يوجد مندوب في التغطية', [
            'task_id'   => $task->id,
            'task_lat'  => $task->delivery_lat,
            'task_lng'  => $task->delivery_lng,
            'task_city' => data_get($task->delivery_address_snapshot, 'city'),
            'agents_checked' => $agents->count(),
        ]);

        // ✅ إشعار الإدارة للمراجعة اليدوية
        try {
            $admins = \App\Models\User::whereIn('user_type', ['super_admin', 'admin'])->get();
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\Delivery\DeliveryTaskEscalatedNotification($task));
            }
        } catch (\Throwable $e) {
            \Log::warning('Escalation notification failed', ['error' => $e->getMessage()]);
        }

        return collect();
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. حساب Score وترتيب
    // ═══════════════════════════════════════════════════════════════
    $scored = $inZone->map(function (DeliveryAgent $agent) use ($task, $deliveryPoint) {
        return [
            'agent' => $agent,
            'score' => $this->calculateScore($agent, $task, $deliveryPoint),
        ];
    });

    return $scored->sortByDesc('score.total')
        ->pluck('agent')
        ->values();
}

    // ═══════════════════════════════════════════════════════════════
    // 2) الإسناد اليدوي (Admin)
    // ═══════════════════════════════════════════════════════════════

    /**
     * إرجاع أفضل N مندوبين (لعرضهم للمشرف).
     */
    public function suggestAgents(DeliveryTask $task, int $limit = 3): Collection
    {
        $deliveryPoint = new Coordinate($task->delivery_lat, $task->delivery_lng);

        $agents = DeliveryAgent::query()
            ->where('status', AgentStatus::ACTIVE->value)
            ->with(['zones', 'user'])
            ->get();

        return $agents
            ->map(fn($a) => [
                'agent'   => $a,
                'score'   => $this->calculateScore($a, $task, $deliveryPoint),
                'reason'  => $this->generateReason($a, $task),
            ])
            ->sortByDesc('score.total')
            ->take($limit)
            ->values();
    }

    /**
     * إسناد يدوي مباشر (يتخطى العرض).
     */
    public function manualAssign(DeliveryTask $task, DeliveryAgent $agent, int $adminId): DeliveryTask
    {
        return DB::transaction(function () use ($task, $agent, $adminId) {
            $task = DeliveryTask::lockForUpdate()->findOrFail($task->id);

            $task->update([
                'agent_id'                   => $agent->id,
                'assignment_method'          => 'manual',
                'assigned_by'                => $adminId,
                'assigned_at'                => now(),
                'status'                     => TaskStatus::ASSIGNED->value,
                'current_offered_agent_id'   => null,
                'current_offer_expires_at'   => null,
            ]);

            $this->logAssignment($task, $agent, 'manual');

            event(new \App\Events\Delivery\DeliveryTaskAssigned($task, $agent->id, 'manual'));

            return $task->fresh();
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // 3) الإسناد الذاتي (Agent)
    // ═══════════════════════════════════════════════════════════════

    public function selfAssign(DeliveryTask $task, DeliveryAgent $agent): DeliveryTask
    {
        $this->validateSelfAssign($task, $agent);

        return DB::transaction(function () use ($task, $agent) {
            $task = DeliveryTask::lockForUpdate()->findOrFail($task->id);

            if ($task->agent_id !== null || $task->status === TaskStatus::ACCEPTED) {
                throw AssignmentException::taskAlreadyOffered();
            }

            $task->update([
                'agent_id'             => $agent->id,
                'assignment_method'    => 'self',
                'assigned_at'          => now(),
                'accepted_at'          => now(),
                'status'               => TaskStatus::ACCEPTED->value,
                'current_offered_agent_id' => null,
                'current_offer_expires_at' => null,
            ]);

            $agent->increment('current_load');

            $this->logAssignment($task, $agent, 'self');

            event(new \App\Events\Delivery\DeliveryTaskAssigned($task, $agent->id, 'self'));

            return $task->fresh();
        });
    }

    public function validateSelfAssign(DeliveryTask $task, DeliveryAgent $agent): void
    {
        if (!$agent->status->canReceiveTasks()) {
            throw AssignmentException::agentBusy();
        }

        if ($agent->presence !== AvailabilityState::ONLINE) {
            throw AssignmentException::agentOffline();
        }

        if (!$agent->in_shift) {
            throw AssignmentException::agentNotInShift();
        }

        // الحد اليومي
        $dailyLimit = config('delivery.max_self_assign_daily', 30);
        $todaySelfAssigns = $agent->tasks()
            ->where('assignment_method', 'self')
            ->whereDate('created_at', today())
            ->count();

        if ($todaySelfAssigns >= $dailyLimit) {
            throw AssignmentException::agentReachedDailyLimit();
        }

        // الحد المتزامن
        $concurrentLimit = config('delivery.max_concurrent_tasks', 5);
        if ($agent->current_load >= $concurrentLimit) {
            throw AssignmentException::agentReachedConcurrentLimit();
        }

        // التغطية
        if (!$this->agentCoversTask($agent, $task)) {
            throw AssignmentException::agentOutsideZone();
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 4) عرض المهمة على مندوب
    // ═══════════════════════════════════════════════════════════════

   public function offerTo(DeliveryTask $task, DeliveryAgent $agent, string $method = 'auto'): void
{
    $ttl = (int) config('delivery.offer_timeout_seconds', 300);

    // ═══════════════════════════════════════════════════════════════
    // ✅ 1. حماية: إذا كان هناك عرض ساري لنفس المندوب — لا تكرر
    // ═══════════════════════════════════════════════════════════════
    if ($task->current_offered_agent_id === $agent->id
        && $task->current_offer_expires_at
        && $task->current_offer_expires_at->isFuture()
    ) {
        \Log::info('Offer skipped — same agent has active offer', [
            'task_id' => $task->id,
            'agent_id' => $agent->id,
        ]);
        return;
    }

    // ═══════════════════════════════════════════════════════════════
    // ✅ 2. حماية: إذا كان هناك عرض ساري لمندوب آخر — لا تُزعج هذا
    // ═══════════════════════════════════════════════════════════════
    if ($task->current_offered_agent_id
        && $task->current_offered_agent_id !== $agent->id
        && $task->current_offer_expires_at
        && $task->current_offer_expires_at->isFuture()
    ) {
        \Log::info('Offer skipped — other agent has active offer', [
            'task_id' => $task->id,
            'current_agent' => $task->current_offered_agent_id,
            'new_agent' => $agent->id,
        ]);
        return;
    }

    // ═══════════════════════════════════════════════════════════════
    // ✅ 3. حماية: لا ترسل إشعاراً لنفس المهمة أكثر من مرة كل 5 دقائق
    // ═══════════════════════════════════════════════════════════════
    $cacheKey = "offer_notified:task:{$task->id}:agent:{$agent->id}";

    if (Cache::has($cacheKey)) {
        \Log::info('Offer notification skipped — recently notified', [
            'task_id' => $task->id,
            'agent_id' => $agent->id,
        ]);
        // لكن حدّث الحالة
        $task->update([
            'status'                    => TaskStatus::OFFERED_TO_AGENT->value,
            'current_offered_agent_id'  => $agent->id,
            'current_offer_expires_at'  => now()->addSeconds($ttl),
            'offered_at'                => now(),
        ]);
        return;
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. تحديث المهمة
    // ═══════════════════════════════════════════════════════════════
    $task->update([
        'status'                    => TaskStatus::OFFERED_TO_AGENT->value,
        'current_offered_agent_id'  => $agent->id,
        'current_offer_expires_at'  => now()->addSeconds($ttl),
        'offered_at'                => now(),
    ]);

    DeliveryTaskLog::create([
        'task_id'      => $task->id,
        'new_status'   => TaskStatus::OFFERED_TO_AGENT->value,
        'changer_type' => 'system',
        'comment'      => "عرض للمندوب #{$agent->id}",
        'metadata'     => ['method' => $method, 'agent_id' => $agent->id],
        'created_at'   => now(),
    ]);

    // ═══════════════════════════════════════════════════════════════
    // 5. إشعار (مرة واحدة فقط)
    // ═══════════════════════════════════════════════════════════════
    try {
        $agent->user?->notify(new \App\Notifications\Delivery\DeliveryTaskOfferedNotification($task));

        // ✅ احفظ في cache لمنع التكرار لمدة 5 دقائق
        Cache::put($cacheKey, true, now()->addMinutes(5));

        \Log::info('Offer notification sent', [
            'task_id' => $task->id,
            'agent_id' => $agent->id,
        ]);
    } catch (\Throwable $e) {
        Log::warning('Offer notification failed', ['error' => $e->getMessage()]);
    }
}

    // ═══════════════════════════════════════════════════════════════
    // 5) Suitability Score
    // ═══════════════════════════════════════════════════════════════

    public function calculateScore(DeliveryAgent $agent, DeliveryTask $task, Coordinate $deliveryPoint): array
    {
        $breakdown = [
            'zone_match'    => $this->agentCoversTask($agent, $task) ? 40 : 0,
            'availability'  => $agent->is_available_for_task ? 25 : 0,
            'load_balance'  => $this->loadBalanceScore($agent) * 15,
            'distance'      => $this->distanceScore($agent, $deliveryPoint) * 10,
            'rating'        => (($agent->rating_avg ?? 0) / 5) * 10,
        ];

        $total = array_sum($breakdown);

        return [
            'total'     => round($total, 2),
            'breakdown' => $breakdown,
        ];
    }

    protected function loadBalanceScore(DeliveryAgent $agent): float
    {
        $limit = $agent->daily_limit ?? config('delivery.max_daily_tasks', 50);
        if ($limit <= 0) return 1.0;
        return max(0, 1 - ($agent->current_load / $limit));
    }

    protected function distanceScore(DeliveryAgent $agent, Coordinate $deliveryPoint): float
    {
        if (!$agent->last_lat || !$agent->last_lng) return 0.5;

        $agentPoint = new Coordinate((float) $agent->last_lat, (float) $agent->last_lng);
        $distance = $this->maps->distance($agentPoint, $deliveryPoint);

        $maxRadius = config('delivery.max_assignment_radius_km', 20);

        return $distance->normalize($maxRadius);
    }

  public function agentCoversTask(DeliveryAgent $agent, DeliveryTask $task): bool
{
    $taskLat      = (float) $task->delivery_lat;
    $taskLng      = (float) $task->delivery_lng;
    $taskCity     = data_get($task->delivery_address_snapshot, 'city');
    $taskDistrict = data_get($task->delivery_address_snapshot, 'district');
    $taskCountry  = data_get($task->delivery_address_snapshot, 'country');

    \Log::info('agentCoversTask START', [
        'agent_id'     => $agent->id,
        'task_id'      => $task->id,
        'task_lat'     => $taskLat,
        'task_lng'     => $taskLng,
        'task_city'    => $taskCity,
        'task_district'=> $taskDistrict,
        'has_zones'    => $agent->zones()->where('is_active', true)->exists(),
    ]);

    // ═══ 1) إذا لا توجد إحداثيات → Fallback نصي مباشر ═══
    if (!$taskLat || !$taskLng) {
        $result = $this->agentCoversByLocationText($agent, $taskCity, $taskDistrict, $taskCountry);
        \Log::info('agentCoversTask (no coords → text)', ['result' => $result]);
        return $result;
    }

    // ═══ 2) Zones (إذا موجودة) ═══
    $activeZones = $agent->zones()->where('is_active', true)->get();

    if ($activeZones->isNotEmpty()) {
        foreach ($activeZones as $zone) {
            try {
                if ($zone->coversLocation($taskLat, $taskLng, $taskCity)) {
                    \Log::info('agentCoversTask: ✅ zone match', [
                        'zone_id' => $zone->id,
                        'zone_name' => $zone->name,
                    ]);
                    return true;
                }
            } catch (\Throwable $e) {
                \Log::warning('Zone check failed', [
                    'zone_id' => $zone->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }
        \Log::info('agentCoversTask: ❌ no zone matched — trying text');
    }

    // ═══ 3) Fallback نصي (مهما كانت حالة zones) ═══
    $result = $this->agentCoversByLocationText($agent, $taskCity, $taskDistrict, $taskCountry);
    \Log::info('agentCoversTask: final fallback text', ['result' => $result]);

    return $result;
}

/**
 * ✅ مطابقة نصية: مدينة/حي المندوب vs العميل.
 */
/**
 * ✅ مطابقة نصية — موحّدة مع DashboardController
 *   - Fallback لـ customer->addresses
 *   - تطبيع عربي كامل
 *   - Levenshtein fuzzy
 */
protected function agentCoversByLocationText(
    DeliveryAgent $agent,
    ?string $city,
    ?string $district,
    ?string $country = null
): bool {
    if (!$city && !$district) {
        \Log::warning('agentCoversByLocationText: task has no city/district');
        return false;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ جرّب 4 مصادر للعنوان بالترتيب
    // ═══════════════════════════════════════════════════════════
    $agentCities     = [];
    $agentDistricts  = [];

    // ───── المصدر 1: agent->address ─────
    $addr = $agent->address;
    if ($addr) {
        if ($addr->city)     $agentCities[]    = $addr->city;
        if ($addr->district) $agentDistricts[] = $addr->district;
    }

    // ───── المصدر 2: customer->addresses ─────
    if ($agent->user?->customer) {
        $customerAddr = $agent->user->customer->addresses()->first();
        if ($customerAddr) {
            if ($customerAddr->city)     $agentCities[]    = $customerAddr->city;
            if ($customerAddr->district) $agentDistricts[] = $customerAddr->district;
        }
    }

    // ───── المصدر 3: حقول مباشرة على agent (إن وُجدت) ─────
    if (isset($agent->home_city) && $agent->home_city) {
        $agentCities[] = $agent->home_city;
    }
    if (isset($agent->city) && $agent->city) {
        $agentCities[] = $agent->city;
    }

    // ───── المصدر 4: آخر موقع GPS → reverse geocode (اختياري) ─────
    // (يمكن تفعيلها لاحقاً لتوفير الوقت)

    $agentCities    = array_unique(array_filter($agentCities));
    $agentDistricts = array_unique(array_filter($agentDistricts));

    \Log::info('agentCoversByLocationText: sources', [
        'agent_id'        => $agent->id,
        'agent_cities'    => $agentCities,
        'agent_districts' => $agentDistricts,
        'task_city'       => $city,
        'task_district'   => $district,
    ]);

    // ═══════════════════════════════════════════════════════════
    // مطابقة الحي (أعلى دقة)
    // ═══════════════════════════════════════════════════════════
    if ($district) {
        foreach ($agentDistricts as $aDistrict) {
            if ($this->textMatch($district, $aDistrict)) {
                \Log::info('agentCoversByLocationText: ✅ district match', [
                    'task'  => $district,
                    'agent' => $aDistrict,
                ]);
                return true;
            }
        }
    }

    // ═══════════════════════════════════════════════════════════
    // مطابقة المدينة
    // ═══════════════════════════════════════════════════════════
    if ($city) {
        foreach ($agentCities as $aCity) {
            if ($this->textMatch($city, $aCity)) {
                \Log::info('agentCoversByLocationText: ✅ city match', [
                    'task'  => $city,
                    'agent' => $aCity,
                ]);
                return true;
            }
        }
    }

    \Log::info('agentCoversByLocationText: ❌ no match');
    return false;
}

/**
 * ✅ مطابقة نصية ذكية (نفس منطق DashboardController)
 */
protected function textMatch(?string $a, ?string $b): bool
{
    if (!$a || !$b) return false;

    $na = $this->normalizeArabicText($a);
    $nb = $this->normalizeArabicText($b);

    if ($na === '' || $nb === '') return false;

    // تطابق تام
    if ($na === $nb) return true;

    // احتواء
    if (mb_strlen($na) >= 3 && mb_strlen($nb) >= 3) {
        if (str_contains($na, $nb) || str_contains($nb, $na)) {
            return true;
        }
    }

    // Fuzzy
    if (mb_strlen($na) >= 4 && mb_strlen($nb) >= 4) {
        $distance  = levenshtein($na, $nb);
        $maxLen    = max(mb_strlen($na), mb_strlen($nb));
        $threshold = $maxLen <= 6 ? 1 : 2;
        if ($distance <= $threshold) return true;
    }

    return false;
}

/**
 * ✅ تطبيع النص العربي
 */
protected function normalizeArabicText(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06DC}]/u', '', $text);
    $text = preg_replace('/[أإآٱ]/u', 'ا', $text);
    $text = preg_replace('/[ىئ]/u', 'ي', $text);
    $text = preg_replace('/ة/u', 'ه', $text);
    $text = preg_replace('/ؤ/u', 'و', $text);
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim(mb_strtolower($text, 'UTF-8'));
}

    protected function generateReason(DeliveryAgent $agent, DeliveryTask $task): string
    {
        $parts = [];
        if ($this->agentCoversTask($agent, $task)) $parts[] = 'داخل التغطية';
        if ($agent->is_available_for_task) $parts[] = 'متاح';
        if ($agent->rating_avg >= 4.5) $parts[] = 'تقييم عالٍ';
        if ($agent->current_load === 0) $parts[] = 'بدون مهام نشطة';

        return implode(' · ', $parts) ?: 'خيار مقترح';
    }

    protected function logAssignment(DeliveryTask $task, DeliveryAgent $agent, string $method): void
    {
        DeliveryTaskLog::create([
            'task_id'      => $task->id,
            'new_status'   => $task->status->value,
            'changer_type' => $method === 'manual' ? 'admin' : 'system',
            'comment'      => "إسناد ({$method}) للمندوب #{$agent->id}",
            'metadata'     => ['method' => $method, 'agent_id' => $agent->id],
        ]);
    }
}