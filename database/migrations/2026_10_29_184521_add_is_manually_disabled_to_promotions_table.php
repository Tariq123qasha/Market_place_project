<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ✅ إضافة عمود "الإيقاف اليدوي" لجدول العروض
     *
     * الغرض:
     * - التمييز بين "عرض أوقفه المشرف يدوياً" و"عرض لم يُفعَّل بعد"
     * - منع الكوماند promotions:process-scheduled من إعادة تفعيل
     *   العروض التي أوقفها المشرف يدوياً
     */
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            // ✅ إضافة العمود فقط إذا لم يكن موجوداً (أمان ضد إعادة التشغيل)
            if (!Schema::hasColumn('promotions', 'is_manually_disabled')) {
                $table->boolean('is_manually_disabled')
                    ->default(false)
                    ->after('is_active')
                    ->comment('يمنع الكوماند من إعادة تفعيل العرض — يُرفع تلقائياً عند إعادة التفعيل اليدوي');

                // ✅ فهرس لتسريع استعلامات الكوماند
                $table->index('is_manually_disabled', 'idx_promotions_manually_disabled');
            }
        });
    }

    /**
     * ⏪ التراجع عن الترحيل
     */
    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            if (Schema::hasColumn('promotions', 'is_manually_disabled')) {
                // ✅ حذف الفهرس أولاً (إذا وُجد)
                try {
                    $table->dropIndex('idx_promotions_manually_disabled');
                } catch (\Throwable $e) {
                    // الفهرس غير موجود — تجاهل
                }

                // ✅ حذف العمود
                $table->dropColumn('is_manually_disabled');
            }
        });
    }
};