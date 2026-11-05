<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('subject', 255)->nullable();
            $table->string('context_type', 50)->nullable(); // product, order, general
            $table->unsignedBigInteger('context_id')->nullable();
            $table->enum('status', ['open', 'closed', 'archived'])->default('open');
            $table->text('last_message')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->enum('last_message_by', ['customer', 'branch'])->nullable();
            $table->unsignedInteger('unread_count_customer')->default(0);
            $table->unsignedInteger('unread_count_branch')->default(0);
            $table->boolean('is_blocked_by_customer')->default(false);
            $table->boolean('is_blocked_by_branch')->default(false);
            $table->timestamps();

            $table->index('customer_id');
            $table->index('branch_id');
            $table->index('status');
            $table->index('last_message_at');
            $table->index(['context_type', 'context_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};