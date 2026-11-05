<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained()->cascadeOnDelete();
            $table->string('batch_id', 50);
            $table->string('code', 50)->unique();

            $table->boolean('is_used')->default(false);
            $table->unsignedBigInteger('used_by')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();

            $table->timestamps();

            $table->index('promotion_id');
            $table->index('batch_id');
            $table->index('code');
            $table->index('is_used');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_coupons');
    }
};