<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->foreignId('delivery_task_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('delivery_tasks')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->dropForeign(['delivery_task_id']);
            $table->dropColumn('delivery_task_id');
        });
    }
};