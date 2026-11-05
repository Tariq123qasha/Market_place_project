<?php

use App\Models\User;
use App\Models\DeliveryAgent;
use App\Models\Branch;
use App\Models\ShippingZone;
use App\Models\DeliveryAgentZone;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

echo "═══════════════════════════════════════════════════\n";
echo "   🤖 إنشاء 5 مندوبين (ذكي — يتجنب التكرار)\n";
echo "═══════════════════════════════════════════════════\n\n";

// ═══════════════════════════════════════════════════════════
// 1. جلب بائع نشط
// ═══════════════════════════════════════════════════════════
$branch = Branch::where('status', 'active')->first();

if (!$branch) {
    echo "❌ لا يوجد بائع نشط في قاعدة البيانات!\n";
    return;
}

echo "✅ البائع: " . ($branch->store?->name ?? 'فرع #' . $branch->id) . " (ID: {$branch->id})\n";

$zone = ShippingZone::where('branch_id', $branch->id)
    ->where('is_active', true)
    ->first();

if ($zone) {
    echo "✅ المنطقة: {$zone->name} (ID: {$zone->id})\n";
}
echo "\n";

// ═══════════════════════════════════════════════════════════
// 2. مولّد أرقام فريدة
// ═══════════════════════════════════════════════════════════
function generateEmployeeNumber(): string
{
    $maxAttempts = 100;

    for ($i = 0; $i < $maxAttempts; $i++) {
        $number = 'AGT-' . date('Y') . '-' . str_pad(random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        if (!DeliveryAgent::where('employee_number', $number)->exists()) {
            return $number;
        }
    }

    // Fallback: UUID
    return 'AGT-' . strtoupper(substr(md5(uniqid()), 0, 10));
}

function generateNationalId(): string
{
    $maxAttempts = 100;

    for ($i = 0; $i < $maxAttempts; $i++) {
        $id = (string) random_int(1000000000, 9999999999);

        if (!DeliveryAgent::where('national_id', $id)->exists()) {
            return $id;
        }
    }

    return (string) random_int(1000000000, 9999999999);
}

function generatePhone(int $offset): string
{
    return '050' . str_pad((string) (9000000 + $offset + random_int(1, 999)), 7, '0', STR_PAD_LEFT);
}

function generateEmail(int $offset): string
{
    $maxAttempts = 100;

    for ($i = 0; $i < $maxAttempts; $i++) {
        $email = 'agent_' . time() . '_' . $offset . '_' . random_int(1, 9999) . '@test.com';

        if (!User::where('email', $email)->exists()) {
            return $email;
        }
    }

    return 'agent_' . uniqid() . '@test.com';
}

// ═══════════════════════════════════════════════════════════
// 3. البيانات التجريبية (بدون أرقام ثابتة)
// ═══════════════════════════════════════════════════════════
$agentsData = [
    ['محمد',  'أحمد علي',   'محمد أحمد علي'],
    ['خالد',  'سعيد محمد',  'خالد سعيد محمد'],
    ['يوسف',  'عبدالله',    'يوسف عبدالله'],
    ['عمر',   'إبراهيم',    'عمر إبراهيم'],
    ['أحمد',  'ناصر',       'أحمد ناصر'],
];

// ═══════════════════════════════════════════════════════════
// 4. الإنشاء داخل Transaction
// ═══════════════════════════════════════════════════════════
$created = [];

DB::transaction(function () use ($agentsData, $branch, $zone, &$created) {

    foreach ($agentsData as $index => $d) {
        $number = $index + 1;

        // ✅ توليد أرقام فريدة
        $employeeNumber = generateEmployeeNumber();
        $nationalId     = generateNationalId();
        $phone          = generatePhone($number);
        $email          = generateEmail($number);

        echo "⏳ إنشاء #{$number}: {$d[2]}...\n";

        // ═══ 1. إنشاء المستخدم ═══
        try {
            $user = User::create([
                'first_name'         => $d[0],
                'last_name'          => $d[1],
                'email'              => $email,
                'phone'              => $phone,
                'password'           => Hash::make('password123'),
                'user_type'          => 'delivery_agent',
                'status'             => 'active',
                'email_verified_at'  => now(),
                'phone_verified_at'  => now(),
                'preferred_language' => 'ar',
                'preferred_currency' => 'SAR',
            ]);
        } catch (\Throwable $e) {
            echo "   ❌ فشل إنشاء المستخدم: {$e->getMessage()}\n\n";
            continue;
        }

        // ═══ 2. إنشاء المندوب ═══
        try {
            $agent = DeliveryAgent::create([
                'user_id'   => $user->id,
                'branch_id' => $branch->id,

                'employee_number' => $employeeNumber,
                'full_name'       => $d[2],
                'short_name'      => $d[0],
                'agent_type'      => 'internal',
                'role_level'      => 'standard',
                'status'          => 'active',

                'phone' => $phone,
                'email' => $email,

                'national_id'           => $nationalId,
                'national_id_expiry'    => now()->addYears(5),
                'kyc_status'            => 'pending',
                'security_check_status' => 'pending',

                'presence' => 'offline',
                'workload' => 'unavailable',
                'in_shift' => false,

                'commission_type'  => 'per_task',
                'commission_value' => 15,

                'contract_type'     => 'full_time',
                'contract_start_at' => now(),
                'salary_base'       => 0,

                'hired_at' => now(),

                'vehicle' => [
                    'type'         => 'motorcycle',
                    'make'         => 'Honda',
                    'model'        => 'CBR',
                    'year'         => '2023',
                    'plate_number' => 'ABC-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                    'color'        => 'أبيض',
                ],
            ]);
        } catch (\Throwable $e) {
            // احذف المستخدم لعدم إحداث فراغ
            $user->forceDelete();
            echo "   ❌ فشل إنشاء المندوب: {$e->getMessage()}\n\n";
            continue;
        }

        // ═══ 3. ربط المنطقة + المدن ═══
        if ($zone) {
            $cities = $zone->cities ?? [];
            if (is_string($cities)) {
                $cities = json_decode($cities, true) ?? [];
            }
            $cities = is_array($cities) ? $cities : [];

            // نوّع المدن
            $selectedCities = array_slice($cities, ($number - 1) % max(1, count($cities)), 2);
            if (empty($selectedCities)) {
                $selectedCities = array_slice($cities, 0, 2);
            }

            DeliveryAgentZone::create([
                'agent_id'         => $agent->id,
                'shipping_zone_id' => $zone->id,
                'name'             => $zone->name,
                'zone_type'        => 'shipping_zone',
                'coverage'         => empty($selectedCities) ? [] : ['cities' => $selectedCities],
                'priority'         => 1,
                'is_primary'       => true,
                'is_active'        => true,
                'starts_at'        => now(),
            ]);
        }

        $created[] = [
            'name'  => $d[2],
            'email' => $email,
            'phone' => $phone,
            'user'  => $user->id,
            'agent' => $agent->id,
            'emp'   => $employeeNumber,
        ];

        echo "   ✅ User: {$user->id} | Agent: {$agent->id}\n";
        echo "   📧 {$email}\n";
        echo "   📞 {$phone}\n";
        echo "   🔑 password123\n";
        echo "   📝 {$employeeNumber}\n\n";
    }
});

// ═══════════════════════════════════════════════════════════
// 5. ملخص نهائي
// ═══════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════\n";
echo "🎉 اكتمل! تم إنشاء " . count($created) . " مندوب\n";
echo "═══════════════════════════════════════════════════\n\n";

foreach ($created as $i => $c) {
    echo ($i + 1) . ". {$c['name']}\n";
    echo "   📧 {$c['email']}\n";
    echo "   📞 {$c['phone']}\n";
    echo "   🔑 password123\n";
    echo "   📝 {$c['emp']}\n";
    echo "   🆔 User: {$c['user']} | Agent: {$c['agent']}\n\n";
}

echo "═══════════════════════════════════════════════════\n";
