<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banned_words', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100)->unique();
            $table->string('language', 5)->default('ar');
            $table->enum('severity', ['low', 'medium', 'high', 'block'])->default('medium');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
            $table->index('severity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banned_words');
    }
};