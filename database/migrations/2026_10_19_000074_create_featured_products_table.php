<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('featured_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();

            $table->enum('type', ['admin_featured', 'branch_paid', 'campaign', 'automatic'])
                  ->default('admin_featured');

            $table->unsignedInteger('position')->default(0);
            $table->string('featured_label', 50)->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->string('package_name', 100)->nullable();
            $table->decimal('package_cost', 10, 2)->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('orders_count')->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('is_active');
            $table->index('product_id');
            $table->index('branch_id');
            $table->index(['starts_at', 'expires_at']);
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('featured_products');
    }
};