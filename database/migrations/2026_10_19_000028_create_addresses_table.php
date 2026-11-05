<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('label', 50)->nullable();
            $table->enum('type', ['home', 'work', 'other'])->default('home');
            $table->string('full_name', 150);
            $table->string('phone', 20);
            $table->string('phone_alternate', 20)->nullable();
            $table->string('country', 100);
            $table->char('country_code', 2);
            $table->string('city', 100);
            $table->string('state_province', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('street', 255)->nullable();
            $table->string('building_number', 20)->nullable();
            $table->string('apartment_number', 20)->nullable();
            $table->string('floor_number', 10)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->text('additional_directions')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default_shipping')->default(false);
            $table->boolean('is_default_billing')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_id');
            $table->index(['customer_id', 'is_default_shipping']);
            $table->index(['country_code', 'city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};