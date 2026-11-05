<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_history', function (Blueprint $table) {
            $table->string('device_fingerprint', 100)
                  ->nullable()
                  ->after('os');
            $table->boolean('is_current_device')
                  ->default(false)
                  ->after('device_fingerprint');

            $table->index(['user_id', 'is_current_device'], 'idx_user_current_device');
        });
    }

    public function down(): void
    {
        Schema::table('login_history', function (Blueprint $table) {
            $table->dropIndex('idx_user_current_device');
            $table->dropColumn(['device_fingerprint', 'is_current_device']);
        });
    }
};