<?php
// database/migrations/xxxx_create_shipping_methods_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carrier_id')->nullable()->constrained('shipping_carriers')->nullOnDelete();
            $table->string('name', 150);
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->enum('pricing_type', ['flat_rate', 'weight_based', 'price_based', 'formula'])->default('flat_rate');
            $table->decimal('base_cost', 10, 2)->default(0.00);
            $table->decimal('cost_per_kg', 10, 2)->nullable();
            $table->decimal('cost_per_additional_kg', 10, 2)->nullable();
            $table->decimal('max_cost', 10, 2)->nullable();
            $table->boolean('free_shipping_enabled')->default(false);
            $table->decimal('free_shipping_min_amount', 10, 2)->nullable();
            $table->decimal('free_shipping_min_weight', 8, 2)->nullable();
            $table->unsignedTinyInteger('estimated_days_min')->nullable();
            $table->unsignedTinyInteger('estimated_days_max')->nullable();
            $table->decimal('min_weight_kg', 8, 2)->nullable();
            $table->decimal('max_weight_kg', 8, 2)->nullable();
            $table->decimal('min_order_amount', 10, 2)->nullable();
            $table->decimal('max_order_amount', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('position')->unsigned()->default(0);
            $table->timestamps();
            $table->index('shipping_zone_id');
            $table->index('carrier_id');
            $table->index('is_active');
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
    }
};