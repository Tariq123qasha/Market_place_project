<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->decimal('rate', 5, 2);
            $table->char('country_code', 2)->nullable();
            $table->string('state_province', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('applies_to_shipping')->default(true);
            $table->boolean('applies_to_digital_products')->default(true);
            $table->timestamps();

            $table->index('is_default');
            $table->index('is_active');
            $table->index('country_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};