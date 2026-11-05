<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->json('departments')->nullable();
            $table->enum('status', ['online', 'offline', 'busy', 'away'])->default('offline');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('total_tickets_resolved')->default(0);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('average_response_time_minutes')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();

            $table->index('is_active');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_agents');
    }
};