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
    Schema::table('advertising_packages', function (Blueprint $table) {
        $table->integer('max_banners')->default(1)->after('max_products');
    });

    Schema::table('branch_ad_purchases', function (Blueprint $table) {
        $table->integer('max_banners')->default(1)->after('products_data');
    });
}

public function down(): void
{
    Schema::table('advertising_packages', function (Blueprint $table) {
        $table->dropColumn('max_banners');
    });

    Schema::table('branch_ad_purchases', function (Blueprint $table) {
        $table->dropColumn('max_banners');
    });
}
};
