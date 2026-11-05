<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained()->cascadeOnDelete();

            $table->enum('rule_type', [
                'include_products',
                'exclude_products',
                'include_categories',
                'exclude_categories',
                'include_brands',
                'exclude_brands',
                'include_branches',
                'exclude_branches',
                'customer_groups',
                'min_product_price',
                'max_product_price',
                'specific_customers',
                'first_order_only',
            ]);

            $table->json('rule_value')->nullable();

            $table->enum('operator', ['in', 'not_in', 'equals', 'greater_than', 'less_than'])
                  ->default('in');

            $table->timestamps();

            $table->index('promotion_id');
            $table->index('rule_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_rules');
    }
};