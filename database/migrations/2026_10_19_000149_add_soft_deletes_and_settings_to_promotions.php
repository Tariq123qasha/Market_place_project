<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {

            // ✅ SoftDeletes
            if (!Schema::hasColumn('promotions', 'deleted_at')) {
                $table->softDeletes();
            }

            // ✅ Settings (JSON)
            if (!Schema::hasColumn('promotions', 'settings')) {
                $table->json('settings')->nullable();
            }

            // ✅ باقي الحقول الجديدة (تحقق مسبق)
            if (!Schema::hasColumn('promotions', 'exclusive')) {
                $table->boolean('exclusive')->default(false);
            }

            if (!Schema::hasColumn('promotions', 'auto_apply_order')) {
                $table->unsignedInteger('auto_apply_order')->default(0);
            }

            if (!Schema::hasColumn('promotions', 'min_quantity')) {
                $table->unsignedInteger('min_quantity')->nullable();
            }

            if (!Schema::hasColumn('promotions', 'max_quantity')) {
                $table->unsignedInteger('max_quantity')->nullable();
            }

            if (!Schema::hasColumn('promotions', 'max_uses_per_order')) {
                $table->unsignedInteger('max_uses_per_order')->nullable();
            }

            if (!Schema::hasColumn('promotions', 'max_uses_per_product')) {
                $table->unsignedInteger('max_uses_per_product')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn([
                'deleted_at',
                'settings',
                'exclusive',
                'auto_apply_order',
                'min_quantity',
                'max_quantity',
                'max_uses_per_order',
                'max_uses_per_product',
            ]);
        });
    }
};  