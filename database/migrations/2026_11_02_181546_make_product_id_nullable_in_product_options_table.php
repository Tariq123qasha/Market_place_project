<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // استخدام أمر SQL مباشر لتعديل العمود ليقبل null بدون المساس بالمفاتيح
        DB::statement('ALTER TABLE product_options MODIFY product_id BIGINT UNSIGNED NULL;');
    }

    public function down(): void
    {
        // إعادة العمود لعدم قبول null
        DB::statement('ALTER TABLE product_options MODIFY product_id BIGINT UNSIGNED NOT NULL;');
    }
};