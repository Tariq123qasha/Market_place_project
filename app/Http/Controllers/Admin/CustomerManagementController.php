<?php

namespace App\Http\Controllers\Admin;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class CustomerManagementController extends Controller
{
    /**
     * عرض العملاء والإحصائيات والمخططات.
     */
    public function index(Request $request): View|JsonResponse
    {
        /*
        |--------------------------------------------------------------------------
        | 1. التحقق من الفلاتر
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,suspended'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $status = $validated['status'] ?? null;

        $perPage = (int) ($validated['per_page'] ?? 20);

        /*
        |--------------------------------------------------------------------------
        | 2. الاستعلام الأساسي
        |--------------------------------------------------------------------------
        |
        | جميع العمليات تبدأ من العملاء فقط.
        | لا تشمل المشرفين أو البائعين أو موظفي الدعم.
        |
        */

        $query = User::query()
            ->where('user_type', 'customer');

   /*
|--------------------------------------------------------------------------
| 3. البحث عن العميل
|--------------------------------------------------------------------------
*/

if ($search !== '') {

    // تقسيم الاسم الكامل إلى كلمات منفصلة
    $searchTokens = preg_split(
        '/\s+/u',
        trim($search),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $searchTokens = array_unique($searchTokens);

    $query->where(function ($q) use ($searchTokens) {

        /*
         * يجب أن تتطابق كل كلمة مع عمود واحد على الأقل.
         *
         * مثال:
         * محمد أحمد
         *
         * محمد => first_name
         * أحمد => last_name
         */

        foreach ($searchTokens as $token) {

            $q->where(function ($subQuery) use ($token) {

                $subQuery
                    ->where('first_name', 'like', "%{$token}%")
                    ->orWhere('last_name', 'like', "%{$token}%")
                    ->orWhere('email', 'like', "%{$token}%")
                    ->orWhere('phone', 'like', "%{$token}%");

            });

        }

    });

}

        /*
        |--------------------------------------------------------------------------
        | 4. فلترة الحالة
        |--------------------------------------------------------------------------
        */

        if ($status !== null && $status !== '') {

            $query->where('status', $status);

        }

        /*
        |--------------------------------------------------------------------------
        | 5. الإحصائيات
        |--------------------------------------------------------------------------
        |
        | الإحصائيات تعتمد على نفس فلاتر البحث والحالة.
        |
        */

        $statsQuery = clone $query;

        $stats = [
            'total' => (clone $statsQuery)->count(),

            'active' => (clone $statsQuery)
                ->where('status', 'active')
                ->count(),

            'suspended' => (clone $statsQuery)
                ->where('status', 'suspended')
                ->count(),

            'new' => (clone $statsQuery)
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | 6. بيانات مخطط توزيع العملاء حسب الحالة
        |--------------------------------------------------------------------------
        */

        $statusCounts = (clone $query)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $statusLabels = [
            'active' => 'نشط',
            'suspended' => 'معلق',
            'pending' => 'قيد الانتظار',
            'inactive' => 'غير نشط',
        ];

        $statusStats = $statusCounts
            ->map(function ($item) use ($statusLabels) {

                $statusValue = $item->status ?? 'unknown';

                return [
                    'name' => $statusLabels[$statusValue]
                        ?? 'حالة أخرى',

                    'value' => (int) $item->total,
                ];

            })
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | 7. بيانات مخطط تسجيل العملاء خلال آخر 7 أيام
        |--------------------------------------------------------------------------
        |
        | استخدام DATE() لتجميع الأيام، وهي مدعومة في MySQL وSQLite.
        | نستخدم نفس فلاتر العملاء النشطة.
        |
        */

        $startDate = now()->subDays(6)->startOfDay();

        $registrationRows = (clone $query)
            ->where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as registration_date')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('registration_date')
            ->orderBy('registration_date')
            ->get()
            ->keyBy('registration_date');

        $registrationStats = [];

        for ($i = 6; $i >= 0; $i--) {

            $date = now()->subDays($i);

            $dateKey = $date->toDateString();

            $registrationStats[] = [
                'date' => $dateKey,

                'label' => $date->format('m-d'),

                'total' => (int) (
                    $registrationRows->get($dateKey)->total ?? 0
                ),
            ];

        }

        /*
        |--------------------------------------------------------------------------
        | 8. جلب العملاء
        |--------------------------------------------------------------------------
        */

        $customers = (clone $query)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | 9. استجابة AJAX
        |--------------------------------------------------------------------------
        */

        if ($request->boolean('ajax')) {

            $html = view(
                'admin.customers._table',
                [
                    'customers' => $customers,
                ]
            )->render();

            return response()->json([

                'success' => true,

                'html' => $html,

                'stats' => $stats,

                'statusStats' => $statusStats,

                'registrationStats' => $registrationStats,

                'pagination' => [
                    'current_page' => $customers->currentPage(),
                    'last_page' => $customers->lastPage(),
                    'per_page' => $customers->perPage(),
                    'total' => $customers->total(),
                ],

            ]);

        }

        /*
        |--------------------------------------------------------------------------
        | 10. عرض الصفحة
        |--------------------------------------------------------------------------
        */

        return view('admin.customers.index', compact(
            'customers',
            'stats',
            'statusStats',
            'registrationStats'
        ));
    }

    /**
     * عرض تفاصيل العميل.
     */
public function show(User $customer): View
{
    // تحميل بيانات المستخدم وسجل العميل وعناوينه
    $customer->load([
        'customer.addresses',
        'customer.referrer.user',
        'customer.referrals.user',
    ]);

    $customerProfile = $customer->customer;
$ordersQuery = $customerProfile
    ? $customerProfile->orders()
    : \App\Models\Order::whereRaw('1 = 0');

$firstOrderAt = (clone $ordersQuery)
    ->oldest('created_at')
    ->value('created_at');

$lastOrderAt = (clone $ordersQuery)
    ->latest('created_at')
    ->value('created_at');

$totalOrders = (clone $ordersQuery)->count();
    // إحصائيات افتراضية
    $stats = [
        'orders' => 0,
        'total_spent' => 0,
        'average_order_value' => 0,
        'loyalty_points' => 0,
        'addresses' => 0,
        'referrals' => 0,
    ];

    if ($customerProfile) {
        // الطلبات مرتبطة بـ Customer ID وليس User ID
        $ordersQuery = Order::where(
            'customer_id',
            $customerProfile->id
        );

        $stats['orders'] = (clone $ordersQuery)->count();

        $stats['total_spent'] = (clone $ordersQuery)
            ->sum('grand_total');

        $stats['average_order_value'] = $stats['orders'] > 0
            ? $stats['total_spent'] / $stats['orders']
            : 0;

        $stats['loyalty_points'] = $customerProfile->loyalty_points ?? 0;

        $stats['addresses'] = $customerProfile->addresses->count();

        $stats['referrals'] = $customerProfile->referrals()->count();
    }

    return view('admin.customers.show', compact(
        'customer',
        'customerProfile',
        'stats',
        'firstOrderAt',
'lastOrderAt',
'totalOrders',
    ));
}

    /**
     * تعليق حساب العميل.
     */
  public function suspend(Request $request, User $customer)
{
    // التأكد من أن الحساب عميل
    abort_unless(
        $customer->user_type === 'customer',
        404,
        'العميل غير موجود.'
    );

    // التحقق من سبب التعطيل
    $validated = $request->validate([
        'reason' => ['required', 'string', 'max:500'],
    ], [
        'reason.required' => 'يرجى إدخال سبب تعطيل العميل.',
        'reason.string'   => 'سبب التعطيل يجب أن يكون نصاً.',
        'reason.max'      => 'سبب التعطيل يجب ألا يتجاوز 500 حرف.',
    ]);

    // منع تكرار عملية التعطيل
    if ($customer->status === 'suspended') {
        $message = 'حساب العميل معطل بالفعل.';

        return $request->expectsJson()
            ? response()->json([
                'success' => false,
                'message' => $message,
            ], 422)
            : back()->with('info', $message);
    }

    // تحديث حالة المستخدم وسجل العميل داخل معاملة واحدة
    DB::transaction(function () use ($customer, $validated) {

        $customer->update([
            'status' => 'suspended',
        ]);

        $customerProfile = $customer->customer;

        if ($customerProfile) {
            $customerProfile->update([
                'status'           => 'suspended',
                'suspended_reason' => $validated['reason'],
                'suspended_at'     => now(),
            ]);
        }
    });

    $message = 'تم تعطيل حساب العميل بنجاح.';

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'customer' => [
                'id'        => $customer->id,
                'full_name' => $customer->full_name,
                'status'    => 'suspended',
            ],
        ]);
    }

