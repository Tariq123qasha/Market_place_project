<?php
// database/migrations/2025_01_01_000300_create_menu_items_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->enum('type', ['page', 'link', 'category', 'brand', 'custom'])->default('link');
            $table->string('title', 150);
            $table->string('url', 500)->nullable();
            $table->enum('target', ['_self', '_blank'])->default('_self');
            $table->string('icon_class', 50)->nullable();
            $table->string('reference_type', 50)->nullable(); // page, category, brand
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->integer('position')->unsigned()->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('show_for_guests_only')->default(false);
            $table->boolean('show_for_logged_in_only')->default(false);
            $table->timestamps();

            $table->index('menu_id');
            $table->index('parent_id');
            $table->index('position');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};