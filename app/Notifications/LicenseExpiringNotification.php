<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LicenseExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $type,          // expiring_soon, urgent, final, expired, grace
        public string $title,
        public int $daysLeft,
        public array $info,
        public ?string $customMessage = null
    ) {}

    /**
     * قنوات الإرسال.
     * mail: البريد الإلكتروني
     * database: الإشعارات الداخلية (تُخزَّن في جدول notifications الموجود)
     */
    public function via(object $notifiable): array
    {
        // إذا كان المستخدم كياناً مجهولاً (route) → بريد فقط
        if ($notifiable instanceof \Illuminate\Notifications\AnonymousNotifiable) {
            return ['mail'];
        }

        // للأدمن/المستخدم الحقيقي → بريد + داخلي
        return ['mail', 'database'];
    }

    /**
     * قالب البريد.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->getSubject())
            ->greeting('مرحباً،')
            ->line($this->getIntroLine());

        // معلومات الترخيص
        if (!empty($this->info['customer'])) {
            $mail->line('**اسم الشركة:** ' . $this->info['customer']);
        }
        if (!empty($this->info['domain'])) {
            $mail->line('**النطاق:** ' . $this->info['domain']);
        }
        if (!empty($this->info['expires_at'])) {
            $mail->line('**تاريخ الانتهاء:** ' . $this->info['expires_at']);
        }
        if ($this->daysLeft > 0) {
            $mail->line('**الأيام المتبقية:** ' . $this->daysLeft . ' يوم');
        } elseif ($this->daysLeft === 0) {
            $mail->line('**الحالة:** انتهى الترخيص');
        }

        // رسالة إضافية
        if ($this->customMessage) {
            $mail->line($this->customMessage);
        }

        // الأزرار والتعليمات حسب النوع
        switch ($this->type) {
            case 'expiring_soon':
                $mail->line('---')
                    ->line('لتجنب توقف الخدمة، يُرجى التجديد قبل تاريخ الانتهاء.')
                    ->action('إدارة الترخيص', url('/license/setup'))
                    ->line('مع تحيات فريق الدعم.');
                break;

            case 'urgent':
                $mail->line('---')
                    ->error()
                    ->line('⚠️ تنبيه عاجل: الترخيص على وشك الانتهاء!')
                    ->line('بعد الانتهاء، ستتوقف المنصة تماماً ولا يمكن الوصول إليها.')
                    ->action('تجديد فوري', url('/license/setup'))
                    ->line('تواصل معنا فوراً لتفادي إقفال الخدمة.');
                break;

            case 'final':
                $mail->line('---')
                    ->error()
                    ->line('🔴 تحذير أخير: الترخيص ينتهي غداً!')
                    ->line('المنصة ستنقطع خلال 24 ساعة.')
                    ->action('تجديد الآن', url('/license/setup'));
                break;

            case 'expired':
                $mail->line('---')
                    ->error()
                    ->line('🔴 المنصة متوقفة الآن بسبب انتهاء الترخيص.')
                    ->line('جميع البيانات محفوظة ولن تُحذف.')
                    ->action('تجديد الآن لاستعادة الخدمة', url('/license/setup'));
                break;

            case 'grace':
                $mail->line('---')
                    ->warning()
                    ->line('⚠️ أنت الآن في فترة السماح.')
                    ->line('المنصة ستنقطع نهائياً بعد انتهاء فترة السماح.')
                    ->action('تجديد عاجل', url('/license/setup'));
                break;
        }

        $mail->line('---')
            ->line('للدعم الفني: ' . config('license.support.email', 'support@your-platform.com'))
            ->salutation('فريق ' . config('license.issuer.name', 'Your Platform'));

        return $mail;
    }

    /**
     * البيانات المُخزَّنة في قاعدة البيانات (الإشعار الداخلي).
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'icon' => $this->getIcon(),
            'color' => $this->getColor(),
            'customer' => $this->info['customer'] ?? null,
            'domain' => $this->info['domain'] ?? null,
            'expires_at' => $this->info['expires_at'] ?? null,
            'days_left' => $this->daysLeft,
            'license_id' => $this->info['license_id'] ?? null,
            'action_url' => url('/license/setup'),
            'message' => $this->getShortMessage(),
        ];
    }

    /**
     * الحصول على الأيقونة حسب النوع.
     */
    protected function getIcon(): string
    {
        return match ($this->type) {
            'expiring_soon' => 'calendar',
            'urgent' => 'exclamation-triangle',
            'final' => 'clock',
            'expired' => 'times-circle',
            'grace' => 'hourglass-half',
            default => 'bell',
        };
    }

    /**
     * الحصول على اللون حسب النوع.
     */
    protected function getColor(): string
    {
        return match ($this->type) {
            'expiring_soon' => 'blue',
            'urgent' => 'yellow',
            'final' => 'orange',
            'expired' => 'red',
            'grace' => 'orange',
            default => 'gray',
        };
    }

    /**
     * رسالة قصيرة للعرض الداخلي.
     */
    protected function getShortMessage(): string
    {
        $customer = $this->info['customer'] ?? 'المنصة';

        return match ($this->type) {
            'expiring_soon' => "الترخيص ({$customer}) سينتهي خلال {$this->daysLeft} يوم",
            'urgent' => "تنبيه عاجل: الترخيص ({$customer}) سينتهي خلال {$this->daysLeft} يوم",
            'final' => "تحذير أخير: الترخيص ({$customer}) ينتهي غداً",
            'expired' => "الترخيص ({$customer}) انتهى - المنصة متوقفة",
            'grace' => "الترخيص ({$customer}) في فترة السماح",
            default => "تنبيه بخصوص الترخيص ({$customer})",
        };
    }

    /**
     * الحصول على موضوع البريد حسب النوع.
     */
    protected function getSubject(): string
    {
        return match ($this->type) {
            'expiring_soon' => '📅 تنبيه: الترخيص سينتهي خلال ' . $this->daysLeft . ' يوم',
            'urgent' => '⚠️ عاجل: الترخيص سينتهي خلال ' . $this->daysLeft . ' يوم',
            'final' => '🔴 تحذير أخير: الترخيص ينتهي غداً',
            'expired' => '🔴 الترخيص منتهي - المنصة متوقفة',
            'grace' => '⚠️ فترة السماح: يرجى التجديد فوراً',
            default => $this->title,
        };
    }

    /**
     * الجملة الافتتاحية.
     */
    protected function getIntroLine(): string
    {
        return match ($this->type) {
            'expiring_soon' => 'نود تذكيرك بأن ترخيص منصتك سينتهي قريباً.',
            'urgent' => 'ترخيص منصتك سينتهي خلال أيام قليلة!',
            'final' => 'الترخيص ينتهي غداً. هذه فرصتك الأخيرة للتجديد.',
            'expired' => 'انتهت صلاحية ترخيص منصتك.',
            'grace' => 'الترخيص منتهي، لكن ما زلت في فترة السماح.',
            default => 'تنبيه بخصوص ترخيص منصتك.',
        };
    }
}
