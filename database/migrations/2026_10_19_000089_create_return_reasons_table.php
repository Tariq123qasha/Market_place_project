<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('reason_ar', 200);
            $table->string('reason_en', 200)->nullable();
            $table->enum('category', [
                'defective',
                'wrong_item',
                'not_as_described',
                'changed_mind',
                'late_delivery',
                'other',
            ]);
            $table->boolean('requires_images')->default(false);
            $table->boolean('requires_inspection')->default(false);
            $table->boolean('refund_shipping')->default(false);
            $table->enum('return_shipping_paid_by', ['branch', 'customer', 'platform'])
                ->default('branch');
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('max_days_from_delivery')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index('is_active');
            $table->index('category');
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_reasons');
    }
};