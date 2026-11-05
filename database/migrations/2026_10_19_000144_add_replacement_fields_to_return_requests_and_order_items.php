<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ═══════════════════════════════════════════════════════════
        // 1) حقول الاستبدال في return_requests
        // ═══════════════════════════════════════════════════════════
        Schema::table('return_requests', function (Blueprint $table) {
            // فرق السعر بين البديل والأصلي
            if (!Schema::hasColumn('return_requests', 'replacement_price_difference')) {
                $table->decimal('replacement_price_difference', 10, 2)
                    ->nullable()
                    ->after('replacement_variant_id');
            }

            // الإجراء المطلوب على فرق السعر
            if (!Schema::hasColumn('return_requests', 'price_difference_action')) {
                $table->string('price_difference_action', 20)
                    ->nullable()
                    ->after('replacement_price_difference');
            }

            // حالة المنتج بعد الفحص
            if (!Schema::hasColumn('return_requests', 'product_condition')) {
                $table->string('product_condition', 20)
                    ->nullable()
                    ->after('price_difference_action');
                // القيم: 'good', 'damaged', 'defective'
            }

            // ملاحظات الفحص
            if (!Schema::hasColumn('return_requests', 'inspection_notes')) {
                $table->text('inspection_notes')->nullable()->after('product_condition');
            }
        });

        // ═══════════════════════════════════════════════════════════
        // 2) قيم جديدة لحقل order_items.status (نستخدم string لتجنب SQLite issue)
        // ═══════════════════════════════════════════════════════════
        // لا حاجة لتعديل enum — نستخدم varchar ونضيف قيم جديدة منطقياً

        // ═══════════════════════════════════════════════════════════
        // 3) Migration آمن: تحديث حالة order_items القديمة 'refunded' 
        //    المنشأة بشكل خاطئ لطلبات الاستبدال
        // ═══════════════════════════════════════════════════════════
        DB::table('order_items')
            ->whereIn('id', function ($q) {
                $q->select('order_item_id')
                  ->from('return_requests')
                  ->where('request_type', 'replacement')
                  ->where('status', 'replaced');
            })
            ->where('status', 'refunded')
            ->update(['status' => 'replaced']);
    }

    public function down(): void
    {
        Schema::table('return_requests', function (Blueprint $table) {
            $table->dropColumn([
                'replacement_price_difference',
                'price_difference_action',
                'product_condition',
                'inspection_notes',
            ]);
        });
    }
};