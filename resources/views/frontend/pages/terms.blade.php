@extends('layouts.app')

@section('title', 'الشروط والأحكام')

@section('content')
@php
    $siteName = $appSettings['general']['site_name'] ?? 'منصتي';
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════ Hero ═══════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-slate-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-file-contract text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold text-white tracking-tight truncate">الشروط والأحكام</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        يُرجى قراءتها بعناية قبل الاستخدام
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════ Intro ═══════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6 md:p-8">
            <div class="flex items-start gap-3 sm:gap-4">
                <div class="shrink-0 w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-md shadow-amber-500/30">
                    <i class="fas fa-exclamation-triangle text-white text-xs sm:text-sm"></i>
                </div>
                <p class="text-slate-600 text-xs sm:text-sm md:text-base leading-relaxed">
                    باستخدامك لمنصة <strong class="text-slate-900 font-bold">{{ $siteName }}</strong>، فإنك توافق على الشروط والأحكام التالية.
                </p>
            </div>
        </div>

        {{-- ═══════ Sections ═══════ --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-5">

            {{-- Section 1 --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-indigo-500/5 transition p-5 sm:p-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md shadow-indigo-500/30 mb-4">
                    <i class="fas fa-user-shield text-white text-sm"></i>
                </div>
                <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 mb-2">الحسابات</h2>
                <p class="text-slate-600 text-[11px] sm:text-xs md:text-sm leading-relaxed">
                    أنت مسؤول عن الحفاظ على سرية حسابك وكلمة المرور الخاصة بك.
                </p>
            </div>

            {{-- Section 2 --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-emerald-500/5 transition p-5 sm:p-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30 mb-4">
                    <i class="fas fa-box-open text-white text-sm"></i>
                </div>
                <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 mb-2">المنتجات والخدمات</h2>
                <p class="text-slate-600 text-[11px] sm:text-xs md:text-sm leading-relaxed">
                    نحن لا نضمن دقة أو اكتمال أي معلومات عن المنتجات المعروضة على المنصة.
                </p>
            </div>

            {{-- Section 3 --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-amber-500/5 transition p-5 sm:p-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-md shadow-amber-500/30 mb-4">
                    <i class="fas fa-credit-card text-white text-sm"></i>
                </div>
                <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 mb-2">الدفع والإلغاء</h2>
                <p class="text-slate-600 text-[11px] sm:text-xs md:text-sm leading-relaxed">
                    يتم تحصيل المدفوعات عبر بوابات دفع آمنة. يمكن إلغاء الطلبات وفقاً لسياسة الإلغاء.
                </p>
            </div>

        </div>

        {{-- ═══════ Footer notice ═══════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 flex items-center gap-3">
            <div class="shrink-0 w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-100 flex items-center justify-center">
                <i class="fas fa-sync-alt text-slate-600 text-xs sm:text-sm"></i>
            </div>
            <p class="text-slate-500 text-[10px] sm:text-xs md:text-sm">
                <i class="fas fa-info-circle text-[9px] me-1"></i>
                نحتفظ بالحق في تحديث هذه الشروط في أي وقت. استمرارك في استخدام منصة {{ $siteName }} يعني موافقتك على التحديثات.
            </p>
        </div>

    </div>
</div>
@endsection