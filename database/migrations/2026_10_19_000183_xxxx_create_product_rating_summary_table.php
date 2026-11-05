<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_rating_summary', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->primary();
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('total_ratings')->default(0);
            $table->unsignedInteger('five_star_count')->default(0);
            $table->decimal('five_star_percent', 5, 2)->default(0.00);
            $table->unsignedInteger('four_star_count')->default(0);
            $table->decimal('four_star_percent', 5, 2)->default(0.00);
            $table->unsignedInteger('three_star_count')->default(0);
            $table->decimal('three_star_percent', 5, 2)->default(0.00);
            $table->unsignedInteger('two_star_count')->default(0);
            $table->decimal('two_star_percent', 5, 2)->default(0.00);
            $table->unsignedInteger('one_star_count')->default(0);
            $table->decimal('one_star_percent', 5, 2)->default(0.00);
            $table->unsignedInteger('reviews_with_images')->default(0);
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->index('average_rating');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_rating_summary');
    }
};