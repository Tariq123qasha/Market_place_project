<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_agents', function (Blueprint $table) {
            $table->id();

            // ═══ الهوية ═══
            $table->foreignId('user_id')->unique()
                  ->constrained('users')->cascadeOnDelete();
            $table->string('employee_number', 50)->unique();
            $table->string('full_name', 150);
            $table->string('short_name', 50)->nullable();
            $table->enum('agent_type', [
                'internal','contractor','part_time','seasonal','reserve'
            ])->default('internal');
            $table->enum('role_level', [
                'junior','standard','senior','lead'
            ])->default('standard');
            $table->foreignId('primary_warehouse_id')->nullable()
                  ->constrained('warehouses')->nullOnDelete();
            $table->enum('status', [
                'active','suspended','on_leave','blacklisted','terminated'
            ])->default('active');

            // ═══ الاتصال ═══
            $table->string('phone', 20);
            $table->string('phone_alternate', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('avatar_url')->nullable();

            // ═══ البيانات الشخصية ═══
            $table->enum('gender', ['male','female'])->nullable();
            $table->date('birth_date')->nullable();
            $table->string('nationality', 50)->nullable();

            // ═══ KYC — الوثائق ═══
            $table->string('national_id', 30)->unique();
            $table->string('national_id_front')->nullable();
            $table->string('national_id_back')->nullable();
            $table->date('national_id_expiry')->nullable();
            $table->enum('kyc_status', [
                'pending','verified','rejected','expired'
            ])->default('pending');
            $table->timestamp('kyc_verified_at')->nullable();
            $table->foreignId('kyc_verified_by')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->text('kyc_notes')->nullable();
            $table->enum('security_check_status', [
                'pending','passed','failed'
            ])->default('pending');

            // ═══ رخصة القيادة ═══
            $table->string('driver_license_number', 50)->nullable();
            $table->string('driver_license_image')->nullable();
            $table->date('driver_license_expiry')->nullable();

            // ═══ المركبة (JSON) ═══
            $table->json('vehicle')->nullable();
            // { type, make, model, year, plate_number, color,
            //   image, registration_number, registration_image,
            //   registration_expiry, insurance_number, insurance_expiry }

            // ═══ العنوان ═══
            $table->foreignId('address_id')->nullable()
                  ->constrained('addresses')->nullOnDelete();
            $table->decimal('home_latitude', 10, 7)->nullable();
            $table->decimal('home_longitude', 10, 7)->nullable();

            // ═══ جهة الاتصال الطارئة (JSON) ═══
            $table->json('emergency_contact')->nullable();

            // ═══ العقد والمالية ═══
            $table->enum('contract_type', [
                'full_time','part_time','freelance'
            ])->nullable();
            $table->date('contract_start_at')->nullable();
            $table->date('contract_end_at')->nullable();
            $table->decimal('salary_base', 12, 2)->nullable();
            $table->enum('commission_type', [
                'per_task','percentage','hybrid'
            ])->default('per_task');
            $table->decimal('commission_value', 10, 2)->default(0);

            // ═══ الحساب البنكي ═══
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_iban', 34)->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->string('bank_swift', 20)->nullable();

            // ═══ مؤشرات الأداء (denormalized) ═══
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('total_deliveries')->default(0);
            $table->unsignedInteger('total_failures')->default(0);
            $table->unsignedInteger('total_rto')->default(0);
            $table->unsignedInteger('current_load')->default(0);
            $table->unsignedInteger('today_completed')->default(0);

            // ═══ الحالة اللحظية (cache) ═══
            $table->enum('presence', ['online','offline'])->default('offline');
            $table->enum('workload', [
                'available','busy','on_task','break','unavailable'
            ])->default('available');
            $table->boolean('in_shift')->default(false);
            $table->foreignId('current_shift_id')->nullable()
                  ->index();
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->timestamp('last_ping_at')->nullable();

            // ═══ إحصاءات شهرية (JSON snapshot) ═══
            $table->json('monthly_snapshots')->nullable();
            // { "2026-01": { total_tasks, success_rate, avg_rating, commission } }

            // ═══ تتبع زمني ═══
            $table->timestamp('hired_at')->nullable();
            $table->timestamp('last_promotion_at')->nullable();
            $table->timestamp('last_evaluation_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            // ═══ الفهارس ═══
            $table->index(['status', 'agent_type']);
            $table->index(['kyc_status', 'status']);
            $table->index(['primary_warehouse_id', 'status']);
            $table->index('rating_avg');
            $table->index(['presence', 'workload', 'in_shift'], 'idx_availability');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_agents');
    }
};