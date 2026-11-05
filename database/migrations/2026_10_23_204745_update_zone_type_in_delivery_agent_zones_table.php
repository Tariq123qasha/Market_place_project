<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_agent_zones', function (Blueprint $table) {
            // تغيير العمود إلى string ليقبل أي قيمة
            $table->string('zone_type', 50)->change(); 
        });
    }

    public function down(): void
    {
        Schema::table('delivery_agent_zones', function (Blueprint $table) {
            // إذا كان ENUM سابقاً، أعده كما كان (عدله حسب قيمك القديمة)
            // $table->enum('zone_type', ['city', 'radius', 'polygon'])->change();
        });
    }
};