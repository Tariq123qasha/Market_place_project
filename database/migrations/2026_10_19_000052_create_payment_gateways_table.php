<?php
// database/migrations/2024_01_01_000001_create_payment_gateways_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique(); // 'moyasar', 'hyperpay', 'cod', 'wallet'
            $table->string('display_name', 150);
            $table->text('description')->nullable();
            $table->string('logo_url', 500)->nullable();
            
            // API Keys (مشفرة)
            $table->text('api_key')->nullable();
            $table->text('api_secret')->nullable();
            $table->string('merchant_id', 100)->nullable();
            $table->text('webhook_secret')->nullable();
            $table->string('base_url', 255)->nullable();
            $table->string('sandbox_url', 255)->nullable();
            
            // الإعدادات
            $table->boolean('is_active')->default(false);
            $table->boolean('is_sandbox')->default(true);
            $table->json('supported_currencies')->nullable(); // ['SAR', 'USD']
            $table->json('supported_countries')->nullable(); // ['SA']
            
            // الرسوم
            $table->decimal('fixed_fee', 8, 2)->default(0.00);
            $table->decimal('percentage_fee', 5, 2)->default(0.00);
            $table->enum('fee_applied_to', ['customer', 'branch', 'platform'])->default('customer');
            
            // ترتيب العرض
            $table->integer('position')->unsigned()->default(0);
            
            // إعدادات إضافية
            $table->json('settings')->nullable();
            
            $table->timestamp('last_health_check_at')->nullable();
            $table->enum('health_status', ['healthy', 'degraded', 'down'])->nullable();
            $table->timestamps();
            
            $table->index('is_active');
            $table->index('position');
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};