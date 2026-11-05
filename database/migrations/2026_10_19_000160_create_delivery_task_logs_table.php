<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_task_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')
                  ->constrained('delivery_tasks')->cascadeOnDelete();

            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->enum('changer_type', [
                'agent','admin','system','customer','warehouse'
            ]);
            $table->foreignId('changer_id')->nullable()
                  ->constrained('users')->nullOnDelete();

            // ═══ السياق ═══
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamp('created_at');

            $table->index(['task_id', 'created_at']);
            $table->index(['new_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_task_logs');
    }
};