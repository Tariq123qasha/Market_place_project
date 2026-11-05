<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->string('value', 150);
            $table->string('slug', 150);
            $table->string('color_hex', 7)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->json('additional_data')->nullable();
            $table->integer('position')->unsigned()->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['attribute_id', 'value']);
            $table->index('slug');
            $table->index('is_active');
            $table->index(['attribute_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attribute_values');
    }
};