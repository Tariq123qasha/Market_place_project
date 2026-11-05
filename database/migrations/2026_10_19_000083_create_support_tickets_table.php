<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 30)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('user_type', ['customer', 'branch']);
            $table->enum('type', ['complaint', 'inquiry', 'technical_issue', 'suggestion', 'refund_request', 'other']);
            $table->enum('department', ['orders', 'payments', 'shipping', 'products', 'technical', 'general'])->default('general');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->string('subject', 255);
            $table->text('description');
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('sub_order_id')->nullable()->constrained('sub_orders')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->enum('status', ['open', 'in_progress', 'waiting_customer', 'waiting_branch', 'escalated', 'resolved', 'closed'])->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->foreignId('escalated_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('escalated_at')->nullable();
            $table->text('escalation_reason')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('rating_comment')->nullable();
            $table->timestamp('rated_at')->nullable();
            $table->timestamps();

            $table->index('ticket_number');
            $table->index('user_id');
            $table->index('status');
            $table->index('priority');
            $table->index('department');
            $table->index('assigned_to');
            $table->index('created_at');
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};