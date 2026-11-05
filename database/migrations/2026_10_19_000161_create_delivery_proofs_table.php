<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_proofs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')->unique()
                ->constrained('delivery_tasks')->cascadeOnDelete();

            $table->enum('proof_type', [
                'signature', 'photo', 'otp', 'id_verification', 'qr_scan',
                'neighbor', 'company',
            ]);

            // ═══ التوقيع ═══
            $table->longText('signature_data')->nullable();

            // ═══ الصور (JSON) ═══
            $table->json('photos')->nullable();

            // ═══ OTP ═══
            $table->string('otp_code_hash', 100)->nullable();
            $table->boolean('otp_verified')->default(false);
            $table->timestamp('otp_verified_at')->nullable();

            // ═══ التحقق من الهوية ═══
            $table->string('recipient_name', 150)->nullable();
            $table->string('recipient_id_number', 30)->nullable();
            $table->string('recipient_id_image')->nullable();
            $table->string('recipient_relation', 50)->nullable();

            // ═══ GPS + Time ═══
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('accuracy_m')->nullable();
            $table->timestamp('captured_at')->useCurrent();

            // ═══ الحالة ═══
            $table->enum('status', ['pending', 'verified', 'rejected'])
                ->default('pending');
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // ═══ التكامل ═══
            $table->string('integrity_hash', 64);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_proofs');
    }
};
