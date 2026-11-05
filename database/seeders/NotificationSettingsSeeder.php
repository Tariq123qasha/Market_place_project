<?php

namespace Database\Seeders;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationSettingsSeeder extends Seeder
{
    /**
     * إعدادات افتراضية لكل مستخدم لكل نوع إشعار
     */
    public function run(): void
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->command->warn('⏭️ No users found');
            return;
        }

        $notificationTypes = [
            'order_placed'         => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'order_confirmed'      => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'order_shipped'        => ['in_app' => true,  'email' => true,  'sms' => true,  'push' => true,  'important' => true],
            'order_delivered'      => ['in_app' => true,  'email' => true,  'sms' => true,  'push' => true,  'important' => true],
            'order_cancelled'      => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'payment_success'      => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'payment_failed'       => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'refund_processed'     => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'new_message'          => ['in_app' => true,  'email' => false, 'sms' => false, 'push' => true,  'important' => false],
            'new_review'           => ['in_app' => true,  'email' => false, 'sms' => false, 'push' => false, 'important' => false],
            'review_reply'         => ['in_app' => true,  'email' => false, 'sms' => false, 'push' => false, 'important' => false],
            'promotion'            => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => false, 'important' => false],
            'low_stock'            => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'delivery_offer'       => ['in_app' => true,  'email' => false, 'sms' => true,  'push' => true,  'important' => true],
            'delivery_status'      => ['in_app' => true,  'email' => false, 'sms' => false, 'push' => true,  'important' => false],
            'wallet_credited'      => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'wallet_debited'       => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'withdrawal_approved'  => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'withdrawal_rejected'  => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => true,  'important' => true],
            'ticket_reply'         => ['in_app' => true,  'email' => true,  'sms' => false, 'push' => false, 'important' => false],
        ];

        $created = 0;

        DB::transaction(function () use ($users, $notificationTypes, &$created) {
            foreach ($users as $user) {
                // Skip if user already has any notification settings
                if (NotificationSetting::where('user_id', $user->id)->exists()) {
                    continue;
                }

                foreach ($notificationTypes as $type => $channels) {
                    NotificationSetting::create([
                        'user_id'           => $user->id,
                        'notification_type' => $type,
                        'in_app_enabled'    => $channels['in_app'],
                        'email_enabled'     => $channels['email'],
                        'sms_enabled'       => $channels['sms'],
                        'push_enabled'      => $channels['push'],
                        'is_important'      => $channels['important'],
                    ]);
                    $created++;
                }
            }
        });

        $this->command->info("✅ Notification settings: {$created} new, " . NotificationSetting::count() . " total");
    }
}