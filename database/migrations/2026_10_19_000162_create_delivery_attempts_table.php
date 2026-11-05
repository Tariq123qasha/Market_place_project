<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')
                ->constrained('delivery_tasks')->cascadeOnDelete();
            $table->foreignId('agent_id')
                ->constrained('delivery_agents')->cascadeOnDelete();

            $table->unsignedTinyInteger('attempt_number');

            $table->enum('result', [
                'customer_absent', 'wrong_address', 'customer_refused',
                'damaged_product', 'wrong_product', 'no_access', 'other',
            ]);

            $table->text('notes')->nullable();
            $table->string('photo_url')->nullable();

            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);

            $table->timestamp('next_attempt_at')->nullable();
            $table->text('reschedule_reason')->nullable();

            $table->timestamp('attempted_at')->useCurrent();
            $table->foreignId('recorded_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['task_id', 'attempt_number']);
            $table->index(['result', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_attempts');
    }
};
