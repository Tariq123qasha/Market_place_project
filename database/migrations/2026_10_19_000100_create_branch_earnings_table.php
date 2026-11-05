<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->foreignId('sub_order_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('order_amount', 12, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->decimal('shipping_cost', 10, 2)->nullable();
            $table->decimal('earning_amount', 12, 2);
            $table->enum('status', ['pending', 'available', 'withdrawn', 'reversed'])->default('pending');
            $table->timestamp('order_delivered_at')->nullable();
            $table->timestamp('holding_period_ends_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamps();

            $table->index('branch_id');
            $table->index('wallet_id');
            $table->index('status');
            $table->index('holding_period_ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_earnings');
    }
};