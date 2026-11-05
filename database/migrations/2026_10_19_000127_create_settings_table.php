<?php

// database/migrations/2025_01_01_001000_create_settings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'type')) {
                $table->enum('type', ['text', 'textarea', 'image', 'color', 'boolean', 'json'])->default('text');
            }

            if (! Schema::hasColumn('settings', 'description')) {
                $table->string('description', 255)->nullable();
            }

            if (! Schema::hasColumn('settings', 'is_public')) {
                $table->boolean('is_public')->default(false);
            }
        });
    }

    public function down(): void {}
};