    return redirect()
        ->back()
        ->with('success', $message);
}
    /**
     * إعادة تنشيط حساب العميل.
     */
 public function reactivate(Request $request, User $customer)
{
    // التأكد من أن الحساب عميل
    abort_unless(
        $customer->user_type === 'customer',
        404,
        'العميل غير موجود.'
    );

    // منع تكرار عملية التفعيل
    if ($customer->status === 'active') {
        $message = 'حساب العميل مفعل بالفعل.';

        return $request->expectsJson()
            ? response()->json([
                'success' => false,
                'message' => $message,
            ], 422)
            : back()->with('info', $message);
    }

    // تحديث حالة المستخدم وسجل العميل داخل معاملة واحدة
    DB::transaction(function () use ($customer) {

        $customer->update([
            'status' => 'active',
        ]);

        $customerProfile = $customer->customer;

        if ($customerProfile) {
            $customerProfile->update([
                'status'           => 'active',
                'suspended_reason' => null,
                'suspended_at'     => null,
            ]);
        }
    });

    $message = 'تم تفعيل حساب العميل بنجاح.';

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'customer' => [
                'id'        => $customer->id,
                'full_name' => $customer->full_name,
                'status'    => 'active',
            ],
        ]);
    }

    return redirect()
        ->back()
        ->with('success', $message);
}
}