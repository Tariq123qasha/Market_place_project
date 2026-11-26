<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Delivery\AgentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeliveryAgent\StoreAgentRequest;
use App\Http\Requests\Admin\DeliveryAgent\UpdateAgentRequest;
use App\Models\Branch;
use App\Models\DeliveryAgent;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Delivery\DeliveryAgentService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DeliveryAgentController extends Controller
{
    public function __construct(
        protected DeliveryAgentService $agentService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // INDEX
    // ═══════════════════════════════════════════════════════════════

  public function index(Request $request)
{
    /*
    |--------------------------------------------------------------------------
    | 1. إعدادات الصفحة
    |--------------------------------------------------------------------------
    */

    $perPage = max(5, min(100, (int) $request->input('per_page', 20)));

    /*
    |--------------------------------------------------------------------------
    | 2. الاستعلام الأساسي والفلاتر
    |--------------------------------------------------------------------------
    */

    $query = DeliveryAgent::query()
        ->when($request->filled('agent_id'), function ($q) use ($request) {
            $q->whereKey((int) $request->input('agent_id'));
        })
        ->when($request->filled('branch_id'), function ($q) use ($request) {
            $q->where('branch_id', $request->input('branch_id'));
        })
        ->when($request->filled('status'), function ($q) use ($request) {
            $q->where('status', $request->input('status'));
        })
        ->when($request->filled('kyc'), function ($q) use ($request) {
            $q->where('kyc_status', $request->input('kyc'));
        })
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->input('search'));

            $q->where(function ($sq) use ($search) {
                $sq->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%");
            });
        });

    /*
    |--------------------------------------------------------------------------
    | 3. جلب المندوبين للجدول
    |--------------------------------------------------------------------------
    */

    $agents = (clone $query)
        ->with([
            'user:id,avatar_url',
            'branch.store',
            'primaryWarehouse',
        ])
        ->latest()
        ->paginate($perPage)
        ->withQueryString();

    /*
    |--------------------------------------------------------------------------
    | 4. الإحصائيات والمخططات باستعلام تجميعي واحد
    |--------------------------------------------------------------------------
    */

    $statusLabels = [
        'active'      => 'نشط',
        'pending'     => 'قيد المراجعة',
        'suspended'   => 'موقوف',
        'on_leave'    => 'في إجازة',
        'blacklisted' => 'محظور',
        'terminated'  => 'منتهي',
    ];

    $aggregates = (clone $query)
        ->reorder()
        ->selectRaw('
            status,
            COUNT(*) AS total,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN presence = ? AND in_shift = 1 THEN 1 ELSE 0 END) AS online_count,
            SUM(CASE WHEN kyc_status = ? THEN 1 ELSE 0 END) AS pending_kyc_count
        ', [
            AgentStatus::ACTIVE->value,
            'online',
            'pending',
        ])
        ->groupBy('status')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | 5. تجهيز الإحصائيات
    |--------------------------------------------------------------------------
    */

    $stats = [
        'total'       => 0,
        'active'      => 0,
        'online'      => 0,
        'pending_kyc' => 0,
    ];

    $statusChartData = [];

    foreach ($aggregates as $item) {

        $statusValue = $item->status instanceof AgentStatus
            ? $item->status->value
            : (string) $item->status;

        $total = (int) $item->total;

        $stats['total'] += $total;
        $stats['active'] += (int) $item->active_count;
        $stats['online'] += (int) $item->online_count;
        $stats['pending_kyc'] += (int) $item->pending_kyc_count;

        if ($total > 0) {
            $statusChartData[] = [
                'name'  => $statusLabels[$statusValue] ?? $statusValue,
                'value' => $total,
            ];
        }
    }

    $chartData = [
        'status' => $statusChartData,
    ];

    /*
    |--------------------------------------------------------------------------
    | 6. استجابة AJAX
    |--------------------------------------------------------------------------
    |
    | لا نحتاج إلى تحميل قوائم الفروع والمندوبين في طلبات AJAX.
    | هذا يقلل الاستعلامات والبيانات غير الضرورية عند تغيير الفلاتر.
    |
    */

    if ($request->ajax() || $request->expectsJson()) {

        return response()->json([
            'html'      => view(
                'admin.delivery.agents._table',
                compact('agents')
            )->render(),

            'stats'     => $stats,

            'chartData' => $chartData,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. الفروع الخاصة بمكوّن SmartSelect
    |--------------------------------------------------------------------------
    */

    $searchableBranches = Branch::query()
        ->where('status', 'active')
        ->with('store:id,branch_id,name')
        ->get(['id'])
        ->map(fn ($branch) => [
            'id'   => (string) $branch->id,
            'name' => $branch->store?->name ?? 'فرع #' . $branch->id,
        ])
        ->toArray();

    /*
    |--------------------------------------------------------------------------
    | 8. المندوبون الخاصة بمكوّن SmartSelect
    |--------------------------------------------------------------------------
    */

    $searchableAgents = DeliveryAgent::query()
        ->orderBy('full_name')
        ->get(['id', 'full_name'])
        ->map(fn ($agent) => [
            'id'   => (string) $agent->id,
            'name' => $agent->full_name,
        ])
        ->toArray();

    /*
    |--------------------------------------------------------------------------
    | 9. عرض الصفحة
    |--------------------------------------------------------------------------
    */

    return view('admin.delivery.agents.index', compact(
        'agents',
        'stats',
        'chartData',
        'searchableBranches',
        'searchableAgents'
    ));
}

    // ═══════════════════════════════════════════════════════════════
    // CREATE
    // ═══════════════════════════════════════════════════════════════

    public function create(Request $request): View
    {
        // ✅ المستخدمون المتاحون (LEFT JOIN)
      // ✅ المستخدمون المتاحون — استبعاد: customer, branch, admin, super_admin, support
$users = User::query()
    ->leftJoin('delivery_agents', 'users.id', '=', 'delivery_agents.user_id')
    ->whereNull('delivery_agents.id')
    ->where(function ($q) {
        $q->whereNull('users.user_type')
          ->orWhereNotIn('users.user_type', [
              'customer',
              'branch',
              'admin',
              'super_admin',
              'support',
          ]);
    })
    ->select([
        'users.id',
        'users.first_name',
        'users.last_name',
        'users.email',
        'users.phone',
        'users.user_type',
    ])
    ->latest('users.id')
    ->limit(500)
    ->get();

      // ✅ الفروع مع علاقات المستخدم والمتجر
$branches = Branch::query()
    ->where('status', 'active')
    ->with([
        'user:id,first_name,last_name',
        'store:id,branch_id,name',
    ])
    ->get();

        // ✅ تحقق من صحة branch_id القادم من الـ query
        $selectedBranchId = $request->input('branch_id');

        if ($selectedBranchId && !Branch::where('id', $selectedBranchId)
            ->where('status', 'active')
            ->exists()) {
            $selectedBranchId = null;
        }

        // ✅ قيم افتراضية
        $warehouses    = new EloquentCollection();
        $shippingZones = new EloquentCollection();

        if ($selectedBranchId) {
            $warehouses = Warehouse::where('branch_id', (int) $selectedBranchId)
                ->where('is_active', true)
                ->get(['id', 'name', 'code', 'city']);

            $shippingZones = $this->agentService
                ->getAvailableShippingZones((int) $selectedBranchId);
        }

        $selectedCitiesByZone = [];

        return view('admin.delivery.agents.create', compact(
            'users',
            'branches',
            'warehouses',
            'shippingZones',
            'selectedBranchId',
            'selectedCitiesByZone',
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    // STORE
    // ═══════════════════════════════════════════════════════════════

    public function store(StoreAgentRequest $request): RedirectResponse
    {
        try {
            $agent = $this->agentService->create($request->validated());

            return redirect()
                ->route('admin.delivery.agents.show', $agent)
                ->with('success', "✅ تم إنشاء المندوب {$agent->full_name} بنجاح");

        } catch (\DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {
            Log::error('Agent creation failed', [
                'user_id' => auth()->id(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'فشل الإنشاء: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // SHOW
    // ═══════════════════════════════════════════════════════════════

    public function show(DeliveryAgent $agent): View
    {
        $agent->load([
            'user:id,first_name,last_name,email,phone,avatar_url',
            'branch:id,user_id',
            'branch.store:id,name,slug,branch_id',
            'primaryWarehouse:id,name,code,city',
            'shippingZones',
            'shifts'  => fn ($q) => $q->latest('shift_date')->limit(10),
            'tasks'   => fn ($q) => $q->latest()->limit(10),
            'ratings' => fn ($q) => $q->latest()->limit(5),
        ]);

        $stats = [
            'total_deliveries' => (int)   $agent->total_deliveries,
            'success_rate'     => (float) $agent->success_rate,
            'rating_avg'       => (float) $agent->rating_avg,
            'current_load'     => (int)   $agent->current_load,
            'today_completed'  => (int)   $agent->today_completed,
            'total_failures'   => (int)   $agent->total_failures,
            'total_rto'        => (int)   $agent->total_rto,
        ];

        return view('admin.delivery.agents.show', compact('agent', 'stats'));
    }

    // ═══════════════════════════════════════════════════════════════
    // EDIT
    // ═══════════════════════════════════════════════════════════════

    public function edit(DeliveryAgent $agent): View
{
    $agent->load([
        'user',
        'branch.store',
        'shippingZones',
        'primaryWarehouse',
    ]);

    // ✅ الفروع مع علاقات المستخدم والمتجر (تم إضافة branch_id لضمان عمل العلاقة)
    $branches = Branch::query()
        ->where('status', 'active')
        ->with([
            'user:id,first_name,last_name',
            'store:id,branch_id,name',
        ])
        ->get();

    // ✅ معالجة branch_id الفارغ
    $branchId = $agent->branch_id;

    if (!$branchId || $branchId <= 0) {
        Log::warning('Agent has no valid branch_id — loading empty state', [
            'agent_id'  => $agent->id,
            'full_name' => $agent->full_name,
        ]);

        // ✅ جلب المستودع الحالي للمندوب فقط (إن وجد) بدلاً من إرجاع مصفوفة فارغة تماماً
        $warehouses = $agent->primary_warehouse_id 
            ? Warehouse::where('id', $agent->primary_warehouse_id)->get(['id', 'name', 'code', 'city'])
            : new EloquentCollection();

        $shippingZones        = new EloquentCollection();
        $selectedZoneIds      = [];
        $primaryZoneId        = null;
        $selectedCitiesByZone = [];

        return view('admin.delivery.agents.edit', compact(
            'agent',
            'branches',
            'warehouses',
            'shippingZones',
            'selectedZoneIds',
            'primaryZoneId',
            'selectedCitiesByZone',
        ));
    }

    // الحالة الطبيعية
    // ✅ التعديل هنا: جلب مستودعات الفرع النشطة + المستودع الحالي للمندوب (حتى لو كان معطلاً)
    $warehouses = Warehouse::where(function($query) use ($branchId) {
        $query->where('branch_id', (int) $branchId)
              ->where('is_active', true);
    })
    ->orWhere('id', $agent->primary_warehouse_id)
    ->get(['id', 'name', 'code', 'city']);

    $shippingZones = $this->agentService
        ->getAvailableShippingZones((int) $branchId);

    $selectedZoneIds = $agent->shippingZones->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->toArray();

    $primaryZoneId = $agent->shippingZones
        ->firstWhere('pivot.is_primary', true)?->id;

    $selectedCitiesByZone = $this->agentService
        ->getSelectedCitiesByZone($agent);

    return view('admin.delivery.agents.edit', compact(
        'agent',
        'branches',
        'warehouses',
        'shippingZones',
        'selectedZoneIds',
        'primaryZoneId',
        'selectedCitiesByZone',
    ));
}

    // ═══════════════════════════════════════════════════════════════
    // UPDATE
    // ═══════════════════════════════════════════════════════════════

    public function update(UpdateAgentRequest $request, DeliveryAgent $agent): RedirectResponse
    {
   //   dd($request->all());
        try {
            $this->agentService->update($agent, $request->validated());

            return redirect()
                ->route('admin.delivery.agents.show', $agent)
                ->with('success', '✅ تم التحديث بنجاح');

        } catch (\DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Throwable $e) {
            Log::error('Agent update failed', [
                'agent_id' => $agent->id,
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'فشل التحديث: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // DESTROY
    // ═══════════════════════════════════════════════════════════════

   public function destroy(Request $request, DeliveryAgent $agent): JsonResponse|RedirectResponse
{
try {
$agentId = $agent->id;

    $this->agentService->delete($agent);

    Log::info('Delivery agent deleted successfully', [
        'agent_id' => $agentId,
        'admin_id' => auth()->id(),
    ]);

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'message' => 'تم حذف المندوب بنجاح.',
            'agent_id' => $agentId,
        ]);
    }

    return redirect()
        ->route('admin.delivery.agents.index')
        ->with('success', 'تم حذف المندوب بنجاح.');

} catch (\DomainException $e) {

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 422);
    }

    return back()->with('error', $e->getMessage());

} catch (\Throwable $e) {

    Log::error('Agent delete failed', [
        'agent_id' => $agent->id,
        'admin_id' => auth()->id(),
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => false,
            'message' => 'حدث خطأ أثناء حذف المندوب.',
        ], 500);
    }

    return back()->with('error', 'فشل حذف المندوب.');
}

}

    // ═══════════════════════════════════════════════════════════════
    // AJAX: Branch Data
    // ═══════════════════════════════════════════════════════════════

    public function getBranchData(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branchId = (int) $request->input('branch_id');

        // ═══════════════════════════════════════════════════════════
        // 1. المستودعات
        // ═══════════════════════════════════════════════════════════
        $warehouses = Warehouse::where('branch_id', $branchId)
            ->where('is_active', true)
            ->get(['id', 'name', 'code', 'city'])
            ->map(fn ($wh) => [
                'id'   => $wh->id,
                'name' => $wh->name,
                'code' => $wh->code,
                'city' => $wh->city,
            ]);

        // ═══════════════════════════════════════════════════════════
        // 2. مناطق الشحن مع مدنها منظّمة
        // ═══════════════════════════════════════════════════════════
        $shippingZones = $this->agentService
            ->getAvailableShippingZones($branchId)
            ->map(function ($zone) {
                // ✅ ضمان أن المدن مصفوفة نظيفة
                $cities = $zone->cities ?? [];
                if (is_string($cities)) {
                    $cities = json_decode($cities, true) ?? [];
                }
                $cities = is_array($cities)
                    ? array_values(array_filter(array_map('strval', $cities)))
                    : [];

                $regions = $zone->regions ?? [];
                if (is_string($regions)) {
                    $regions = json_decode($regions, true) ?? [];
                }
                $regions = is_array($regions)
                    ? array_values(array_map('strval', $regions))
                    : [];

                $countries = $zone->countries ?? [];
                if (is_string($countries)) {
                    $countries = json_decode($countries, true) ?? [];
                }
                $countries = is_array($countries)
                    ? array_values(array_map('strval', $countries))
                    : [];

                return [
                    'id'          => $zone->id,
                    'name'        => $zone->name,
                    'description' => $zone->description,
                    'cities'      => $cities,
                    'regions'     => $regions,
                    'countries'   => $countries,
                    'city_count'  => count($cities),
                ];
            })
            ->values();

        return response()->json([
            'success'        => true,
            'warehouses'     => $warehouses,
            'shipping_zones' => $shippingZones,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // KYC VERIFICATION
    // ═══════════════════════════════════════════════════════════════

    public function verifyKyc(DeliveryAgent $agent): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($agent->kyc_status === 'verified') {
            return back()->with('warning', 'KYC موثّق مسبقاً');
        }

        try {
            $agent->update([
                'kyc_status'      => 'verified',
                'kyc_verified_at' => now(),
                'kyc_verified_by' => auth()->id(),
            ]);

            Log::info('Agent KYC verified', [
                'agent_id' => $agent->id,
                'admin_id' => auth()->id(),
            ]);

            return back()->with('success', '✅ تم توثيق KYC');

        } catch (\Throwable $e) {
            Log::error('KYC verification failed', [
                'agent_id' => $agent->id,
                'error'    => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل التوثيق: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // SUSPEND / REACTIVATE
    // ═══════════════════════════════════════════════════════════════

    public function suspend(Request $request, DeliveryAgent $agent): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($agent->status === AgentStatus::SUSPENDED) {
            return back()->with('warning', 'المندوب موقوف مسبقاً');
        }

        try {
            $agent->update([
                'status'   => AgentStatus::SUSPENDED->value,
                'presence' => 'offline',
                'workload' => 'unavailable',
                'in_shift' => false,
            ]);

            Log::info('Agent suspended', [
                'agent_id' => $agent->id,
                'admin_id' => auth()->id(),
                'reason'   => $data['reason'],
            ]);

            return back()->with('success', 'تم إيقاف المندوب');

        } catch (\Throwable $e) {
            Log::error('Agent suspend failed', [
                'agent_id' => $agent->id,
                'error'    => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل الإيقاف: ' . $e->getMessage());
        }
    }

    public function reactivate(DeliveryAgent $agent): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($agent->status === AgentStatus::ACTIVE) {
            return back()->with('warning', 'المندوب نشط مسبقاً');
        }

        try {
            $agent->update(['status' => AgentStatus::ACTIVE->value]);

            Log::info('Agent reactivated', [
                'agent_id' => $agent->id,
                'admin_id' => auth()->id(),
            ]);

            return back()->with('success', 'تم تفعيل المندوب');

        } catch (\Throwable $e) {
            Log::error('Agent reactivate failed', [
                'agent_id' => $agent->id,
                'error'    => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل التفعيل: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // PRIVATE HELPERS
    // ═══════════════════════════════════════════════════════════════

    /**
     * التحقق من صلاحية الأدمن.
     *
     * @throws AuthenticationException
     */
    protected function authorizeAdmin(): void
    {
        if (!auth()->check()) {
            throw new AuthenticationException('يجب تسجيل الدخول');
        }

        if (!auth()->user()->isAdmin()) {
            abort(403, 'غير مصرح — صلاحية الأدمن مطلوبة');
        }
    }
}