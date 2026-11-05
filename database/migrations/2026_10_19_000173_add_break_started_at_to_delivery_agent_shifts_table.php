<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ⚠️ افحص قبل Schema::table — ليس داخلها
        $hasColumn = Schema::hasColumn('delivery_agent_shifts', 'break_started_at');

        if ($hasColumn) {
            echo "ℹ️ Column break_started_at already exists — skipping\n";
            return;
        }

        Schema::table('delivery_agent_shifts', function (Blueprint $table) {
            $table->timestamp('break_started_at')->nullable()->after('break_minutes');
        });

        echo "✅ Added break_started_at column\n";
    }

    public function down(): void
    {
        $hasColumn = Schema::hasColumn('delivery_agent_shifts', 'break_started_at');

        if (!$hasColumn) {
            return;
        }

        Schema::table('delivery_agent_shifts', function (Blueprint $table) {
            $table->dropColumn('break_started_at');
        });
    }
};