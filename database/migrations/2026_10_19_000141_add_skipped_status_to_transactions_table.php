<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        $statuses = [
            'pending',
            'processing',
            'completed',
            'failed',
            'cancelled',
            'disputed',
            'refunded',
            'partially_refunded',
            'skipped',
        ];

        if (in_array($driver, ['mysql', 'mariadb'])) {
            $enum = collect($statuses)->map(fn($s) => "'{$s}'")->implode(', ');

            DB::statement("
                ALTER TABLE `transactions`
                MODIFY COLUMN `status`
                ENUM({$enum})
                NOT NULL DEFAULT 'pending'
            ");
            return;
        }

        if ($driver === 'sqlite') {
            $this->migrateSqlite($statuses);
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_status_check');
            $enum = collect($statuses)->map(fn($s) => "'{$s}'")->implode(', ');
            DB::statement("
                ALTER TABLE transactions
                ADD CONSTRAINT transactions_status_check
                CHECK (status IN ({$enum}))
            ");
        }
    }

    public function down(): void
    {
        // لا شيء
    }

    private function migrateSqlite(array $statuses): void
    {
        $row = DB::selectOne(
            "SELECT sql FROM sqlite_master WHERE type='table' AND name='transactions'"
        );

        if (!$row || empty($row->sql)) return;
        if (str_contains($row->sql, "'skipped'")) return;

        $enum = collect($statuses)->map(fn($s) => "'{$s}'")->implode(', ');

        $newSql = preg_replace(
            '/check\s*\(\s*["`\']?status["`\']?\s+in\s*\([^)]+\)\s*\)/i',
            "check (\"status\" in ({$enum}))",
            $row->sql,
            1,
            $count
        );

        if ($count === 0) {
            throw new \RuntimeException('لم يتم العثور على قيد CHECK للحالة');
        }

        $columns = DB::select("PRAGMA table_info(transactions)");
        $cols = implode(', ', array_map(fn($c) => "\"{$c->name}\"", $columns));

        $backup = 'transactions_backup_' . time();

        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement('PRAGMA legacy_alter_table = ON');

        try {
            DB::transaction(function () use ($newSql, $backup, $cols) {
                DB::statement("ALTER TABLE transactions RENAME TO {$backup}");
                DB::statement($newSql);
                DB::statement("INSERT INTO transactions ({$cols}) SELECT {$cols} FROM {$backup}");
                DB::statement("DROP TABLE {$backup}");
            });
        } finally {
            DB::statement('PRAGMA legacy_alter_table = OFF');
            DB::statement('PRAGMA foreign_keys = ON');
        }

        foreach ([
            'CREATE INDEX IF NOT EXISTS transactions_order_id_index ON transactions (order_id)',
            'CREATE INDEX IF NOT EXISTS transactions_customer_id_index ON transactions (customer_id)',
            'CREATE INDEX IF NOT EXISTS transactions_status_index ON transactions (status)',
            'CREATE INDEX IF NOT EXISTS transactions_type_index ON transactions (type)',
            'CREATE INDEX IF NOT EXISTS transactions_created_at_index ON transactions (created_at)',
        ] as $sql) {
            try { DB::statement($sql); } catch (\Throwable $e) {}
        }
    }
};