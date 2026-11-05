<?php
// database/migrations/xxxx_create_shipping_carriers_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->string('display_name', 150);
            $table->text('description')->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('tracking_url_template', 500)->nullable();
            $table->string('api_class', 255)->nullable();
            $table->text('api_key')->nullable();
            $table->text('api_secret')->nullable();
            $table->string('api_endpoint', 255)->nullable();
            $table->string('api_sandbox_endpoint', 255)->nullable();
            $table->boolean('is_sandbox')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('supports_tracking')->default(false);
            $table->boolean('supports_label_generation')->default(false);
            $table->boolean('supports_pickup')->default(false);
            $table->boolean('supports_international')->default(false);
            $table->decimal('max_weight_kg', 8, 2)->nullable();
            $table->string('max_dimensions_cm', 50)->nullable();
            $table->integer('position')->unsigned()->default(0);
            $table->timestamps();
            $table->index('is_active');
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_carriers');
    }
};