<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        $newStatuses = [
            'pending', 'confirmed', 'shipped', 'delivered',
            'returned', 'refunded', 'replaced', 'cancelled',
        ];

        if (in_array($driver, ['mysql', 'mariadb'])) {
            $enum = collect($newStatuses)->map(fn($s) => "'{$s}'")->implode(', ');
            DB::statement("
                ALTER TABLE `order_items`
                MODIFY COLUMN `status`
                ENUM({$enum})
                NOT NULL DEFAULT 'pending'
            ");
            return;
        }

        if ($driver === 'sqlite') {
            $this->migrateSqlite($newStatuses);
            return;
        }
    }

    public function down(): void
    {
        // لا شيء — لتفادي فقدان البيانات
    }

    // ═══════════════════════════════════════════════════════════
    // SQLite — بإعادة بناء الجدول
    // ═══════════════════════════════════════════════════════════
    private function migrateSqlite(array $statuses): void
    {
        // 1) احصل على SQL الأصلي
        $row = DB::selectOne(
            "SELECT sql FROM sqlite_master WHERE type='table' AND name='order_items'"
        );

        if (!$row || empty($row->sql)) {
            throw new \RuntimeException('جدول order_items غير موجود');
        }

        $originalSql = $row->sql;

        // 2) إذا كانت 'replaced' موجودة → لا شيء
        if (str_contains($originalSql, "'replaced'")) {
            return;
        }

        // 3) قائمة ENUM الجديدة
        $enumValues = collect($statuses)->map(fn($s) => "'{$s}'")->implode(', ');

        // 4) استبدل قيد CHECK على status
        $updatedSql = preg_replace(
            '/check\s*\(\s*["`\']?status["`\']?\s+in\s*\([^)]+\)\s*\)/i',
            "check (\"status\" in ({$enumValues}))",
            $originalSql,
            1,
            $count
        );

        if ($count === 0) {
            // إذا لم يجد CHECK صريح (لأن العمود enum)، حاول تعديل CREATE
            $updatedSql = preg_replace(
                '/["`\']?status["`\']?\s+(varchar|text|enum)/i',
                'status VARCHAR(50)',
                $originalSql
            );
        }

        // 5) احصل على أسماء الأعمدة
        $columns = DB::select("PRAGMA table_info(order_items)");
        $colList = implode(', ', array_map(fn($c) => "\"{$c->name}\"", $columns));

        // 6) نسخة احتياطية باسم مؤقت
        $backup = 'order_items_backup_' . time();

        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement('PRAGMA legacy_alter_table = ON');

        try {
            DB::transaction(function () use ($updatedSql, $backup, $colList) {
                // (أ) إعادة تسمية الأصل
                DB::statement("ALTER TABLE \"order_items\" RENAME TO \"{$backup}\"");

                // (ب) إنشاء الجدول الجديد
                DB::statement($updatedSql);

                // (ج) نسخ البيانات بأسماء صريحة
                DB::statement("
                    INSERT INTO \"order_items\" ({$colList})
                    SELECT {$colList} FROM \"{$backup}\"
                ");

                // (د) حذف النسخة المؤقتة
                DB::statement("DROP TABLE \"{$backup}\"");
            });
        } finally {
            DB::statement('PRAGMA legacy_alter_table = OFF');
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};