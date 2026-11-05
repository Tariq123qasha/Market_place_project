<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('sub_order_id')->nullable()->constrained('sub_orders')->cascadeOnDelete();
            $table->enum('type', ['invoice', 'shipping_label', 'return_label', 'refund_receipt']);
            $table->string('file_name');
            $table->string('file_url', 500);
            $table->integer('file_size')->nullable();
            $table->enum('generated_by', ['system', 'admin', 'branch'])->default('system');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('sub_order_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_documents');
    }
};