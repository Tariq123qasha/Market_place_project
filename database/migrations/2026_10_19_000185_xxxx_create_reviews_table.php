<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();

            $table->unsignedTinyInteger('rating'); // 1-5

            $table->string('title', 150)->nullable();
            $table->text('content')->nullable();

            $table->unsignedTinyInteger('quality_rating')->nullable();
            $table->unsignedTinyInteger('value_rating')->nullable();
            $table->unsignedTinyInteger('accuracy_rating')->nullable();

            $table->text('pros')->nullable();
            $table->text('cons')->nullable();

            $table->json('images')->nullable();

            $table->boolean('is_verified_purchase')->default(false);

            $table->unsignedInteger('helpful_count')->default(0);
            $table->unsignedInteger('not_helpful_count')->default(0);

            $table->enum('status', ['pending', 'approved', 'rejected', 'hidden', 'flagged'])->default('approved');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->boolean('auto_approved')->default(true);

            $table->timestamp('edited_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'customer_id']);
            $table->index('product_id');
            $table->index('customer_id');
            $table->index('rating');
            $table->index('status');
            $table->index('helpful_count');
            $table->index('is_verified_purchase');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};