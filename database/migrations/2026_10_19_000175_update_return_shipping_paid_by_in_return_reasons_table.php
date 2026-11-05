<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. إسقاط العمود القديم (لإزالة القيد القديم)
        Schema::table('return_reasons', function (Blueprint $table) {
            $table->dropColumn('return_shipping_paid_by');
        });

        // 2. إضافة العمود الجديد بالقيم التي تريدها
        Schema::table('return_reasons', function (Blueprint $table) {
            $table->enum('return_shipping_paid_by', ['branch', 'customer', 'platform'])
                  ->default('branch')
                  ->after('refund_shipping'); // لتحديد موقعه في الجدول (قد يتم تجاهله في SQLite)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('return_reasons', function (Blueprint $table) {
            $table->dropColumn('return_shipping_paid_by');
        });

        Schema::table('return_reasons', function (Blueprint $table) {
            // القيم القديمة في حال أردت التراجع
            $table->enum('return_shipping_paid_by', ['vendor', 'customer', 'platform'])->default('customer');
        });
    }
};