<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('name', 150)->unique();
            $table->text('description')->nullable();
            $table->string('short_description', 255)->nullable();
            $table->string('slogan', 255)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->string('cover_url', 500)->nullable();
            $table->string('favicon_url', 500)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->json('categories')->nullable();
            $table->string('facebook_url', 255)->nullable();
            $table->string('instagram_url', 255)->nullable();
            $table->string('twitter_url', 255)->nullable();
            $table->string('tiktok_url', 255)->nullable();
            $table->string('snapchat_url', 255)->nullable();
            $table->string('youtube_url', 255)->nullable();
            $table->string('commercial_registration_number', 50)->nullable();
            $table->string('tax_registration_number', 50)->nullable();
            $table->text('return_policy')->nullable();
            $table->text('privacy_policy')->nullable();
            $table->unsignedTinyInteger('default_shipping_days')->default(2);
            $table->decimal('free_shipping_minimum', 10, 2)->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended', 'closed'])->default('inactive');
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->timestamp('featured_until')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamp('last_name_change_at')->nullable();
            $table->timestamps();

            $table->index('slug');
            $table->index('status');
            $table->index('is_featured');
            $table->index('name');
      
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};