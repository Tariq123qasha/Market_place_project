<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        // 1. اقرأ البنية الحالية
        $row = DB::selectOne(
            "SELECT sql FROM sqlite_master WHERE type='table' AND name='support_tickets'"
        );

        if (! $row || empty($row->sql)) {
            throw new RuntimeException('support_tickets not found');
        }

        $originalSql = $row->sql;

        // 2. احذف كل جمل CHECK (...) من التعريف
        //    هذا regex بسيط: يحذف CHECK متبوعًا بأقواس متوازنة
        $cleanSql = $this->stripCheckConstraints($originalSql);

        // 3. بدّل اسم الجدول إلى اسم مؤقت
        $tempTable = 'support_tickets_new';
        $newSql = preg_replace(
            '/CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?"?support_tickets"?/i',
            "CREATE TABLE {$tempTable}",
            $cleanSql,
            1
        );

        if ($newSql === $originalSql) {
            throw new RuntimeException('Failed to rewrite CREATE TABLE');
        }

        // 4. أعد البناء بدون أي CHECK
        DB::statement('PRAGMA foreign_keys = OFF;');

        try {
            DB::statement($newSql);
            DB::statement("INSERT INTO {$tempTable} SELECT * FROM support_tickets");
            DB::statement('DROP TABLE support_tickets');
            DB::statement("ALTER TABLE {$tempTable} RENAME TO support_tickets");
        } finally {
            DB::statement('PRAGMA foreign_keys = ON;');
        }
    }

    public function down(): void
    {
        // لا شيء
    }

    /**
     * حذف كل عبارات CHECK (...) من تعريف CREATE TABLE
     * مع دعم الأقواس المتداخلة.
     */
    protected function stripCheckConstraints(string $sql): string
    {
        $result = '';
        $len = strlen($sql);
        $i = 0;

        while ($i < $len) {
            // ابحث عن كلمة CHECK
            if (preg_match('/\bCHECK\b\s*\(/i', $sql, $m, PREG_OFFSET_CAPTURE, $i)) {
                $checkStart = $m[0][1];
                // انسخ ما قبل CHECK
                $result .= substr($sql, $i, $checkStart - $i);

                // ابحث عن نهاية القوس المتوازن
                $parenPos = strpos($sql, '(', $checkStart);
                $depth = 0;
                $end = $parenPos;

                for ($j = $parenPos; $j < $len; $j++) {
                    if ($sql[$j] === '(') {
                        $depth++;
                    } elseif ($sql[$j] === ')') {
                        $depth--;
                        if ($depth === 0) {
                            $end = $j;
                            break;
                        }
                    }
                }

                // احذف أيضًا الفاصلة التي قبل CHECK إن وجدت
                $result = rtrim($result, " \t\n\r\0\x0B,");
                $i = $end + 1;
            } else {
                $result .= substr($sql, $i);
                break;
            }
        }

        return $result;
    }
};
