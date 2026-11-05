<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();

            $table->decimal('discount_amount', 12, 2);
            $table->decimal('order_total_before', 12, 2);
            $table->decimal('order_total_after', 12, 2);

            $table->string('ip_address', 45)->nullable();
            $table->timestamp('used_at');

            $table->unique(['promotion_id', 'customer_id', 'order_id']);
            $table->index('promotion_id');
            $table->index('order_id');
            $table->index('customer_id');
            $table->index('used_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_usage');
    }
};