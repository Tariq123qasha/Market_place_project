<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->text('description')->nullable();

            $table->string('image_url_desktop', 500);
            $table->string('image_url_tablet', 500)->nullable();
            $table->string('image_url_mobile', 500)->nullable();
            $table->string('image_alt_text', 255)->nullable();

            $table->string('link_url', 500)->nullable();
            $table->enum('link_type', ['internal', 'external', 'product', 'category', 'promotion'])
                  ->default('internal');
            $table->enum('link_target', ['_self', '_blank'])->default('_self');

            $table->string('button_text', 50)->nullable();
            $table->string('button_style', 50)->nullable();

            $table->string('placement', 50); // home_hero, sidebar, search_top, etc.
            $table->unsignedInteger('position')->default(0);

            $table->enum('size', ['full_width', 'half_width', 'square', 'vertical', 'horizontal'])
                  ->default('full_width');

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->json('target_countries')->nullable();
            $table->json('target_cities')->nullable();
            $table->json('target_devices')->nullable();
            $table->json('target_customer_segments')->nullable();

            $table->unsignedInteger('max_impressions')->nullable();
            $table->unsignedInteger('max_clicks')->nullable();

            $table->unsignedInteger('impressions_count')->default(0);
            $table->unsignedInteger('clicks_count')->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('is_active');
            $table->index(['starts_at', 'expires_at']);
            $table->index('placement');
            $table->index(['placement', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};