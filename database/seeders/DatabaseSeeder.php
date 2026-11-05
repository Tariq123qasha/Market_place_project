<?php

namespace Database\Seeders;

use Database\Seeders\Delivery\DeliveryAgentSeeder;
use Database\Seeders\Delivery\DeliveryPermissionSeeder;
use Database\Seeders\Delivery\DeliveryShiftSeeder;
use Database\Seeders\Delivery\DeliveryTaskSeeder;
use Database\Seeders\Delivery\DeliveryZoneSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * ═══════════════════════════════════════════════════════════════
     * M aster Seeder — الترتيب الكامل (57 ملف)
     * ═══════════════════════════════════════════════════════════════
     *
     * الاستخدام:
     *   php artisan migrate:fresh --seed
     *   أو:
     *   php artisan db:seed
     */
    public function run(): void
    {
        $startTime = microtime(true);

        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════════');
        $this->command->info('  🚀 Database Seeding — Full Application');
        $this->command->info('═══════════════════════════════════════════════════');
        $this->command->info('');

        // ═══════════════════════════════════════════════════════════
        // PHASE 1: Foundation (لا يعتمد على شيء)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 1: Foundation', [
            RolesAndPermissionsSeeder::class,
            SettingGroupsSeeder::class,
            SettingsSeeder::class,
            DefaultCurrenciesSeeder::class,
            DefaultTaxRatesSeeder::class,
            BannedWordSeeder::class,
            DeliveryPermissionSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 2: Infrastructure (بوابات، شركات، أقسام)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 2: Infrastructure', [
            PaymentGatewaysSeeder::class,
            ShippingCarriersSeeder::class,
            ReturnReasonSeeder::class,
            SupportDepartmentsSeeder::class,
            TicketTemplatesSeeder::class,
            AdvertisingPackageSeeder::class,
            SubscriptionPlanSeeder::class,
            CommissionStructureSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 3: Users + Branches (30 مستخدم + 7 فروع)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 3: Users & Branches', [
            DemoDataSeeder::class,
            BranchDocumentSeeder::class,
            WarehouseSeeder::class,
            BranchShippingSettingsSeeder::class,
            ShippingZoneSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 4: Catalog Foundation (تصنيفات + ماركات + خصائص)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 4: Catalog Foundation', [
            CategorySeeder::class,
            BrandSeeder::class,
            AttributeSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 5: Products + Inventory + Reviews
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 5: Products & Reviews', [
            ProductSeeder::class,
            ProductImageSeeder::class,
            ReviewSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 6: Delivery Agents + Zones + Shifts
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 6: Delivery Agents', [
            DeliveryAgentSeeder::class,
            DeliveryZoneSeeder::class,
            DeliveryShiftSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 7: Marketing (عروض + بنرات + featured)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 7: Marketing', [
            PromotionSeeder::class,
            GeneratedCouponSeeder::class,    // 🆕 Batch Coupons
            BannerSeeder::class,
            BannerStatsSeeder::class,        // 🆕 إحصائيات
            FeaturedProductSeeder::class,
            FeaturedStoreSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 8: Branch Balance (يعمل دائماً — حتى في الإنتاج)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 8: Branch Balance', [
            BranchBalanceSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 9: Support Tickets (يعمل دائماً)
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 9: Support Tickets', [
            SupportTicketSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 10: Demo Orders + Delivery Tasks (local/testing فقط)
        // ═══════════════════════════════════════════════════════════
        if (app()->environment(['local', 'development', 'testing'])) {
            $this->runPhase('Phase 10: Demo Orders & Delivery', [
                OrderSeeder::class,
                OrderDocumentSeeder::class,      // 🆕 فواتير
                ShipmentSeeder::class,
                DeliveryTaskSeeder::class,       // 🆕 المهام (حرج!)
                BranchFinanceSeeder::class,      // 🆕 أرباح الفرع
            ]);

            // ═══════════════════════════════════════════════════════
            // PHASE 11: Customer Activity (Cart, Wishlist)
            // ═══════════════════════════════════════════════════════
            $this->runPhase('Phase 11: Customer Activity', [
                CartSeeder::class,               // 🆕 سلة
                WishlistSeeder::class,           // 🆕 مفضلة
            ]);

            // ═══════════════════════════════════════════════════════
            // PHASE 12: Wallet Transactions + Finance Requests
            // ═══════════════════════════════════════════════════════
            $this->runPhase('Phase 12: Wallet Activity', [
                WalletTransactionSeeder::class,  // 🆕 كشوف المحافظ
                DepositRequestSeeder::class,     // 🆕 طلبات إيداع
                WithdrawalRequestSeeder::class,  // 🆕 طلبات سحب
            ]);

            // ═══════════════════════════════════════════════════════
            // PHASE 13: Returns (needs delivered SubOrders)
            // ═══════════════════════════════════════════════════════
            $this->runPhase('Phase 13: Return Requests', [
                ReturnRequestSeeder::class,      // 🆕 مرتجعات
            ]);
        } else {
            $this->command->warn('');
            $this->command->warn('  ⏭️  Skipping demo data (production)');
            $this->command->warn('     Skipped: Orders, Shipments, DeliveryTasks, Returns, Carts, Wallets');
        }

        // ═══════════════════════════════════════════════════════════
        // PHASE 14: CMS Content
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 14: CMS Content', [
            PageSeeder::class,
            FaqSeeder::class,
            BlogSeeder::class,
            MenuSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 15: Extras
        // ═══════════════════════════════════════════════════════════
        $this->runPhase('Phase 15: Extras', [
            SupplierSeeder::class,
            MediaSeeder::class,                  // 🆕 مكتبة وسائط
            NotificationSettingsSeeder::class,
        ]);

        // ═══════════════════════════════════════════════════════════
        // PHASE 16: Notifications (needs all entities)
        // ═══════════════════════════════════════════════════════════
        if (app()->environment(['local', 'development', 'testing'])) {
            $this->runPhase('Phase 16: Notifications', [
                NotificationSeeder::class,       // 🆕 إشعارات فعلية
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // FINAL REPORT
        // ═══════════════════════════════════════════════════════════
        $duration = round(microtime(true) - $startTime, 2);

        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════════');
        $this->command->info("  ✅ Database Seeding Complete ({$duration}s)");
        $this->command->info('═══════════════════════════════════════════════════');

        $this->printStats();
        $this->printCredentials();
    }

    private function runPhase(string $title, array $seeders): void
    {
        $this->command->info("▶ {$title}");
        $this->command->info(str_repeat('─', 55));

        foreach ($seeders as $seeder) {
            try {
                $this->call($seeder);
            } catch (\Throwable $e) {
                $this->command->error("  ❌ Failed: {$seeder}");
                $this->command->error("     {$e->getMessage()}");
            }
        }

        $this->command->info('');
    }

    private function printStats(): void
    {
        try {
            $this->command->info('');
            $this->command->info('📊 Database Statistics:');
            $this->command->table(
                ['Entity', 'Count'],
                [
                    ['Users',                   \App\Models\User::count()],
                    ['Branches',                \App\Models\Branch::count()],
                    ['Stores',                  \App\Models\Store::count()],
                    ['Warehouses',              \App\Models\Warehouse::count()],
                    ['Categories',              \App\Models\Category::count()],
                    ['Brands',                  \App\Models\Brand::count()],
                    ['Attributes',              \App\Models\Attribute::count()],
                    ['Products',                \App\Models\Product::count()],
                    ['Product Images',          \App\Models\ProductImage::count()],
                    ['Inventory Records',       \App\Models\Inventory::count()],
                    ['Reviews',                 \App\Models\Review::count()],
                    ['Orders',                  \App\Models\Order::count()],
                    ['Sub-Orders',              \App\Models\SubOrder::count()],
                    ['Shipments',               \App\Models\Shipment::count()],
                    ['Delivery Tasks',          \App\Models\DeliveryTask::count()],
                    ['Delivery Agents',         \App\Models\DeliveryAgent::count()],
                    ['Support Tickets',         \App\Models\SupportTicket::count()],
                    ['Return Requests',         \App\Models\ReturnRequest::count()],
                    ['Wallet Transactions',     \App\Models\WalletTransaction::count()],
                    ['Promotions',              \App\Models\Promotion::count()],
                    ['Banners',                 \App\Models\Banner::count()],
                    ['CMS Pages',               \App\Models\Page::count()],
                    ['Blog Posts',              \App\Models\BlogPost::count()],
                    ['FAQs',                    \App\Models\Faq::count()],
                    ['Menu Items',              \App\Models\MenuItem::count()],
                    ['Suppliers',               \App\Models\Supplier::count()],
                    ['Notifications',           \DB::table('notifications')->count()],
                    ['Roles',                   \Spatie\Permission\Models\Role::count()],
                    ['Permissions',             \Spatie\Permission\Models\Permission::count()],
                    ['Settings',                \DB::table('settings')->count()],
                ]
            );
        } catch (\Throwable $e) {
            $this->command->warn('  ⚠️ Could not load stats: ' . $e->getMessage());
        }
    }

    private function printCredentials(): void
    {
        $this->command->info('');
        $this->command->info('🔑 Login Credentials:');
        $this->command->table(
            ['Role', 'Email', 'Password'],
            [
                ['Super Admin', 'admin@platform.com',       'Admin@123456'],
                ['Admin',       'manager@platform.com',     'Admin@123456'],
                ['Support',     'support@platform.com',     'Support@123456'],
                ['Branch 1',    'branch1@platform.com',     'Branch@123456'],
                ['Branch 2',    'branch2@platform.com',     'Branch@123456'],
                ['Branch 3',    'branch3@platform.com',     'Branch@123456'],
                ['Customer 1',  'customer01@platform.com',  'Customer@123456'],
                ['Customer 2',  'customer02@platform.com',  'Customer@123456'],
                ['Agent 1',     'agent1@delivery.test',     'Agent@123456'],
                ['Agent 2',     'agent2@delivery.test',     'Agent@123456'],
            ]
        );

        $this->command->info('');
        $this->command->info('🔗 Useful URLs:');
        $this->command->table(
            ['Panel', 'URL'],
            [
                ['Home',        url('/')],
                ['Admin',       url('/admin')],
                ['Branch',      url('/branch')],
                ['Agent',       url('/agent')],
                ['Support',     url('/support')],
                ['Store',       url('/products')],
            ]
        );
        $this->command->info('');
    }
}