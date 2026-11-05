<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class NotificationController extends Controller
{
    // ═══════════════════════════════════════════════════════════════
    // ثوابت
    // ═══════════════════════════════════════════════════════════════

    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    // ═══════════════════════════════════════════════════════════════
    // INDEX — عرض قائمة الإشعارات
    // ═══════════════════════════════════════════════════════════════

    /**
     * عرض إشعارات المستخدم مع دعم الفلترة والبحث
     *
     * GET /notifications
     */
    public function index(Request $request): View
    {
        $user = auth()->user();

        // ═══ Pagination ديناميكي ═══
        $perPage = max(5, min(
            self::MAX_PER_PAGE,
            (int) $request->input('per_page', self::PER_PAGE)
        ));

        // ═══ Query الأساسي ═══
        $query = $user->notifications();

        // ═══ فلترة: غير المقروءة فقط ═══
        if ($request->boolean('unread')) {
            $query = $user->unreadNotifications();
        }

        // ═══ فلترة حسب النوع ═══
        if ($request->filled('type')) {
            $type = $request->input('type');
            $query->where('data->type', $type);
        }

        // ═══ بحث في العنوان والنص ═══
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('data->title', 'like', "%{$search}%")
                  ->orWhere('data->body', 'like', "%{$search}%");
            });
        }

        // ═══ فلترة حسب التاريخ ═══
        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->input('to'));
        }

        // ═══ النتائج ═══
        $notifications = $query->paginate($perPage)->withQueryString();

        // ═══ إحصائيات ═══
        $stats = [
            'total'      => $user->notifications()->count(),
            'unread'     => $user->unreadNotifications()->count(),
            'today'      => $user->notifications()
                ->whereDate('created_at', today())->count(),
            'this_week'  => $user->notifications()
                ->where('created_at', '>=', now()->startOfWeek())->count(),
        ];

        // ═══ أنواع الإشعارات المتاحة (للفلتر) ═══
        $availableTypes = $this->getAvailableTypes($user);

        return view('notifications.index', compact(
            'notifications',
            'stats',
            'availableTypes'
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    // SHOW — عرض إشعار واحد
    // ═══════════════════════════════════════════════════════════════

    /**
     * عرض تفاصيل إشعار
     *
     * GET /notifications/{id}
     */
    public function show(string $id): View
    {
        $user = auth()->user();

        $notification = $user->notifications()->findOrFail($id);

        // ═══ تعليم تلقائي كمقروء عند العرض ═══
        if (is_null($notification->read_at)) {
            $notification->markAsRead();

            Log::debug('Notification auto-marked as read', [
                'user_id'         => $user->id,
                'notification_id' => $id,
            ]);
        }

        // ═══ تحويل data إلى array ═══
        $notificationData = is_array($notification->data)
            ? $notification->data
            : json_decode($notification->data, true) ?? [];

        return view('notifications.show', compact('notification', 'notificationData'));
    }

    // ═══════════════════════════════════════════════════════════════
    // MARK AS READ
    // ═══════════════════════════════════════════════════════════════

    /**
     * تعليم إشعار كمقروء
     *
     * POST /notifications/{id}/read
     */
    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $notification = $user->notifications()->findOrFail($id);

            // ═══ لا نُعيد التعليم إذا كان مقروءاً ═══
            if (is_null($notification->read_at)) {
                $notification->markAsRead();

                Log::debug('Notification marked as read', [
                    'user_id'         => $user->id,
                    'notification_id' => $id,
                ]);
            }

            // ═══ استجابة AJAX ═══
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'unread_count' => $user->unreadNotifications()->count(),
                ]);
            }

            return back()->with('success', '✅ تم تعليم الإشعار كمقروء');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'الإشعار غير موجود',
                ], 404);
            }

            return back()->with('error', 'الإشعار غير موجود');
        } catch (\Throwable $e) {
            Log::error('Failed to mark notification as read', [
                'user_id'         => $user->id,
                'notification_id' => $id,
                'error'           => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل التعليم',
                ], 500);
            }

            return back()->with('error', 'فشل التعليم');
        }
    }

    /**
     * تعليم جميع الإشعارات كمقروءة
     *
     * POST /notifications/mark-all-read
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $count = $user->unreadNotifications->count();

            if ($count > 0) {
                $user->unreadNotifications->markAsRead();

                Log::info('All notifications marked as read', [
                    'user_id' => $user->id,
                    'count'   => $count,
                ]);
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'count'   => $count,
                ]);
            }

            return back()->with('success', $count > 0
                ? "✅ تم تعليم {$count} إشعار كمقروء"
                : 'لا توجد إشعارات غير مقروءة');

        } catch (\Throwable $e) {
            Log::error('Failed to mark all as read', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل التعليم',
                ], 500);
            }

            return back()->with('error', 'فشل التعليم');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // DELETE
    // ═══════════════════════════════════════════════════════════════

    /**
     * حذف إشعار
     *
     * DELETE /notifications/{id}
     */
    public function destroy(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $notification = $user->notifications()->findOrFail($id);
            $notification->delete();

            Log::debug('Notification deleted', [
                'user_id'         => $user->id,
                'notification_id' => $id,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'unread_count' => $user->unreadNotifications()->count(),
                ]);
            }

            return back()->with('success', '✅ تم حذف الإشعار');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'الإشعار غير موجود'], 404);
            }
            return back()->with('error', 'الإشعار غير موجود');

        } catch (\Throwable $e) {
            Log::error('Failed to delete notification', [
                'user_id'         => $user->id,
                'notification_id' => $id,
                'error'           => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'فشل الحذف'], 500);
            }
            return back()->with('error', 'فشل الحذف');
        }
    }

    /**
     * حذف جميع الإشعارات المقروءة
     *
     * DELETE /notifications/clear-read
     */
    public function clearRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $count = $user->readNotifications()->count();

            if ($count > 0) {
                $user->readNotifications()->delete();

                Log::info('All read notifications cleared', [
                    'user_id' => $user->id,
                    'count'   => $count,
                ]);
            }

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'count' => $count]);
            }

            return back()->with('success', $count > 0
                ? "✅ تم حذف {$count} إشعار مقروء"
                : 'لا توجد إشعارات مقروءة');

        } catch (\Throwable $e) {
            Log::error('Failed to clear read notifications', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'فشل الحذف'], 500);
            }

            return back()->with('error', 'فشل الحذف');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // API — عدد الإشعارات غير المقروءة
    // ═══════════════════════════════════════════════════════════════

    /**
     * عدد الإشعارات غير المقروءة (AJAX/Polling)
     *
     * GET /notifications/unread-count
     */
    public function unreadCount(): JsonResponse
    {
        $user = auth()->user();

        return response()->json([
            'success' => true,
            'count'   => $user->unreadNotifications()->count(),
            'recent'  => $user->unreadNotifications()
                ->limit(5)
                ->get()
                ->map(fn ($n) => [
                    'id'         => $n->id,
                    'title'      => data_get($n->data, 'title', 'إشعار'),
                    'body'       => data_get($n->data, 'body'),
                    'action_url' => data_get($n->data, 'action_url'),
                    'type'       => data_get($n->data, 'type'),
                    'created_at' => $n->created_at->diffForHumans(),
                ]),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // PRIVATE HELPERS
    // ═══════════════════════════════════════════════════════════════

    /**
     * استخراج أنواع الإشعارات المتاحة للمستخدم
     */
    protected function getAvailableTypes($user): array
    {
        try {
            return DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->where('notifiable_type', get_class($user))
                ->whereNotNull('data')
                ->select(DB::raw("json_extract(data, '$.type') as type"))
                ->distinct()
                ->pluck('type')
                ->filter()
                ->toArray();
        } catch (\Throwable $e) {
            // SQLite أو MySQL قد لا يدعم json_extract بنفس الطريقة
            return [];
        }
    }
}