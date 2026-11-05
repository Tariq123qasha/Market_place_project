<?php

namespace App\Services;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationPreferenceService
{
    // ═══════════════════════════════════════════════════════════════
    // ثوابت
    // ═══════════════════════════════════════════════════════════════

    /** القنوات المعروفة */
    public const CHANNELS = ['in_app', 'email', 'sms', 'push'];

    /** الإعدادات الافتراضية */
    public const DEFAULTS = [
        'in_app_enabled' => true,
        'email_enabled'  => true,
        'sms_enabled'    => false,
        'push_enabled'   => true,
    ];

    // ═══════════════════════════════════════════════════════════════
    // PUBLIC API
    // ═══════════════════════════════════════════════════════════════

    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * الحصول على جميع إعدادات المستخدم
     *
     * @return Collection<NotificationSetting>
     */
    public function getUserSettings(User $user): Collection
    {
        return NotificationSetting::where('user_id', $user->id)
            ->orderBy('notification_type')
            ->get();
    }

    /**
     * الحصول على إعدادات نوع معيّن (مع fallback للافتراضية)
     */
    public function getSettingsFor(User $user, string $notificationType):object
    {
        $settings = NotificationSetting::where('user_id', $user->id)
            ->where('notification_type', $notificationType)
            ->first();

        return $settings ?? $this->getDefaultSettings($notificationType);
    }

    /**
     * تحديث إعدادات نوع واحد
     *
     * @param  array  $channels  ['in_app' => bool, 'email' => bool, ...]
     */
    public function update(User $user, string $notificationType, array $channels): NotificationSetting
    {
        // ═══ التحقق من صحة المدخلات ═══
        $this->validateNotificationType($notificationType);
        $this->validateChannels($channels);

        // ═══ تحقق من الإشعارات المهمة ═══
        $existing = NotificationSetting::where('user_id', $user->id)
            ->where('notification_type', $notificationType)
            ->first();

        if ($existing?->is_important) {
            Log::warning('Attempt to modify important notification settings', [
                'user_id' => $user->id,
                'type'    => $notificationType,
            ]);
            // نسمح لكن نُسجّل
        }

        // ═══ Upsert ═══
        $settings = NotificationSetting::updateOrCreate(
            [
                'user_id'           => $user->id,
                'notification_type' => $notificationType,
            ],
            [
                'in_app_enabled' => (bool) ($channels['in_app'] ?? self::DEFAULTS['in_app_enabled']),
                'email_enabled'  => (bool) ($channels['email']  ?? self::DEFAULTS['email_enabled']),
                'sms_enabled'    => (bool) ($channels['sms']    ?? self::DEFAULTS['sms_enabled']),
                'push_enabled'   => (bool) ($channels['push']   ?? self::DEFAULTS['push_enabled']),
            ]
        );

        // ═══ إبطال Cache ═══
        $this->notificationService->clearSettingsCache($user, $notificationType);

        // ═══ Audit ═══
        Log::info('Notification settings updated', [
            'user_id'    => $user->id,
            'type'       => $notificationType,
            'channels'   => array_filter([
                'in_app' => $settings->in_app_enabled,
                'email'  => $settings->email_enabled,
                'sms'    => $settings->sms_enabled,
                'push'   => $settings->push_enabled,
            ]),
        ]);

        return $settings;
    }

    /**
     * تحديث عدة أنواع دفعة واحدة
     *
     * @param  array  $settingsMap  [
     *     'delivery_status' => ['in_app' => true, 'email' => false, ...],
     *     'promotions'      => ['in_app' => true, 'email' => false, ...],
     * ]
     * @return int عدد الإعدادات المُحدَّثة
     */
    public function updateMany(User $user, array $settingsMap): int
    {
        $updated = 0;

        DB::transaction(function () use ($user, $settingsMap, &$updated) {
            foreach ($settingsMap as $type => $channels) {
                try {
                    $this->update($user, $type, $channels);
                    $updated++;
                } catch (\Throwable $e) {
                    Log::warning('updateMany: failed to update type', [
                        'user_id' => $user->id,
                        'type'    => $type,
                        'error'   => $e->getMessage(),
                    ]);
                }
            }
        });

        return $updated;
    }

    /**
     * تعطيل كل الإشعارات غير الإلزامية
     *
     * @return int عدد الإعدادات المُعدَّلة
     */
    public function disableAll(User $user): int
    {
        // ═══ لا نلمس الإشعارات المهمة ═══
        $count = NotificationSetting::where('user_id', $user->id)
            ->where('is_important', false)
            ->update([
                'in_app_enabled' => false,
                'email_enabled'  => false,
                'sms_enabled'    => false,
                'push_enabled'   => false,
            ]);

        // ═══ إبطال Cache ═══
        $this->notificationService->clearSettingsCache($user);

        Log::info('All optional notifications disabled', [
            'user_id' => $user->id,
            'count'   => $count,
        ]);

        return $count;
    }

