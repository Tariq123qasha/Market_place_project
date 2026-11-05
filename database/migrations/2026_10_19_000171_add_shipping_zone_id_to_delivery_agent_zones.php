<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_agent_zones', function (Blueprint $table) {
            // ✅ ربط بمنطقة شحن حقيقية من البائع
            if (!Schema::hasColumn('delivery_agent_zones', 'shipping_zone_id')) {
                $table->foreignId('shipping_zone_id')
                      ->nullable()
                      ->after('agent_id')
                      ->constrained('shipping_zones')
                      ->cascadeOnDelete();

                $table->index(['agent_id', 'shipping_zone_id'], 'idx_agent_shipping_zone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('delivery_agent_zones', function (Blueprint $table) {
            $table->dropForeign(['shipping_zone_id']);
            $table->dropIndex('idx_agent_shipping_zone');
            $table->dropColumn('shipping_zone_id');
        });
    }
};