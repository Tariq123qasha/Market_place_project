<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {

            // ✅ نوع النطاق
            if (!Schema::hasColumn('promotions', 'scope_type')) {
                $table->string('scope_type', 20)
                    ->default('branch')
                    ->after('branch_id');
            }

            // ✅ معرّفات النطاق (JSON)
            if (!Schema::hasColumn('promotions', 'scope_ids')) {
                $table->json('scope_ids')
                    ->nullable()
                    ->after('scope_type');
            }
        });

        // ✅ فهرس للأداء (SQLite آمن)
        try {
            Schema::table('promotions', function (Blueprint $table) {
                $table->index(['scope_type', 'branch_id'], 'idx_promotions_scope');
            });
        } catch (\Throwable $e) {
            // تجاهل — قد يكون موجوداً
        }
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            try {
                $table->dropIndex('idx_promotions_scope');
            } catch (\Throwable $e) {}

            $table->dropColumn(['scope_type', 'scope_ids']);
        });
    }
};