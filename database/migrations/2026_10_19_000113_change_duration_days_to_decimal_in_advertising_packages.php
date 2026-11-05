<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertising_packages', function (Blueprint $table) {
            $table->decimal('duration_days', 8, 5)->change();
        });
    }

    public function down(): void
    {
        // قبل الرجوع يجب التأكد من عدم وجود قيم كسرية
        // أو يمكنك تحويلها إلى integer بشكل تقريبي
        Schema::table('advertising_packages', function (Blueprint $table) {
            $table->integer('duration_days')->change();
        });
    }
};