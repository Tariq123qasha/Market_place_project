<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ✅ Migration دائم: توسيع changer_type enum في order_status_history.
 *
 * القيم الجديدة: 'agent', 'branch', 'warehouse'
 *
 * يدعم:
 *   - MySQL: ALTER MODIFY ENUM
 *   - PostgreSQL: DROP + ADD CHECK constraint
 *   - SQLite: إعادة إنشاء الجدول (rename + create + copy + drop)
 */
return new class extends Migration
{
    /**
     * القيم المسموحة الكاملة.
     */
    protected array $allowedValues = [
        'system',
        'admin',
        'customer',
        'agent',      // ← جديد (المندوب)
        'branch',     // ← جديد (البائع)
        'warehouse',  // ← جديد (المستودع)
    ];

    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            $this->handleMySQL();
        } elseif ($driver === 'pgsql') {
            $this->handlePostgreSQL();
        } else {
            // SQLite + أي driver آخر
            $this->handleSQLite();
        }
    }

    public function down(): void
    {
        // لا تراجع — الأمان أولاً
    }

    // ═══════════════════════════════════════════════════════════════
    // MySQL
    // ═══════════════════════════════════════════════════════════════
    protected function handleMySQL(): void
    {
        $values = implode("','", $this->allowedValues);

        DB::statement("ALTER TABLE order_status_history MODIFY changer_type 
            ENUM('{$values}') NOT NULL DEFAULT 'system'");

        \Log::info('✅ order_status_history.changer_type extended (MySQL)', [
            'allowed_values' => $this->allowedValues,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // PostgreSQL
    // ═══════════════════════════════════════════════════════════════
    protected function handlePostgreSQL(): void
    {
        $values = implode("','", $this->allowedValues);

        // احذف الـ constraint القديم
        DB::statement("
            ALTER TABLE order_status_history 
            DROP CONSTRAINT IF EXISTS order_status_history_changer_type_check
        ");

        // أضف الجديد
        DB::statement("
            ALTER TABLE order_status_history 
            ADD CONSTRAINT order_status_history_changer_type_check 
            CHECK (changer_type IN ('{$values}'))
        ");

        \Log::info('✅ order_status_history.changer_type extended (PostgreSQL)', [
            'allowed_values' => $this->allowedValues,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // SQLite — الطريقة الآمنة: rename + create + copy + drop
    // ═══════════════════════════════════════════════════════════════
    protected function handleSQLite(): void
    {
        $table = 'order_status_history';
        $backupTable = 'order_status_history_backup_' . time();

        // ═══ 1. تعطيل Foreign Keys ═══
        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            // ═══ 2. احفظ البيانات ═══
            $rows = DB::table($table)->get();
            $count = $rows->count();

            \Log::info('SQLite migration: حفظ البيانات', [
                'rows_count' => $count,
            ]);

            // ═══ 3. rename الجدول الحالي بدلاً من حذفه ═══
            DB::statement("ALTER TABLE {$table} RENAME TO {$backupTable}");

            // ═══ 4. احذف الفهارس القديمة (احتياط) ═══
            DB::statement("DROP INDEX IF EXISTS {$table}_order_id_index");
            DB::statement("DROP INDEX IF EXISTS {$table}_sub_order_id_index");
            DB::statement("DROP INDEX IF EXISTS {$table}_order_item_id_index");

            // ═══ 5. أنشئ الجدول الجديد ═══
            Schema::create($table, function (Blueprint $t) {
                $t->id();

                // Foreign keys
                $t->unsignedBigInteger('order_id')->nullable();
                $t->unsignedBigInteger('sub_order_id')->nullable();
                $t->unsignedBigInteger('order_item_id')->nullable();

                // الحالات
                $t->string('old_status')->nullable();
                $t->string('new_status');

                // من غيّر
                $t->unsignedBigInteger('changed_by')->nullable();
                $t->string('changer_type')->default('system');

                // تفاصيل
                $t->text('comment')->nullable();
                $t->string('ip_address', 45)->nullable();

                $t->timestamps();

                // الفهارس
                $t->index('order_id', 'osh_order_id_idx');
                $t->index('sub_order_id', 'osh_sub_order_id_idx');
                $t->index('order_item_id', 'osh_order_item_id_idx');
                $t->index('changer_type', 'osh_changer_type_idx');
                $t->index('created_at', 'osh_created_at_idx');
            });

            // ═══ 6. أعد البيانات ═══
            if ($count > 0) {
                $chunks = $rows->chunk(500);

                foreach ($chunks as $chunk) {
                    DB::table($table)->insert(
                        $chunk->map(fn ($row) => (array) $row)->toArray()
                    );
                }

                \Log::info('SQLite migration: أُعيدت البيانات', [
                    'rows_inserted' => $count,
                ]);
            }

            // ═══ 7. احذف الجدول القديم ═══
            Schema::dropIfExists($backupTable);

            // ═══ 8. أضف CHECK constraint يدوياً (SQLite لا يدعمه عبر Schema) ═══
            //    ⚠️ لا يمكن إضافة CHECK بعد الإنشاء في SQLite
            //    لذا نعتمد على Validation في طبقة التطبيق

            \Log::info('✅ order_status_history recreated (SQLite)', [
                'allowed_values' => $this->allowedValues,
                'rows_count'     => $count,
            ]);

        } catch (\Throwable $e) {
            \Log::error('SQLite migration failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;

        } finally {
            // ═══ 9. أعد تفعيل Foreign Keys ═══
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};