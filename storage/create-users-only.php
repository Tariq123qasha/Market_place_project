<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

echo "═══════════════════════════════════════════════════\n";
echo "   👥 إنشاء 5 مستخدمين من نوع delivery_agent\n";
echo "═══════════════════════════════════════════════════\n\n";

// ═══════════════════════════════════════════════════════════
// البيانات
// ═══════════════════════════════════════════════════════════
$usersData = [
    ['محمد',  'أحمد علي'],
    ['خالد',  'سعيد محمد'],
    ['يوسف',  'عبدالله'],
    ['عمر',   'إبراهيم'],
    ['أحمد',  'ناصر'],
];

// ═══════════════════════════════════════════════════════════
// مولّدات فريدة
// ═══════════════════════════════════════════════════════════
function uniqueEmail(int $offset): string
{
    for ($i = 0; $i < 50; $i++) {
        $email = 'agent_' . time() . '_' . $offset . '_' . random_int(1, 9999) . '@test.com';
        if (!User::where('email', $email)->exists()) {
            return $email;
        }
    }
    return 'agent_' . uniqid() . '@test.com';
}

function uniquePhone(int $offset): string
{
    for ($i = 0; $i < 50; $i++) {
        $phone = '05' . str_pad((string) (10000000 + $offset * 1000 + random_int(1, 999)), 8, '0', STR_PAD_LEFT);
        if (!User::where('phone', $phone)->exists()) {
            return $phone;
        }
    }
    return '05' . random_int(10000000, 99999999);
}

// ═══════════════════════════════════════════════════════════
// الإنشاء
// ═══════════════════════════════════════════════════════════
$created = [];

DB::transaction(function () use ($usersData, &$created) {

    foreach ($usersData as $index => $d) {
        $number = $index + 1;
        $email  = uniqueEmail($number);
        $phone  = uniquePhone($number);

        echo "⏳ إنشاء #{$number}: {$d[0]} {$d[1]}...\n";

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

        $created[] = [
            'name'  => $d[0] . ' ' . $d[1],
            'id'    => $user->id,
            'email' => $email,
            'phone' => $phone,
        ];

        echo "   ✅ User ID: {$user->id}\n";
        echo "   📧 {$email}\n";
        echo "   📞 {$phone}\n";
        echo "   🔑 password123\n\n";
    }
});

// ═══════════════════════════════════════════════════════════
// الملخص
// ═══════════════════════════════════════════════════════════
echo "═══════════════════════════════════════════════════\n";
echo "🎉 تم إنشاء " . count($created) . " مستخدمين!\n";
echo "═══════════════════════════════════════════════════\n\n";

foreach ($created as $i => $c) {
    echo ($i + 1) . ". {$c['name']}\n";
    echo "   🆔 ID: {$c['id']}\n";
    echo "   📧 {$c['email']}\n";
    echo "   📞 {$c['phone']}\n";
    echo "   🔑 password123\n\n";
}

echo "═══════════════════════════════════════════════════\n";
