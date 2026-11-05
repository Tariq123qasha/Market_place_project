<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->rebuildWithUserTypes([
            'customer', 'branch', 'admin', 'delivery_agent', 'super_admin',
        ]);
    }

    public function down(): void
    {
        $this->rebuildWithUserTypes(['customer', 'branch', 'admin']);
    }

    /**
     * إعادة بناء support_tickets مع CHECK محدّث على user_type
     * — يقرأ البنية الفعلية من sqlite_master، فلا يحتاج كتابة الأعمدة.
     */
    protected function rebuildWithUserTypes(array $allowedTypes): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        // ═══ 1. اقرأ تعريف الجدول الأصلي ═══
        $row = DB::selectOne(
            "SELECT sql FROM sqlite_master WHERE type='table' AND name='support_tickets'"
        );

        if (! $row || empty($row->sql)) {
            throw new RuntimeException('support_tickets table not found');
        }

        $originalSql = $row->sql;

        // ═══ 2. ابنِ قائمة القيم المسموحة ═══
        $checkList = implode(', ', array_map(fn ($v) => "'{$v}'", $allowedTypes));

        // ═══ 3. استبدل أي CHECK على user_type ═══
        $newSql = preg_replace(
            '/CHECK\s*\(\s*"?user_type"?\s+IN\s*\([^)]*\)\s*\)/i',
            "CHECK (user_type IN ({$checkList}))",
            $originalSql,
            1
        );

        // لو ما فيه CHECK أصلاً → أضفه للعمود
        if ($newSql === $originalSql) {
            $newSql = preg_replace(
                '/(("?user_type"?)\s+VARCHAR(?:\(\d+\))?[^,]*)/i',
                '$1 CHECK (user_type IN ('.$checkList.'))',
                $originalSql,
                1
            );
        }

        // ═══ 4. غيّر اسم الجدول داخل CREATE ═══
        $tempTable = 'support_tickets_tmp_'.time();
        $newSql = preg_replace(
            '/CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?"?support_tickets"?/i',
            "CREATE TABLE {$tempTable}",
            $newSql,
            1
        );

        if ($newSql === $originalSql) {
            throw new RuntimeException('Failed to rewrite CREATE TABLE statement');
        }

        // ═══ 5. أعد البناء بأمان ═══
        DB::statement('PRAGMA foreign_keys = OFF;');

        try {
            DB::transaction(function () use ($newSql, $tempTable) {
                DB::statement($newSql);
                DB::statement("INSERT INTO {$tempTable} SELECT * FROM support_tickets");
                DB::statement('DROP TABLE support_tickets');
                DB::statement("ALTER TABLE {$tempTable} RENAME TO support_tickets");
            });
        } finally {
            DB::statement('PRAGMA foreign_keys = ON;');
        }
    }
};
