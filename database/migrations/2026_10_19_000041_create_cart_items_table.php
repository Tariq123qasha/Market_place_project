<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('product_name', 255);
            $table->string('product_image', 500)->nullable();
            $table->json('variant_details')->nullable();
            $table->string('sku', 100)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->decimal('compare_at_price', 10, 2)->nullable();
            $table->decimal('total_price', 12, 2);
            $table->integer('quantity')->unsigned()->default(1);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->enum('discount_type', ['none', 'promotion', 'coupon'])->default('none');
            $table->string('discount_reference', 100)->nullable();
            $table->decimal('estimated_shipping', 10, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('availability_message', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['cart_id', 'product_id', 'variant_id']);
            $table->index('cart_id');
            $table->index('product_id');
            $table->index('branch_id');
            $table->index(['cart_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};