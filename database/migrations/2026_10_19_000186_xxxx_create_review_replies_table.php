<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->enum('replier_type', ['branch', 'admin']);
            $table->unsignedBigInteger('replier_id');
            $table->text('content');
            $table->enum('status', ['published', 'hidden', 'deleted'])->default('published');
            $table->timestamps();

            $table->index('review_id');
            $table->index(['replier_type', 'replier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_replies');
    }
};