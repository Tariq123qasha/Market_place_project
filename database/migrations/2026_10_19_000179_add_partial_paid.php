<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ═══════════════════════════════════════════════════════
        // 1) orders.payment_status → إضافة partially_paid
        // ═══════════════════════════════════════════════════════
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildOrdersForSqlite();
        } else {
            DB::statement("
                ALTER TABLE orders 
                MODIFY COLUMN payment_status ENUM(
                    'pending', 'paid', 'partially_paid', 
                    'failed', 'refunded', 'partially_refunded'
                ) NOT NULL DEFAULT 'pending'
            ");
        }

        // ═══════════════════════════════════════════════════════
        // 2) branch_earnings → is_cod flag
        // ═══════════════════════════════════════════════════════
        Schema::table('branch_earnings', function (Blueprint $table) {
            if (!Schema::hasColumn('branch_earnings', 'is_cod')) {
                $table->boolean('is_cod')->default(false)->after('status');
                $table->index('is_cod');
            }

            if (!Schema::hasColumn('branch_earnings', 'wallet_credited')) {
                $table->boolean('wallet_credited')->default(false)->after('is_cod');
            }
        });

        // ═══════════════════════════════════════════════════════
        // 3) wallets → cod_earnings (حقل معلوماتي)
        // ═══════════════════════════════════════════════════════
        Schema::table('wallets', function (Blueprint $table) {
            if (!Schema::hasColumn('wallets', 'cod_total_earned')) {
                $table->decimal('cod_total_earned', 12, 2)->default(0)->after('total_earned');
            }
        });
    }

    public function down(): void
    {
        // لا نُزيل
    }

    private function rebuildOrdersForSqlite(): void
    {
        $rows = DB::table('orders')->get()->toArray();
        $count = count($rows);

        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement('PRAGMA legacy_alter_table = 1');

        DB::beginTransaction();

        try {
            // احذف الفهارس
            $indexes = DB::select("SELECT name FROM sqlite_master WHERE type='index' AND tbl_name='orders' AND name NOT LIKE 'sqlite_%'");
            foreach ($indexes as $idx) {
                DB::statement("DROP INDEX IF EXISTS \"{$idx->name}\"");
            }

            // احصل على SQL الأصلي
            $sql = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name='orders'")->sql;

            // عدّل الـ CHECK
            $sql = str_replace(
                "'refunded', 'partially_refunded'",
                "'partially_paid', 'refunded', 'partially_refunded'",
                $sql
            );

            // انسخ الجدول
            DB::statement('ALTER TABLE orders RENAME TO orders_old');
            DB::statement($sql);

            // أعد البيانات
            if ($count > 0) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('orders')->insert(
                        array_map(fn($r) => (array) $r, $chunk)
                    );
                }
            }

            // أعد الفهارس
            DB::statement('CREATE UNIQUE INDEX orders_order_number_unique ON orders(order_number)');
            DB::statement('CREATE INDEX orders_customer_id_index ON orders(customer_id)');
            DB::statement('CREATE INDEX orders_status_index ON orders(status)');
            DB::statement('CREATE INDEX orders_payment_status_index ON orders(payment_status)');
            DB::statement('CREATE INDEX orders_created_at_index ON orders(created_at)');

            DB::statement('DROP TABLE orders_old');
            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        DB::statement('PRAGMA legacy_alter_table = 0');
        DB::statement('PRAGMA foreign_keys = ON');
    }
};