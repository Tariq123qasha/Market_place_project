@extends('license.layout')

@section('title', 'لم يتم تفعيل الترخيص')

@section('content')
<div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">

    {{-- Hero --}}
    <div class="hero-gradient bg-gradient-to-br from-cyan-500 via-blue-600 to-indigo-700 p-6 sm:p-8 text-center text-white">
        <div class="relative inline-block mb-4">
            <div class="absolute inset-0 rounded-2xl bg-white/30 blur-lg"></div>
            <div class="relative w-16 h-16 sm:w-20 sm:h-20 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas fa-key text-3xl sm:text-4xl"></i>
            </div>
        </div>
        <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">لم يتم تفعيل الترخيص</h1>
        <p class="relative text-xs sm:text-sm text-white/90">المنصة جاهزة، لكن تحتاج إلى مفتاح ترخيص صالح</p>
    </div>

    <div class="p-5 sm:p-6 md:p-8">

        <p class="text-center text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
            يبدو أن هذه النسخة من المنصة لم يتم تفعيلها بعد.
            لتفعيلها، تحتاج إلى مفتاح ترخيص صالح من فريق الدعم.
        </p>

        {{-- Activation Steps --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-cyan-50 to-blue-50 border border-cyan-200/60 p-4 sm:p-5 mb-6">
            <h3 class="font-bold text-cyan-900 mb-4 flex items-center gap-2 text-xs sm:text-sm">
                <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-[10px]"></i>
                </span>
                كيفية التفعيل
            </h3>
            <ol class="space-y-3">
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-cyan-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-cyan-500/30 tabular-nums">1</span>
                    <span class="text-[11px] sm:text-xs text-cyan-900 pt-1 leading-relaxed">احصل على مفتاح الترخيص من فريق الدعم.</span>
                </li>
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-cyan-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-cyan-500/30 tabular-nums">2</span>
                    <div class="text-[11px] sm:text-xs text-cyan-900 pt-1 leading-relaxed">
                        افتح ملف <code class="bg-cyan-100 px-1.5 py-0.5 rounded text-[10px] font-mono text-cyan-800" dir="ltr">.env</code> في جذر المشروع.
                    </div>
                </li>
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-cyan-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-cyan-500/30 tabular-nums">3</span>
                    <div class="text-[11px] sm:text-xs text-cyan-900 pt-1 leading-relaxed w-full">
                        أضف السطر التالي:
                        <pre class="bg-slate-900 text-emerald-400 p-2.5 sm:p-3 rounded-lg mt-2 text-[10px] overflow-x-auto font-mono" dir="ltr"><code>LICENSE_KEY=eyJ0eXAiOiJKV1QiLCJhbGc...</code></pre>
                    </div>
                </li>
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-cyan-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-cyan-500/30 tabular-nums">4</span>
                    <div class="text-[11px] sm:text-xs text-cyan-900 pt-1 leading-relaxed w-full">
                        شغّل الأمر:
                        <pre class="bg-slate-900 text-emerald-400 p-2.5 sm:p-3 rounded-lg mt-2 text-[10px] overflow-x-auto font-mono" dir="ltr"><code>php artisan config:clear</code></pre>
                    </div>
                </li>
            </ol>
        </div>

        {{-- Security Warning --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/60 p-4 mb-6">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-amber-900 mb-1 text-xs">تنبيه أمني</p>
                    <p class="text-[10px] sm:text-xs text-amber-800 leading-relaxed">
                        لا تشارك مفتاح الترخيص مع أي جهة غير مصرح لها.
                        كل مفتاح مرتبط بنطاق محدد فقط.
                    </p>
                </div>
            </div>
        </div>

        <a href="mailto:{{ config('license.support.email', 'support@your-platform.com') }}?subject={{ urlencode('طلب مفتاح ترخيص') }}"
           class="block w-full min-h-[52px] px-6 py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] text-center">
            <i class="fas fa-envelope me-2"></i>
            طلب مفتاح ترخيص
        </a>

    </div>
</div>
@endsection