<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY user_type ENUM(
                'super_admin','admin','branch','customer','support','delivery_agent'
            ) NOT NULL DEFAULT 'customer'");
        }
    }

    public function down(): void
    {
        // التحقق من عدم وجود مندوبين قبل الـ rollback
        $agentsExist = DB::table('users')->where('user_type', 'delivery_agent')->exists();
        if ($agentsExist) {
            throw new RuntimeException(
                'لا يمكن rollback: يوجد مندوبون في النظام.'
            );
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY user_type ENUM(
                'super_admin','admin','branch','customer','support'
            ) NOT NULL DEFAULT 'customer'");
        }
    }
};
