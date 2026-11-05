<?php

namespace App\Services;

use App\Models\BulkNotification;
use App\Models\Customer;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BulkNotificationService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // 1) CREATE — إنشاء إشعار جماعي
    // ═══════════════════════════════════════════════════════════════

    /**
     * إنشاء إشعار جماعي جديد
     *
     * @param  array  $data  البيانات من FormRequest
     * @param  User   $creator  المنشئ (Admin)
     */
    public function create(array $data, User $creator): BulkNotification
    {
        $scheduledAt = $data['scheduled_at'] ?? null;

        // ✅ حساب عدد المستلمين المُتوقَّع مسبقاً (للعرض)
        $recipientCount = $this->countRecipients(
            $data['target_audience'],
            $data['target_data'] ?? []
        );

        $notification = BulkNotification::create([
            'title'              => $data['title'],
            'body'               => $data['body'],
            'action_url'         => $data['action_url'] ?? null,
            'action_text'        => $data['action_text'] ?? null,
            'image_url'          => $data['image_url'] ?? null,
            'target_audience'    => $data['target_audience'],
            'target_data'        => $data['target_data'] ?? null,
            'channels'           => $data['channels'] ?? ['in_app'],
            'scheduled_at'       => $scheduledAt,
            'status'             => $scheduledAt ? 'scheduled' : 'draft',
            'total_recipients'   => $recipientCount,
            'sent_count'         => 0,
            'read_count'         => 0,
            'created_by'         => $creator->id,
        ]);

        Log::info('Bulk notification created', [
            'bulk_id'          => $notification->id,
            'title'            => $notification->title,
            'target_audience'  => $notification->target_audience,
            'channels'         => $notification->channels,
            'recipients'       => $recipientCount,
            'scheduled_at'     => $scheduledAt,
            'created_by'       => $creator->id,
        ]);

        return $notification;
    }

    // ═══════════════════════════════════════════════════════════════
    // 2) COUNT RECIPIENTS — حساب عدد المستلمين
    // ═══════════════════════════════════════════════════════════════

    /**
     * حساب عدد المستلمين المتوقع
     *
     * @param  string  $audience  الجمهور المستهدف
     * @param  array   $targetData  بيانات إضافية
     * @return int     عدد المستلمين
     */
    public function countRecipients(string $audience, array $targetData = []): int
    {
        try {
            return $this->buildRecipientsQuery($audience, $targetData)->count();
        } catch (\Throwable $e) {
            Log::warning('Failed to count recipients', [
                'audience'    => $audience,
                'target_data' => $targetData,
                'error'       => $e->getMessage(),
            ]);
            return 0;
        }
    }

    /**
     * بناء Query المستلمين
     */
    protected function buildRecipientsQuery(string $audience, array $targetData = [])
    {
        $query = User::query()
            ->whereNull('deleted_at')
            ->where('status', 'active');

        return match ($audience) {
            'all_customers' => $query->where('user_type', 'customer'),

            'active_customers' => $query->where('user_type', 'customer')
                ->where(function ($q) {
                    $q->where('last_login_at', '>=', now()->subDays(30))
                      ->orWhereHas('customer', function ($cq) {
                          $cq->where('last_active_at', '>=', now()->subDays(30));
                      });
                }),

            'all_branches' => $query->where('user_type', 'branch'),

            'all_users' => $query->whereIn('user_type', ['customer', 'branch']),

            'specific_segment' => $query->where('user_type', 'customer')
                ->whereHas('customer', function ($q) use ($targetData) {
                    $q->where('customer_segment', $targetData['segment'] ?? null);
                }),

            'specific_users' => $query->whereIn('id', $targetData['user_ids'] ?? []),

            default => $query->where('user_type', 'customer'),
        };
    }

    // ═══════════════════════════════════════════════════════════════
    // 3) SEND — إرسال الإشعار الجماعي
    // ═══════════════════════════════════════════════════════════════

    /**
     * إرسال الإشعار للمستخدمين المستهدفين
     *
     * @throws \RuntimeException إذا كانت الحالة غير صحيحة
     */
    public function send(BulkNotification $bulkNotification): void
    {
        // ═══ الحماية من الإرسال المزدوج ═══
        if (in_array($bulkNotification->status, ['sent', 'sending'], true)) {
            throw new \RuntimeException(
                'لا يمكن إرسال الإشعار — الحالة الحالية: ' . $bulkNotification->status
            );
        }

        $startTime = microtime(true);

        // ═══ جلب المستلمين ═══
        $users = $this->buildRecipientsQuery(
            $bulkNotification->target_audience,
            $bulkNotification->target_data ?? []
        )->get(['id', 'first_name', 'last_name', 'email', 'phone', 'user_type']);

        if ($users->isEmpty()) {
            $bulkNotification->update([
                'status'           => 'failed',
                'total_recipients' => 0,
                'sent_count'       => 0,
            ]);

            Log::warning('Bulk notification: no recipients', [
                'bulk_id'  => $bulkNotification->id,
                'audience' => $bulkNotification->target_audience,
            ]);

            throw new \RuntimeException('لا يوجد مستلمون مطابقون للجمهور المحدد');
        }

        // ═══ تحديث الحالة إلى "قيد الإرسال" ═══
        $bulkNotification->update([
            'status'           => 'sending',
            'total_recipients' => $users->count(),
            'sent_count'       => 0,
        ]);

        // ═══ قنوات الإرسال ═══
        $channels = $bulkNotification->channels ?? ['in_app'];
        $sentCount = 0;
        $failCount = 0;

        // ═══ الإرسال بمجموعات (Chunks) ═══
        foreach ($users->chunk(200) as $chunk) {
            foreach ($chunk as $user) {
                try {
                    $this->sendToUser($user, $bulkNotification, $channels);
                    $sentCount++;

                    // ✅ تحديث العدّاد كل 50 إرسال (لتقليل DB Writes)
                    if ($sentCount % 50 === 0) {
                        $bulkNotification->update(['sent_count' => $sentCount]);
                    }
                } catch (\Throwable $e) {
                    $failCount++;

                    Log::warning('Bulk notification: failed to send to user', [
                        'bulk_id'  => $bulkNotification->id,
                        'user_id'  => $user->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }
        }

        // ═══ تحديث الحالة النهائية ═══
        $bulkNotification->update([
            'status'     => $failCount >= $users->count() ? 'failed' : 'sent',
            'sent_at'    => now(),
            'sent_count' => $sentCount,
        ]);

        $duration = round(microtime(true) - $startTime, 2);

        Log::info('Bulk notification completed', [
            'bulk_id'    => $bulkNotification->id,
            'total'      => $users->count(),
            'sent'       => $sentCount,
            'failed'     => $failCount,
            'duration'   => "{$duration}s",
        ]);
    }

    /**
     * إرسال الإشعار لمستخدم واحد عبر كل القنوات
     */
    protected function sendToUser(User $user, BulkNotification $bulkNotification, array $channels): void
    {
        // ═══════════════════════════════════════════════════════════
        // 1) داخل التطبيق (Database Notification)
        // ═══════════════════════════════════════════════════════════
        if (in_array('in_app', $channels, true)) {
            $this->notificationService->send(
                $user,
                'bulk_notification',
                $bulkNotification->title,
                $bulkNotification->body,
                [
                    'bulk_id'      => $bulkNotification->id,
                    'type'         => 'bulk_notification',
                    'action_url'   => $bulkNotification->action_url,
                    'action_text'  => $bulkNotification->action_text,
                    'image_url'    => $bulkNotification->image_url,
                    'title'        => $bulkNotification->title,
                    'body'         => $bulkNotification->body,
                ],
                $bulkNotification->action_url
            );
        }

        // ═══════════════════════════════════════════════════════════
        // 2) البريد الإلكتروني
        // ═══════════════════════════════════════════════════════════
        if (in_array('email', $channels, true) && $user->email) {
            try {
                Mail::raw($bulkNotification->body, function ($message) use ($user, $bulkNotification) {
                    $message->to($user->email, $user->full_name)
                            ->subject($bulkNotification->title);

                    if ($bulkNotification->action_url) {
                        $message->getHeaders()->addTextHeader(
                            'X-Action-URL',
                            $bulkNotification->action_url
                        );
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('Bulk notification: email failed', [
                    'user_id' => $user->id,
                    'email'   => $user->email,
                    'error'   => $e->getMessage(),
                ]);
                throw $e;
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 3) SMS (اختياري — يحتاج مزوّد)
        // ═══════════════════════════════════════════════════════════
        if (in_array('sms', $channels, true) && $user->phone) {
            // TODO: تكامل مع مزوّد SMS (Twilio / Unifonic)
            Log::info('Bulk SMS placeholder (not implemented)', [
                'user_id' => $user->id,
                'phone'   => $user->phone,
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // 4) Push Notifications (اختياري — يحتاج Firebase)
        // ═══════════════════════════════════════════════════════════
        if (in_array('push', $channels, true)) {
            $tokens = DB::table('push_subscriptions')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->pluck('device_token');

            if ($tokens->isNotEmpty()) {
                // TODO: تكامل مع Firebase Cloud Messaging
                Log::info('Bulk Push placeholder (not implemented)', [
                    'user_id' => $user->id,
                    'devices' => $tokens->count(),
                ]);
            }
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // 4) CANCEL — إلغاء الإرسال المجدول
    // ═══════════════════════════════════════════════════════════════

    /**
     * إلغاء جدولة الإشعار
     */
    public function cancel(BulkNotification $bulkNotification): bool
    {
        if ($bulkNotification->status !== 'scheduled') {
            return false;
        }

        $bulkNotification->update([
            'status'       => 'draft',
            'scheduled_at' => null,
        ]);

        Log::info('Bulk notification cancelled', [
            'bulk_id' => $bulkNotification->id,
        ]);

        return true;
    }

    // ═══════════════════════════════════════════════════════════════
    // 5) RETRY — إعادة إرسال فاشل
    // ═══════════════════════════════════════════════════════════════

    /**
     * إعادة محاولة إرسال إشعار فاشل
     */
    public function retry(BulkNotification $bulkNotification): void
    {
        if ($bulkNotification->status !== 'failed') {
            throw new \RuntimeException('يمكن فقط إعادة إرسال الإشعارات الفاشلة');
        }

        // إعادة تعيين الحالة
        $bulkNotification->update([
            'status'     => 'draft',
            'sent_count' => 0,
            'sent_at'    => null,
        ]);

        // إعادة الإرسال
        $this->send($bulkNotification->fresh());
    }

    // ═══════════════════════════════════════════════════════════════
    // 6) SCHEDULED — معالجة الإشعارات المجدولة
    // ═══════════════════════════════════════════════════════════════

    /**
     * إرسال كل الإشعارات المجدولة المستحقة الآن
     * (تُستدعى من Cron Job كل دقيقة)
     */
    public function processScheduled(): int
    {
        $due = BulkNotification::where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->whereNull('sent_at')
            ->limit(10)  // حماية من الحمل الزائد
            ->get();

        $sent = 0;

        foreach ($due as $notification) {
            try {
                $this->send($notification);
                $sent++;
            } catch (\Throwable $e) {
                Log::error('Scheduled bulk notification failed', [
                    'bulk_id' => $notification->id,
                    'error'   => $e->getMessage(),
                ]);

                $notification->update(['status' => 'failed']);
            }
        }

        if ($sent > 0) {
            Log::info("Processed {$sent} scheduled bulk notifications");
        }

        return $sent;
    }

    // ═══════════════════════════════════════════════════════════════
    // 7) STATS — إحصائيات
    // ═══════════════════════════════════════════════════════════════

    /**
     * إحصائيات الإشعارات الجماعية
     */
    public function getStats(): array
    {
        return [
            'total'      => BulkNotification::count(),
            'draft'      => BulkNotification::where('status', 'draft')->count(),
            'scheduled'  => BulkNotification::where('status', 'scheduled')->count(),
            'sending'    => BulkNotification::where('status', 'sending')->count(),
            'sent'       => BulkNotification::where('status', 'sent')->count(),
            'failed'     => BulkNotification::where('status', 'failed')->count(),
        ];
    }
}