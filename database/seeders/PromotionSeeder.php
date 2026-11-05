<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\PromotionRule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PromotionSeeder extends Seeder
{
    /**
     * 10 عروض احترافية:
     *  - 3 platform-wide
     *  - 3 branch-scoped
     *  - 2 category-scoped
     *  - 2 product-scoped
     */
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->value('id');
        $branchA = Branch::orderBy('id')->first();
        $branchB = Branch::orderBy('id')->skip(1)->first();
        $branchC = Branch::orderBy('id')->skip(2)->first();

        $perfumesCategory = Category::where('slug', 'perfumes')->first();
        $electronicsCategory = Category::where('slug', 'electronics')->first();

        DB::transaction(function () use ($adminId, $branchA, $branchB, $branchC, $perfumesCategory, $electronicsCategory) {

            // ══════════════════════════════════════════════════════════════
            // 1) Platform-wide: SUMMER20 - 20% off
            // ══════════════════════════════════════════════════════════════
            $p1 = Promotion::firstOrCreate(
                ['code' => 'SUMMER20'],
                [
                    'type'                => 'percentage_discount',
                    'name'                => 'خصم الصيف 20%',
                    'description'         => 'خصم 20% على جميع المنتجات لفترة محدودة',
                    'is_auto_apply'       => false,
                    'discount_type'       => 'percentage',
                    'discount_value'      => 20.00,
                    'max_discount_amount' => 200.00,
                    'min_order_amount'    => 150.00,
                    'usage_limit_total'   => 1000,
                    'usage_limit_per_customer' => 1,
                    'used_count'          => 0,
                    'branch_id'           => null,
                    'created_by'          => $adminId,
                    'starts_at'           => now(),
                    'expires_at'          => now()->addDays(30),
                    'is_active'           => true,
                    'stackable'           => false,
                    'exclusive'           => false,
                    'priority'            => 10,
                    'scope_type'          => 'platform',
                    'scope_ids'           => null,
                    'total_discount_granted' => 0,
                    'total_orders'        => 0,
                ]
            );

            // ══════════════════════════════════════════════════════════════
            // 2) Platform-wide: FREESHIP - Free shipping over 200 SAR (auto)
            // ══════════════════════════════════════════════════════════════
            Promotion::firstOrCreate(
                ['code' => 'FREESHIP200'],
                [
                    'type'                => 'free_shipping',
                    'name'                => 'شحن مجاني فوق 200 ريال',
                    'description'         => 'شحن مجاني تلقائي للطلبات فوق 200 ريال',
                    'is_auto_apply'       => true,
                    'auto_apply_order'    => 1,
                    'discount_type'       => 'free_shipping',
                    'discount_value'      => 0,
                    'max_discount_amount' => 100.00,
                    'min_order_amount'    => 200.00,
                    'branch_id'           => null,
                    'created_by'          => $adminId,
                    'starts_at'           => now(),
                    'expires_at'          => null,
                    'is_active'           => true,
                    'stackable'           => true,
                    'exclusive'           => false,
                    'priority'            => 5,
                    'scope_type'          => 'platform',
                ]
            );

            // ══════════════════════════════════════════════════════════════
            // 3) Platform-wide: WELCOME10 - 10% off first order
            // ══════════════════════════════════════════════════════════════
            $p3 = Promotion::firstOrCreate(
                ['code' => 'WELCOME10'],
                [
                    'type'                => 'percentage_discount',
                    'name'                => 'خصم 10% لأول طلب',
                    'description'         => 'خصم ترحيبي للعملاء الجدد',
                    'is_auto_apply'       => false,
                    'discount_type'       => 'percentage',
                    'discount_value'      => 10.00,
                    'max_discount_amount' => 50.00,
                    'min_order_amount'    => 100.00,
                    'usage_limit_per_customer' => 1,
                    'branch_id'           => null,
                    'created_by'          => $adminId,
                    'starts_at'           => now(),
                    'expires_at'          => null,
                    'is_active'           => true,
                    'stackable'           => false,
                    'priority'            => 8,
                    'scope_type'          => 'platform',
                ]
            );

            // Rule: first order only
            PromotionRule::firstOrCreate(
                [
                    'promotion_id' => $p3->id,
                    'rule_type'    => 'first_order_only',
                ],
                [
                    'rule_value' => null,
                    'operator'   => 'equals',
                ]
            );

            // ══════════════════════════════════════════════════════════════
            // 4) Branch A: TECH25 - 25% off electronics
            // ══════════════════════════════════════════════════════════════
            if ($branchA) {
                Promotion::firstOrCreate(
                    ['code' => 'TECH25-B' . $branchA->id],
                    [
                        'type'                => 'percentage_discount',
                        'name'                => "خصم 25% على إلكترونيات {$branchA->store?->name}",
                        'description'         => 'عرض خاص على جميع الإلكترونيات',
                        'is_auto_apply'       => false,
                        'discount_type'       => 'percentage',
                        'discount_value'      => 25.00,
                        'max_discount_amount' => 500.00,
                        'min_order_amount'    => 300.00,
                        'usage_limit_total'   => 200,
                        'usage_limit_per_customer' => 2,
                        'branch_id'           => $branchA->id,
                        'created_by'          => $adminId,
                        'starts_at'           => now(),
                        'expires_at'          => now()->addDays(60),
                        'is_active'           => true,
                        'stackable'           => false,
                        'priority'            => 9,
                        'scope_type'          => 'branch',
                    ]
                );
            }

            // ══════════════════════════════════════════════════════════════
            // 5) Branch B: FASHION15 - 15% off fashion
            // ══════════════════════════════════════════════════════════════
            if ($branchB) {
                Promotion::firstOrCreate(
                    ['code' => 'FASHION15-B' . $branchB->id],
                    [
                        'type'                => 'percentage_discount',
                        'name'                => "خصم 15% على أزياء {$branchB->store?->name}",
                        'is_auto_apply'       => false,
                        'discount_type'       => 'percentage',
                        'discount_value'      => 15.00,
                        'max_discount_amount' => 150.00,
                        'min_order_amount'    => 100.00,
                        'branch_id'           => $branchB->id,
                        'created_by'          => $adminId,
                        'starts_at'           => now(),
                        'expires_at'          => now()->addDays(45),
                        'is_active'           => true,
                        'stackable'           => true,
                        'priority'            => 7,
                        'scope_type'          => 'branch',
                    ]
                );
            }

            // ══════════════════════════════════════════════════════════════
            // 6) Branch C: HOME20 - 20% off home products
            // ══════════════════════════════════════════════════════════════
            if ($branchC) {
                Promotion::firstOrCreate(
                    ['code' => 'HOME20-B' . $branchC->id],
                    [
                        'type'                => 'percentage_discount',
                        'name'                => "خصم 20% على منتجات المنزل",
                        'is_auto_apply'       => false,
                        'discount_type'       => 'percentage',
                        'discount_value'      => 20.00,
                        'max_discount_amount' => 300.00,
                        'min_order_amount'    => 200.00,
                        'branch_id'           => $branchC->id,
                        'created_by'          => $adminId,
                        'starts_at'           => now(),
                        'expires_at'          => now()->addDays(30),
                        'is_active'           => true,
                        'stackable'           => false,
                        'priority'            => 6,
                        'scope_type'          => 'branch',
                    ]
                );
            }

            // ══════════════════════════════════════════════════════════════
            // 7) Category-scoped: PERFUME15 - 15% off perfumes (auto)
            // ══════════════════════════════════════════════════════════════
            if ($perfumesCategory) {
                Promotion::firstOrCreate(
                    ['code' => 'PERFUME15'],
                    [
                        'type'                => 'percentage_discount',
                        'name'                => 'خصم 15% على العطور',
                        'description'         => 'عرض تلقائي على جميع العطور',
                        'is_auto_apply'       => true,
                        'auto_apply_order'    => 2,
                        'discount_type'       => 'percentage',
                        'discount_value'      => 15.00,
                        'max_discount_amount' => 200.00,
                        'min_order_amount'    => 150.00,
                        'branch_id'           => null,
                        'created_by'          => $adminId,
                        'starts_at'           => now(),
                        'expires_at'          => now()->addDays(20),
                        'is_active'           => true,
                        'stackable'           => false,
                        'priority'            => 8,
                        'scope_type'          => 'category',
                        'scope_ids'           => [$perfumesCategory->id],
                    ]
                );
            }

            // ══════════════════════════════════════════════════════════════
            // 8) Category-scoped: ELECTRONICS10 - 10% off electronics
            // ══════════════════════════════════════════════════════════════
            if ($electronicsCategory) {
                Promotion::firstOrCreate(
                    ['code' => 'ELEC10'],
                    [
                        'type'                => 'percentage_discount',
                        'name'                => 'خصم 10% على الإلكترونيات',
                        'is_auto_apply'       => false,
                        'discount_type'       => 'percentage',
                        'discount_value'      => 10.00,
                        'max_discount_amount' => 300.00,
                        'min_order_amount'    => 500.00,
                        'branch_id'           => null,
                        'created_by'          => $adminId,
                        'starts_at'           => now(),
                        'expires_at'          => now()->addDays(90),
                        'is_active'           => true,
                        'stackable'           => false,
                        'priority'            => 5,
                        'scope_type'          => 'category',
                        'scope_ids'           => [$electronicsCategory->id],
                    ]
                );
            }

            // ══════════════════════════════════════════════════════════════
            // 9) BOGO: BUY2GET1 - Buy 2 get 1 free (auto)
            // ══════════════════════════════════════════════════════════════
            Promotion::firstOrCreate(
                ['code' => 'BUY2GET1'],
                [
                    'type'                => 'buy_x_get_y',
                    'name'                => 'اشترِ 2 واحصل على الثالث مجاناً',
                    'description'         => 'عرض تلقائي على جميع المنتجات',
                    'is_auto_apply'       => true,
                    'auto_apply_order'    => 10,
                    'discount_type'       => 'free_item',
                    'discount_value'      => 0,
                    'buy_quantity'        => 2,
                    'get_quantity'        => 1,
                    'get_discount_percent'=> 100.00,
                    'min_items_quantity'  => 3,
                    'branch_id'           => null,
                    'created_by'          => $adminId,
                    'starts_at'           => now(),
                    'expires_at'          => now()->addDays(15),
                    'is_active'           => true,
                    'stackable'           => false,
                    'priority'            => 4,
                    'scope_type'          => 'platform',
                ]
            );

            // ══════════════════════════════════════════════════════════════
            // 10) Fixed: SAVE50 - 50 SAR off over 300
            // ══════════════════════════════════════════════════════════════
            Promotion::firstOrCreate(
                ['code' => 'SAVE50'],
                [
                    'type'                => 'fixed_discount',
                    'name'                => 'خصم 50 ريال على الطلبات فوق 300',
                    'is_auto_apply'       => false,
                    'discount_type'       => 'fixed',
                    'discount_value'      => 50.00,
                    'max_discount_amount' => 50.00,
                    'min_order_amount'    => 300.00,
                    'usage_limit_total'   => 500,
                    'usage_limit_per_customer' => 2,
                    'branch_id'           => null,
                    'created_by'          => $adminId,
                    'starts_at'           => now(),
                    'expires_at'          => now()->addDays(45),
                    'is_active'           => true,
                    'stackable'           => true,
                    'priority'            => 6,
                    'scope_type'          => 'platform',
                ]
            );
        });

        $this->reportSummary();
    }

    private function reportSummary(): void
    {
        $this->command->info('✅ Promotions seeded:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Total promotions',    Promotion::count()],
                ['Active',              Promotion::where('is_active', true)->count()],
                ['Auto-apply',          Promotion::where('is_auto_apply', true)->count()],
                ['With coupon code',    Promotion::whereNotNull('code')->count()],
                ['Platform-wide',       Promotion::whereNull('branch_id')->count()],
                ['Branch-scoped',       Promotion::whereNotNull('branch_id')->count()],
                ['Rules',               PromotionRule::count()],
            ]
        );

        $this->command->info('');
        $this->command->info('  Active coupon codes:');
        foreach (Promotion::whereNotNull('code')->where('is_active', true)->get() as $p) {
            $this->command->info("  ├─ {$p->code} → {$p->name}");
        }
    }
}