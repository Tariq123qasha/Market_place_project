<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_rto', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')->unique()
                  ->constrained('delivery_tasks')->cascadeOnDelete();
            $table->foreignId('agent_id')
                  ->constrained('delivery_agents')->cascadeOnDelete();
            $table->foreignId('rto_warehouse_id')
                  ->constrained('warehouses');

            $table->string('rto_number', 30)->unique();

            $table->enum('reason', [
                'max_attempts','customer_refused','wrong_address',
                'unreachable','damaged_in_transit','policy_violation','other',
            ]);
            $table->text('description')->nullable();

            $table->json('items_snapshot');
            $table->unsignedSmallInteger('pieces_count');
            $table->decimal('total_value', 12, 2);

            // ═══ الرحلة ═══
            $table->timestamp('initiated_at');
            $table->timestamp('agent_left_customer_at')->nullable();
            $table->timestamp('arrived_warehouse_at')->nullable();
            $table->foreignId('received_by')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();

            // ═══ الفحص ═══
            $table->enum('inspection_result', [
                'pending','intact','damaged','missing'
            ])->default('pending');
            $table->json('inspection_photos')->nullable();
            $table->text('inspection_notes')->nullable();

            // ═══ الحالة ═══
            $table->enum('status', [
                'pending','in_transit','received','inspected','closed'
            ])->default('pending');

            // ═══ مالية ═══
            $table->decimal('rto_cost', 10, 2)->default(0);
            $table->boolean('refund_issued')->default(false);
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('refund_transaction_id')->nullable()
                  ->constrained('transactions')->nullOnDelete();

            $table->decimal('agent_compensation', 10, 2)->default(0);

            // ═══ ربط بالمرتجع ═══
            $table->foreignId('return_request_id')->nullable()
                  ->constrained('return_requests')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['agent_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_rto');
    }
};