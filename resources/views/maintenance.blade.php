<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المنصة قيد الصيانة</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="text-center bg-white p-8 rounded-2xl shadow-xl max-w-md mx-4">
        <div class="text-6xl mb-4">🛠️</div>
        <h1 class="text-2xl font-bold text-gray-800 mb-2">المنصة قيد الصيانة</h1>
        <p class="text-gray-600 mb-4">{{ $message ?? 'نقوم بتحديث المنصة، سنعود قريباً!' }}</p>
        <a href="{{ route('login') }}" class="text-indigo-600 hover:underline text-sm">دخول المشرفين</a>
    </div>
</body>
</html>