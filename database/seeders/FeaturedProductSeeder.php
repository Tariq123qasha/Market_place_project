<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\FeaturedProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FeaturedProductSeeder extends Seeder
{
    /**
     * 3 منتجات مميزة لكل فرع = 21 featured product
     */
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->value('id');
        $branches = Branch::where('status', 'active')->get();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No active branches');
            return;
        }

        $created = 0;

        DB::transaction(function () use ($branches, $adminId, &$created) {
            foreach ($branches as $branch) {
                // Skip if branch already has featured products
                if (FeaturedProduct::where('branch_id', $branch->id)->exists()) {
                    continue;
                }

                $products = Product::where('branch_id', $branch->id)
                    ->where('status', 'active')
                    ->inRandomOrder()
                    ->take(3)
                    ->get();

                foreach ($products as $idx => $product) {
                    FeaturedProduct::create([
                        'product_id'    => $product->id,
                        'branch_id'     => $branch->id,
                        'type'          => 'admin_featured',
                        'position'      => $idx + 1,
                        'featured_label'=> $idx === 0 ? 'مميز' : ($idx === 1 ? 'الأكثر مبيعاً' : 'جديد'),
                        'starts_at'     => now(),
                        'expires_at'    => now()->addDays(30),
                        'package_name'  => null,
                        'package_cost'  => 0,
                        'transaction_id'=> null,
                        'is_active'     => true,
                        'views_count'   => 0,
                        'orders_count'  => 0,
                        'created_by'    => $adminId,
                    ]);

                    $created++;
                }
            }
        });

        $this->command->info("✅ Featured products: {$created} new, " . FeaturedProduct::count() . " total");
    }
}