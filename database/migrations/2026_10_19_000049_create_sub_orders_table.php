<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('sub_order_number', 30)->unique();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('shipping_total', 10, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('branch_earning', 12, 2)->default(0);
            $table->string('shipping_method', 100)->nullable();
            $table->string('shipping_tracking_number', 100)->nullable();
            $table->string('shipping_company', 100)->nullable();
            $table->enum('status', [
                'pending', 'confirmed', 'processing', 'shipped', 'delivered',
                'cancelled', 'returned', 'refunded'
            ])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('branch_notes')->nullable();
            $table->enum('payout_status', ['pending', 'processing', 'paid'])->default('pending');
            $table->timestamp('payout_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('branch_id');
            $table->index('status');
            $table->index('sub_order_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_orders');
    }
};