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
    // SETTINGS (✅ تم إصلاح المشكلة هنا)
    // ═══════════════════════════════════════════════════════════════

    /**
     * الحصول على إعدادات الإشعارات مع Cache
     * ✅ إصلاح: تخزين مصفوفة (Array) بدلاً من كائن (Object) لتجنب خطأ __PHP_Incomplete_Class
     */
    protected function getSettings(User $user, string $type): array
    {
        // استخدمنا v3 في اسم المفتاح لتجاهل أي كاش قديم تالف
        $cacheKey = "notif_settings:v3:user:{$user->id}:type:{$type}";

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(self::SETTINGS_CACHE_TTL_MINUTES),
            function () use ($user, $type) {
                $setting = NotificationSetting::where('user_id', $user->id)
                    ->where('notification_type', $type)
                    ->first();

                if ($setting) {
                    // ✅ إرجاع مصفوفة (Array) وليس Object
                    return [
                        'in_app_enabled' => (bool) $setting->in_app_enabled,
                        'email_enabled'  => (bool) $setting->email_enabled,
                        'sms_enabled'    => (bool) $setting->sms_enabled,
                        'push_enabled'   => (bool) $setting->push_enabled,
                        'is_important'   => (bool) $setting->is_important,
                    ];
                }

                return $this->getDefaultSettings();
            }
        );
    }

    /**
     * الإعدادات الافتراضية
     * ✅ إصلاح: إرجاع مصفوفة (Array)
     */
    protected function getDefaultSettings(): array
    {
        return [
            'in_app_enabled' => true,
            'email_enabled'  => true,
            'sms_enabled'    => false,
            'push_enabled'   => true,
            'is_important'   => false,
        ];
    }

    /**
     * حذف Cache الإعدادات
     */
    public function clearSettingsCache(User $user, ?string $type = null): void
    {
        if ($type) {
            Cache::forget("notif_settings:v3:user:{$user->id}:type:{$type}");
            return;
        }

        foreach (self::CHANNELS as $channel) {
            Cache::forget("notif_settings:v3:user:{$user->id}:type:{$channel}");
        }

        if (Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) {
            Cache::tags(["notif_settings:user:{$user->id}"])->flush();
        }
    }

    /**
     * استخراج القنوات المفعّلة من الإعدادات
     * ✅ إصلاح: التعامل مع مصفوفة (Array) بدلاً من Object
     */
    protected function resolveEnabledChannels(array $settings): array
    {
        $channels = [];

        if (!empty($settings['in_app_enabled'])) $channels[] = 'in_app';
        if (!empty($settings['email_enabled']))  $channels[] = 'email';
        if (!empty($settings['sms_enabled']))    $channels[] = 'sms';
        if (!empty($settings['push_enabled']))   $channels[] = 'push';

        return $channels;
    }

    // ═══════════════════════════════════════════════════════════════
    // RATE LIMITING
    // ═══════════════════════════════════════════════════════════════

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

    protected function shouldQueue(array $data): bool
    {
        if (!empty($data['important'])) {
            return false;
        }

        return config('queue.default') !== 'sync';
    }

    protected function canSendSmsNow(): bool
    {
        $timezone = config('app.timezone', 'Asia/Riyadh');
        $hour = (int) now()->setTimezone($timezone)->format('H');

        return $hour >= self::SMS_START_HOUR && $hour < self::SMS_END_HOUR;
    }
}