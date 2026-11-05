@extends('license.layout')

@section('title', 'الترخيص غير صالح')

@section('content')
<div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">

    {{-- Hero --}}
    <div class="hero-gradient bg-gradient-to-br from-rose-600 via-red-600 to-red-800 p-6 sm:p-8 text-center text-white">
        <div class="relative inline-block mb-4">
            <div class="absolute inset-0 rounded-2xl bg-white/30 blur-lg"></div>
            <div class="relative w-16 h-16 sm:w-20 sm:h-20 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas fa-times-circle text-3xl sm:text-4xl"></i>
            </div>
        </div>
        <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">الترخيص غير صالح</h1>
        <p class="relative text-xs sm:text-sm text-white/90">لا يمكن التحقق من صحة الترخيص</p>
    </div>

    <div class="p-5 sm:p-6 md:p-8">

        <p class="text-center text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
            المفتاح الذي تستخدمه غير صالح أو تم التلاعب به.
            يُرجى التأكد من المفتاح أو طلب مفتاح جديد من الدعم.
        </p>

        {{-- Reasons --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-50 to-red-50 border border-rose-200/60 p-4 sm:p-5 mb-6">
            <h3 class="font-bold text-rose-900 mb-4 flex items-center gap-2 text-xs sm:text-sm">
                <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-search text-white text-[10px]"></i>
                </span>
                الأسباب المحتملة
            </h3>
            <ul class="space-y-2.5 text-xs sm:text-sm">
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-circle text-rose-400 text-[7px] mt-2 shrink-0"></i>
                    <span class="text-rose-900 leading-relaxed">
                        تم تعديل المفتاح يدوياً في ملف <code class="bg-rose-100 px-1.5 py-0.5 rounded text-[10px] font-mono text-rose-800" dir="ltr">.env</code>
                    </span>
                </li>
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-circle text-rose-400 text-[7px] mt-2 shrink-0"></i>
                    <span class="text-rose-900 leading-relaxed">نسخ المفتاح كان غير مكتمل أو به مسافات زائدة.</span>
                </li>
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-circle text-rose-400 text-[7px] mt-2 shrink-0"></i>
                    <span class="text-rose-900 leading-relaxed">المفتاح لا يخص هذا الإصدار من المنصة.</span>
                </li>
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-circle text-rose-400 text-[7px] mt-2 shrink-0"></i>
                    <span class="text-rose-900 leading-relaxed">
                        مشكلة في ملف <code class="bg-rose-100 px-1.5 py-0.5 rounded text-[10px] font-mono text-rose-800" dir="ltr">public.pem</code>
                        (قد يكون محذوفاً أو تالفاً).
                    </span>
                </li>
            </ul>
        </div>

        {{-- Technical Error --}}
        @if(isset($message) && $message && config('license.show_technical_errors', false))
        <div class="rounded-2xl bg-slate-900 p-4 sm:p-5 mb-6 ring-1 ring-slate-800">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-6 h-6 rounded-md bg-slate-800 flex items-center justify-center shrink-0">
                    <i class="fas fa-terminal text-slate-400 text-[10px]"></i>
                </div>
                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">تفاصيل الخطأ</span>
            </div>
            <pre class="text-[10px] sm:text-xs text-rose-400 overflow-x-auto font-mono leading-relaxed" dir="ltr"><code>{{ $message }}</code></pre>
        </div>
        @endif

        <a href="mailto:{{ config('license.support.email', 'support@your-platform.com') }}?subject={{ urlencode('مشكلة في الترخيص') }}"
           class="block w-full min-h-[52px] px-6 py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] text-center">
            <i class="fas fa-envelope me-2"></i>
            تواصل مع الدعم للحصول على مفتاح جديد
        </a>

    </div>
</div>
@endsection