<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();

            $table->enum('type', [
                'percentage_discount',
                'fixed_discount',
                'buy_x_get_y',
                'free_shipping',
                'bundle_discount',
            ]);

            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->string('code', 50)->unique()->nullable();
            $table->boolean('is_auto_apply')->default(false);

            $table->enum('discount_type', ['percentage', 'fixed', 'free_item', 'free_shipping']);
            $table->decimal('discount_value', 10, 2)->nullable();
            $table->decimal('max_discount_amount', 10, 2)->nullable();

            $table->unsignedInteger('buy_quantity')->nullable();
            $table->unsignedInteger('get_quantity')->nullable();
            $table->decimal('get_discount_percent', 5, 2)->nullable();

            $table->decimal('min_order_amount', 10, 2)->nullable();
            $table->decimal('max_order_amount', 10, 2)->nullable();
            $table->unsignedInteger('min_items_quantity')->nullable();

            $table->unsignedInteger('usage_limit_total')->nullable();
            $table->unsignedTinyInteger('usage_limit_per_customer')->nullable();
            $table->unsignedInteger('used_count')->default(0);

            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->boolean('stackable')->default(false);
            $table->unsignedInteger('priority')->default(0);

            $table->decimal('total_discount_granted', 12, 2)->default(0);
            $table->unsignedInteger('total_orders')->default(0);

            $table->timestamps();

            $table->index('code');
            $table->index('type');
            $table->index('is_active');
            $table->index(['starts_at', 'expires_at']);
            $table->index('branch_id');
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};