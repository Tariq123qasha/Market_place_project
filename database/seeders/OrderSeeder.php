<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\SubOrder;
use App\Models\Transaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    /**
     * 15 طلب ديمو موزعة على 15 عميل
     * كل طلب يحتوي على:
     *  - Address
     *  - Order + SubOrder(s)
     *  - OrderItems
     *  - OrderStatusHistory
     *  - Transaction (COD/Card)
     */
    public function run(): void
    {
        $customers = Customer::all();
        $branches = Branch::where('status', 'active')->get();

        if ($customers->isEmpty() || $branches->isEmpty()) {
            $this->command->error('❌ Missing customers or branches. Run DemoDataSeeder first.');
            return;
        }

        $created = 0;
        $skipped = 0;

        foreach ($customers as $customer) {
            // Skip if customer already has orders
            if (Order::where('customer_id', $customer->id)->exists()) {
                $skipped++;
                continue;
            }

            try {
                $this->createOrderForCustomer($customer, $branches);
                $created++;
            } catch (\Throwable $e) {
                $this->command->error("  ❌ Customer #{$customer->id}: {$e->getMessage()}");
            }
        }

        $this->reportSummary($created, $skipped);
    }

    // ══════════════════════════════════════════════════════════════
    // Create one order for customer
    // ══════════════════════════════════════════════════════════════
    private function createOrderForCustomer(Customer $customer, $branches): void
    {
        DB::transaction(function () use ($customer, $branches) {

            // ═══════════════════════════════════════════════════════
            // 1) Address (or reuse existing)
            // ═══════════════════════════════════════════════════════
            $address = Address::firstOrCreate(
                [
                    'customer_id'         => $customer->id,
                    'is_default_shipping' => true,
                ],
                [
                    'label'            => 'المنزل',
                    'type'             => 'home',
                    'full_name'        => $customer->user?->full_name ?? 'العميل',
                    'phone'            => $customer->user?->phone ?? '+966500000000',
                    'country'          => 'السعودية',
                    'country_code'     => 'SA',
                    'city'             => 'الرياض',
                    'state_province'   => 'الرياض',
                    'district'         => ['العليا', 'الملز', 'النخيل', 'الياسمين', 'المروج'][array_rand([0,1,2,3,4])],
                    'street'           => 'شارع الملك فهد',
                    'building_number'  => (string) rand(1, 999),
                    'apartment_number' => (string) rand(1, 50),
                    'postal_code'      => '1' . rand(1000, 9999),
                    'latitude'         => 24.7136 + (rand(-100, 100) / 1000),
                    'longitude'        => 46.6753 + (rand(-100, 100) / 1000),
                    'is_default_shipping' => true,
                    'is_default_billing'  => true,
                    'is_active'           => true,
                ]
            );

            // ═══════════════════════════════════════════════════════
            // 2) Pick branch + products
            // ═══════════════════════════════════════════════════════
            $branch = $branches->random();
            $products = Product::where('branch_id', $branch->id)
                ->where('status', 'active')
                ->inRandomOrder()
                ->take(rand(2, 4))
                ->get();

            if ($products->isEmpty()) {
                throw new \Exception("No products for branch #{$branch->id}");
            }

            // ═══════════════════════════════════════════════════════
            // 3) Calculate totals
            // ═══════════════════════════════════════════════════════
            $subtotal = 0;
            $itemsData = [];
            foreach ($products as $product) {
                $variant = ProductVariant::where('product_id', $product->id)->first();
                $qty = rand(1, 2);
                $lineTotal = round($product->price * $qty, 2);
                $taxAmount = round($lineTotal * 0.15, 2);

                $subtotal += $lineTotal;

                $itemsData[] = [
                    'product'    => $product,
                    'variant'    => $variant,
                    'quantity'   => $qty,
                    'line_total' => $lineTotal,
                    'tax_amount' => $taxAmount,
                ];
            }

            $shippingCost = 25.00;
            $taxTotal = round($subtotal * 0.15, 2);
            $grandTotal = round($subtotal + $taxTotal + $shippingCost, 2);

            // ═══════════════════════════════════════════════════════
            // 4) Order number
            // ═══════════════════════════════════════════════════════
            $orderNumber = 'ORD-' . date('Y') . '-' . strtoupper(Str::random(8));

            // ═══════════════════════════════════════════════════════
            // 5) Payment method + status
            // ═══════════════════════════════════════════════════════
            $paymentMethods = ['cash_on_delivery', 'moyasar', 'wallet'];
            $paymentMethod = $paymentMethods[array_rand($paymentMethods)];

            // 80% confirmed, 20% pending
            $isConfirmed = rand(1, 100) <= 80;
            $orderStatus = $isConfirmed ? 'confirmed' : 'pending_payment';
            $paymentStatus = $isConfirmed
                ? ($paymentMethod === 'cash_on_delivery' ? 'pending' : 'paid')
                : 'pending';

            // ═══════════════════════════════════════════════════════
            // 6) Create Order
            // ═══════════════════════════════════════════════════════
            $order = Order::create([
                'order_number'              => $orderNumber,
                'customer_id'               => $customer->id,
                'shipping_address_id'       => $address->id,
                'billing_address_id'        => $address->id,
                'shipping_address_snapshot' => $address->toSnapshot(),
                'billing_address_snapshot'  => $address->toSnapshot(),
                'subtotal'                  => $subtotal,
                'shipping_total'            => $shippingCost,
                'tax_total'                 => $taxTotal,
                'discount_total'            => 0,
                'grand_total'               => $grandTotal,
                'currency'                  => 'SAR',
                'payment_method'            => $paymentMethod,
                'payment_status'            => $paymentStatus,
                'status'                    => $orderStatus,
                'customer_notes'            => null,
                'admin_notes'               => null,
                'ip_address'                => '127.0.0.1',
                'user_agent'                => 'Seeder',
            ]);

            // ═══════════════════════════════════════════════════════
            // 7) Create SubOrder
            // ═══════════════════════════════════════════════════════
            $subOrderNumber = 'SUB-' . date('Y') . '-' . strtoupper(Str::random(6));
            $commissionRate = 10.00;
            $commissionAmount = round($subtotal * $commissionRate / 100, 2);

            $subOrder = SubOrder::create([
                'order_id'          => $order->id,
                'sub_order_number'  => $subOrderNumber,
                'branch_id'         => $branch->id,
                'store_id'          => $branch->store?->id,
                'subtotal'          => $subtotal,
                'shipping_total'    => $shippingCost,
                'tax_total'         => $taxTotal,
                'discount_total'    => 0,
                'grand_total'       => $grandTotal,
                'commission_rate'   => $commissionRate,
                'commission_amount' => $commissionAmount,
                'branch_earning'    => round($grandTotal - $commissionAmount, 2),
                'status'            => $isConfirmed ? 'confirmed' : 'pending',
                'confirmed_at'      => $isConfirmed ? now() : null,
            ]);

            // ═══════════════════════════════════════════════════════
            // 8) Create OrderItems
            // ═══════════════════════════════════════════════════════
            foreach ($itemsData as $itemData) {
                OrderItem::create([
                    'sub_order_id'    => $subOrder->id,
                    'order_id'        => $order->id,
                    'product_id'      => $itemData['product']->id,
                    'variant_id'      => $itemData['variant']?->id,
                    'product_name'    => $itemData['product']->name,
                    'product_sku'     => $itemData['product']->sku,
                    'product_image'   => null,
                    'variant_details' => null,
                    'unit_price'      => $itemData['product']->price,
                    'quantity'        => $itemData['quantity'],
                    'total_price'     => $itemData['line_total'],
                    'tax_rate'        => 15,
                    'tax_amount'      => $itemData['tax_amount'],
                    'discount_amount' => 0,
                   'discount_type'   => 'none',
                    'line_total'      => round($itemData['line_total'] + $itemData['tax_amount'], 2),
                    'status'          => 'pending',
                ]);
            }

            // ═══════════════════════════════════════════════════════
            // 9) Status history
            // ═══════════════════════════════════════════════════════
            OrderStatusHistory::create([
                'order_id'     => $order->id,
                'old_status'   => null,
                'new_status'   => $orderStatus,
                'changer_type' => 'system',
                'comment'      => 'تم إنشاء الطلب (Seeder)',
                'ip_address'   => '127.0.0.1',
            ]);

            if ($isConfirmed) {
                OrderStatusHistory::create([
                    'sub_order_id' => $subOrder->id,
                    'old_status'   => 'pending',
                    'new_status'   => 'confirmed',
                    'changer_type' => 'system',
                    'comment'      => 'تم تأكيد الطلب',
                    'ip_address'   => '127.0.0.1',
                ]);
            }

            // ═══════════════════════════════════════════════════════
            // 10) Transaction (for paid orders)
            // ═══════════════════════════════════════════════════════
            if ($paymentStatus === 'paid') {
                Transaction::create([
                    'transaction_id' => 'TXN-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                    'order_id'       => $order->id,
                    'sub_order_id'   => $subOrder->id,
                    'customer_id'    => $customer->id,
                    'type'           => 'payment',
                    'amount'         => $grandTotal,
                    'currency'       => 'SAR',
                    'fee_amount'     => 0,
                    'net_amount'     => $grandTotal,
                    'status'         => 'completed',
                    'payment_method' => $paymentMethod,
                    'completed_at'   => now(),
                    'ip_address'     => '127.0.0.1',
                ]);
            } elseif ($paymentMethod === 'cash_on_delivery') {
                // COD: pending transaction
                Transaction::create([
                    'transaction_id' => 'COD-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                    'order_id'       => $order->id,
                    'sub_order_id'   => $subOrder->id,
                    'customer_id'    => $customer->id,
                    'type'           => 'payment',
                    'amount'         => $grandTotal,
                    'currency'       => 'SAR',
                    'fee_amount'     => 0,
                    'net_amount'     => $grandTotal,
                    'status'         => 'pending',
                    'payment_method' => 'cash_on_delivery',
                    'ip_address'     => '127.0.0.1',
                ]);
            }
        });
    }

    private function reportSummary(int $created, int $skipped): void
    {
        $this->command->info('');
        $this->command->info('✅ Orders seeded:');
        $this->command->table(
            ['Entity', 'Count'],
            [
                ['Orders',                  Order::count()],
                ['Sub-Orders',              SubOrder::count()],
                ['Order Items',             OrderItem::count()],
                ['Status History',          OrderStatusHistory::count()],
                ['Transactions',            Transaction::count()],
                ['New this run',            $created],
                ['Skipped (already had)',   $skipped],
            ]
        );
    }
}