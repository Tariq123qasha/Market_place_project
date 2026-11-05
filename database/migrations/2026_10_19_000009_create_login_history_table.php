<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->enum('device_type', ['desktop', 'mobile', 'tablet', 'unknown'])->default('unknown');
            $table->string('browser', 100)->nullable();
            $table->string('os', 100)->nullable();
            $table->string('location_city', 100)->nullable();
            $table->string('location_country', 100)->nullable();
            $table->boolean('login_successful');
            $table->string('failure_reason', 255)->nullable();
            $table->string('session_id', 100)->nullable();
            $table->timestamp('logged_out_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('ip_address');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_history');
    }
};