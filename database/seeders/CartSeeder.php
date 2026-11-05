<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CartSeeder extends Seeder
{
    /**
     * سلة نشطة لكل عميل (2-3 منتجات)
     */
    public function run(): void
    {
        $customers = Customer::take(10)->get();

        if ($customers->isEmpty()) {
            $this->command->warn('⏭️ No customers');
            return;
        }

        $created = 0;

        foreach ($customers as $customer) {
            $user = $customer->user;
            if (!$user) continue;

            // Skip if customer already has cart with items
            $existingCart = Cart::where('user_id', $user->id)->first();
            if ($existingCart && $existingCart->items()->exists()) {
                continue;
            }

            DB::transaction(function () use ($user, &$created) {
                // Get or create cart
                $cart = Cart::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'currency'            => 'SAR',
                        'total_items'         => 0,
                        'total_quantity'      => 0,
                        'subtotal'            => 0,
                        'tax_total'           => 0,
                        'shipping_total'      => 0,
                        'discount_total'      => 0,
                        'grand_total'         => 0,
                        'last_activity_at'    => now(),
                    ]
                );

                // Add 2-3 random products from different branches
                $products = Product::where('status', 'active')
                    ->inRandomOrder()
                    ->take(rand(2, 3))
                    ->get();

                $subtotal = 0;
                $totalQty = 0;

                foreach ($products as $product) {
                    $variant = ProductVariant::where('product_id', $product->id)
                        ->where('is_active', true)
                        ->first();

                    if (!$variant) continue;

                    $quantity = rand(1, 2);
                    $unitPrice = (float) $variant->price;
                    $totalPrice = round($unitPrice * $quantity, 2);
                    $taxAmount = round($totalPrice * 0.15, 2);

                    CartItem::create([
                        'cart_id'         => $cart->id,
                        'product_id'      => $product->id,
                        'variant_id'      => $variant->id,
                        'branch_id'       => $product->branch_id,
                        'product_name'    => $product->name,
                        'product_image'   => null,
                        'variant_details' => null,
                        'sku'             => $variant->sku,
                        'unit_price'      => $unitPrice,
                        'compare_at_price'=> $product->compare_at_price,
                        'quantity'        => $quantity,
                        'total_price'     => $totalPrice,
                        'tax_rate'        => 15,
                        'tax_amount'      => $taxAmount,
                        'discount_amount' => 0,
                        'is_available'    => true,
                        'saved_for_later' => false,
                    ]);

                    $subtotal += $totalPrice;
                    $totalQty += $quantity;
                    $created++;
                }

                // Update cart totals
                $taxTotal = round($subtotal * 0.15, 2);
                $shippingTotal = 25.00;
                $grandTotal = round($subtotal + $taxTotal + $shippingTotal, 2);

                $cart->update([
                    'total_items'      => $products->count(),
                    'total_quantity'   => $totalQty,
                    'subtotal'         => $subtotal,
                    'tax_total'        => $taxTotal,
                    'shipping_total'   => $shippingTotal,
                    'grand_total'      => $grandTotal,
                    'last_activity_at' => now(),
                ]);
            });
        }

        $this->command->info('');
        $this->command->info("✅ Carts: {$created} items across " . Cart::count() . " carts");
        $this->command->info('   Cart items: ' . CartItem::count());
    }
}