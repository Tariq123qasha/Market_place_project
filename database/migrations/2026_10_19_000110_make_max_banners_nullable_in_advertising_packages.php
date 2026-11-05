<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertising_packages', function (Blueprint $table) {
            $table->integer('max_banners')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('advertising_packages', function (Blueprint $table) {
            $table->integer('max_banners')->nullable(false)->change();
        });
    }
};