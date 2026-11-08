<?php

namespace App\Http\Controllers;

use App\Services\Navigation\NavigationDataService;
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

    private const PER_PAGE     = 20;
    private const MAX_PER_PAGE = 100;

    // ═══════════════════════════════════════════════════════════════
    // 🧠 HELPER — العدادات الحيّة
    // ═══════════════════════════════════════════════════════════════

    protected function freshCounts(): array
    {
        NavigationDataService::bustCache();

        return app(NavigationDataService::class)->getCounts(auth()->user());
    }

    // ═══════════════════════════════════════════════════════════════
    // 📄 INDEX — عرض قائمة الإشعارات
    // ═══════════════════════════════════════════════════════════════

    public function index(Request $request): View
    {
        $user = auth()->user();

        $perPage = max(5, min(
            self::MAX_PER_PAGE,
            (int) $request->input('per_page', self::PER_PAGE)
        ));

        $query = $user->notifications();

        if ($request->boolean('unread')) {
            $query = $user->unreadNotifications();
        }

        if ($request->filled('type')) {
            $type = $request->input('type');
            $query->where('data->type', $type);
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('data->title', 'like', "%{$search}%")
                  ->orWhere('data->body', 'like', "%{$search}%");
            });
        }

        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->input('to'));
        }

        $notifications = $query->paginate($perPage)->withQueryString();

        $stats = [
            'total'     => $user->notifications()->count(),
            'unread'    => $user->unreadNotifications()->count(),
            'today'     => $user->notifications()
                ->whereDate('created_at', today())->count(),
            'this_week' => $user->notifications()
                ->where('created_at', '>=', now()->startOfWeek())->count(),
        ];

        $availableTypes = $this->getAvailableTypes($user);

        return view('notifications.index', compact(
            'notifications',
            'stats',
            'availableTypes'
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    // 👁️ SHOW — عرض إشعار واحد
    // ═══════════════════════════════════════════════════════════════

    public function show(string $id): View
    {
        $user = auth()->user();

        $notification = $user->notifications()->findOrFail($id);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();

            // ✅ إبطال الكاش لأن العدادات تغيّرت
            NavigationDataService::bustCache();

            Log::debug('Notification auto-marked as read', [
                'user_id'         => $user->id,
                'notification_id' => $id,
            ]);
        }

        $notificationData = is_array($notification->data)
            ? $notification->data
            : json_decode($notification->data, true) ?? [];

        return view('notifications.show', compact('notification', 'notificationData'));
    }

    // ═══════════════════════════════════════════════════════════════
    // ✅ MARK AS READ — تعليم إشعار واحد
    // ═══════════════════════════════════════════════════════════════

    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        try {
            $notification = $user->notifications()->findOrFail($id);

            if (is_null($notification->read_at)) {
                $notification->markAsRead();

                Log::debug('Notification marked as read', [
                    'user_id'         => $user->id,
                    'notification_id' => $id,
                ]);
            }

            // ✅ استجابة AJAX
            if ($request->wantsJson()) {
                return response()->json([
                    'success'         => true,
                    'message'         => 'تم تعليم الإشعار كمقروء',
                    'notification_id' => $id,
                    'unread_count'    => $user->unreadNotifications()->count(),
                    'counts'          => $this->freshCounts(),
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

    // ═══════════════════════════════════════════════════════════════
    // ✅ MARK ALL AS READ
    // ═══════════════════════════════════════════════════════════════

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
                    'success'      => true,
                    'message'      => $count > 0
                        ? "تم تعليم {$count} إشعار كمقروء"
                        : 'لا توجد إشعارات غير مقروءة',
                    'count'        => $count,
                    'unread_count' => 0,
                    'counts'       => $this->freshCounts(),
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
    // 🗑️ DESTROY — حذف إشعار
    // ═══════════════════════════════════════════════════════════════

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
                    'success'         => true,
                    'message'         => 'تم حذف الإشعار',
                    'notification_id' => $id,
                    'unread_count'    => $user->unreadNotifications()->count(),
                    'counts'          => $this->freshCounts(),
                ]);
            }

            return back()->with('success', '✅ تم حذف الإشعار');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'الإشعار غير موجود',
                ], 404);
            }

            return back()->with('error', 'الإشعار غير موجود');

        } catch (\Throwable $e) {
            Log::error('Failed to delete notification', [
                'user_id'         => $user->id,
                'notification_id' => $id,
                'error'           => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'فشل الحذف',
                ], 500);
            }

            return back()->with('error', 'فشل الحذف');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 🗑️ CLEAR READ — حذف كل المقروءة
    // ═══════════════════════════════════════════════════════════════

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
                return response()->json([
                    'success' => true,
                    'message' => $count > 0
                        ? "تم حذف {$count} إشعار مقروء"
                        : 'لا توجد إشعارات مقروءة',
                    'count'   => $count,
                    'counts'  => $this->freshCounts(),
                ]);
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
                return response()->json([
                    'success' => false,
                    'message' => 'فشل الحذف',
                ], 500);
            }

            return back()->with('error', 'فشل الحذف');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 📊 UNREAD COUNT — API للـ Polling
    // ═══════════════════════════════════════════════════════════════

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
    // 🔧 PRIVATE HELPERS
    // ═══════════════════════════════════════════════════════════════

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
            return [];
        }
    }
}