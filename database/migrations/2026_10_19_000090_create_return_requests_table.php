<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 30)->unique();

            // الربط
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('sub_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();

            // نوع الطلب
            $table->enum('request_type', ['return', 'replacement', 'refund_only'])
                ->default('return');

            // سبب الإرجاع
            $table->foreignId('return_reason_id')
                ->nullable()
                ->constrained('return_reasons')
                ->nullOnDelete();
            $table->text('return_reason_text')->nullable();
            $table->text('description')->nullable();

            // الكمية والصور
            $table->unsignedInteger('quantity')->default(1);
            $table->json('images')->nullable();

            // حالة الطلب
            $table->enum('status', [
                'pending_review',
                'awaiting_return',
                'item_shipped_back',
                'item_received',
                'inspecting',
                'approved',
                'rejected',
                'refunded',
                'replaced',
                'cancelled',
                'escalated',
                'completed',
            ])->default('pending_review');

            // قرار البائع
            $table->enum('branch_decision', ['pending', 'approved', 'rejected'])
                ->default('pending');
            $table->timestamp('branch_decision_at')->nullable();
            $table->text('branch_decision_reason')->nullable();
            $table->text('branch_notes')->nullable();

            // الاسترداد المالي
            $table->enum('refund_method', ['original', 'wallet', 'bank_transfer'])
                ->default('original');
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->decimal('product_refund', 10, 2)->nullable();
            $table->decimal('tax_refund', 10, 2)->nullable();
            $table->decimal('shipping_refund', 10, 2)->nullable();
            $table->decimal('return_shipping_cost', 10, 2)->nullable();
            $table->enum('return_shipping_paid_by', ['customer', 'branch', 'platform'])
                ->nullable();
            $table->foreignId('refund_transaction_id')
                ->nullable()
                ->constrained('transactions')
                ->nullOnDelete();

            // الاستبدال
            $table->foreignId('replacement_product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();
            $table->foreignId('replacement_variant_id')
                ->nullable()
                ->constrained('product_variants')
                ->nullOnDelete();
            $table->foreignId('replacement_sub_order_id')
                ->nullable()
                ->constrained('sub_orders')
                ->nullOnDelete();

            // شحن الإرجاع
            $table->string('return_tracking_number', 100)->nullable();
            $table->string('return_carrier', 100)->nullable();
            $table->string('return_label_url', 500)->nullable();
            $table->foreignId('return_pickup_address_id')
                ->nullable()
                ->constrained('addresses')
                ->nullOnDelete();
            $table->timestamp('return_pickup_scheduled_at')->nullable();

            // تواريخ مهمة
            $table->timestamp('customer_shipped_at')->nullable();
            $table->timestamp('branch_received_at')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // المهلة
            $table->timestamp('branch_response_deadline')->nullable();
            $table->timestamp('customer_return_deadline')->nullable();

            // تصعيد
            $table->timestamp('escalated_at')->nullable();
            $table->text('escalated_reason')->nullable();
            $table->foreignId('escalated_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('admin_decision')->nullable();
            $table->timestamp('admin_decision_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('request_type');
            $table->index('branch_id');
            $table->index('customer_id');
            $table->index('created_at');
            $table->index('branch_response_deadline');
            $table->index('customer_return_deadline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
    }
};