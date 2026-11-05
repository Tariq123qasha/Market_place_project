<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_option_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('option_id')->constrained('product_options')->cascadeOnDelete();
            $table->string('value', 100);
            $table->string('color_hex', 7)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->integer('position')->unsigned()->default(0);
            $table->timestamps();

            $table->index('option_id');
            $table->unique(['option_id', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_option_values');
    }
};