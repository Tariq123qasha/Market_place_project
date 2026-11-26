<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Exceptions\UserManagementException;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\User\IndexUserRequest;
use App\Http\Requests\Admin\User\StoreUserRequest;
use App\Http\Requests\Admin\User\UpdateUserRequest;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use Illuminate\Http\JsonResponse;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected UserManagementService $userService
    ) {
        // ⚠️ Authorization عبر Policies
        $this->middleware('can:viewAny,App\Models\User')->only(['index', 'show']);
        $this->middleware('can:create,App\Models\User')->only(['create', 'store']);
        $this->middleware('can:update,user')->only(['edit', 'update', 'activate', 'suspend']);
        $this->middleware('can:delete,user')->only(['destroy']);
    }

    // ═══════════════════════════════════════════════════════════════
    // 📋 INDEX — القائمة مع الفلاتر
    // ═══════════════════════════════════════════════════════════════
        public function index(IndexUserRequest $request): View|JsonResponse
    {
        $filters = $request->filters();
        $actor = $request->user();

        // 1. بناء الاستعلام الأساسي (بدون استبعاد العملاء)
        $query = \App\Models\User::query()->whereNull('deleted_at');

        if (!$actor->isSuperAdmin()) {
            $query->where('user_type', '!=', \App\Enums\UserType::SUPER_ADMIN->value);
        }

        // 2. تطبيق الفلاتر
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'LIKE', "%{$search}%")
                  ->orWhere('last_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  // ✅ الحل: البحث عن الاسم الكامل (الاسم الأول + مسافة + الاسم الأخير)
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
            });
        }

        if (!empty($filters['user_type'])) {
            $query->where('user_type', $filters['user_type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // 3. حساب الإحصائيات (استعلام واحد سريع جداً بدلاً من 6 استعلامات)
        $statsQuery = clone $query;
        $rawData = $statsQuery->select('status', 'user_type', \DB::raw('count(*) as count'))
            ->groupBy('status', 'user_type')
            ->get();

        $stats = ['total' => 0, 'active' => 0, 'suspended' => 0, 'pending' => 0];
        $typesCount = ['customer' => 0, 'branch' => 0, 'delivery_agent' => 0, 'admin' => 0];

        foreach ($rawData as $row) {
            $stats['total'] += $row->count;
            if (isset($stats[$row->status])) {
                $stats[$row->status] += $row->count;
            }
            
            if (in_array($row->user_type, ['admin', 'super_admin', 'support'])) {
                $typesCount['admin'] += $row->count;
            } elseif (isset($typesCount[$row->user_type])) {
                $typesCount[$row->user_type] += $row->count;
            }
        }

        // 4. تجهيز بيانات المخططات
        $chartData = [
            ['value' => $stats['active'], 'name' => 'نشط', 'itemStyle' => ['color' => '#10b981']],
            ['value' => $stats['suspended'], 'name' => 'موقوف', 'itemStyle' => ['color' => '#f43f5e']],
            ['value' => $stats['pending'], 'name' => 'قيد المراجعة', 'itemStyle' => ['color' => '#f59e0b']],
        ];

        $typeChartData = [
            ['value' => $typesCount['customer'], 'name' => 'عملاء', 'itemStyle' => ['color' => '#06b6d4']],
            ['value' => $typesCount['branch'], 'name' => 'فروع', 'itemStyle' => ['color' => '#10b981']],
            ['value' => $typesCount['delivery_agent'], 'name' => 'مندوبين', 'itemStyle' => ['color' => '#f59e0b']],
            ['value' => $typesCount['admin'], 'name' => 'إدارة ودعم', 'itemStyle' => ['color' => '#6366f1']],
        ];

        // 5. جلب البيانات للجدول
        $users = (clone $query)->latest()->paginate(20)->withQueryString();
        
        // 6. جلب الأسماء للبحث الذكي (SmartSelect)
        $allUsers = \App\Models\User::select('first_name', 'last_name')->get()
            ->map(fn($u) => trim($u->first_name . ' ' . $u->last_name))
            ->filter()
            ->unique()
            ->map(fn($name) => ['id' => $name, 'name' => $name])
            ->values()
            ->toArray();

        // 7. استجابة AJAX (عند الفلترة)
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.users.partials._table', compact('users'))->render(),
                'stats' => $stats,
                'chartData' => $chartData,
                'typeChartData' => $typeChartData,
            ]);
        }

        // 8. العرض العادي
        return view('admin.users.index', [
            'users'           => $users,
            'allUsers'        => $allUsers,
            'filters'         => $filters,
            'stats'           => $stats,
            'chartData'       => $chartData,
            'typeChartData'   => $typeChartData,
            'userTypeOptions' => $this->getCreatableTypes($actor),
            'statusOptions'   => \App\Enums\UserStatus::cases(),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // ➕ CREATE
    // ═══════════════════════════════════════════════════════════════

    public function create(Request $request): View
    {
        return view('admin.users.create', [
            'userTypeOptions' => $this->getCreatableTypes($request->user()),
            'statusOptions'   => UserStatus::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        try {
            $user = $this->userService->createUser(
                $request->validated(),
                $request->user()
            );

            return redirect()
                ->route('admin.users.show', $user)
                ->with('success', "تم إنشاء حساب {$user->full_name} بنجاح.");

        } catch (UserManagementException $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 👁️ SHOW
    // ═══════════════════════════════════════════════════════════════

    public function show(User $user): View
    {
        $user->load([
            'branch.store',
            'deliveryAgent',
            'wallet',
            'roles',
        ]);

        // آخر 10 عمليات دخول (إن وُجد جدول login_history)
        $recentLogins = method_exists($user, 'loginHistory')
            ? $user->loginHistory()->latest()->take(10)->get()
            : collect();

        return view('admin.users.show', [
            'user'         => $user,
            'recentLogins' => $recentLogins,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // ✏️ EDIT / UPDATE
    // ═══════════════════════════════════════════════════════════════

    public function edit(User $user): View
    {
        $user->load(['branch.store', 'deliveryAgent']);

        return view('admin.users.edit', [
            'user'            => $user,
            'statusOptions'   => UserStatus::cases(),
            'userTypeOptions' => $this->getCreatableTypes(request()->user()),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->userService->updateUser(
                $user,
                $request->validated(),
                $request->user()
            );

            return redirect()
                ->route('admin.users.show', $user)
                ->with('success', 'تم تحديث بيانات المستخدم بنجاح.');

        } catch (UserManagementException $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

      // ═══════════════════════════════════════════════════════════════
    // 🎛️ إجراءات الحالة والإجراءات (محدثة لدعم AJAX)
    // ═══════════════════════════════════════════════════════════════

    public function activate(Request $request, User $user): RedirectResponse|JsonResponse
    {
        try {
            $this->userService->activate($user, $request->user());
            
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => "تم تنشيط حساب {$user->full_name}.", 'new_status' => $user->fresh()->status]);
            }
            return back()->with('success', "تم تنشيط حساب {$user->full_name}.");
        } catch (UserManagementException $e) {
            if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function suspend(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        try {
            $this->userService->suspend($user, $request->user(), $request->input('reason'));
            
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => "تم إيقاف حساب {$user->full_name} مؤقتاً.", 'new_status' => $user->fresh()->status]);
            }
            return back()->with('success', "تم إيقاف حساب {$user->full_name} مؤقتاً.");
        } catch (UserManagementException $e) {
            if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, User $user): RedirectResponse|JsonResponse
    {
        try {
            $this->userService->deleteUser($user, $request->user());
            
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => "تم حذف حساب {$user->full_name}."]);
            }
            return redirect()->route('admin.users.index')->with('success', "تم حذف حساب {$user->full_name}.");
        } catch (UserManagementException $e) {
            if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function resetPassword(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'confirmed', 'min:8'],
        ], [
            'password.required'  => 'كلمة المرور مطلوبة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.min'       => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
        ]);

        try {
            $this->userService->setPassword($user, $request->input('password'), $request->user());
            
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => "تم تغيير كلمة مرور {$user->full_name} وإنهاء كل جلساته."]);
            }
            return back()->with('success', "تم تغيير كلمة مرور {$user->full_name} وإنهاء كل جلساته.");
        } catch (UserManagementException $e) {
            if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function restore(Request $request, int $userId): RedirectResponse
    {
        try {
            $user = $this->userService->restoreUser($userId, $request->user());

            return redirect()
                ->route('admin.users.show', $user)
                ->with('success', "تم استرجاع حساب {$user->full_name}.");

        } catch (UserManagementException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 🎛️ إجراءات الحالة
    // ═══════════════════════════════════════════════════════════════

   

    // ═══════════════════════════════════════════════════════════════
    // 🛡️ Helpers
    // ═══════════════════════════════════════════════════════════════

    /**
     * الأنواع القابلة للإنشاء حسب صلاحيات المستخدم الحالي.
     */
    protected function getCreatableTypes(User $actor): array
    {
        $types = [
            UserType::ADMIN,
            UserType::SUPPORT,
            UserType::BRANCH,
            UserType::DELIVERY_AGENT,
        ];

        if ($actor->isSuperAdmin()) {
            array_unshift($types, UserType::SUPER_ADMIN);
        }

        return $types;
    }
    public function getUsersListAjax()
{
    $allUsers = User::select('first_name', 'last_name')
        ->get()
        ->map(fn($u) => trim($u->first_name . ' ' . $u->last_name))
        ->filter()
        ->unique()
        ->map(fn($name) => ['id' => $name, 'name' => $name])
        ->values()
        ->toArray();

    return response()->json($allUsers);
}
}