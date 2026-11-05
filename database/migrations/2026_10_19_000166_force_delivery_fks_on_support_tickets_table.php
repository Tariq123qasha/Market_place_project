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
        $hasDeliveryTaskId = Schema::hasColumn('support_tickets', 'delivery_task_id');
        $hasDeliveryAgentId = Schema::hasColumn('support_tickets', 'delivery_agent_id');

        if (! $hasDeliveryTaskId || ! $hasDeliveryAgentId) {
            Schema::table('support_tickets', function (Blueprint $table) use ($hasDeliveryTaskId, $hasDeliveryAgentId) {
                if (! $hasDeliveryTaskId) {
                    $table->foreignId('delivery_task_id')->nullable();
                }

                if (! $hasDeliveryAgentId) {
                    $table->foreignId('delivery_agent_id')->nullable();
                }
            });
        }

        // على SQLite — الـ FK لا يمكن إضافته على جدول موجود.
        // الحل: نتحقق فقط — لو موجود، لا شيء. لو مفقود، نُسجل تحذير.
        if ($driver === 'sqlite') {
            $fks = collect(DB::select('PRAGMA foreign_key_list(support_tickets)'))
                ->pluck('from')
                ->toArray();

            if (! in_array('delivery_task_id', $fks)) {
                Log::warning(
                    'SQLite: delivery_task_id FK غير مُنشأ على support_tickets. '.
                    'الـ Eloquent relationships تعمل، والـ DB constraint غير مطبق. '.
                    'MySQL/PostgreSQL سيطبقه في production.'
                );
            }

            return;
        }

        // MySQL/PostgreSQL: إعادة إضافة الـ FK
        Schema::table('support_tickets', function (Blueprint $table) {
            // التحقق من عدم وجود FK
            $fks = collect(DB::select("
                SELECT CONSTRAINT_NAME, COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'support_tickets'
                  AND COLUMN_NAME IN ('delivery_task_id', 'delivery_agent_id')
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            "))->pluck('COLUMN_NAME')->toArray();

            if (! in_array('delivery_task_id', $fks)) {
                $table->foreign('delivery_task_id')
                    ->references('id')
                    ->on('delivery_tasks')
                    ->nullOnDelete();
            }

            if (! in_array('delivery_agent_id', $fks)) {
                $table->foreign('delivery_agent_id')
                    ->references('id')
                    ->on('delivery_agents')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        // لا شيء — الـ FK كانت جزءاً من migration سابق
    }
};
