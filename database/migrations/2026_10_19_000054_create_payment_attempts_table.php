<?php
// database/migrations/2024_01_01_000003_create_payment_attempts_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->constrained('payment_gateways')->restrictOnDelete();
            
            $table->unsignedTinyInteger('attempt_number')->default(1);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('SAR');
            
            $table->enum('status', ['pending', 'success', 'failed', 'cancelled', 'timeout'])->default('pending');
            $table->string('error_code', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->json('gateway_response')->nullable();
            
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
            
            $table->index('order_id');
            $table->index('status');
            $table->index('created_at');
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};