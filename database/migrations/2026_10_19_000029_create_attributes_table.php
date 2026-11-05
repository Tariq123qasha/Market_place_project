<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 150)->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['text', 'number', 'boolean', 'select', 'multi_select', 'color', 'image', 'date'])->default('text');
            $table->boolean('is_filterable')->default(true);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_variant')->default(false);
            $table->boolean('is_comparable')->default(false);
            $table->string('measurement_unit', 20)->nullable();
            $table->integer('position')->unsigned()->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
            $table->index('type');
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attributes');
    }
};