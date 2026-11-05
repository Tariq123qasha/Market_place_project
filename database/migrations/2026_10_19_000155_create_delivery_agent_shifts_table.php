<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_agent_shifts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agent_id')
                  ->constrained('delivery_agents')->cascadeOnDelete();

            $table->string('shift_code', 30);
            $table->date('shift_date');
            $table->time('planned_start');
            $table->time('planned_end');
            $table->timestamp('actual_start')->nullable();
            $table->timestamp('actual_end')->nullable();

            $table->enum('status', [
                'scheduled','active','completed','absent','cancelled','on_break'
            ])->default('scheduled');

            $table->timestamp('check_in_at')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();

            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->decimal('worked_hours', 5, 2)->default(0);

            $table->foreignId('swapped_with_agent_id')->nullable()
                  ->constrained('delivery_agents')->nullOnDelete();
            $table->string('swap_reason')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['agent_id', 'shift_date', 'shift_code']);
            $table->index(['shift_date', 'status']);
            $table->index(['agent_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_agent_shifts');
    }
};