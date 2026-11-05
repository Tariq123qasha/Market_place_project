<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    /**
     * إشعارات فعلية لكل مستخدم (Laravel Database Notifications)
     */
    public function run(): void
    {
        $users = User::whereIn('user_type', ['customer', 'branch', 'delivery_agent'])
            ->limit(20)
            ->get();

        if ($users->isEmpty()) {
            $this->command->warn('⏭️ No users found');
            return;
        }

        $created = 0;

        foreach ($users as $user) {
            try {
                $this->seedUserNotifications($user, $created);
            } catch (\Throwable $e) {
                $this->command->error("  ❌ User #{$user->id}: {$e->getMessage()}");
            }
        }

        $this->command->info('');
        $this->command->info("✅ Notifications: {$created} new, " . DB::table('notifications')->count() . " total");
    }

    private function seedUserNotifications(User $user, int &$created): void
    {
        // Skip if already has notifications
        if (DB::table('notifications')->where('notifiable_id', $user->id)
            ->where('notifiable_type', User::class)
            ->exists()) {
            return;
        }

        $templates = $this->getTemplatesFor($user->user_type);

        foreach ($templates as $idx => $template) {
            DB::table('notifications')->insert([
                'id'              => Str::uuid(),
                'type'            => 'App\\Notifications\\GeneralNotification',
                'notifiable_type' => User::class,
                'notifiable_id'   => $user->id,
                'data'            => json_encode([
                    'type'       => $template['type'],
                    'title'      => $template['title'],
                    'body'       => $template['body'],
                    'action_url' => $template['action_url'] ?? null,
                    'icon'       => $template['icon'] ?? 'bell',
                ], JSON_UNESCAPED_UNICODE),
                'read_at'         => $template['read'] ? now()->subHours(rand(1, 24)) : null,
                'created_at'      => now()->subHours(rand(1, 72)),
                'updated_at'      => now(),
            ]);

            $created++;
        }
    }

    private function getTemplatesFor(string $userType): array
    {
        return match ($userType) {
            'customer' => [
                [
                    'type'       => 'order_placed',
                    'title'      => 'تم استلام طلبك',
                    'body'       => 'طلبك رقم ORD-' . rand(1000, 9999) . ' قيد التجهيز',
                    'action_url' => '/orders',
                    'icon'       => 'shopping-bag',
                    'read'       => false,
                ],
                [
                    'type'       => 'order_shipped',
                    'title'      => 'تم شحن طلبك',
                    'body'       => 'طلبك في الطريق إليك، تتبع الشحنة الآن',
                    'action_url' => '/orders',
                    'icon'       => 'truck',
                    'read'       => false,
                ],
                [
                    'type'       => 'promotion',
                    'title'      => 'عرض جديد بانتظارك',
                    'body'       => 'خصم 20% على جميع المنتجات — استخدم SUMMER20',
                    'action_url' => '/coupons',
                    'icon'       => 'tag',
                    'read'       => true,
                ],
                [
                    'type'       => 'wallet_credited',
                    'title'      => 'تم إضافة رصيد لمحفظتك',
                    'body'       => 'تم إضافة 100 ريال إلى محفظتك',
                    'action_url' => '/wallet',
                    'icon'       => 'wallet',
                    'read'       => false,
                ],
            ],
            'branch' => [
                [
                    'type'       => 'new_order',
                    'title'      => 'طلب جديد',
                    'body'       => 'لديك طلب جديد بقيمة 350 ريال',
                    'action_url' => '/branch/orders',
                    'icon'       => 'shopping-bag',
                    'read'       => false,
                ],
                [
                    'type'       => 'low_stock',
                    'title'      => 'تنبيه مخزون',
                    'body'       => 'منتج "iPhone 15" أوشك على النفاد',
                    'action_url' => '/branch/inventory',
                    'icon'       => 'exclamation',
                    'read'       => false,
                ],
                [
                    'type'       => 'new_review',
                    'title'      => 'تقييم جديد',
                    'body'       => 'تلقيت تقييم 5 نجوم على منتج',
                    'action_url' => '/branch/reviews',
                    'icon'       => 'star',
                    'read'       => true,
                ],
                [
                    'type'       => 'earning_released',
                    'title'      => 'تحرير أرباح',
                    'body'       => 'تم تحرير 250 ريال من أرباحك',
                    'action_url' => '/branch/commissions',
                    'icon'       => 'money',
                    'read'       => false,
                ],
            ],
            'delivery_agent' => [
                [
                    'type'       => 'task_offered',
                    'title'      => 'مهمة جديدة',
                    'body'       => 'لديك مهمة توصيل جديدة #DT-2024-001',
                    'action_url' => '/agent/tasks',
                    'icon'       => 'truck',
                    'read'       => false,
                ],
                [
                    'type'       => 'commission',
                    'title'      => 'عمولة جديدة',
                    'body'       => 'تم إضافة 15 ريال إلى محفظتك',
                    'action_url' => '/agent/wallet',
                    'icon'       => 'wallet',
                    'read'       => false,
                ],
                [
                    'type'       => 'shift_reminder',
                    'title'      => 'تذكير الوردية',
                    'body'       => 'ورديتك تبدأ خلال ساعة',
                    'action_url' => '/agent/shifts',
                    'icon'       => 'clock',
                    'read'       => true,
                ],
                [
                    'type'       => 'performance',
                    'title'      => 'تقرير الأداء',
                    'body'       => 'تقريرك الشهري جاهز — راجع أداءك',
                    'action_url' => '/agent/performance',
                    'icon'       => 'chart',
                    'read'       => false,
                ],
            ],
            default => [],
        };
    }
}