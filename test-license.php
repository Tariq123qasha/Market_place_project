<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJjdXN0b21lciI6Ilx1MDYzNFx1MDYyNFx1MDY0M1x1MDYyOSBcdTA2MjdcdTA2NDRcdTA2NDFcdTA2MzFcdTA2MjdcdTA2MmEiLCJlbWFpbCI6InRhcmlxMjAzOHFhc2hhQGdtYWlsLmNvbSIsImRvbWFpbiI6IlNob28uZXhhbXBsLmNvbSIsImlzc3VlZF9hdCI6IjIwMjYtMDktMTFUMTc6MzY6MzQrMDA6MDAiLCJleHBpcmVzX2F0IjoiMjAyNy0wOS0xMVQxNzozNjozNCswMDowMCIsImdyYWNlX3BlcmlvZF9lbmRzX2F0IjoiMjAyNy0wOS0xOFQxNzozNjozNCswMDowMCIsInZlcnNpb24iOiJiYXNpYyIsImZlYXR1cmVzIjpbImFsbCJdLCJpc3N1ZXIiOiJZb3VyIFBsYXRmb3JtIiwiaXNzdWVkX2F0X3RpbWVzdGFtcCI6MTc4OTE0ODE5NCwiZXhwaXJlc19hdF90aW1lc3RhbXAiOjE4MjA2ODQxOTQsIm5vdGVzIjpudWxsLCJsaWNlbnNlX2lkIjoiTElDLTdCQkQyQTU1NDlGNjc4MjgifQ.E1X6PemihXeSdOUxl-GnwmZLOLIMb90Skin4eDgJXYg6_DhlfWonPj9Y5WL4kSkc13rcDKGoWSpJ3JzfXmoX5xtW0swJ_hhO9Dp55bZCAZ3ywKfVo9byj4YgQLcqUBq9n_ibm-eAm9oBgMC3yq_PPC_-H_frKMyNWQXGVjFCajTEkuZlPfia9IpQBm8evEOPh2NTBhlAcqvpgL4VQikaSvQ4sYFWMEDX9URWOG4a_yaMQ97mDRhN96GW79w-NOpJM1DxU-9pp0W9b4vaSShiMenq5lM-qrHRIjF64xG25KYiZsLwcOyU0h1nNof6tt1-hlszqV85c_s64SmmUY3Qfg';

$validator = app(\App\Services\License\LicenseValidator::class);

echo "\n";
echo "═══════════════════════════════════════\n";
echo "  اختبار LicenseValidator\n";
echo "═══════════════════════════════════════\n\n";

// 1) اختبار بمطابقة النطاق
try {
    $result = $validator->validate($key, 'Shoo.exampl.com');
    echo "✅ اختبار 1: التحقق بنطاق مطابق\n";
    echo "   • valid:    " . ($result['valid'] ? 'true' : 'false') . "\n";
    echo "   • status:   " . $result['status'] . "\n";
    echo "   • customer: " . $result['payload']['customer'] . "\n";
    echo "   • email:    " . $result['payload']['email'] . "\n";
    echo "   • days:     " . $result['days_until_expiry'] . " يوم\n";
} catch (\Exception $e) {
    echo "❌ اختبار 1 فشل: " . $e->getMessage() . "\n";
}

echo "\n";

// 2) اختبار بنطاق مختلف (يجب أن يفشل)
try {
    $validator->validate($key, 'wrong-domain.com');
    echo "⚠️  اختبار 2: لم يرفض النطاق الخاطئ (خطأ!)\n";
} catch (\App\Exceptions\LicenseException $e) {
    echo "✅ اختبار 2: رفض النطاق الخاطئ بنجاح\n";
    echo "   • type:    " . $e->getErrorType() . "\n";
    echo "   • message: " . $e->getMessage() . "\n";
}

echo "\n";

// 3) اختبار بمفتاح مزيّف (يجب أن يفشل)
try {
    $validator->validate('fake.fake.fake', 'Shoo.exampl.com');
    echo "⚠️  اختبار 3: لم يرفض المفتاح المزيف (خطأ!)\n";
} catch (\App\Exceptions\LicenseException $e) {
    echo "✅ اختبار 3: رفض المفتاح المزيف بنجاح\n";
    echo "   • type:    " . $e->getErrorType() . "\n";
}

echo "\n═══════════════════════════════════════\n";
