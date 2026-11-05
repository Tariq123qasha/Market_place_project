<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->enum('sender_type', ['customer', 'branch', 'system', 'admin']);
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->enum('type', ['text', 'image', 'file', 'system_notification'])->default('text');
            $table->text('content')->nullable();
            $table->json('attachments')->nullable();
            $table->enum('status', ['sending', 'sent', 'delivered', 'read', 'failed'])->default('sent');
            $table->timestamp('read_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('conversation_id');
            $table->index(['sender_type', 'sender_id']);
            $table->index('created_at');
            $table->index('read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};