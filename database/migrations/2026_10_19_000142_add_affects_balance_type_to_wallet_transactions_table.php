<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            // ✅ نوع الرصيد الذي تأثر فعلياً
            $table->enum('affects_balance_type', [
                'available',   // الرصيد المتاح
                'pending',     // الرصيد المعلق
                'frozen',      // الرصيد المجمد
                'none',        // معلوماتي فقط (بدون تأثير)
            ])->default('available')->after('type');

            $table->index('affects_balance_type');
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropIndex(['affects_balance_type']);
            $table->dropColumn('affects_balance_type');
        });
    }
};