    /**
     * تفعيل كل الإشعارات (in_app + email + push، بدون SMS)
     *
     * @return int عدد الإعدادات المُعدَّلة
     */
    public function enableAll(User $user): int
    {
        $count = NotificationSetting::where('user_id', $user->id)
            ->update([
                'in_app_enabled' => true,
                'email_enabled'  => true,
                'push_enabled'   => true,
                // sms يبقى كحالته (لأنه يحتاج تكلفة)
            ]);

        $this->notificationService->clearSettingsCache($user);

        Log::info('All notifications enabled', [
            'user_id' => $user->id,
            'count'   => $count,
        ]);

        return $count;
    }

    /**
     * حذف الإعدادات المخصصة والعودة للافتراضية
     *
     * @return int عدد الإعدادات المحذوفة
     */
    public function resetToDefaults(User $user): int
    {
        // ═══ احتفظ بالإشعارات المهمة ═══
        $count = NotificationSetting::where('user_id', $user->id)
            ->where('is_important', false)
            ->delete();

        $this->notificationService->clearSettingsCache($user);

        Log::info('Notification settings reset to defaults', [
            'user_id' => $user->id,
            'count'   => $count,
        ]);

        return $count;
    }

    /**
     * تهيئة الإعدادات الافتراضية لمستخدم جديد
     *
     * @param  array  $types  قائمة الأنواع
     * @return int عدد الإعدادات المُنشأة
     */
    public function initializeDefaults(User $user, array $types): int
    {
        $created = 0;

        DB::transaction(function () use ($user, $types, &$created) {
            foreach ($types as $type) {
                $exists = NotificationSetting::where('user_id', $user->id)
                    ->where('notification_type', $type)
                    ->exists();

                if ($exists) continue;

                NotificationSetting::create([
                    'user_id'           => $user->id,
                    'notification_type' => $type,
                    'in_app_enabled'    => self::DEFAULTS['in_app_enabled'],
                    'email_enabled'     => self::DEFAULTS['email_enabled'],
                    'sms_enabled'       => self::DEFAULTS['sms_enabled'],
                    'push_enabled'      => self::DEFAULTS['push_enabled'],
                ]);

                $created++;
            }
        });

        return $created;
    }

    // ═══════════════════════════════════════════════════════════════
    // HELPERS — Queryable
    // ═══════════════════════════════════════════════════════════════

    /**
     * هل قناة معيّنة مفعّلة لنوع معيّن؟
     */
    public function isEnabledFor(User $user, string $notificationType, string $channel): bool
    {
        if (!in_array($channel, self::CHANNELS, true)) {
            return false;
        }

        $settings = $this->getSettingsFor($user, $notificationType);
        $key = "{$channel}_enabled";

        return (bool) ($settings->{$key} ?? false);
    }

    /**
     * هل كل الإشعارات مُعطَّلة (غير الإلزامية)؟
     */
    public function areAllDisabled(User $user): bool
    {
        return !NotificationSetting::where('user_id', $user->id)
            ->where('is_important', false)
            ->where(function ($q) {
                $q->where('in_app_enabled', true)
                  ->orWhere('email_enabled', true)
                  ->orWhere('sms_enabled', true)
                  ->orWhere('push_enabled', true);
            })
            ->exists();
    }

    /**
     * ملخّص الإعدادات (للـ API/View)
     */
    public function getSummary(User $user): array
    {
        $settings = $this->getUserSettings($user);

        return [
            'total_types'      => $settings->count(),
            'enabled_count'    => $settings->filter(fn ($s) => $s->in_app_enabled || $s->email_enabled || $s->push_enabled)->count(),
            'disabled_count'   => $settings->filter(fn ($s) => !$s->in_app_enabled && !$s->email_enabled && !$s->sms_enabled && !$s->push_enabled)->count(),
            'important_count'  => $settings->where('is_important', true)->count(),

            'channels' => [
                'in_app' => $settings->where('in_app_enabled', true)->count(),
                'email'  => $settings->where('email_enabled', true)->count(),
                'sms'    => $settings->where('sms_enabled', true)->count(),
                'push'   => $settings->where('push_enabled', true)->count(),
            ],
        ];
    }

    // ═══════════════════════════════════════════════════════════════
    // PRIVATE — Validation
    // ═══════════════════════════════════════════════════════════════

    /**
     * التحقق من صحة نوع الإشعار
     */
    protected function validateNotificationType(string $type): void
    {
        if (empty($type) || strlen($type) > 100) {
            throw new \InvalidArgumentException('نوع الإشعار غير صالح');
        }

        if (!preg_match('/^[a-z0-9_]+$/', $type)) {
            throw new \InvalidArgumentException(
                'نوع الإشعار يجب أن يحتوي فقط على أحرف صغيرة وأرقام و underscores'
            );
        }
    }

    /**
     * التحقق من صحة القنوات
     */
    protected function validateChannels(array $channels): void
    {
        $unknown = array_diff(array_keys($channels), self::CHANNELS);

        if (!empty($unknown)) {
            throw new \InvalidArgumentException(
                'قنوات غير معروفة: ' . implode(', ', $unknown)
            );
        }
    }

    /**
     * الإعدادات الافتراضية
     */
    protected function getDefaultSettings(string $type): object
    {
        return (object) array_merge(
            ['notification_type' => $type, 'is_important' => false],
            self::DEFAULTS
        );
    }
}