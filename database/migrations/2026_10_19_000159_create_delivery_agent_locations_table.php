<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_agent_locations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agent_id')
                  ->constrained('delivery_agents')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()
                  ->constrained('delivery_tasks')->nullOnDelete();

            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('accuracy_m')->nullable();
            $table->decimal('speed_kmh', 5, 2)->nullable();
            $table->decimal('heading', 5, 2)->nullable();
            $table->unsignedSmallInteger('battery_percent')->nullable();
            $table->enum('source', ['gps','network','manual','backup'])
                  ->default('gps');
            $table->timestamp('recorded_at');

            $table->index(['agent_id', 'recorded_at']);
            $table->index(['task_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_agent_locations');
    }
};