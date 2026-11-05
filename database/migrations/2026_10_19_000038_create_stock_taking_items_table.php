<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_taking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('stock_taking_sessions')->cascadeOnDelete();
            $table->foreignId('inventory_id')->constrained('inventory')->cascadeOnDelete();
            $table->integer('system_quantity');
            $table->integer('counted_quantity')->nullable();
            $table->integer('discrepancy')->nullable();
            $table->enum('status', ['pending', 'counted', 'verified', 'adjusted'])->default('pending');
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('counted_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('adjusted_at')->nullable();
            $table->text('adjustment_reason')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'inventory_id']);
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_taking_items');
    }
};