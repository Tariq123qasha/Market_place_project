<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 255)->unique();
            $table->string('short_description', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('sku', 100)->unique()->nullable();
            $table->string('barcode', 50)->unique()->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('compare_at_price', 10, 2)->nullable();
            $table->decimal('cost_price', 10, 2)->nullable();
            $table->decimal('wholesale_price', 10, 2)->nullable();
            $table->enum('product_type', ['simple', 'variable', 'digital', 'service'])->default('simple');
            $table->boolean('has_variants')->default(false);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->boolean('price_includes_tax')->default(true);
            $table->string('unit', 20)->nullable();
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('length', 8, 2)->nullable();
            $table->decimal('width', 8, 2)->nullable();
            $table->decimal('height', 8, 2)->nullable();
            $table->integer('min_order_quantity')->unsigned()->default(1);
            $table->integer('max_order_quantity')->unsigned()->nullable();
            $table->unsignedTinyInteger('processing_days')->nullable();
            $table->boolean('free_shipping')->default(false);
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'active', 'inactive', 'out_of_stock', 'rejected', 'archived'])->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title', 100)->nullable();
            $table->string('meta_description', 200)->nullable();
            $table->string('meta_keywords', 255)->nullable();
            $table->integer('views_count')->unsigned()->default(0);
            $table->integer('sales_count')->unsigned()->default(0);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->integer('total_reviews')->unsigned()->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('branch_id');
            $table->index('store_id');
            $table->index('slug');
            $table->index('status');
            $table->index('category_id');
            $table->index('brand_id');
            $table->index('price');
            $table->index('is_featured');
            $table->index('created_at');
            $table->index('sku');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};