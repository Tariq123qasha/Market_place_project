<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('email', 255)->unique()->nullable();
            $table->string('phone', 20)->unique()->nullable();
            $table->string('phone_country_code', 5)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->string('user_type')->default('customer');
            $table->enum('status', ['active', 'inactive', 'pending', 'suspended', 'locked'])->default('pending');
            $table->timestamp('account_locked_until')->nullable();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->rememberToken();
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_secret', 255)->nullable();
            $table->json('two_factor_recovery_codes')->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('preferred_language', 5)->default('ar');
            $table->char('preferred_currency', 3)->default('SAR');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->text('last_login_device')->nullable();
            $table->string('google_id', 255)->unique()->nullable();
            $table->string('facebook_id', 255)->unique()->nullable();
            $table->string('apple_id', 255)->unique()->nullable();
            $table->softDeletes();
            $table->text('deleted_reason')->nullable();
            $table->date('can_be_restored_until')->nullable();
            $table->timestamps();

            $table->index('email');
            $table->index('phone');
            $table->index('user_type');
            $table->index('status');
            $table->index('uuid');
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
