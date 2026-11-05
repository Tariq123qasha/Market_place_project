<?php
// database/migrations/xxxx_create_branch_shipping_settings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_shipping_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('handling_days_min')->default(1);
            $table->unsignedTinyInteger('handling_days_max')->default(2);
            $table->time('cut_off_time')->nullable();
            $table->integer('packaging_weight_grams')->unsigned()->default(0);
            $table->decimal('default_box_length_cm', 6, 2)->nullable();
            $table->decimal('default_box_width_cm', 6, 2)->nullable();
            $table->decimal('default_box_height_cm', 6, 2)->nullable();
            $table->boolean('international_shipping_enabled')->default(false);
            $table->json('international_countries')->nullable();
            $table->boolean('cod_enabled')->default(false);
            $table->decimal('cod_fee', 10, 2)->nullable();
            $table->text('shipping_policy')->nullable();
            $table->timestamps();
            $table->index('branch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_shipping_settings');
    }
};