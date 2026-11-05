<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('report_type', 50);
            $table->string('report_name', 150);
            $table->json('parameters')->nullable();
            $table->enum('frequency', ['daily', 'weekly', 'monthly', 'quarterly']);
            $table->time('scheduled_time');
            $table->unsignedTinyInteger('scheduled_day')->nullable();
            $table->enum('output_format', ['pdf', 'excel', 'csv'])->default('pdf');
            $table->json('email_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_generated_at')->nullable();
            $table->timestamp('next_generation_at')->nullable();
            $table->timestamps();

            $table->index('is_active');
            $table->index('next_generation_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_schedules');
    }
};