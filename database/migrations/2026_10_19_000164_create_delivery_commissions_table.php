<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_commissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agent_id')
                  ->constrained('delivery_agents')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()
                  ->constrained('delivery_tasks')->nullOnDelete();
            $table->foreignId('wallet_transaction_id')->nullable()
                  ->constrained('wallet_transactions')->nullOnDelete();

            $table->enum('type', [
                'per_task','distance','zone','weight','value',
                'self_assign_bonus','performance_bonus','monthly_bonus',
                'speed_bonus','attendance_bonus','no_complaint_bonus',
                'referral_bonus','milestone_bonus',
                'late_penalty','failure_penalty','complaint_penalty','absence_penalty',
            ]);

            $table->decimal('amount', 10, 2);
            $table->string('description')->nullable();
            $table->json('calculation_meta')->nullable();

            $table->enum('status', [
                'pending','approved','rejected','paid'
            ])->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();

            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->date('released_at')->nullable();

            $table->timestamps();

            $table->index(['agent_id', 'status']);
            $table->index(['agent_id', 'created_at']);
            $table->index(['type', 'status']);
            $table->index(['agent_id', 'released_at'], 'idx_agent_released');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_commissions');
    }
};