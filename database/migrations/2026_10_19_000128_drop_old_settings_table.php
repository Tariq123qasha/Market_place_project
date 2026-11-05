<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void {}

    public function down(): void
    {
        // لا نقوم بإعادة إنشاء الجدول القديم لأننا سننشئ الجدول الجديد في ترحيل منفصل
    }
};
