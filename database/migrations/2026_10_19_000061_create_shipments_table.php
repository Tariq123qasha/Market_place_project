<?php
// database/migrations/xxxx_create_shipments_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('carrier_id')->nullable()->constrained('shipping_carriers')->nullOnDelete();
            $table->string('shipment_number', 100)->unique()->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->string('tracking_url', 500)->nullable();
            $table->string('shipping_label_url', 500)->nullable();
            $table->string('shipping_method_name', 150);
            $table->decimal('shipping_cost', 10, 2)->default(0.00);
            $table->json('shipping_address_snapshot');
            $table->decimal('total_weight_kg', 8, 2)->nullable();
            $table->decimal('total_volume_m3', 8, 4)->nullable();
            $table->unsignedTinyInteger('package_count')->default(1);
            $table->enum('status', [
                'pending', 'label_created', 'picked_up', 'in_transit',
                'out_for_delivery', 'delivered', 'failed_delivery',
                'returned', 'cancelled'
            ])->default('pending');
            $table->timestamp('label_created_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('in_transit_at')->nullable();
            $table->timestamp('out_for_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->date('estimated_delivery_date')->nullable();
            $table->text('notes')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->timestamps();
            $table->index('sub_order_id');
            $table->index('order_id');
            $table->index('branch_id');
            $table->index('tracking_number');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};