<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_history', function (Blueprint $table) {
            $table->id();

            // ═══ صاحب البحث ═══
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->string('session_id', 100)->nullable();

            // ═══ نص البحث ═══
            $table->string('query', 200);
            $table->string('normalized_query', 200)->index(); // lowercase + trimmed
            $table->unsignedInteger('results_count')->default(0);

            // ═══ مصدر البحث ═══
            $table->enum('source', ['navbar', 'products_page', 'api'])
                  ->default('products_page');

            // ═══ معلومات إضافية ═══
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();

            $table->timestamps();

            // ═══ Indexes للأداء ═══
            $table->index(['user_id', 'created_at']);
            $table->index(['session_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_history');
    }
};