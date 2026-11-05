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

    public function index(IndexUserRequest $request): View
    {
        $filters = $request->filters();
        $users = $this->userService->getFilteredUsers($filters, $request->user());

        // إحصائيات سريعة للـ header
        $stats = [
            'total'     => $users->total(),
            'active'    => User::where('status', UserStatus::ACTIVE->value)->count(),
            'suspended' => User::where('status', UserStatus::SUSPENDED->value)->count(),
            'pending'   => User::where('status', UserStatus::PENDING->value)->count(),
        ];

        return view('admin.users.index', [
            'users'              => $users,
            'filters'            => $filters,
            'stats'              => $stats,
            'userTypeOptions'    => $this->getCreatableTypes($request->user()),
            'statusOptions'      => UserStatus::cases(),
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
    // 🗑️ DESTROY / RESTORE
    // ═══════════════════════════════════════════════════════════════

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            $this->userService->deleteUser($user, $request->user());

            return redirect()
                ->route('admin.users.index')
                ->with('success', "تم حذف حساب {$user->full_name}.");

        } catch (UserManagementException $e) {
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

    public function activate(Request $request, User $user): RedirectResponse
    {
        try {
            $this->userService->activate($user, $request->user());

            return back()->with('success', "تم تنشيط حساب {$user->full_name}.");

        } catch (UserManagementException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->userService->suspend(
                $user,
                $request->user(),
                $request->input('reason')
            );

            return back()->with('success', "تم إيقاف حساب {$user->full_name} مؤقتاً.");

        } catch (UserManagementException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔑 كلمة المرور
    // ═══════════════════════════════════════════════════════════════

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'confirmed', 'min:8'],
        ], [
            'password.required'  => 'كلمة المرور مطلوبة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.min'       => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
        ]);

        try {
            $this->userService->setPassword(
                $user,
                $request->input('password'),
                $request->user()
            );

            return back()->with('success', "تم تغيير كلمة مرور {$user->full_name} وإنهاء كل جلساته.");

        } catch (UserManagementException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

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
}