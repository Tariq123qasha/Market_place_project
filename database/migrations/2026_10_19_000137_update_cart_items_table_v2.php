<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تحديث جدول عناصر السلة (السيناريو B)
     *
     * الأعمدة المضافة:
     * - saved_for_later             : حفظ للاحقاً (Save for Later)
     * - deleted_at                  : Soft Delete
     * - fulfillment_type            : نوع التسليم (in_stock/pre_order/backorder)
     * - expected_availability_date  : تاريخ التوفر المتوقع (لـ Pre-order / Backorder)
     * - is_gift                     : هل العنصر هدية؟
     */
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            // 1) حفظ للاحقاً
            if (!Schema::hasColumn('cart_items', 'saved_for_later')) {
                $table->boolean('saved_for_later')
                    ->default(false)
                    ->after('is_available')
                    ->index();
            }

            // 2) Soft Delete
            if (!Schema::hasColumn('cart_items', 'deleted_at')) {
                $table->softDeletes();
            }

            // 3) نوع التسليم
            if (!Schema::hasColumn('cart_items', 'fulfillment_type')) {
                $table->enum('fulfillment_type', ['in_stock', 'pre_order', 'backorder'])
                    ->default('in_stock')
                    ->after('saved_for_later')
                    ->index();
            }

            // 4) تاريخ التوفر المتوقع
            if (!Schema::hasColumn('cart_items', 'expected_availability_date')) {
                $table->date('expected_availability_date')
                    ->nullable()
                    ->after('fulfillment_type');
            }

            // 5) هل هو هدية؟
            if (!Schema::hasColumn('cart_items', 'is_gift')) {
                $table->boolean('is_gift')
                    ->default(false)
                    ->after('expected_availability_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $columns = [
                'saved_for_later',
                'fulfillment_type',
                'expected_availability_date',
                'is_gift',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('cart_items', $column)) {
                    $table->dropColumn($column);
                }
            }

            // حذف Soft Delete
            if (Schema::hasColumn('cart_items', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};