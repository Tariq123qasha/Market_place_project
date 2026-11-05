<?php

namespace App\Services;

use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class NotificationService
{
    // ═══════════════════════════════════════════════════════════════
    // ثوابت
    // ═══════════════════════════════════════════════════════════════

    private const CHANNELS = ['in_app', 'email', 'sms', 'push'];

    // SMS: 8 صباحاً → 10 مساءً
    private const SMS_START_HOUR = 8;
    private const SMS_END_HOUR   = 22;

    // Rate limits
    private const RATE_LIMIT_IN_APP_PER_MINUTE = 60;
    private const RATE_LIMIT_EMAIL_PER_HOUR    = 20;
    private const RATE_LIMIT_SMS_PER_DAY       = 10;

    // Cache TTL
    private const SETTINGS_CACHE_TTL_MINUTES = 30;

    // ═══════════════════════════════════════════════════════════════
    // PUBLIC API
    // ═══════════════════════════════════════════════════════════════

    /**
     * إرسال إشعار لمستخدم مع احترام إعداداته
     *
     * @param  User        $user
     * @param  string      $type        نوع الإشعار (مثل: delivery_status)
     * @param  string      $title       العنوان
     * @param  string|null $body        النص
     * @param  array       $data        بيانات إضافية
     * @param  string|null $actionUrl   رابط الإجراء
     * @param  array|null  $forceChannels  إجبار قنوات محددة (يتجاوز الإعدادات)
     * @param  bool        $important   إشعار مهم (يتجاوز Rate Limiting)
     * @return array       نتائج الإرسال
     */
    public function send(
        User $user,
        string $type,
        string $title,
        ?string $body = null,
        array $data = [],
        ?string $actionUrl = null,
        ?array $forceChannels = null,
        bool $important = false
    ): array {
        // ═══ 1. الحصول على الإعدادات ═══
        $settings = $this->getSettings($user, $type);

        // ═══ 2. تحديد القنوات المطلوبة ═══
        $channels = $forceChannels ?? $this->resolveEnabledChannels($settings);

        if (empty($channels)) {
            Log::info('Notification skipped — all channels disabled', [
                'user_id' => $user->id,
                'type'    => $type,
            ]);
            return ['sent' => false, 'reason' => 'no_channels_enabled'];
        }

        // ═══ 3. بناء البيانات الكاملة ═══
        $notificationData = array_merge($data, [
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'action_url' => $actionUrl,
            'important'  => $important,
        ]);

        // ═══ 4. الإرسال عبر كل قناة (مستقلة) ═══
        $results = [
            'user_id'  => $user->id,
            'type'     => $type,
            'channels' => [],
        ];

        foreach ($channels as $channel) {
            $results['channels'][$channel] = $this->dispatchChannel(
                channel: $channel,
                user: $user,
                type: $type,
                title: $title,
                body: $body,
                data: $notificationData,
                actionUrl: $actionUrl,
                important: $important,
            );
        }

        // ═══ 5. Audit Log ═══
        Log::info('Notification dispatched', [
            'user_id'  => $user->id,
            'type'     => $type,
            'channels' => array_keys(array_filter($results['channels'])),
        ]);

        $results['sent'] = !empty(array_filter($results['channels']));

        return $results;
    }

    /**
     * إرسال لعدة مستخدمين دفعة واحدة (bulk)
     *
     * @param  \Illuminate\Support\Collection|array  $users
     */
    public function sendMany(
        $users,
        string $type,
        string $title,
        ?string $body = null,
        array $data = [],
        ?string $actionUrl = null
    ): array {
        $summary = ['total' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($users as $user) {
            $summary['total']++;

            try {
                $result = $this->send($user, $type, $title, $body, $data, $actionUrl);
                $result['sent'] ? $summary['sent']++ : $summary['skipped']++;
            } catch (\Throwable $e) {
                $summary['failed']++;
                Log::warning('sendMany: user notification failed', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return $summary;
    }

    // ═══════════════════════════════════════════════════════════════
    // CHANNEL DISPATCHER
    // ═══════════════════════════════════════════════════════════════

    /**
     * توزيع الإشعار على القناة المناسبة
     */
    protected function dispatchChannel(
        string $channel,
        User $user,
        string $type,
        string $title,
        ?string $body,
        array $data,
        ?string $actionUrl,
        bool $important
    ): string {
        try {
            // ═══ Rate Limiting (ما لم يكن الإشعار مهم) ═══
            if (!$important && !$this->checkRateLimit($channel, $user)) {
                return 'rate_limited';
            }

            return match ($channel) {
                'in_app' => $this->sendInApp($user, $data),
                'email'  => $this->sendEmail($user, $type, $title, $body, $actionUrl),
                'sms'    => $this->sendSms($user, $title, $body),
                'push'   => $this->sendPush($user, $title, $body, $data),
                default  => 'unknown_channel',
            };
        } catch (\Throwable $e) {
            Log::error("Notification channel [{$channel}] failed", [
                'user_id' => $user->id,
                'type'    => $type,
                'error'   => $e->getMessage(),
            ]);
            return 'failed';
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // IN-APP (Database)
    // ═══════════════════════════════════════════════════════════════

    protected function sendInApp(User $user, array $data): string
    {
        // ✅ Queue إذا كان مسموحاً
        if ($this->shouldQueue($data)) {
            $user->notify(new GeneralNotification(
                type: $data['type'],
                title: $data['title'],
                body: $data['body'],
                data: $data,
                actionUrl: $data['action_url'] ?? null,
            ));
            return 'queued';
        }

        // إرسال مباشر
        $user->notifyNow(new GeneralNotification(
            type: $data['type'],
            title: $data['title'],
            body: $data['body'],
            data: $data,
            actionUrl: $data['action_url'] ?? null,
        ));

        return 'sent';
    }

    // ═══════════════════════════════════════════════════════════════
    // EMAIL
    // ═══════════════════════════════════════════════════════════════

    protected function sendEmail(
        User $user,
        string $type,
        string $title,
        ?string $body,
        ?string $actionUrl
    ): string {
        if (empty($user->email)) {
            return 'skipped_no_email';
        }

        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return 'skipped_invalid_email';
        }

        try {
            // ✅ استخدام Notification Channel للتحكم الكامل
            Mail::send([], [], function ($message) use ($user, $title, $body, $actionUrl) {
                $message->to($user->email, $user->full_name ?? null)
                        ->subject($title)
                        ->html($this->buildEmailHtml($title, $body, $actionUrl));
            });

            return 'sent';
        } catch (\Throwable $e) {
            Log::warning('Email send failed', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'error'   => $e->getMessage(),
            ]);
            return 'failed';
        }
    }

    /**
     * بناء HTML للبريد
     */
    protected function buildEmailHtml(string $title, ?string $body, ?string $actionUrl): string
    {
        $appName = e(config('app.name', 'السوق'));
        $title   = e($title);
        $body    = nl2br(e($body ?? ''));
        $year    = date('Y');

        $button = '';
        if ($actionUrl) {
            $url = e($actionUrl);
            $button = <<<HTML
                <div style="text-align:center; margin: 24px 0;">
                    <a href="{$url}"
                       style="display:inline-block; padding:12px 32px; background:#4f46e5; color:#fff;
                              text-decoration:none; border-radius:8px; font-weight:bold;">
                        عرض التفاصيل
                    </a>
                </div>
            HTML;
        }

        return <<<HTML
            <!DOCTYPE html>
            <html dir="rtl" lang="ar">
            <head>
                <meta charset="UTF-8">
                <style>
                    body { font-family: 'Tahoma', sans-serif; background:#f4f4f5; padding:20px; }
                    .container { max-width:600px; margin:0 auto; background:#fff; border-radius:12px;
                                 padding:32px; box-shadow:0 2px 8px rgba(0,0,0,0.05); }
                    h1 { color:#1f2937; font-size:20px; margin:0 0 16px; }
                    p { color:#4b5563; line-height:1.7; }
                    .footer { text-align:center; color:#9ca3af; font-size:12px; margin-top:32px;
                              padding-top:20px; border-top:1px solid #e5e7eb; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1>{$title}</h1>
                    <p>{$body}</p>
                    {$button}
                    <div class="footer">
                        {$appName} &copy; {$year}
                    </div>
                </div>
            </body>
            </html>
        HTML;
    }

    // ═══════════════════════════════════════════════════════════════
    // SMS
    // ═══════════════════════════════════════════════════════════════

    protected function sendSms(User $user, string $title, ?string $body): string
    {
        if (empty($user->phone)) {
            return 'skipped_no_phone';
        }

        if (!$this->canSendSmsNow()) {
            return 'skipped_outside_hours';
        }

        // ✅ تحقق من وجود مزوّد SMS
        $provider = config('services.sms.driver');

        if (!$provider) {
            Log::info('SMS skipped — no provider configured', [
                'user_id' => $user->id,
                'phone'   => $user->phone,
            ]);
            return 'skipped_no_provider';
        }

        try {
            // TODO: تكامل مع مزوّد SMS (Twilio, Unifonic, ...)
            // مثال:
            // $client = new \Twilio\Rest\Client(...);
            // $client->messages->create($user->phone, ['from' => ..., 'body' => $body]);

            Log::info('SMS notification (placeholder)', [
                'user_id'  => $user->id,
                'phone'    => $user->phone,
                'title'    => $title,
                'body'     => $body,
                'provider' => $provider,
            ]);

            return 'sent';
        } catch (\Throwable $e) {
            Log::warning('SMS send failed', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
            return 'failed';
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // PUSH (FCM)
    // ═══════════════════════════════════════════════════════════════

    protected function sendPush(User $user, string $title, ?string $body, array $data): string
    {
        // ═══ جلب أجهزة المستخدم ═══
        $tokens = \DB::table('push_subscriptions')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->pluck('device_token');

        if ($tokens->isEmpty()) {
            return 'skipped_no_devices';
        }

        $provider = config('services.push.driver');

        if (!$provider) {
            Log::info('Push skipped — no provider configured', [
                'user_id' => $user->id,
                'devices' => $tokens->count(),
            ]);
            return 'skipped_no_provider';
        }

        try {
            // TODO: تكامل مع FCM / APNs
            // مثال: Firebase Cloud Messaging
            // $messaging = app('firebase.messaging');
            // $messaging->sendMulticast($message, $tokens->toArray());

            Log::info('Push notification (placeholder)', [
                'user_id'  => $user->id,
                'devices'  => $tokens->count(),
                'title'    => $title,
                'provider' => $provider,
            ]);

            return 'sent';
        } catch (\Throwable $e) {
            Log::warning('Push send failed', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
            return 'failed';
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // SETTINGS
    // ═══════════════════════════════════════════════════════════════

    /**
     * الحصول على إعدادات الإشعارات مع Cache
     *
     * ✅ تم تعديل النوع من (NotificationSetting|object) إلى (object)
     *    لأن PHP 8.5 يرفض Union يحتوي class + object (تكرار زائد).
     */
   /**
 * الحصول على إعدادات الإشعارات مع Cache
 */
protected function getSettings(User $user, string $type): object
{
    $cacheKey = "notif_settings:user:{$user->id}:type:{$type}";

    return Cache::remember(
        $cacheKey,
        now()->addMinutes(self::SETTINGS_CACHE_TTL_MINUTES),
        function () use ($user, $type) {
            $setting = NotificationSetting::where('user_id', $user->id)
                ->where('notification_type', $type)
                ->first();

            // ✅ الحل: تحويل الموديل إلى كائن قياسي (stdClass) قبل الحفظ في الكاش
            if ($setting) {
                return (object) $setting->toArray();
            }

            return $this->getDefaultSettings();
        }
    );
}

    /**
     * الإعدادات الافتراضية
     */
    protected function getDefaultSettings(): object
    {
        return (object) [
            'in_app_enabled' => true,
            'email_enabled'  => true,
            'sms_enabled'    => false,
            'push_enabled'   => true,
            'is_important'   => false,
        ];
    }

    /**
     * حذف Cache الإعدادات (عند تحديثها)
     */
    public function clearSettingsCache(User $user, ?string $type = null): void
    {
        if ($type) {
            Cache::forget("notif_settings:user:{$user->id}:type:{$type}");
            return;
        }

        // حذف كل الأنواع
        foreach (self::CHANNELS as $channel) {
            Cache::forget("notif_settings:user:{$user->id}:type:{$channel}");
        }

        // Fallback: حذف كل مفاتيح المستخدم (يحتاج Redis SCAN)
        // يمكن استخدام Tags إذا كنت على Redis
        if (Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) {
            Cache::tags(["notif_settings:user:{$user->id}"])->flush();
        }
    }

    /**
     * استخراج القنوات المفعّلة من الإعدادات
     */
    protected function resolveEnabledChannels($settings): array
    {
        $channels = [];

        if (!empty($settings->in_app_enabled)) $channels[] = 'in_app';
        if (!empty($settings->email_enabled))  $channels[] = 'email';
        if (!empty($settings->sms_enabled))    $channels[] = 'sms';
        if (!empty($settings->push_enabled))   $channels[] = 'push';

        return $channels;
    }

    // ═══════════════════════════════════════════════════════════════
    // RATE LIMITING
    // ═══════════════════════════════════════════════════════════════

    /**
     * فحص Rate Limit للقناة
     */
    protected function checkRateLimit(string $channel, User $user): bool
    {
        $key = "notif_rl:{$channel}:user:{$user->id}";

        $limit = match ($channel) {
            'in_app' => [self::RATE_LIMIT_IN_APP_PER_MINUTE, 60],
            'email'  => [self::RATE_LIMIT_EMAIL_PER_HOUR,    3600],
            'sms'    => [self::RATE_LIMIT_SMS_PER_DAY,       86400],
            'push'   => [60, 60],
            default  => [30, 60],
        };

        [$maxAttempts, $decaySeconds] = $limit;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            Log::warning("Rate limit exceeded for channel [{$channel}]", [
                'user_id' => $user->id,
                'key'     => $key,
            ]);
            return false;
        }

        RateLimiter::hit($key, $decaySeconds);

        return true;
    }

    // ═══════════════════════════════════════════════════════════════
    // HELPERS
    // ═══════════════════════════════════════════════════════════════

    /**
     * هل يجب Queue الإشعار؟
     */
    protected function shouldQueue(array $data): bool
    {
        // Queue إلا إذا:
        // - إشعار مهم
        // - queue غير مفعّل
        if (!empty($data['important'])) {
            return false;
        }

        return config('queue.default') !== 'sync';
    }

    /**
     * هل الوقت مناسب لإرسال SMS؟
     */
    protected function canSendSmsNow(): bool
    {
        $timezone = config('app.timezone', 'Asia/Riyadh');
        $hour = (int) now()->setTimezone($timezone)->format('H');

        return $hour >= self::SMS_START_HOUR && $hour < self::SMS_END_HOUR;
    }
}