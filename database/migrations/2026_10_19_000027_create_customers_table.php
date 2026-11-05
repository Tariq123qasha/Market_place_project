<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'prefer_not_to_say'])->nullable();
            $table->string('preferred_language', 5)->default('ar');
            $table->char('preferred_currency', 3)->default('SAR');
            $table->boolean('newsletter_subscribed')->default(true);
            $table->boolean('marketing_emails')->default(true);
            $table->boolean('sms_notifications')->default(true);
            $table->boolean('push_notifications')->default(true);
            $table->boolean('show_real_name_in_reviews')->default(false);
            $table->boolean('share_activity_for_recommendations')->default(true);
            $table->integer('total_orders')->unsigned()->default(0);
            $table->decimal('total_spent', 12, 2)->default(0.00);
            $table->decimal('average_order_value', 10, 2)->default(0.00);
            $table->timestamp('last_order_at')->nullable();
            $table->timestamp('first_order_at')->nullable();
            $table->integer('loyalty_points')->unsigned()->default(0);
            $table->json('loyalty_points_expiring_next')->nullable();
            $table->enum('loyalty_tier', ['standard', 'silver', 'gold', 'platinum'])->default('standard');
            $table->timestamp('loyalty_tier_updated_at')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended', 'banned'])->default('active');
            $table->text('suspended_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->json('tags')->nullable();
            $table->string('customer_segment', 50)->nullable();
            $table->foreignId('referred_by')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('referral_code', 20)->unique()->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('last_purchase_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('loyalty_tier');
            $table->index('customer_segment');
            $table->index('total_spent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};