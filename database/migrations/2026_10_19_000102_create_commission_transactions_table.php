<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('commission_structure_id')
                ->nullable()
                ->constrained('commission_structures')
                ->nullOnDelete();
            $table->enum('commission_type', ['percentage', 'fixed', 'mixed', 'tiered'])
                ->default('percentage');
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('commission_amount', 12, 2);
            $table->decimal('order_subtotal', 12, 2);
            $table->decimal('order_discount', 12, 2)->default(0.00);
            $table->decimal('taxable_amount', 12, 2)->default(0.00);
            $table->enum('status', ['pending', 'collected', 'reversed', 'partially_reversed'])
                ->default('pending');
            $table->foreignId('wallet_transaction_id')
                ->nullable()
                ->constrained('wallet_transactions')
                ->nullOnDelete();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->decimal('reversal_amount', 12, 2)->nullable();
            $table->timestamps();

            $table->unique('sub_order_id');
            $table->index('branch_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_transactions');
    }
};