<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/verify-email/' . $this->token);

        return (new MailMessage)
            ->subject('تحقق من بريدك الإلكتروني - ' . config('app.name'))
            ->greeting('مرحباً ' . $notifiable->first_name . '!')
            ->line('شكراً لتسجيلك في منصتنا.')
            ->line('يرجى الضغط على الزر أدناه للتحقق من بريدك الإلكتروني.')
            ->action('تحقق من البريد الإلكتروني', $url)
            ->line('إذا لم تقم بإنشاء حساب، يمكنك تجاهل هذا البريد.')
            ->line('صلاحية الرابط: 24 ساعة')
            ->salutation('مع تحيات فريق ' . config('app.name'));
    }
}