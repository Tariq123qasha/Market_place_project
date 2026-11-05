<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->integer('quantity')->default(0);
            $table->integer('reserved_quantity')->default(0);
            $table->integer('incoming_quantity')->default(0);
            $table->integer('low_stock_threshold')->unsigned()->nullable();
            $table->boolean('notify_on_low_stock')->default(true);
            $table->timestamp('last_low_stock_notification_at')->nullable();
            $table->timestamp('last_stock_in_at')->nullable();
            $table->timestamp('last_stock_out_at')->nullable();
            $table->timestamp('last_counted_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('allow_backorder')->default(false);
            $table->smallInteger('backorder_availability_days')->unsigned()->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'product_id', 'variant_id']);
            $table->index('product_id');
            $table->index('variant_id');
            $table->index('quantity');
            $table->index(['quantity', 'low_stock_threshold']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory');
    }
};