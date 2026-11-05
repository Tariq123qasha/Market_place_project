<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->enum('display_type', ['dropdown', 'radio', 'color', 'image'])->default('dropdown');
            $table->integer('position')->unsigned()->default(0);
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->index('product_id');
            $table->unique(['product_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_options');
    }
};