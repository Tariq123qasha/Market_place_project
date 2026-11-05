@extends('license.layout')

@section('title', 'النطاق غير مطابق')

@section('content')
<div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">

    {{-- Hero --}}
    <div class="hero-gradient bg-gradient-to-br from-violet-600 via-purple-600 to-fuchsia-700 p-6 sm:p-8 text-center text-white">
        <div class="relative inline-block mb-4">
            <div class="absolute inset-0 rounded-2xl bg-white/30 blur-lg"></div>
            <div class="relative w-16 h-16 sm:w-20 sm:h-20 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas fa-globe text-3xl sm:text-4xl"></i>
            </div>
        </div>
        <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">النطاق غير مطابق</h1>
        <p class="relative text-xs sm:text-sm text-white/90">هذا الترخيص مسجّل لنطاق مختلف</p>
    </div>

    <div class="p-5 sm:p-6 md:p-8">

        {{-- Intro --}}
        <p class="text-center text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
            الترخيص الذي تستخدمه مسجّل لنطاق محدد، ولا يمكن استخدامه على نطاق آخر.
        </p>

        @if(isset($context['licensed_domain']) && isset($context['current_domain']))
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-6">
            {{-- Licensed Domain --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-50 to-teal-50 border border-emerald-200/60 p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-500 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-check text-white text-[10px]"></i>
                    </div>
                    <span class="text-[10px] sm:text-xs font-bold text-emerald-800">النطاق المسجّل</span>
                </div>
                <p class="font-mono text-emerald-900 font-bold text-sm sm:text-base break-all bg-white/60 rounded-lg px-2.5 py-1.5 border border-emerald-200/60" dir="ltr">
                    {{ $context['licensed_domain'] }}
                </p>
            </div>

            {{-- Current Domain --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-50 to-red-50 border border-rose-200/60 p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-7 h-7 rounded-lg bg-rose-500 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-times text-white text-[10px]"></i>
                    </div>
                    <span class="text-[10px] sm:text-xs font-bold text-rose-800">النطاق الحالي</span>
                </div>
                <p class="font-mono text-rose-900 font-bold text-sm sm:text-base break-all bg-white/60 rounded-lg px-2.5 py-1.5 border border-rose-200/60" dir="ltr">
                    {{ $context['current_domain'] }}
                </p>
            </div>
        </div>
        @endif

        {{-- Solutions --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/60 p-4 sm:p-5 mb-6">
            <h3 class="font-bold text-amber-900 mb-3 flex items-center gap-2 text-xs sm:text-sm">
                <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-lightbulb text-white text-[10px]"></i>
                </span>
                الحلول المقترحة
            </h3>
            <ul class="space-y-2.5">
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-arrow-left rtl:rotate-180 text-amber-600 text-[10px] mt-1.5 shrink-0"></i>
                    <span class="text-[11px] sm:text-xs text-amber-900 leading-relaxed">إذا كان هذا نطاقاً جديداً، تواصل مع الدعم للحصول على ترخيص جديد.</span>
                </li>
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-arrow-left rtl:rotate-180 text-amber-600 text-[10px] mt-1.5 shrink-0"></i>
                    <span class="text-[11px] sm:text-xs text-amber-900 leading-relaxed">إذا كنت تستخدم reverse proxy أو CDN، تأكد من تكوينه بشكل صحيح.</span>
                </li>
                <li class="flex gap-2.5 items-start">
                    <i class="fas fa-arrow-left rtl:rotate-180 text-amber-600 text-[10px] mt-1.5 shrink-0"></i>
                    <span class="text-[11px] sm:text-xs text-amber-900 leading-relaxed">إذا قمت بتغيير النطاق مؤخراً، تواصل مع الدعم لتحديث الترخيص.</span>
                </li>
            </ul>
        </div>

        @php
            $email = config('license.support.email', 'support@your-platform.com');
            $subject = urlencode('مشكلة في نطاق الترخيص');
        @endphp
        <a href="mailto:{{ $email }}?subject={{ $subject }}"
           class="block w-full min-h-[52px] px-6 py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] text-center">
            <i class="fas fa-envelope me-2"></i>
            تواصل مع الدعم
        </a>

    </div>
</div>
@endsection