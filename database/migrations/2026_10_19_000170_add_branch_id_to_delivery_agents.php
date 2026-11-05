<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_agents', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_agents', 'branch_id')) {
                $table->foreignId('branch_id')
                      ->nullable()
                      ->after('user_id')
                      ->constrained('branches')
                      ->nullOnDelete();

                $table->index(['branch_id', 'status'], 'idx_branch_status_agent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('delivery_agents', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropIndex('idx_branch_status_agent');
            $table->dropColumn('branch_id');
        });
    }
};