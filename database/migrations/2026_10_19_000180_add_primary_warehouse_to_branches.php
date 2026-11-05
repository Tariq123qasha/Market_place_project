<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->foreignId('primary_warehouse_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('warehouses')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign(['primary_warehouse_id']);
            $table->dropColumn('primary_warehouse_id');
        });
    }
};