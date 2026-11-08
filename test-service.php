<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n═══════════════════════════════════════\n";
echo "  اختبار LicenseService\n";
echo "═══════════════════════════════════════\n\n";

$service = app(\App\Services\License\LicenseService::class);

// 1) اختبار getKey
echo "1) المفتاح من .env:\n";
$key = $service->getKey();
echo "   " . ($key ? substr($key, 0, 50) . '...' : '❌ لم يُقرأ') . "\n\n";

// 2) اختبار isValid
echo "2) هل الترخيص صالح؟\n";
echo "   " . ($service->isValid() ? '✅ نعم' : '❌ لا') . "\n\n";

// 3) اختبار getInfo
echo "3) معلومات الترخيص:\n";
$info = $service->getInfo();
if ($info['valid'] ?? false) {
    echo "   • الشركة:  " . $info['customer'] . "\n";
    echo "   • النطاق:  " . $info['domain'] . "\n";
    echo "   • ينتهي:   " . $info['expires_at'] . "\n";
    echo "   • الأيام:   " . $info['days_until_expiry'] . " يوم\n";
    echo "   • المعرّف:  " . $info['license_id'] . "\n";
} else {
    echo "   ❌ غير صالح: " . ($info['message'] ?? '') . "\n";
}
echo "\n";

// 4) اختبار isExpiringSoon
echo "4) هل قريب من الانتهاء؟\n";
echo "   " . ($service->isExpiringSoon(30) ? '⚠️ نعم' : '✅ لا') . "\n\n";

// 5) اختبار الكاش
echo "5) اختبار الكاش:\n";
$start = microtime(true);
$service->check();
$time1 = round((microtime(true) - $start) * 1000, 2);

$start = microtime(true);
$service->check();
$time2 = round((microtime(true) - $start) * 1000, 2);

echo "   • التحقق الأول:    {$time1}ms\n";
echo "   • التحقق من الكاش: {$time2}ms\n";
echo "   • التحسين:         " . round($time1 / max($time2, 0.01), 1) . "x أسرع\n\n";

echo "═══════════════════════════════════════\n";
