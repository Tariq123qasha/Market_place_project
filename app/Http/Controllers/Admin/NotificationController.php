<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BulkNotification;
use App\Models\User;
use App\Services\BulkNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected BulkNotificationService $bulkService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 1) Dashboard — إحصائيات + آخر الإشعارات
    // ═══════════════════════════════════════════════════════════════

    /**
     * لوحة إدارة الإشعارات
     * GET /admin/notifications
     */
    public function index(Request $request): View
    {
        // ═══ إحصائيات ═══
        $stats = $this->getStats();

        // ═══ الإشعارات الجماعية ═══
        $bulkNotifications = BulkNotification::with('creator:id,first_name,last_name')
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->input('status'));
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->input('search'));
                $q->where(function ($sq) use ($search) {
                    $sq->where('title', 'like', "%{$search}%")
                       ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15, ['*'], 'bulk_page')
            ->withQueryString();

        // ═══ الإشعارات الفردية (آخر 10) ═══
        $recentNotifications = DB::table('notifications')
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $row->data = is_string($row->data) ? json_decode($row->data, true) : $row->data;
                return $row;
            });

        // ═══ توزيع الأنواع ═══
        $typesDistribution = $this->getTypesDistribution();

        return view('admin.notifications.index', compact(
            'stats',
            'bulkNotifications',
            'recentNotifications',
            'typesDistribution'
        ));
    }

    /**
     * إحصائيات الإشعارات
     */
    protected function getStats(): array
    {
        return [
            'total'           => DB::table('notifications')->count(),
            'unread'          => DB::table('notifications')->whereNull('read_at')->count(),
            'today'           => DB::table('notifications')
                ->whereDate('created_at', today())->count(),
            'this_week'       => DB::table('notifications')
                ->where('created_at', '>=', now()->startOfWeek())->count(),

            'bulk_total'      => BulkNotification::count(),
            'bulk_sent'       => BulkNotification::where('status', 'sent')->count(),
            'bulk_scheduled'  => BulkNotification::where('status', 'scheduled')->count(),
            'bulk_draft'      => BulkNotification::where('status', 'draft')->count(),
        ];
    }

    /**
     * توزيع أنواع الإشعارات
     */
    protected function getTypesDistribution(): array
    {
        try {
            return DB::table('notifications')
                ->select(DB::raw("json_extract(data, '$.type') as type"), DB::raw('COUNT(*) as count'))
                ->whereNotNull('data')
                ->groupBy('type')
                ->orderByDesc('count')
                ->limit(10)
                ->get()
                ->pluck('count', 'type')
                ->toArray();
        } catch (\Throwable $e) {
            // SQLite قد لا يدعم json_extract
            return [];
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 2) Bulk Notifications — Create
    // ═══════════════════════════════════════════════════════════════

    /**
     * صفحة إنشاء إشعار جماعي
     * GET /admin/notifications/create
     */
    public function create(): View
    {
        // ═══ خيارات الجمهور ═══
        $audiences = [
            'all_customers'    => 'كل العملاء',
            'active_customers' => 'العملاء النشطون',
            'all_branches'     => 'كل الفروع',
            'all_users'        => 'كل المستخدمين',
            'specific_segment' => 'فئة محددة',
            'specific_users'   => 'مستخدمون محددون',
        ];

        // ═══ القنوات المتاحة ═══
        $channels = [
            'in_app' => ['label' => 'داخل التطبيق', 'icon' => 'fa-bell'],
            'email'  => ['label' => 'البريد',        'icon' => 'fa-envelope'],
            'sms'    => ['label' => 'SMS',           'icon' => 'fa-sms'],
            'push'   => ['label' => 'Push',          'icon' => 'fa-mobile-alt'],
        ];

        // ═══ فئات العملاء ═══
        $segments = \App\Models\Customer::query()
            ->select('customer_segment')
            ->whereNotNull('customer_segment')
            ->distinct()
            ->pluck('customer_segment', 'customer_segment')
            ->toArray();

        return view('admin.notifications.create', compact(
            'audiences',
            'channels',
            'segments'
        ));
    }

    /**
     * حفظ إشعار جماعي
     * POST /admin/notifications
     */
    public function store(Request $request): RedirectResponse
{
    // ═══════════════════════════════════════════════════════════════
    // 1. تطبيع البيانات قبل التحقق (Normalize Data)
    // ═══════════════════════════════════════════════════════════════
    $input = $request->all();
    
    // ✅ إصلاح 1: تحويل target_data.segment من مصفوفة إلى نص
    if (isset($input['target_data']['segment'])) {
        $segment = $input['target_data']['segment'];
        if (is_array($segment)) {
            $input['target_data']['segment'] = reset($segment) ?: null;
        }
        // تحويل النص الفارغ إلى null
        if ($input['target_data']['segment'] === '') {
            $input['target_data']['segment'] = null;
        }
    }
    
    // ✅ إصلاح 2: التأكد من أن target_data.user_ids مصفوفة من أرقام
    if (isset($input['target_data']['user_ids'])) {
        $ids = $input['target_data']['user_ids'];
        if (!is_array($ids)) {
            $input['target_data']['user_ids'] = [(int) $ids];
        } else {
            $input['target_data']['user_ids'] = array_map('intval', array_filter($ids));
        }
        if (empty($input['target_data']['user_ids'])) {
            unset($input['target_data']['user_ids']);
        }
    }
    
    // ✅ إصلاح 3: التوقيت — تحويل الفارغ إلى null
    if (empty($input['scheduled_at'])) {
        $input['scheduled_at'] = null;
    }
    
    // ✅ إصلاح 4: تنقية القنوات (حذف القيم غير الصالحة)
    if (isset($input['channels']) && is_array($input['channels'])) {
        $input['channels'] = array_values(array_filter($input['channels'], function ($ch) {
            return in_array($ch, ['in_app', 'email', 'sms', 'push'], true);
        }));
    }
    
    // دمج البيانات المُعدّلة في الطلب قبل التحقق
    $request->merge($input);

    // ═══════════════════════════════════════════════════════════════
    // 2. التحقق من الصحة
    // ═══════════════════════════════════════════════════════════════
    $validated = $request->validate([
        'title'           => ['required', 'string', 'max:255'],
        'body'            => ['required', 'string', 'max:5000'],
        'action_url'      => ['nullable', 'string', 'max:500'],
        'action_text'     => ['nullable', 'string', 'max:50'],
        'image_url'       => ['nullable', 'string', 'max:500'],

        'target_audience' => ['required', 'in:all_customers,all_branches,all_users,active_customers,specific_segment,specific_users'],
        'target_data'     => ['nullable', 'array'],
        'target_data.segment'  => ['nullable', 'string', 'max:100'],
        'target_data.user_ids' => ['nullable', 'array'],
        'target_data.user_ids.*' => ['integer', 'exists:users,id'],

        'channels'        => ['required', 'array', 'min:1'],
        'channels.*'      => ['in:in_app,email,sms,push'],

        'scheduled_at'    => ['nullable', 'date', 'after:now'],
    ], [
        'title.required'           => 'العنوان مطلوب',
        'body.required'            => 'نص الإشعار مطلوب',
        'target_audience.required' => 'الجمهور المستهدف مطلوب',
        'channels.required'        => 'يجب اختيار قناة واحدة على الأقل',
        'channels.min'             => 'يجب اختيار قناة واحدة على الأقل',
        'scheduled_at.after'       => 'وقت الإرسال يجب أن يكون في المستقبل',
    ]);

    // ═══════════════════════════════════════════════════════════════
    // 3. تحقق منطقي إضافي
    // ═══════════════════════════════════════════════════════════════
    if ($validated['target_audience'] === 'specific_segment' && empty($validated['target_data']['segment'])) {
        return back()->withInput()->withErrors(['target_data.segment' => 'يرجى اختيار فئة العملاء']);
    }
    if ($validated['target_audience'] === 'specific_users' && empty($validated['target_data']['user_ids'])) {
        return back()->withInput()->withErrors(['target_data.user_ids' => 'يرجى اختيار مستخدم واحد على الأقل']);
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. الحفظ
    // ═══════════════════════════════════════════════════════════════
    try {
        $bulk = $this->bulkService->create($validated, auth()->user());

        Log::info('Bulk notification created', [
            'bulk_id'     => $bulk->id,
            'audience'    => $validated['target_audience'],
            'channels'    => $validated['channels'],
            'created_by'  => auth()->id(),
        ]);

        $message = !empty($validated['scheduled_at'])
            ? '✅ تم جدولة الإشعار الجماعي'
            : '✅ تم إنشاء الإشعار — جاهز للإرسال';

        return redirect()
            ->route('admin.notifications.show', $bulk)
            ->with('success', $message);

    } catch (\Throwable $e) {
        Log::error('Bulk notification creation failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return back()
            ->withInput()
            ->with('error', 'فشل الإنشاء: ' . $e->getMessage());
    }
}

    // ═══════════════════════════════════════════════════════════════
    // 3) Bulk Notifications — Show / Send / Delete
    // ═══════════════════════════════════════════════════════════════

    /**
     * عرض تفاصيل إشعار جماعي
     * GET /admin/notifications/{bulkNotification}
     */
    public function show(BulkNotification $bulkNotification): View
    {
        $bulkNotification->load('creator:id,first_name,last_name');

        // ═══ عيّنة من الإشعارات المُرسَلة ═══
        $sampleNotifications = collect();
        if ($bulkNotification->status === 'sent') {
            $sampleNotifications = DB::table('notifications')
                ->where('data', 'like', '%"bulk_id":' . $bulkNotification->id . '%')
                ->latest()
                ->limit(20)
                ->get();
        }

        // ═══ إحصائيات الإرسال ═══
        $deliveryStats = [
            'sent'     => $bulkNotification->sent_count ?? 0,
            'read'     => $bulkNotification->read_count ?? 0,
            'read_rate' => $bulkNotification->sent_count > 0
                ? round(($bulkNotification->read_count / $bulkNotification->sent_count) * 100, 1)
                : 0,
            'failed'   => max(0, ($bulkNotification->total_recipients ?? 0) - ($bulkNotification->sent_count ?? 0)),
        ];

        return view('admin.notifications.show', compact(
            'bulkNotification',
            'sampleNotifications',
            'deliveryStats'
        ));
    }

    /**
     * إرسال إشعار جماعي فوراً
     * POST /admin/notifications/{bulkNotification}/send
     */
    public function send(BulkNotification $bulkNotification): RedirectResponse
    {
        // ═══ الحماية ═══
        if ($bulkNotification->status === 'sent') {
            return back()->with('warning', 'هذا الإشعار أُرسل مسبقاً');
        }

        if ($bulkNotification->status === 'sending') {
            return back()->with('warning', 'هذا الإشعار قيد الإرسال حالياً');
        }

        try {
            $this->bulkService->send($bulkNotification);

            Log::info('Bulk notification sent', [
                'bulk_id'     => $bulkNotification->id,
                'recipients'  => $bulkNotification->total_recipients,
                'sent_by'     => auth()->id(),
            ]);

            return redirect()
                ->route('admin.notifications.show', $bulkNotification)
                ->with('success', '✅ تم إرسال الإشعار بنجاح إلى ' . $bulkNotification->total_recipients . ' مستخدم');

        } catch (\Throwable $e) {
            Log::error('Bulk notification send failed', [
                'bulk_id' => $bulkNotification->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل الإرسال: ' . $e->getMessage());
        }
    }

    /**
     * حذف إشعار جماعي
     * DELETE /admin/notifications/{bulkNotification}
     */
    public function destroy(BulkNotification $bulkNotification): RedirectResponse
    {
        if ($bulkNotification->status === 'sending') {
            return back()->with('error', 'لا يمكن حذف إشعار قيد الإرسال');
        }

        try {
            $title = $bulkNotification->title;
            $bulkNotification->delete();

            Log::info('Bulk notification deleted', [
                'title'      => $title,
                'deleted_by' => auth()->id(),
            ]);

            return redirect()
                ->route('admin.notifications.index')
                ->with('success', '✅ تم حذف الإشعار');

        } catch (\Throwable $e) {
            Log::error('Bulk notification delete failed', [
                'bulk_id' => $bulkNotification->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->with('error', 'فشل الحذف: ' . $e->getMessage());
        }
    }

    /**
     * إلغاء إرسال مجدول
     * POST /admin/notifications/{bulkNotification}/cancel
     */
    public function cancel(BulkNotification $bulkNotification): RedirectResponse
    {
        if ($bulkNotification->status !== 'scheduled') {
            return back()->with('error', 'يمكن فقط إلغاء الإشعارات المجدولة');
        }

        try {
            $bulkNotification->update([
                'status'       => 'draft',
                'scheduled_at' => null,
            ]);

            Log::info('Bulk notification cancelled', [
                'bulk_id'    => $bulkNotification->id,
                'cancelled_by' => auth()->id(),
            ]);

            return back()->with('success', '✅ تم إلغاء الجدولة — الإشعار الآن كمسودة');

        } catch (\Throwable $e) {
            return back()->with('error', 'فشل الإلغاء: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 4) Individual Notifications — View + Actions
    // ═══════════════════════════════════════════════════════════════

    /**
     * عرض إشعار فردي
     * GET /admin/notifications/single/{notificationId}
     */
    public function showSingle(string $notificationId): View
    {
        $notification = DB::table('notifications')->where('id', $notificationId)->first();

        if (!$notification) {
            abort(404, 'الإشعار غير موجود');
        }

        $notification->data = is_string($notification->data)
            ? json_decode($notification->data, true)
            : $notification->data;

        $user = User::find($notification->notifiable_id);

        return view('admin.notifications.single', compact('notification', 'user'));
    }

    /**
     * تعليم كل الإشعارات كمقروءة
     * POST /admin/notifications/mark-all-read
     */
    public function markAllRead(): RedirectResponse
    {
        $count = DB::table('notifications')
            ->whereNull('read_at')
            ->update([
                'read_at'    => now(),
                'updated_at' => now(),
            ]);

        Log::info('All notifications marked as read', [
            'count'      => $count,
            'marked_by'  => auth()->id(),
        ]);

        return back()->with('success', "✅ تم تعليم {$count} إشعار كمقروء");
    }

    /**
     * حذف الإشعارات المقروءة الأقدم من 30 يوم
     * DELETE /admin/notifications/cleanup
     */
    public function cleanup(): RedirectResponse
    {
        try {
            $count = DB::table('notifications')
                ->whereNotNull('read_at')
                ->where('read_at', '<', now()->subDays(30))
                ->delete();

            Log::info('Old notifications cleaned up', [
                'deleted'    => $count,
                'cleaned_by' => auth()->id(),
            ]);

            return back()->with('success', "✅ تم حذف {$count} إشعار قديم");

        } catch (\Throwable $e) {
            return back()->with('error', 'فشل التنظيف: ' . $e->getMessage());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 5) AJAX: Preview Recipients
    // ═══════════════════════════════════════════════════════════════

    /**
     * معاينة عدد المستلمين (AJAX)
     * POST /admin/notifications/preview-recipients
     */
    public function previewRecipients(Request $request): JsonResponse
    {
        $data = $request->validate([
            'target_audience'        => ['required', 'in:all_customers,all_branches,all_users,active_customers,specific_segment,specific_users'],
            'target_data'            => ['nullable', 'array'],
            'target_data.segment'    => ['nullable', 'string'],
            'target_data.user_ids'   => ['nullable', 'array'],
        ]);

        try {
            $count = $this->bulkService->countRecipients(
                $data['target_audience'],
                $data['target_data'] ?? []
            );

            return response()->json([
                'success' => true,
                'count'   => $count,
                'formatted' => number_format($count),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل حساب المستلمين',
            ], 500);
        }
    }
}