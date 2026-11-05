<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banner_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('orders_generated')->default(0);
            $table->decimal('revenue_generated', 12, 2)->default(0.00);

            $table->timestamps();

            $table->unique(['banner_id', 'date']);
            $table->index('banner_id');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_stats');
    }
};