<?php
// database/migrations/xxxx_create_shipment_tracking_events_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 50);
            $table->text('description')->nullable();
            $table->string('location', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->timestamp('event_timestamp');
            $table->enum('source', ['api', 'manual', 'webhook'])->default('api');
            $table->json('raw_data')->nullable();
            $table->timestamps();
            $table->index('shipment_id');
            $table->index('status');
            $table->index('event_timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_tracking_events');
    }
};