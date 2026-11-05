<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_agent_zones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agent_id')
                  ->constrained('delivery_agents')->cascadeOnDelete();

            $table->string('name', 100);
            $table->enum('zone_type', [
                'city','district','postal','radius','polygon'
            ]);

            // التغطية (JSON حسب النوع)
            $table->json('coverage');
            // city:    { city: "الرياض" }
            // district:{ districts: ["العليا","الملز"] }
            // postal:  { codes: ["12345"] }
            // radius:  { lat, lng, radius_km }
            // polygon: { points: [[lat,lng], ...] }

            $table->unsignedTinyInteger('priority')->default(1);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'is_active']);
            $table->index(['zone_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_agent_zones');
    }
};