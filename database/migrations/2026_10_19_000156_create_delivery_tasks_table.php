<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_tasks', function (Blueprint $table) {
            $table->id();

            $table->string('task_number', 30)->unique();

            // ═══ الربط بالمراحل السابقة ═══
            $table->foreignId('order_id')
                  ->constrained('orders')->cascadeOnDelete();
            $table->foreignId('sub_order_id')->nullable()
                  ->constrained('sub_orders')->nullOnDelete();
            $table->foreignId('shipment_id')->nullable()
                  ->constrained('shipments')->nullOnDelete();
            $table->foreignId('customer_id')
                  ->constrained('customers')->cascadeOnDelete();
            $table->foreignId('branch_id')
                  ->constrained('branches')->cascadeOnDelete();

            // ═══ من / إلى ═══
            $table->foreignId('pickup_warehouse_id')->nullable()
                  ->constrained('warehouses')->nullOnDelete();
            $table->foreignId('delivery_address_id')->nullable()
                  ->constrained('addresses')->nullOnDelete();
            $table->json('delivery_address_snapshot');
            $table->decimal('delivery_lat', 10, 7);
            $table->decimal('delivery_lng', 10, 7);

            // ═══ الإسناد ═══
            $table->foreignId('agent_id')->nullable()
                  ->constrained('delivery_agents')->nullOnDelete();
            $table->enum('assignment_method', [
                'manual','auto','self','reassigned'
            ])->nullable();
            $table->foreignId('assigned_by')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // ═══ العرض الحالي (بدل جدول منفصل) ═══
            $table->foreignId('current_offered_agent_id')->nullable()
                  ->constrained('delivery_agents')->nullOnDelete();
            $table->timestamp('current_offer_expires_at')->nullable();
            $table->unsignedTinyInteger('current_offer_rank')->default(1);

            // ═══ الحالة (17 حالة) ═══
            $table->enum('status', [
                'pending_assignment','offered_to_agent','assigned','accepted',
                'rejected','expired_offer','heading_to_warehouse','at_warehouse',
                'picked_up','heading_to_customer','arrived_at_customer',
                'delivery_attempted','delivered','failed','postponed',
                'returned_to_origin','cancelled',
            ])->default('pending_assignment');

            // ═══ التصنيف ═══
            $table->enum('priority', ['low','normal','high','urgent'])
                  ->default('normal');
            $table->enum('task_type', [
                'delivery','return_pickup','replacement'
            ])->default('delivery');

            // ═══ التسعير والوزن ═══
            $table->unsignedSmallInteger('pieces_count')->default(1);
            $table->decimal('total_weight_kg', 8, 2)->nullable();
            $table->decimal('task_value', 12, 2)->nullable();
            $table->decimal('base_commission', 10, 2)->default(0);
            $table->decimal('bonus_commission', 10, 2)->default(0);

            // ═══ التتبع الزمني ═══
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('warehouse_arrived_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('customer_arrived_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('postponed_at')->nullable();
            $table->timestamp('rto_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // ═══ SLA ═══
            $table->timestamp('due_at')->nullable();
            $table->boolean('sla_breached')->default(false);
            $table->unsignedInteger('total_minutes')->nullable();

            // ═══ المحاولات والرفض ═══
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->unsignedTinyInteger('rejection_count')->default(0);
            $table->boolean('is_rto')->default(false);

            // ═══ الدفعات ═══
            $table->string('batch_id', 30)->nullable();

            // ═══ التتبع العام ═══
            $table->string('tracking_token', 64)->nullable()->unique();
            $table->timestamp('tracking_expires_at')->nullable();
            $table->json('tracking_settings')->nullable();
            $table->unsignedInteger('tracking_views')->default(0);
            $table->timestamp('tracking_last_viewed_at')->nullable();

            // ═══ ملاحظات ═══
            $table->text('agent_notes')->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // ═══ الفهارس ═══
            $table->index(['status', 'priority', 'created_at'], 'idx_status_priority_date');
            $table->index(['agent_id', 'status'], 'idx_agent_status');
            $table->index(['agent_id', 'delivered_at'], 'idx_agent_delivered');
            $table->index(['branch_id', 'status'], 'idx_branch_status');
            $table->index(['current_offer_expires_at', 'status'], 'idx_offer_expiry');
            $table->index(['due_at', 'status'], 'idx_due_status');
            $table->index('batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_tasks');
    }
};