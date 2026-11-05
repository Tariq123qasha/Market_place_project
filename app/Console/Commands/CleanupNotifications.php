<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use Illuminate\Console\Command;

class CleanupNotifications extends Command
{
    protected $signature = 'notifications:cleanup';
    protected $description = 'تنظيف الإشعارات القديمة وأرشفة المحادثات غير النشطة';

    public function handle(): int
    {
        // حذف الإشعارات المقروءة الأقدم من 90 يوماً (Laravel Notifications)
        \Illuminate\Notifications\DatabaseNotification::where('read_at', '<=', now()->subDays(90))->delete();

        // أرشفة المحادثات غير النشطة لأكثر من 30 يوماً
        Conversation::where('status', 'open')
            ->where('last_message_at', '<', now()->subDays(30))
            ->update(['status' => 'archived']);

        $this->info('تم تنظيف الإشعارات وأرشفة المحادثات غير النشطة.');

        return self::SUCCESS;
    }
}