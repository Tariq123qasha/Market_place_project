<?php
// database/migrations/xxxx_xx_xx_xxxxxx_add_wholesale_price_to_product_variants_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ✅ إضافة العمود (idempotent)
        if (! Schema::hasColumn('product_variants', 'wholesale_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->decimal('wholesale_price', 12, 2)
                    ->nullable()
                    ->after('cost_price')
                    ->comment('سعر الجملة — مستوى المتغير');
            });
        }

        // ✅ تعبئة مبدئية: انسخ سعر جملة المنتج إلى متغيراته
        DB::statement("
            UPDATE product_variants pv
            INNER JOIN products p ON p.id = pv.product_id
            SET pv.wholesale_price = p.wholesale_price
            WHERE pv.wholesale_price IS NULL
              AND p.wholesale_price IS NOT NULL
              AND p.wholesale_price > 0
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_variants', 'wholesale_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropColumn('wholesale_price');
            });
        }
    }
};