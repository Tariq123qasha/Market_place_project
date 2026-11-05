<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        Log::info("🚀 Migration: adding refund statuses to transactions (driver: {$driver})");

        match ($driver) {
            'sqlite' => $this->updateForSqlite(),
            'mysql' => $this->updateForMysql(),
            'pgsql' => $this->updateForPostgres(),
            default => $this->updateForMysql(),
        };

        Log::info('✅ Migration complete');
    }

    public function down(): void
    {
        Log::info('ℹ️ Down: لن يتم إزالة القيم (حماية للبيانات)');
    }

    // =====================================================================
    // 🅰️ SQLite
    // =====================================================================
    private function updateForSqlite(): void
    {
        // 1) تحقق من وجود الجدول
        if (! Schema::hasTable('transactions')) {
            Log::warning('⚠️ جدول transactions غير موجود — تخطي');

            return;
        }

        // 2) تحقق: هل القيم موجودة مسبقاً؟
        $tableSql = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name='transactions'");
        if ($tableSql && str_contains($tableSql->sql, 'partially_refunded')) {
            Log::info('ℹ️ القيم موجودة مسبقاً — تخطي');

            return;
        }

        // 3) احفظ البيانات
        $rows = DB::table('transactions')->get()->toArray();
        $rowCount = count($rows);
        Log::info("📊 عدد السجلات: {$rowCount}");

        // 4) أوقف الـ FKs
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement('PRAGMA legacy_alter_table = ON');

        try {
            DB::beginTransaction();

            // 5) احذف النسخة الاحتياطية إن وُجدت
            DB::statement('DROP TABLE IF EXISTS transactions_backup');

            // 6) ✅ احذف كل الفهارس القديمة أولاً (قبل إعادة التسمية)
            $indexes = DB::select("SELECT name FROM sqlite_master WHERE type='index' AND tbl_name='transactions' AND name NOT LIKE 'sqlite_%'");
            foreach ($indexes as $index) {
                DB::statement("DROP INDEX IF EXISTS {$index->name}");
                Log::info("🗑️ حذف الفهرس: {$index->name}");
            }

            // 7) الآن أعد تسمية الجدول
            DB::statement('ALTER TABLE transactions RENAME TO transactions_backup');

            // 8) أنشئ الجدول الجديد
            DB::statement('
                CREATE TABLE transactions (
                    id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                    transaction_id VARCHAR(100) NOT NULL,
                    idempotency_key VARCHAR(100),
                    order_id INTEGER,
                    sub_order_id INTEGER,
                    customer_id INTEGER NOT NULL,
                    gateway_id INTEGER,
                    type VARCHAR(50) NOT NULL,
                    status VARCHAR(50) NOT NULL DEFAULT "pending"
                        CHECK(status IN (
                            "pending",
                            "processing",
                            "completed",
                            "failed",
                            "cancelled",
                            "disputed",
                            "refunded",
                            "partially_refunded"
                        )),
                    amount DECIMAL(12,2) NOT NULL,
                    currency CHAR(3) NOT NULL DEFAULT "SAR",
                    fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
                    net_amount DECIMAL(12,2) NOT NULL,
                    payment_method VARCHAR(50),
                    card_last_four VARCHAR(4),
                    card_brand VARCHAR(50),
                    card_holder_name VARCHAR(150),
                    gateway_transaction_id VARCHAR(255),
                    gateway_response TEXT,
                    gateway_status VARCHAR(50),
                    gateway_message TEXT,
                    refund_reason TEXT,
                    original_transaction_id INTEGER,
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    completed_at TIMESTAMP,
                    created_at TIMESTAMP,
                    updated_at TIMESTAMP,
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
                    FOREIGN KEY (sub_order_id) REFERENCES sub_orders(id) ON DELETE SET NULL,
                    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
                    FOREIGN KEY (gateway_id) REFERENCES payment_gateways(id) ON DELETE SET NULL,
                    FOREIGN KEY (original_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL
                )
            ');

            // 9) أعد إدراج البيانات
            if ($rowCount > 0) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    $insertData = array_map(fn ($row) => (array) $row, $chunk);
                    DB::table('transactions')->insert($insertData);
                }
                Log::info("✅ تم إدراج {$rowCount} سجل");
            }

            // 10) أنشئ الفهارس
            DB::statement('CREATE UNIQUE INDEX transactions_transaction_id_unique ON transactions(transaction_id)');
            DB::statement('CREATE INDEX transactions_order_id_index ON transactions(order_id)');
            DB::statement('CREATE INDEX transactions_customer_id_index ON transactions(customer_id)');
            DB::statement('CREATE INDEX transactions_status_index ON transactions(status)');
            DB::statement('CREATE INDEX transactions_type_index ON transactions(type)');
            DB::statement('CREATE INDEX transactions_created_at_index ON transactions(created_at)');

            // 11) احذف النسخة الاحتياطية
            DB::statement('DROP TABLE transactions_backup');

            DB::commit();

            Log::info('✅ SQLite: تم إعادة بناء جدول transactions بنجاح');

        } catch (Throwable $e) {
            DB::rollBack();
            DB::statement('PRAGMA legacy_alter_table = OFF');
            DB::statement('PRAGMA foreign_keys = ON');

            Log::error("❌ فشل: {$e->getMessage()}", [
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        DB::statement('PRAGMA legacy_alter_table = OFF');
        DB::statement('PRAGMA foreign_keys = ON');
    }

    private function updateForMysql(): void
    {
        DB::statement("
            ALTER TABLE transactions 
            MODIFY COLUMN status ENUM(
                'pending','processing','completed','failed','cancelled','disputed',
                'refunded','partially_refunded'
            ) NOT NULL DEFAULT 'pending'
        ");
        Log::info('✅ MySQL: تم تحديث status enum');
    }

    private function updateForPostgres(): void
    {
        DB::statement('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS transactions_status_check');
        DB::statement("
            ALTER TABLE transactions 
            ADD CONSTRAINT transactions_status_check 
            CHECK (status IN (
                'pending','processing','completed','failed','cancelled','disputed',
                'refunded','partially_refunded'
            ))
        ");
        Log::info('✅ PostgreSQL: تم تحديث status check');
    }
};
