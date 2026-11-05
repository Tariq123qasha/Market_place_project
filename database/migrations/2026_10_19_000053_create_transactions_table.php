<?php
// database/migrations/2024_01_01_000002_create_transactions_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id', 100)->unique(); // TXN-2024-0001
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
            
            // نوع المعاملة
            $table->enum('type', ['payment', 'refund', 'partial_refund', 'payout', 'fee', 'adjustment'])->default('payment');
            
            // المبالغ
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('SAR');
            $table->decimal('fee_amount', 10, 2)->default(0.00);
            $table->decimal('net_amount', 12, 2);
            
            // الحالة
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled', 'disputed'])->default('pending');
            
            // بيانات البوابة الخارجية
            $table->string('gateway_transaction_id', 255)->nullable();
            $table->json('gateway_response')->nullable();
            $table->string('gateway_status', 50)->nullable();
            $table->text('gateway_message')->nullable();
            
            // طريقة الدفع
            $table->string('payment_method', 50)->nullable(); // 'card', 'mada', 'apple_pay', 'cod', 'wallet'
            $table->string('card_last_four', 4)->nullable();
            $table->string('card_brand', 50)->nullable();
            $table->string('card_holder_name', 150)->nullable();
            
            // بيانات الاسترداد
            $table->text('refund_reason')->nullable();
            $table->foreignId('original_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            
            // Idempotency Key
            $table->string('idempotency_key', 100)->unique()->nullable();
            
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index('order_id');
            $table->index('customer_id');
            $table->index('status');
            $table->index('type');
            $table->index('created_at');
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};