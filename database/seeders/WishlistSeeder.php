<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WishlistSeeder extends Seeder
{
    public function run(): void
    {
        $customers = Customer::take(10)->get();

        if ($customers->isEmpty()) {
            $this->command->warn('⏭️ No customers');
            return;
        }

        // ✅ ENUM values
        $priorities = ['low', 'medium', 'high'];

        $created = 0;

        foreach ($customers as $customer) {
            if (Wishlist::where('customer_id', $customer->id)->exists()) {
                continue;
            }

            try {
                DB::transaction(function () use ($customer, $priorities, &$created) {
                    // Create default wishlist
                    $wishlist = Wishlist::create([
                        'customer_id'  => $customer->id,
                        'name'         => 'المفضلة',
                        'slug'         => 'default-' . $customer->id,
                        'description'  => 'قائمة المفضلة الافتراضية',
                        'is_public'    => false,
                        'public_token' => null,
                        'is_default'   => true,
                        'is_active'    => true,
                        'items_count'  => 0,
                        'total_value'  => 0,
                    ]);

                    // Add 3-5 random products
                    $products = Product::where('status', 'active')
                        ->inRandomOrder()
                        ->take(rand(3, 5))
                        ->get();

                    $totalValue = 0;

                    foreach ($products as $product) {
                        $variant = ProductVariant::where('product_id', $product->id)
                            ->where('is_active', true)
                            ->first();

                        $price = (float) ($variant?->price ?? $product->price);
                        $stock = (int) ($variant?->quantity ?? 0);

                        // ✅ ENUM: in_stock, low_stock, out_of_stock
                        $stockStatus = match (true) {
                            $stock <= 0  => 'out_of_stock',
                            $stock <= 10 => 'low_stock',
                            default      => 'in_stock',
                        };

                        WishlistItem::create([
                            'wishlist_id'                => $wishlist->id,
                            'product_id'                 => $product->id,
                            'variant_id'                 => $variant?->id,
                            'note'                       => null,
                            'priority'                   => $priorities[array_rand($priorities)], // ✅ enum
                            'notify_on_price_drop'       => rand(0, 1) === 1,
                            'notify_on_back_in_stock'    => rand(0, 1) === 1,
                            'notify_on_promotion'        => rand(0, 1) === 1,
                            'price_when_added'           => $price,
                            'last_notified_price'        => null,
                            'last_notification_at'       => null,
                            'is_available'               => $stock > 0,
                            'current_price'              => $price,
                            'stock_status'               => $stockStatus, // ✅ enum
                        ]);

                        $totalValue += $price;
                        $created++;
                    }

                    $wishlist->update([
                        'items_count' => $products->count(),
                        'total_value' => round($totalValue, 2),
                    ]);
                });
            } catch (\Throwable $e) {
                $this->command->error("  ❌ Customer #{$customer->id}: {$e->getMessage()}");
            }
        }

        $this->command->info('');
        $this->command->info("✅ Wishlist items: {$created} new");
        $this->command->info('   Wishlists: ' . Wishlist::count());
    }
}