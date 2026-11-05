<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('image_url_desktop', 500)->nullable()->change();
            $table->string('image_url_tablet', 500)->nullable()->change();
            $table->string('image_url_mobile', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('image_url_desktop', 500)->nullable(false)->change();
            $table->string('image_url_tablet', 500)->nullable(false)->change();
            $table->string('image_url_mobile', 500)->nullable(false)->change();
        });
    }
};