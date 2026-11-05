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

            // ✅ الحد الأقصى للاستخدام في كل طلب
            if (!Schema::hasColumn('promotions', 'max_uses_per_order')) {
                $table->unsignedInteger('max_uses_per_order')->nullable()->after('usage_limit_per_customer');
            }

            // ✅ الحد الأقصى لكل منتج
            if (!Schema::hasColumn('promotions', 'max_uses_per_product')) {
                $table->unsignedInteger('max_uses_per_product')->nullable()->after('max_uses_per_order');
            }

            // ✅ الكمية الدنيا للتفعيل (Volume)
            if (!Schema::hasColumn('promotions', 'min_quantity')) {
                $table->unsignedInteger('min_quantity')->nullable()->after('min_items_quantity');
            }

            // ✅ الكمية القصوى
            if (!Schema::hasColumn('promotions', 'max_quantity')) {
                $table->unsignedInteger('max_quantity')->nullable()->after('min_quantity');
            }

            // ✅ منع الجمع مع عروض أخرى
            if (!Schema::hasColumn('promotions', 'exclusive')) {
                $table->boolean('exclusive')->default(false)->after('stackable');
            }

            // ✅ أولوية العرض
            if (!Schema::hasColumn('promotions', 'auto_apply_order')) {
                $table->unsignedInteger('auto_apply_order')->default(0)->after('is_auto_apply');
            }
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn([
                'max_uses_per_order',
                'max_uses_per_product',
                'min_quantity',
                'max_quantity',
                'exclusive',
                'auto_apply_order',
            ]);
        });
    }
};