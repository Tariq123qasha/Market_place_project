<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_agent_ratings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agent_id')
                  ->constrained('delivery_agents')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()
                  ->constrained('delivery_tasks')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()
                  ->constrained('customers')->nullOnDelete();
            $table->foreignId('rated_by')->nullable()
                  ->constrained('users')->nullOnDelete();

            $table->enum('rater_type', ['customer','admin','self']);

            $table->unsignedTinyInteger('overall_rating');
            $table->unsignedTinyInteger('speed_rating')->nullable();
            $table->unsignedTinyInteger('behavior_rating')->nullable();
            $table->unsignedTinyInteger('professionalism_rating')->nullable();
            $table->unsignedTinyInteger('appearance_rating')->nullable();
            $table->unsignedTinyInteger('communication_rating')->nullable();
            $table->unsignedTinyInteger('accuracy_rating')->nullable();

            $table->text('comment')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_flagged')->default(false);

            // ═══ رد المندوب ═══
            $table->text('agent_reply')->nullable();
            $table->timestamp('agent_replied_at')->nullable();

            $table->timestamps();

            $table->unique(['task_id', 'rater_type'], 'uk_task_rater');
            $table->index(['agent_id', 'rater_type']);
            $table->index(['agent_id', 'overall_rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_agent_ratings');
    }
};