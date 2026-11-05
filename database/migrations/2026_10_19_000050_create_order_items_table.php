<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name', 255);
            $table->string('product_sku', 100)->nullable();
            $table->string('product_image', 500)->nullable();
            $table->json('variant_details')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->decimal('compare_at_price', 10, 2)->nullable();
            $table->integer('quantity')->unsigned()->default(1);
            $table->decimal('total_price', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->enum('discount_type', ['none', 'promotion', 'coupon'])->default('none');
            $table->decimal('line_total', 12, 2);
            $table->enum('status', ['pending', 'confirmed', 'shipped', 'delivered', 'returned', 'refunded'])->default('pending');
            $table->timestamps();

            $table->index('sub_order_id');
            $table->index('order_id');
            $table->index('product_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};