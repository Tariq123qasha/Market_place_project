<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_structures', function (Blueprint $table) {
            $table->id();
            $table->enum('scope_type', ['platform', 'category', 'branch', 'product'])
                ->default('platform');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed', 'mixed', 'tiered'])
                ->default('percentage');
            $table->decimal('percentage_rate', 5, 2)->nullable();
            $table->decimal('fixed_amount', 10, 2)->nullable();
            $table->json('tiers')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('apply_to_shipping')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['scope_type', 'scope_id']);
            $table->index('is_active');
            $table->index('priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_structures');
    }
};