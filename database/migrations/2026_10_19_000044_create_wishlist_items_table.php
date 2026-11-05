<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();

            $table->text('note')->nullable();
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');

            $table->boolean('notify_on_price_drop')->default(true);
            $table->boolean('notify_on_back_in_stock')->default(true);
            $table->boolean('notify_on_promotion')->default(true);

            $table->decimal('price_when_added', 10, 2)->nullable();
            $table->decimal('last_notified_price', 10, 2)->nullable();
            $table->timestamp('last_notification_at')->nullable();

            $table->boolean('is_available')->default(true);
            $table->decimal('current_price', 10, 2)->nullable();
            $table->enum('stock_status', ['in_stock', 'low_stock', 'out_of_stock'])->nullable();

            $table->timestamps();

            $table->unique(['wishlist_id', 'product_id', 'variant_id']);
            $table->index('product_id');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
    }
};