<?php

namespace App\Services\Delivery;

use App\Enums\UserType;
use App\Models\DeliveryAgent;
use App\Models\DeliveryAgentZone;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeliveryAgentService
{
    // ═══════════════════════════════════════════════════════════════
    // CREATE
    // ═══════════════════════════════════════════════════════════════

    /**
     * إنشاء مندوب جديد مع كل علاقاته.
     */
    public function create(array $data): DeliveryAgent
    {
        return DB::transaction(function () use ($data) {
            // 1. جلب المستخدم
            $user = User::findOrFail($data['user_id']);

            if ($user->deliveryAgent()->exists()) {
                throw new \DomainException('هذا المستخدم مرتبط بمندوب آخر');
            }

            // 2. رفع الملفات أولاً
            $data = $this->handleFileUploads($data);

            // 3. تغيير user_type
            $user->update(['user_type' => UserType::DELIVERY_AGENT->value]);

            // 4. إنشاء المندوب
            $agent = DeliveryAgent::create([
                'user_id'              => $user->id,
                'branch_id'            => $data['branch_id'],
                'employee_number'      => $data['employee_number'],
                'full_name'            => $data['full_name'],
                'short_name'           => $data['short_name'] ?? null,
                'agent_type'           => $data['agent_type'],
                'role_level'           => $data['role_level'] ?? 'standard',
                'primary_warehouse_id' => $data['primary_warehouse_id'] ?? null,
                'status'               => 'active',

                'phone'                => $data['phone'],
                'phone_alternate'      => $data['phone_alternate'] ?? null,
                'whatsapp'             => $data['whatsapp'] ?? null,
                'email'                => $data['email'] ?? null,
                'avatar_url'           => $data['avatar_url'] ?? null,

                'gender'               => $data['gender'] ?? null,
                'birth_date'           => $data['birth_date'] ?? null,
                'nationality'          => $data['nationality'] ?? null,

                'national_id'          => $data['national_id'],
                'national_id_front'    => $data['national_id_front'] ?? null,
                'national_id_back'     => $data['national_id_back'] ?? null,
                'national_id_expiry'   => $data['national_id_expiry'] ?? null,
                'kyc_status'           => 'pending',
                'security_check_status'=> 'pending',

                'driver_license_number' => $data['driver_license_number'] ?? null,
                'driver_license_image'  => $data['driver_license_image'] ?? null,
                'driver_license_expiry' => $data['driver_license_expiry'] ?? null,

                'vehicle'              => $data['vehicle'] ?? null,
                'address_id'           => $data['address_id'] ?? null,
                'home_latitude'        => $data['home_latitude'] ?? null,
                'home_longitude'       => $data['home_longitude'] ?? null,
                'emergency_contact'    => $data['emergency_contact'] ?? null,

                'contract_type'        => $data['contract_type'] ?? 'full_time',
                'contract_start_at'    => $data['contract_start_at'] ?? now(),
                'contract_end_at'      => $data['contract_end_at'] ?? null,
                'salary_base'          => $data['salary_base'] ?? 0,
                'commission_type'      => $data['commission_type'],
                'commission_value'     => $data['commission_value'],

                'bank_name'            => $data['bank_name'] ?? null,
                'bank_iban'            => $data['bank_iban'] ?? null,
                'bank_account_name'    => $data['bank_account_name'] ?? null,
                'bank_swift'           => $data['bank_swift'] ?? null,

                'presence'             => 'offline',
                'workload'             => 'unavailable',
                'hired_at'             => now(),
            ]);

            // 5. تعيين الدور (مع حماية)
            $this->assignRoleSafely($user, 'delivery_agent');

            // 6. ربط مناطق الشحن + المدن المخصصة
            // ✅ الإصلاح الحرج — تمرير zone_cities
            $this->syncShippingZones(
                $agent,
                $data['shipping_zone_ids'] ?? [],
                $data['primary_zone_id']   ?? null,
                $data['zone_cities']       ?? [],   // ✅ مُضاف
            );

            return $agent->fresh([
                'branch.store',
                'shippingZones',
                'user',
                'primaryWarehouse',
            ]);
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // UPDATE
    // ═══════════════════════════════════════════════════════════════

    /**
     * تحديث بيانات مندوب.
     */
    public function update(DeliveryAgent $agent, array $data): DeliveryAgent
    {
        return DB::transaction(function () use ($agent, $data) {
            // 1. رفع الملفات (لو وُجدت)
            $data = $this->handleFileUploads($data, $agent);

            // 2. منع تحديث حقول ثابتة
            unset($data['user_id'], $data['employee_number']);

            // 3. فصل حقول المناطق (لا نُمرّرها لـ $agent->update)
            $shippingZoneIds = $data['shipping_zone_ids'] ?? null;
            $primaryZoneId   = $data['primary_zone_id']   ?? null;
            $zoneCities      = $data['zone_cities']       ?? [];

            unset(
                $data['shipping_zone_ids'],
                $data['primary_zone_id'],
                $data['zone_cities'],
            );

            // 4. تحديث البيانات الأساسية
            $agent->update($data);

            // 5. مزامنة مناطق الشحن (فقط إذا تم تمريرها)
            if ($shippingZoneIds !== null) {
                $this->syncShippingZones(
                    $agent->fresh(),           // نضمن branch_id محدَّث
                    $shippingZoneIds,
                    $primaryZoneId,
                    $zoneCities,               // ✅ مُضاف
                );
            } elseif (!empty($zoneCities)) {
                // حالة خاصة: تم تمرير مدن لكن بدون shipping_zone_ids
                // → نستخدم مناطق المندوب الحالية
                $currentZoneIds = $agent->shippingZones()->pluck('id')->toArray();

                if (!empty($currentZoneIds)) {
                    $this->syncShippingZones(
                        $agent->fresh(),
                        $currentZoneIds,
                        $primaryZoneId,
                        $zoneCities,
                    );
                }
            }

            return $agent->fresh([
                'branch.store',
                'shippingZones',
                'user',
                'primaryWarehouse',
            ]);
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // DELETE
    // ═══════════════════════════════════════════════════════════════

    /**
     * حذف (soft) مندوب.
     */
    public function delete(DeliveryAgent $agent): void
    {
        // 1. منع الحذف إذا له مهام نشطة
        $activeTasks = $agent->tasks()
            ->whereNotIn('status', [
                'delivered',
                'cancelled',
                'returned_to_origin',
            ])
            ->count();

        if ($activeTasks > 0) {
            throw new \DomainException(
                "لا يمكن الحذف — {$activeTasks} مهمة نشطة"
            );
        }

        DB::transaction(function () use ($agent) {
            // 2. فصل مناطق الشحن
            $agent->shippingZones()->detach();

            // 3. إعادة user_type إلى customer
            $user = $agent->user;
            if ($user) {
                $user->update(['user_type' => UserType::CUSTOMER->value]);
                $this->removeRoleSafely($user, 'delivery_agent');
            }

            // 4. Soft delete
            $agent->delete();
        });
    }
    // ═══════════════════════════════════════════════════════════════
// ✅ إحصائيات المندوب
// ═══════════════════════════════════════════════════════════════

/**
 * ✅ تسجيل تسليم ناجح للمندوب.
 *
 * يُحدِّث:
 *  - total_deliveries   ← يزيد بـ 1
 *  - today_completed    ← يزيد بـ 1
 *  - current_load       ← ينقص بـ 1
 *  - last_evaluation_at ← آخر نشاط
 */
public function recordSuccessfulDelivery(\App\Models\DeliveryAgent $agent): void
{
    \DB::transaction(function () use ($agent) {
        // قفل الصف لمنع race conditions
        $fresh = \App\Models\DeliveryAgent::lockForUpdate()->find($agent->id);

        if (!$fresh) {
            \Log::warning('recordSuccessfulDelivery: agent not found', [
                'agent_id' => $agent->id,
            ]);
            return;
        }

        // ✅ تحديث ذرّي
        $fresh->increment('total_deliveries');
        $fresh->increment('today_completed');

        // ✅ تقليل الحمل (بحد أدنى 0)
        if ($fresh->current_load > 0) {
            $fresh->decrement('current_load');
        }

        // ✅ تحديث آخر تقييم
        $fresh->update(['last_evaluation_at' => now()]);

        \Log::info('📊 Agent stats updated', [
            'agent_id'          => $fresh->id,
            'total_deliveries'  => $fresh->total_deliveries,
            'today_completed'   => $fresh->today_completed,
            'current_load'      => $fresh->current_load,
        ]);
    });
}

/**
 * ✅ تسجيل فشل توصيل (لإحصائيات الفشل).
 */
public function recordFailedDelivery(\App\Models\DeliveryAgent $agent, bool $isRto = false): void
{
    \DB::transaction(function () use ($agent, $isRto) {
        $fresh = \App\Models\DeliveryAgent::lockForUpdate()->find($agent->id);

        if (!$fresh) return;

        $fresh->increment('total_failures');

        if ($isRto) {
            $fresh->increment('total_rto');
        }

        // ✅ تقليل الحمل
        if ($fresh->current_load > 0) {
            $fresh->decrement('current_load');
        }

        \Log::info('📊 Agent failure recorded', [
            'agent_id'       => $fresh->id,
            'total_failures' => $fresh->total_failures,
            'total_rto'      => $fresh->total_rto,
        ]);
    });
}
// ═══════════════════════════════════════════════════════════════
// SYNC ZONES (مع دعم المدن المخصصة)
// ═══════════════════════════════════════════════════════════════
    // ═══════════════════════════════════════════════════════════════
    // SYNC ZONES (مع دعم المدن المخصصة)
    // ═══════════════════════════════════════════════════════════════

    /**
     * مزامنة مناطق الشحن (sync كامل).
     *
     * 1. احذف القديمة (غير الموجودة في القائمة الجديدة)
     * 2. أضف/حدّث الجديدة
     * 3. حفظ المدن المخصصة داخل coverage
     * 4. تأكد من وجود منطقة رئيسية واحدة
     *
     * @param  array  $zoneIds      [1, 2, 3]
     * @param  int|null $primaryZoneId
     * @param  array  $zoneCities   [1 => ['الرياض', 'الخرج'], 2 => ['جدة']]
     */
    public function syncShippingZones(
        DeliveryAgent $agent,
        array $zoneIds,
        ?int $primaryZoneId = null,
        array $zoneCities = []
    ): void {
        // ═══════════════════════════════════════════════════════════
        // 1. تنظيف المدخلات
        // ═══════════════════════════════════════════════════════════
        $zoneIds = array_values(array_unique(array_filter(
            array_map('intval', $zoneIds),
            fn ($id) => $id > 0
        )));

        // ═══════════════════════════════════════════════════════════
        // 2. حذف المناطق القديمة غير الموجودة
        // ═══════════════════════════════════════════════════════════
        $deleteQuery = DeliveryAgentZone::where('agent_id', $agent->id);

        if (!empty($zoneIds)) {
            $deleteQuery->whereNotIn('shipping_zone_id', $zoneIds);
        }

        $deleteQuery->delete();

        // إذا لا توجد مناطق جديدة → انتهى
        if (empty($zoneIds)) {
            return;
        }

        // ═══════════════════════════════════════════════════════════
        // 3. جلب كل المناطق مرة واحدة (N+1 → استعلام واحد)
        // ═══════════════════════════════════════════════════════════
        $zones = ShippingZone::whereIn('id', $zoneIds)->get()->keyBy('id');

        // ═══════════════════════════════════════════════════════════
        // 4. التحقق من أن المناطق تتبع الفرع
        // ═══════════════════════════════════════════════════════════
        $branchId = (int) $agent->branch_id;
        $invalid = $zones->filter(
            fn ($zone) => (int) $zone->branch_id !== $branchId
        );

        if ($invalid->isNotEmpty()) {
            throw new \DomainException(
                'بعض مناطق الشحن لا تتبع هذا الفرع: ' .
                $invalid->pluck('id')->implode(', ')
            );
        }

        // ═══════════════════════════════════════════════════════════
        // 5. التحقق من primaryZoneId
        // ═══════════════════════════════════════════════════════════
        if ($primaryZoneId && !in_array((int) $primaryZoneId, $zoneIds, true)) {
            $primaryZoneId = null;
        }
        if (!$primaryZoneId) {
            $primaryZoneId = $zoneIds[0];
        }

        // ═══════════════════════════════════════════════════════════
        // 6. تنظيف zoneCities — keys كـ int + مدن نظيفة
        // ═══════════════════════════════════════════════════════════
        $cleanZoneCities = [];
        foreach ($zoneCities as $zoneId => $cities) {
            $zoneIdInt = (int) $zoneId;

            if (!is_array($cities)) {
                continue;
            }

            $cleaned = array_values(array_unique(array_filter(
                array_map(
                    fn ($c) => is_string($c) ? trim($c) : null,
                    $cities
                ),
                fn ($c) => $c !== null && $c !== ''
            )));

            if (!empty($cleaned)) {
                $cleanZoneCities[$zoneIdInt] = $cleaned;
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 7. Upsert المناطق مع المدن المختارة
        // ═══════════════════════════════════════════════════════════
        foreach ($zoneIds as $index => $zoneId) {
            $zone = $zones->get($zoneId);

            if (!$zone) {
                continue;
            }

            // المدن المختارة لهذه المنطقة
            $selectedCities = $cleanZoneCities[$zoneId] ?? [];

            // بناء coverage
            $coverage = !empty($selectedCities)
                ? ['cities' => $selectedCities]
                : [];

            DeliveryAgentZone::updateOrCreate(
                [
                    'agent_id'         => $agent->id,
                    'shipping_zone_id' => $zoneId,
                ],
                [
                    'name'       => $zone->name,
                    'zone_type'  => 'shipping_zone',
                    'coverage'   => $coverage,
                    'priority'   => $index + 1,
                    'is_primary' => ((int) $primaryZoneId === (int) $zoneId),
                    'is_active'  => true,
                    'starts_at'  => now(),
                ]
            );
        }

        Log::info('Shipping zones synced', [
            'agent_id'   => $agent->id,
            'zone_count' => count($zoneIds),
            'cities_map' => array_map('count', $cleanZoneCities),
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // GET AVAILABLE ZONES
    // ═══════════════════════════════════════════════════════════════

    /**
     * جلب مناطق الشحن المتاحة للفرع.
     */
    public function getAvailableShippingZones(int $branchId): Collection
    {
        return ShippingZone::where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('position')
            ->get();
    }

    /**
     * ✅ جلب المدن المختارة لكل منطقة لمندوب معيّن.
     * يُستخدم في edit.blade.php
     *
     * @return array  [zone_id => ['الرياض', 'الخرج']]
     */
    public function getSelectedCitiesByZone(DeliveryAgent $agent): array
    {
        $result = [];

        $agent->loadMissing('shippingZones');

        foreach ($agent->shippingZones as $zone) {
            $coverage = $zone->pivot->coverage ?? [];

            if (is_string($coverage)) {
                $coverage = json_decode($coverage, true) ?? [];
            }

            if (!is_array($coverage)) {
                $coverage = [];
            }

            $result[$zone->id] = $coverage['cities'] ?? [];
        }

        return $result;
    }

    // ═══════════════════════════════════════════════════════════════
    // FILE UPLOADS (محسَّنة)
    // ═══════════════════════════════════════════════════════════════

    /**
     * رفع الملفات وحذف القديمة + تسجيل كامل.
     */
protected function handleFileUploads(array $data, ?DeliveryAgent $agent = null): array
{
    $fileFields = [
        'avatar'               => 'avatar_url',
        'national_id_front'    => 'national_id_front',
        'national_id_back'     => 'national_id_back',
        'driver_license_image' => 'driver_license_image',
    ];

    foreach ($fileFields as $input => $column) {
        // لا يوجد ملف → تجاهل
        if (!isset($data[$input]) || !($data[$input] instanceof UploadedFile)) {
            unset($data[$input]);
            continue;
        }

        $file = $data[$input];

        // ═══════════════════════════════════════════════════════════
        // 1. التحقق من صلاحية الملف
        // ═══════════════════════════════════════════════════════════
        if (!$file->isValid()) {
            Log::error('Uploaded file is invalid', [
                'input' => $input,
                'error' => $file->getErrorMessage(),
            ]);
            throw new \DomainException("الملف ({$input}) غير صالح");
        }

        // ═══════════════════════════════════════════════════════════
        // 2. ✅ استخرج كل البيانات BEFORE move()
        //    (لأن move() يحذف الملف المؤقت)
        // ═══════════════════════════════════════════════════════════
        try {
            $originalName = $file->getClientOriginalName();
            $mimeType     = $file->getMimeType();
            $size         = $file->getSize();
            $extension    = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        } catch (\Throwable $e) {
            Log::error('Failed to read file metadata', [
                'input' => $input,
                'error' => $e->getMessage(),
            ]);
            throw new \DomainException("فشل قراءة الملف ({$input})");
        }

        // ═══════════════════════════════════════════════════════════
        // 3. احذف الملف القديم
        // ═══════════════════════════════════════════════════════════
        if ($agent && $agent->{$column}) {
            $oldPath = public_path($agent->{$column});
            if (is_file($oldPath)) {
                @unlink($oldPath);

                Log::info('Old file deleted', [
                    'agent_id' => $agent->id,
                    'column'   => $column,
                    'path'     => $agent->{$column},
                ]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 4. احفظ الجديد
        // ═══════════════════════════════════════════════════════════
        try {
            // تأكد من وجود المجلد
            $targetDir = public_path('agent_images');
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }

            // اسم ملف فريد
            $filename = \Illuminate\Support\Str::uuid() . '.' . $extension;

            // انقل الملف
            $file->move($targetDir, $filename);

            // المسار النسبي
            $relativePath = 'agent_images/' . $filename;

            // تحقق من الحفظ
            if (!is_file(public_path($relativePath))) {
                throw new \RuntimeException('الملف غير موجود بعد النقل');
            }

            $data[$column] = $relativePath;

            // ✅ الآن استخدم القيم المحفوظة مُسبقاً (لا تستدعِ $file->getSize())
            Log::info('File uploaded successfully', [
                'input'         => $input,
                'column'        => $column,
                'path'          => $relativePath,
                'original_name' => $originalName,
                'size'          => $size,
                'mime'          => $mimeType,
            ]);

        } catch (\Throwable $e) {
            Log::error('File upload failed', [
                'input'    => $input,
                'error'    => $e->getMessage(),
                'agent_id' => $agent?->id,
            ]);

            throw new \DomainException(
                "فشل رفع الملف ({$input}): " . $e->getMessage()
            );
        }

        // نظّف مفتاح الـ input الأصلي
        if ($input !== $column) {
            unset($data[$input]);
        }
    }

    return $data;
}

    // ═══════════════════════════════════════════════════════════════
    // ROLE HELPERS (Spatie Permission آمن)
    // ═══════════════════════════════════════════════════════════════

    /**
     * إعطاء دور بأمان (يتجاهل الأخطاء إن لم يكن الدور موجوداً).
     */
    protected function assignRoleSafely(User $user, string $role): void
    {
        try {
            if (!$user->hasRole($role)) {
                $user->assignRole($role);

                Log::info('Role assigned', [
                    'user_id' => $user->id,
                    'role'    => $role,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to assign role', [
                'user_id' => $user->id,
                'role'    => $role,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * إزالة دور بأمان.
     */
    protected function removeRoleSafely(User $user, string $role): void
    {
        try {
            if ($user->hasRole($role)) {
                $user->removeRole($role);

                Log::info('Role removed', [
                    'user_id' => $user->id,
                    'role'    => $role,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to remove role', [
                'user_id' => $user->id,
                'role'    => $role,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}