<?php

namespace App\Http\Controllers\Agent;

use App\Enums\Delivery\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AddressRequest;
use App\Models\Address;
use App\Models\Customer;
use App\Models\DeliveryAgent;
use App\Models\DeliveryTask;
use App\Services\Delivery\AssignmentEngine;
use App\Services\Delivery\DeliveryPerformanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DeliveryPerformanceService $performance,
        protected AssignmentEngine $assignmentEngine,
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 1) لوحة التحكم الرئيسية
    // ═══════════════════════════════════════════════════════════════

    public function index(): View
    {
        $agent = auth()->user()->deliveryAgent;

        if (!$agent) {
            abort(403, 'حساب المندوب غير مُهيَّأ.');
        }

        // ═══ الإحصائيات ═══
        $stats = [
            'today_tasks'      => DeliveryTask::where('agent_id', $agent->id)
                ->whereDate('created_at', today())->count(),

            'today_delivered'  => DeliveryTask::where('agent_id', $agent->id)
                ->whereDate('delivered_at', today())->count(),

            'today_failed'     => DeliveryTask::where('agent_id', $agent->id)
                ->whereDate('failed_at', today())->count(),

            'active_tasks'     => DeliveryTask::where('agent_id', $agent->id)
                ->whereNotIn('status', ['delivered', 'returned_to_origin', 'cancelled'])
                ->count(),

            'rating_avg'       => $agent->rating_avg,
            'total_deliveries' => $agent->total_deliveries,
            'current_load'     => $agent->current_load,
            'wallet_balance'   => $agent->user->wallet?->available_balance ?? 0,
            'pending_balance'  => $agent->user->wallet?->pending_balance ?? 0,
        ];

        $activeTasks = DeliveryTask::where('agent_id', $agent->id)
            ->whereNotIn('status', ['delivered', 'returned_to_origin', 'cancelled'])
            ->with(['order', 'customer.user', 'deliveryAddress'])
            ->orderByDesc('priority')
            ->limit(5)
            ->get();

        $recommendedTasks = $this->getRecommendedTasks($agent);

        $todayTasks = DeliveryTask::where('agent_id', $agent->id)
            ->whereDate('created_at', today())
            ->with(['order', 'customer.user'])
            ->latest()
            ->limit(10)
            ->get();

        return view('agent.dashboard', compact(
            'agent',
            'stats',
            'activeTasks',
            'recommendedTasks',
            'todayTasks',
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    // 2) حفظ/تحديث عنوان المندوب
    // ═══════════════════════════════════════════════════════════════

    public function saveAddress(AddressRequest $request): JsonResponse
    {
        $user  = auth()->user();
        $agent = $user?->deliveryAgent;

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'حساب المندوب غير مُهيَّأ.',
            ], 403);
        }

        // ═══ جلب/إنشاء customer احتياطياً ═══
        $customer = $user->customer;

        if (!$customer) {
            try {
                $customer = Customer::create([
                    'user_id'    => $user->id,
                    'first_name' => $user->first_name ?? $user->name ?? 'مندوب',
                    'last_name'  => $user->last_name ?? '',
                    'phone'      => $user->phone,
                    'email'      => $user->email,
                ]);

                if (isset($user->customer_id)) {
                    $user->update(['customer_id' => $customer->id]);
                }

                Log::info('Customer auto-created for agent', [
                    'user_id'     => $user->id,
                    'customer_id' => $customer->id,
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to create customer for agent', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'لا يوجد حساب عميل مرتبط بحسابك — تواصل مع الإدارة.',
                ], 403);
            }
        }

        try {
            $data = $request->validated();

            $customer->addresses()->update(['is_default_shipping' => false]);

            $data['customer_id']         = $customer->id;
            $data['is_default_shipping'] = true;
            $data['is_active']           = true;
            $data['label']               = $data['label'] ?? 'عنوان المندوب';
            $data['full_name']           = $data['full_name'] ?? $user->full_name ?? $user->name;
            $data['phone']               = $data['phone'] ?? $user->phone;
            $data['country']             = $data['country'] ?? 'اليمن';
            $data['country_code']        = $data['country_code'] ?? config('maps.default_country', 'YE');

            // ═══ إنشاء/تحديث ═══
            $address = null;

            if ($agent->address_id) {
                $existing = Address::find($agent->address_id);

                if ($existing && $existing->customer_id === $customer->id) {
                    $existing->update($data);
                    $address = $existing;
                }
            }

            if (!$address) {
                $address = $customer->addresses()->create($data);
                $agent->update(['address_id' => $address->id]);
            }

            // ═══ تحديث إحداثيات المنزل (احتياطي) ═══
            $agent->update([
                'home_latitude'  => $data['latitude']  ?? $agent->home_latitude,
                'home_longitude' => $data['longitude'] ?? $agent->home_longitude,
            ]);

            // ═══ مسح الكاش ═══
            Cache::forget("agent_coverage:{$agent->id}");
            Cache::forget("agent_address:{$agent->id}");
            Cache::forget("agent_zones:{$agent->id}");
            Cache::forget("recommended_tasks:{$agent->id}");

            // ═══ فحص المهام المتاحة ═══
            $this->tryReassignPendingTasks($agent->fresh());

            Log::info('✅ Agent address saved', [
                'agent_id'   => $agent->id,
                'address_id' => $address->id,
                'city'       => $address->city,
                'district'   => $address->district,
            ]);

            return response()->json([
                'success' => true,
                'message' => '✅ تم حفظ عنوانك بنجاح',
                'address' => [
                    'id'           => $address->id,
                    'city'         => $address->city,
                    'district'     => $address->district,
                    'full_address' => $address->full_address,
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors  = $e->errors();
            $message = collect($errors)->flatten()->first() ?? 'تحقق من البيانات';

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors'  => $errors,
            ], 422);

        } catch (\Throwable $e) {
            Log::error('Agent address save failed', [
                'agent_id' => $agent->id,
                'error'    => $e->getMessage(),
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => app()->environment('local')
                    ? 'تعذر حفظ العنوان: ' . $e->getMessage()
                    : 'تعذر حفظ العنوان. حاول مرة أخرى.',
            ], 422);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 3) المهام الموصى بها
    // ═══════════════════════════════════════════════════════════════

    protected function getRecommendedTasks(DeliveryAgent $agent): Collection
    {
        if (!$agent->is_available_for_task) {
            return collect();
        }

        $maxConcurrent = (int) config('delivery.max_concurrent_tasks', 5);
        $maxDaily      = (int) config('delivery.max_self_assign_daily', 30);
        $limit         = (int) config('delivery.recommended_tasks_limit', 6);

        if ($agent->current_load >= $maxConcurrent) {
            return collect();
        }

        $todaySelfAssign = DeliveryTask::where('agent_id', $agent->id)
            ->where('assignment_method', 'self')
            ->whereDate('created_at', today())
            ->count();

        if ($todaySelfAssign >= $maxDaily) {
            return collect();
        }

        $candidates = DeliveryTask::query()
            ->whereIn('status', [
                TaskStatus::PENDING_ASSIGNMENT->value,
                TaskStatus::REJECTED->value,
                TaskStatus::EXPIRED_OFFER->value,
            ])
            ->whereNull('agent_id')
            ->where(function ($q) {
                $q->whereNull('current_offered_agent_id')
                  ->orWhere(function ($sq) {
                      $sq->whereNotNull('current_offer_expires_at')
                         ->where('current_offer_expires_at', '<', now());
                  });
            })
            ->with(['order', 'customer.user', 'deliveryAddress'])
            ->orderByDesc('priority')
            ->orderBy('due_at')
            ->orderBy('created_at')
            ->limit(50)
            ->get();

        if ($candidates->isEmpty()) {
            return collect();
        }

        $competitorAgents = DeliveryAgent::query()
            ->where('status', 'active')
            ->where('presence', 'online')
            ->where('in_shift', true)
            ->where('id', '!=', $agent->id)
            ->with(['zones', 'user'])
            ->get();

        $recommended = collect();

        foreach ($candidates as $task) {
            if (!$this->agentCovers($agent, $task)) {
                continue;
            }

            $myScore = $this->assignmentEngine->calculateScore(
                $agent,
                $task,
                new \App\Support\Maps\DTO\Coordinate(
                    (float) $task->delivery_lat,
                    (float) $task->delivery_lng,
                ),
            );

            $bestCompetitorScore = 0;

            foreach ($competitorAgents as $competitor) {
                if (!$this->agentCovers($competitor, $task)) {
                    continue;
                }

                $competitorMaxLoad = (int) config('delivery.max_concurrent_tasks', 5);
                if ($competitor->current_load >= $competitorMaxLoad) {
                    continue;
                }

                $competitorScore = $this->assignmentEngine->calculateScore(
                    $competitor,
                    $task,
                    new \App\Support\Maps\DTO\Coordinate(
                        (float) $task->delivery_lat,
                        (float) $task->delivery_lng,
                    ),
                );

                if ($competitorScore['total'] > $bestCompetitorScore) {
                    $bestCompetitorScore = $competitorScore['total'];
                }
            }

            if ($myScore['total'] > $bestCompetitorScore) {
                $task->setAttribute('my_score', $myScore);
                $task->setAttribute('score_gap', round($myScore['total'] - $bestCompetitorScore, 1));
                $task->setAttribute('is_best_match', true);

                $recommended->push($task);

                if ($recommended->count() >= $limit) {
                    break;
                }
            }
        }

        return $recommended
            ->sortByDesc(fn($t) => $t->my_score['total'] ?? 0)
            ->values();
    }

    // ═══════════════════════════════════════════════════════════════
    // 4) التحقق من التغطية
    // ═══════════════════════════════════════════════════════════════

    /**
     * ✅ التحقق من تغطية المندوب لموقع المهمة.
     *
     * 3 طبقات:
     *  1. Zones (إحداثيات دقيقة)
     *  2. Fallback: مطابقة نصية (مدينة/حي)
     *  3. Fallback إضافي: agent->address أو customer->addresses
     */
    protected function agentCovers(DeliveryAgent $agent, DeliveryTask $task): bool
    {
        $taskLat      = (float) $task->delivery_lat;
        $taskLng      = (float) $task->delivery_lng;
        $taskCity     = data_get($task->delivery_address_snapshot, 'city');
        $taskDistrict = data_get($task->delivery_address_snapshot, 'district');
        $taskCountry  = data_get($task->delivery_address_snapshot, 'country');

        // ═══ 1. Zones ═══
        if ($taskLat && $taskLng) {
            $activeZones = $agent->zones()
                ->where('is_active', true)
                ->get();

            foreach ($activeZones as $zone) {
                try {
                    if ($zone->coversLocation($taskLat, $taskLng, $taskCity)) {
                        return true;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Zone coverage check failed', [
                        'zone_id' => $zone->id,
                        'error'   => $e->getMessage(),
                    ]);
                }
            }
        }

        // ═══ 2. Fallback نصي ═══
        return $this->agentCoversByLocationText(
            $agent,
            $taskCity,
            $taskDistrict,
            $taskCountry,
            $task->id  // ✅ تمرير ID للتسجيل
        );
    }

    /**
     * ✅ مطابقة نصية: عنوان المندوب vs عنوان المهمة.
     */
    protected function agentCoversByLocationText(
        DeliveryAgent $agent,
        ?string $taskCity,
        ?string $taskDistrict,
        ?string $taskCountry = null,
        ?int $taskId = null,
    ): bool {
        if (!$taskCity && !$taskDistrict) {
            return false;
        }

        // ═══ جلب 3 مصادر للعنوان ═══
        $agentCities    = [];
        $agentDistricts = [];

        // مصدر 1: agent->address
        if ($agent->address) {
            if ($agent->address->city)     $agentCities[]    = $agent->address->city;
            if ($agent->address->district) $agentDistricts[] = $agent->address->district;
        }

        // مصدر 2: customer->addresses
        if ($agent->user?->customer) {
            $first = $agent->user->customer->addresses()->first();
            if ($first) {
                if ($first->city)     $agentCities[]    = $first->city;
                if ($first->district) $agentDistricts[] = $first->district;
            }
        }

        // مصدر 3: حقول مباشرة
        if (isset($agent->home_city) && $agent->home_city) $agentCities[]    = $agent->home_city;
        if (isset($agent->city) && $agent->city)           $agentCities[]    = $agent->city;
        if (isset($agent->district) && $agent->district)   $agentDistricts[] = $agent->district;

        $agentCities    = array_unique(array_filter($agentCities));
        $agentDistricts = array_unique(array_filter($agentDistricts));

        // ═══ لا عنوان → اسمح (مع تسجيل بدون $task) ✅ إصلاح الخطأ ═══
        if (empty($agentCities) && empty($agentDistricts)) {
            Log::info('agentCovers: no agent address — permissive allow', [
                'agent_id'      => $agent->id,
                'task_id'       => $taskId,     // ← يعمل الآن
                'task_city'     => $taskCity,
                'task_district' => $taskDistrict,
            ]);
            return true;
        }

        // ═══ مطابقة الحي ═══
        if ($taskDistrict) {
            foreach ($agentDistricts as $aDist) {
                if ($this->textMatch($taskDistrict, $aDist)) {
                    return true;
                }
            }
        }

        // ═══ مطابقة المدينة ═══
        if ($taskCity) {
            foreach ($agentCities as $aCity) {
                if ($this->textMatch($taskCity, $aCity)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * ✅ مطابقة نصية ذكية.
     */
    protected function textMatch(?string $a, ?string $b): bool
    {
        if (!$a || !$b) return false;

        $na = $this->normalizeArabicText($a);
        $nb = $this->normalizeArabicText($b);

        if ($na === '' || $nb === '') return false;

        if ($na === $nb) return true;

        if (mb_strlen($na) >= 3 && mb_strlen($nb) >= 3) {
            if (str_contains($na, $nb) || str_contains($nb, $na)) {
                return true;
            }
        }

        if (mb_strlen($na) >= 4 && mb_strlen($nb) >= 4) {
            $distance  = levenshtein($na, $nb);
            $maxLen    = max(mb_strlen($na), mb_strlen($nb));
            $threshold = $maxLen <= 6 ? 1 : 2;

            if ($distance <= $threshold) return true;
        }

        return false;
    }

    /**
     * ✅ تطبيع النص العربي.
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

    // ═══════════════════════════════════════════════════════════════
    // 5) فحص المهام بعد حفظ العنوان
    // ═══════════════════════════════════════════════════════════════

    protected function tryReassignPendingTasks(DeliveryAgent $agent): void
    {
        try {
            if (!$agent->address) return;

            $tasks = DeliveryTask::where('status', TaskStatus::PENDING_ASSIGNMENT->value)
                ->whereNull('agent_id')
                ->limit(10)
                ->get();

            $matched = 0;

            foreach ($tasks as $task) {
                if ($this->agentCovers($agent, $task)) {
                    $matched++;
                    Log::info('Task now covered after address save', [
                        'task_id'  => $task->id,
                        'agent_id' => $agent->id,
                    ]);
                }
            }

            Log::info('Reassign check complete', [
                'agent_id' => $agent->id,
                'checked'  => $tasks->count(),
                'matched'  => $matched,
            ]);

        } catch (\Throwable $e) {
            Log::warning('Reassign check failed', ['error' => $e->getMessage()]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 6) تحديث حالة الاتصال
    // ═══════════════════════════════════════════════════════════════

    public function updateStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'presence' => ['required', 'in:online,offline'],
            'workload' => ['nullable', 'in:available,busy,on_task,break,unavailable'],
        ]);

        $agent = auth()->user()->deliveryAgent;

        $updates = ['presence' => $data['presence']];

        if (isset($data['workload'])) {
            $updates['workload'] = $data['workload'];
        } elseif ($data['presence'] === 'offline') {
            $updates['workload'] = 'unavailable';
        }

        $agent->update($updates);

        return response()->json([
            'success'  => true,
            'presence' => $agent->presence->value,
            'workload' => $agent->workload->value,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // 7) استقبال نقطة GPS
    // ═══════════════════════════════════════════════════════════════

    public function pingLocation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat'      => ['required', 'numeric', 'between:-90,90'],
            'lng'      => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0'],
            'speed'    => ['nullable', 'numeric', 'min:0'],
            'heading'  => ['nullable', 'numeric'],
            'battery'  => ['nullable', 'integer', 'between:0,100'],
            'task_id'  => ['nullable', 'integer', 'exists:delivery_tasks,id'],
        ]);

        $agent = auth()->user()->deliveryAgent;

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'حساب المندوب غير مُهيَّأ',
            ], 403);
        }

        $agent->update([
            'last_lat'     => $data['lat'],
            'last_lng'     => $data['lng'],
            'last_ping_at' => now(),
        ]);

        $task = null;
        if (!empty($data['task_id'])) {
            $task = DeliveryTask::where('id', $data['task_id'])
                ->where('agent_id', $agent->id)
                ->first();

            if ($task && !$task->status->isTerminal()) {
                app(\App\Services\Delivery\DeliveryTrackingService::class)
                    ->record($task, $data['lat'], $data['lng'], $data);
            }
        }

        $routeInfo = null;

        if ($task) {
            try {
                $maps = app(\App\Services\Maps\MapsManager::class);

                $agentPoint  = new \App\Support\Maps\DTO\Coordinate($data['lat'], $data['lng']);
                $destination = new \App\Support\Maps\DTO\Coordinate(
                    (float) $task->delivery_lat,
                    (float) $task->delivery_lng,
                );

                $distance = $maps->distance($agentPoint, $destination);

                $routeInfo = [
                    'distance_km'     => round($distance->distanceKm, 2),
                    'distance_meters' => (int) $distance->getDistanceMeters(),
                    'eta_minutes'     => $distance->durationMinutes,
                    'eta_seconds'     => $distance->getDurationSeconds(),
                    'provider'        => $distance->provider,
                ];

                if ($distance->distanceKm <= 1.0 && $task->customer) {
                    $this->notifyCustomerApproaching($task, $distance->distanceKm);
                }
            } catch (\Throwable $e) {
                Log::warning('Route calculation failed on ping', [
                    'agent_id' => $agent->id,
                    'task_id'  => $task->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'agent_state' => [
                'last_lat'     => (float) $agent->last_lat,
                'last_lng'     => (float) $agent->last_lng,
                'last_ping_at' => $agent->last_ping_at?->toIso8601String(),
            ],
            'route'     => $routeInfo,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    protected function notifyCustomerApproaching(DeliveryTask $task, float $distanceKm): void
    {
        $cacheKey = "customer_approaching_notified:task:{$task->id}";

        if (Cache::has($cacheKey)) return;

        try {
            $customerUser = $task->customer?->user;
            if (!$customerUser) return;

            $customerUser->notify(
                new \App\Notifications\Delivery\AgentApproachingNotification($task, $distanceKm)
            );

            Cache::put($cacheKey, true, now()->addHour());

            Log::info('📲 Customer notified: agent approaching', [
                'task_id'     => $task->id,
                'distance_km' => $distanceKm,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to notify customer about approaching agent', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}