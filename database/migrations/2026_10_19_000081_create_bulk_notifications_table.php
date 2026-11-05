<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('body');
            $table->string('action_url', 500)->nullable();
            $table->string('action_text', 50)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->enum('target_audience', ['all_customers', 'all_branches', 'all_users', 'active_customers', 'specific_segment', 'specific_users']);
            $table->json('target_data')->nullable();
            $table->json('channels')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->enum('status', ['draft', 'scheduled', 'sending', 'sent', 'cancelled'])->default('draft');
            $table->unsignedInteger('total_recipients')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('read_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_notifications');
    }
};