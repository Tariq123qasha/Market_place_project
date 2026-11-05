<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_ad_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained('advertising_packages')->restrictOnDelete();

            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['wallet', 'card', 'bank_transfer']);
            $table->unsignedBigInteger('transaction_id')->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->useCurrent();
            $table->enum('status', ['active', 'expired', 'cancelled', 'refunded'])->default('active');

            $table->json('products_data')->nullable();

            $table->timestamps();

            $table->index('branch_id');
            $table->index('status');
            $table->index(['starts_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_ad_purchases');
    }
};
