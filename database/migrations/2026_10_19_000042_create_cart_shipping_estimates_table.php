<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_shipping_estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipping_method_id')->nullable();
            $table->string('shipping_method_name', 150)->nullable();
            $table->decimal('shipping_cost', 10, 2)->default(0.00);
            $table->boolean('is_free_shipping')->default(false);
            $table->unsignedTinyInteger('estimated_days_min')->nullable();
            $table->unsignedTinyInteger('estimated_days_max')->nullable();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->string('city', 100)->nullable();
            $table->timestamps();

            $table->unique(['cart_id', 'branch_id']);
            $table->index('cart_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_shipping_estimates');
    }
};