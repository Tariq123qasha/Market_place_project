<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('license_info', function (Blueprint $table) {
            $table->id();

            // المفتاح
            $table->longText('license_key');
            $table->string('license_hash', 64)->nullable()->index();

            // معلومات الشركة
            $table->string('customer_name', 255)->nullable();
            $table->string('customer_email', 255)->nullable();
            $table->string('domain', 255)->nullable();

            // التواريخ
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('grace_period_ends_at')->nullable();

            // الحالة
            $table->string('status', 20)->default('unverified');
            // القيم: active, grace, expired, invalid, unverified

            // الكاش
            $table->timestamp('last_verified_at')->nullable();
            $table->json('cached_payload')->nullable();

            // بصمة السيرفر
            $table->string('fingerprint', 64)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_info');
    }
};