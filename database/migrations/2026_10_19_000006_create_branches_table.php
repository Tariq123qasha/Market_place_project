<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('status', ['pending', 'active', 'suspended', 'banned', 'rejected'])->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->enum('plan', ['basic', 'advanced', 'premium', 'enterprise'])->default('basic');
            $table->timestamp('plan_started_at')->nullable();
            $table->timestamp('plan_expires_at')->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->integer('total_reviews')->unsigned()->default(0);
            $table->json('rating_breakdown')->nullable();
            $table->integer('total_products')->unsigned()->default(0);
            $table->integer('total_orders')->unsigned()->default(0);
            $table->decimal('total_revenue', 12, 2)->default(0.00);
            $table->decimal('cancellation_rate', 5, 2)->default(0.00);
            $table->decimal('response_rate', 5, 2)->default(0.00);
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->string('bank_iban', 34)->nullable();
            $table->string('bank_account_number', 30)->nullable();
            $table->enum('payout_method', ['bank_transfer', 'wallet', 'paypal'])->default('bank_transfer');
            $table->boolean('vacation_mode')->default(false);
            $table->timestamp('vacation_start')->nullable();
            $table->timestamp('vacation_end')->nullable();
            $table->text('vacation_message')->nullable();
            $table->boolean('allow_orders_during_vacation')->default(false);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('average_rating');
            $table->index('plan');
            $table->index('last_active_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};