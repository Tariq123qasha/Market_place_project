<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_policies', function (Blueprint $table) {
            $table->id();
            $table->enum('scope_type', ['platform', 'category', 'branch', 'product']);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->unsignedTinyInteger('return_window_days')->default(15);
            $table->boolean('allow_change_of_mind')->default(true);
            $table->decimal('change_of_mind_fee', 10, 2)->nullable();
            $table->boolean('must_be_unopened')->default(false);
            $table->boolean('must_have_original_packaging')->default(true);
            $table->text('policy_text')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['scope_type', 'scope_id']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_policies');
    }
};