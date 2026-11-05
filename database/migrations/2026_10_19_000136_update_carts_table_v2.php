<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تحديث جدول السلال الرئيسي (السيناريو B)
     *
     * الأعمدة المضافة:
     * - status                  : حالة السلة (active/read_only/converted/abandoned)
     * - expires_at              : تاريخ انتهاء صلاحية السلة
     * - wallet_amount_used      : المبلغ المستخدم من المحفظة
     * - loyalty_points_used     : نقاط الولاء المستخدمة
     * - loyalty_discount        : قيمة خصم نقاط الولاء
     */
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            // 1) حالة السلة
            if (!Schema::hasColumn('carts', 'status')) {
                $table->enum('status', ['active', 'read_only', 'converted', 'abandoned'])
                    ->default('active')
                    ->after('currency')
                    ->index();
            }

            // 2) تاريخ انتهاء السلة
            if (!Schema::hasColumn('carts', 'expires_at')) {
                $table->timestamp('expires_at')
                    ->nullable()
                    ->after('last_activity_at')
                    ->index();
            }

            // 3) المبلغ المستخدم من المحفظة
            if (!Schema::hasColumn('carts', 'wallet_amount_used')) {
                $table->decimal('wallet_amount_used', 12, 2)
                    ->default(0)
                    ->after('grand_total');
            }

            // 4) نقاط الولاء المستخدمة
            if (!Schema::hasColumn('carts', 'loyalty_points_used')) {
                $table->unsignedInteger('loyalty_points_used')
                    ->default(0)
                    ->after('wallet_amount_used');
            }

            // 5) قيمة خصم نقاط الولاء
            if (!Schema::hasColumn('carts', 'loyalty_discount')) {
                $table->decimal('loyalty_discount', 12, 2)
                    ->default(0)
                    ->after('loyalty_points_used');
            }
        });
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $columns = [
                'status',
                'expires_at',
                'wallet_amount_used',
                'loyalty_points_used',
                'loyalty_discount',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('carts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};