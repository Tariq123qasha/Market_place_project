<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales_summary', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('total_orders')->default(0);
            $table->unsignedInteger('total_items')->default(0);
            $table->decimal('gross_sales', 12, 2)->default(0.00);
            $table->decimal('discounts', 12, 2)->default(0.00);
            $table->decimal('net_sales', 12, 2)->default(0.00);
            $table->decimal('shipping_revenue', 10, 2)->default(0.00);
            $table->decimal('tax_collected', 12, 2)->default(0.00);
            $table->decimal('commissions', 12, 2)->default(0.00);
            $table->decimal('refunds', 12, 2)->default(0.00);
            $table->decimal('net_revenue', 12, 2)->default(0.00);
            $table->json('payment_breakdown')->nullable();
            $table->json('orders_by_status')->nullable();
            $table->timestamps();

            $table->unique(['date', 'branch_id']);
            $table->index('date');
            $table->index('branch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_sales_summary');
    }
};