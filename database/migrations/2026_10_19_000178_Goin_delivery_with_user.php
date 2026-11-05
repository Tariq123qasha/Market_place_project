<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // في الخطوة 1 تركنا current_shift_id بدون FK لأن delivery_agent_shifts
        // لم تكن موجودة بعد. الآن نضيف الـ FK.
        Schema::table('delivery_agents', function (Blueprint $table) {
            $table->foreign('current_shift_id')
                  ->references('id')
                  ->on('delivery_agent_shifts')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_agents', function (Blueprint $table) {
            $table->dropForeign(['current_shift_id']);
        });
    }
};