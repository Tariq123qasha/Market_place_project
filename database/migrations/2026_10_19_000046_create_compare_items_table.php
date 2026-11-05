<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compare_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compare_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('position')->unsigned()->default(0);
            $table->timestamps();

            $table->unique(['compare_id', 'product_id']);
            $table->index('compare_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compare_items');
    }
};