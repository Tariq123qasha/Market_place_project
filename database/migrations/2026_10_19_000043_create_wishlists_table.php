<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->default('المفضلة');
            $table->string('slug', 150);
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->string('public_token', 64)->unique()->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('items_count')->unsigned()->default(0);
            $table->decimal('total_value', 12, 2)->nullable();
            $table->timestamps();

            $table->index('customer_id');
            $table->index('public_token');
            $table->unique(['customer_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
    }
};