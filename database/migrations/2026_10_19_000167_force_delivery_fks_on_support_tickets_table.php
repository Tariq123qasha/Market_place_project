<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        // ═══════════════════════════════════════════════════════════
        // SQLite: لا يدعم إضافة FK لجدول موجود — نتجاهل بهدوء
        //        (الـ FK سيُفرض في MySQL/PostgreSQL تلقائياً)
        // ═══════════════════════════════════════════════════════════
        if ($driver === 'sqlite') {
            \Log::info(
                'SQLite: FK على support_tickets غير مطبق — ' .
                'Eloquent relationships تعمل، وMySQL سيطبق الـ FK تلقائياً.'
            );
            return;
        }

        // ═══════════════════════════════════════════════════════════
        // MySQL / PostgreSQL: إضافة FK إن لم تكن موجودة
        // ═══════════════════════════════════════════════════════════
        $existingFks = collect(
            DB::select("
                SELECT CONSTRAINT_NAME, COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'support_tickets'
                  AND COLUMN_NAME IN ('delivery_task_id', 'delivery_agent_id')
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ")
        )->pluck('COLUMN_NAME')->toArray();

        Schema::table('support_tickets', function (Blueprint $table) use ($existingFks) {
            if (!in_array('delivery_task_id', $existingFks)) {
                $table->foreign('delivery_task_id')
                      ->references('id')
                      ->on('delivery_tasks')
                      ->nullOnDelete();
            }

            if (!in_array('delivery_agent_id', $existingFks)) {
                $table->foreign('delivery_agent_id')
                      ->references('id')
                      ->on('delivery_agents')
                      ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        // لا تراجع — الـ FK كانت جزءاً من التصميم الأصلي
    }
};
