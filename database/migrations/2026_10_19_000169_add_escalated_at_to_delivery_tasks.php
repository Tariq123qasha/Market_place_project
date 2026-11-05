<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_tasks', 'escalated_at')) {
                $table->timestamp('escalated_at')->nullable()->after('rto_at');
                $table->index('escalated_at');
            }

            if (!Schema::hasColumn('delivery_tasks', 'escalation_count')) {
                $table->unsignedTinyInteger('escalation_count')->default(0)->after('escalated_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('delivery_tasks', function (Blueprint $table) {
            $table->dropColumn(['escalated_at', 'escalation_count']);
        });
    }
};