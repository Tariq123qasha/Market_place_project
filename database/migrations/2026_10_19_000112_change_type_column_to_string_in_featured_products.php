<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('featured_products', function (Blueprint $table) {
            $table->string('type')->default('admin_featured')->change();
        });
    }

    public function down(): void
    {
        Schema::table('featured_products', function (Blueprint $table) {
            // يمكن الرجوع إلى enum إذا لزم
            $table->enum('type', ['admin_featured', 'branch_paid', 'campaign', 'automatic', 'search_priority'])->default('admin_featured')->change();
        });
    }
};