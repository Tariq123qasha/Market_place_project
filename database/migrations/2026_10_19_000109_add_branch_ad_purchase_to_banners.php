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
    Schema::table('banners', function (Blueprint $table) {
        $table->foreignId('branch_ad_purchase_id')->nullable()->constrained('branch_ad_purchases')->nullOnDelete();
    });
}
};
