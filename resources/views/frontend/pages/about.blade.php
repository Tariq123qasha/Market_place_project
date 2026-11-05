@extends('layouts.app')

@section('title', 'من نحن')

@section('content')
@php
    // جلب الإعدادات من المتغير المشترك عبر View Composer
    $siteName = $appSettings['general']['site_name'] ?? 'منصتي';
    $siteDescription = $appSettings['general']['site_description'] ?? 'منصة تجارة إلكترونية متعددة الفروع';
    $contactEmail = $appSettings['general']['contact_email'] ?? 'info@platform.com';
    $contactPhone = $appSettings['general']['contact_phone'] ?? '+966500000000';
    $contactAddress = $appSettings['general']['contact_address'] ?? 'الرياض، المملكة العربية السعودية';
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════ Hero ═══════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-building text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold text-white tracking-tight truncate">من نحن</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        تعرّف على {{ $siteName }} وقصتنا
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════ Stats ═══════ --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4 md:gap-5">
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-slate-500/5 transition p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
                <div class="shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md shadow-indigo-500/30">
                    <i class="fas fa-calendar-alt text-white text-xs sm:text-sm"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums">2026</div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">سنة التأسيس</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-slate-500/5 transition p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
                <div class="shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30">
                    <i class="fas fa-store text-white text-xs sm:text-sm"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums" dir="ltr">+1000</div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">فرع مسجل</div>
                </div>
            </div>
            <div class="col-span-2 sm:col-span-1 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-slate-500/5 transition p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
                <div class="shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-cyan-500 to-blue-600 flex items-center justify-center shadow-md shadow-cyan-500/30">
                    <i class="fas fa-users text-white text-xs sm:text-sm"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums" dir="ltr">+10K</div>
                    <div class="text-[10px] sm:text-xs text-slate-500 mt-0.5">مشترٍ نشط</div>
                </div>
            </div>
        </div>

        {{-- ═══════ Story ═══════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6 md:p-8">
            <div class="flex items-center gap-2 sm:gap-3 mb-4 sm:mb-5">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md shadow-indigo-500/30">
                    <i class="fas fa-scroll text-white text-xs sm:text-sm"></i>
                </div>
                <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900">قصتنا</h2>
            </div>
            <div class="max-w-none text-slate-600 leading-relaxed space-y-3 sm:space-y-4 text-xs sm:text-sm md:text-base">
                <p>مرحباً بك في <strong class="text-slate-900 font-bold">{{ $siteName }}</strong> - {{ $siteDescription }}.</p>
                <p>نحن نربط بين آلاف الفروع والمشترين في مكان واحد، نوفر تجربة تسوق آمنة وسهلة للجميع.</p>
                <p>تأسست منصتنا في عام 2024 بهدف تمكين التجار من الوصول إلى عملاء جدد وتوفير أفضل المنتجات بأفضل الأسعار، ويقع مقرنا الرئيسي في {{ $contactAddress }}.</p>
            </div>
        </div>

        {{-- ═══════ Values ═══════ --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4 md:gap-5">
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-indigo-500/5 transition p-5 sm:p-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md shadow-indigo-500/30 mb-4">
                    <i class="fas fa-shield-alt text-white text-sm"></i>
                </div>
                <h3 class="text-xs sm:text-sm md:text-base font-bold text-slate-900 mb-1.5">الثقة والأمان</h3>
                <p class="text-[11px] sm:text-xs md:text-sm text-slate-600 leading-relaxed">نوفر بيئة تسوق آمنة مع حماية كاملة لبياناتك ومعاملاتك.</p>
            </div>
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-emerald-500/5 transition p-5 sm:p-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30 mb-4">
                    <i class="fas fa-award text-white text-sm"></i>
                </div>
                <h3 class="text-xs sm:text-sm md:text-base font-bold text-slate-900 mb-1.5">الجودة العالية</h3>
                <p class="text-[11px] sm:text-xs md:text-sm text-slate-600 leading-relaxed">نختار أفضل المنتجات من تجار موثوقين لتقديم تجربة استثنائية.</p>
            </div>
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-amber-500/5 transition p-5 sm:p-6">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-md shadow-amber-500/30 mb-4">
                    <i class="fas fa-bolt text-white text-sm"></i>
                </div>
                <h3 class="text-xs sm:text-sm md:text-base font-bold text-slate-900 mb-1.5">السرعة والسهولة</h3>
                <p class="text-[11px] sm:text-xs md:text-sm text-slate-600 leading-relaxed">تسوق سريع، دفع آمن، وتوصيل في الوقت المحدد.</p>
            </div>
        </div>

        {{-- ═══════ Contact Us ═══════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-headset text-white text-[10px]"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">تواصل معنا</h2>
            </div>
            <div class="p-4 sm:p-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    {{-- Email --}}
                    <a href="mailto:{{ $contactEmail }}"
                       class="group bg-slate-50 border border-slate-200/60 hover:border-sky-300 hover:bg-sky-50 rounded-xl p-3 transition-all active:scale-95">
                        <div class="flex items-center gap-2 mb-1.5">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-sm flex items-center justify-center shrink-0">
                                <i class="fas fa-envelope text-white text-[9px]"></i>
                            </div>
                            <p class="text-[10px] font-bold text-slate-500">البريد الإلكتروني</p>
                        </div>
                        <p class="text-[11px] sm:text-xs font-bold text-slate-900 truncate group-hover:text-sky-700 transition-colors" dir="ltr">
                            {{ $contactEmail }}
                        </p>
                    </a>

                    {{-- Phone --}}
                    <a href="tel:{{ $contactPhone }}"
                       class="group bg-slate-50 border border-slate-200/60 hover:border-emerald-300 hover:bg-emerald-50 rounded-xl p-3 transition-all active:scale-95">
                        <div class="flex items-center gap-2 mb-1.5">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-sm flex items-center justify-center shrink-0">
                                <i class="fas fa-phone text-white text-[9px]"></i>
                            </div>
                            <p class="text-[10px] font-bold text-slate-500">الهاتف</p>
                        </div>
                        <p class="text-[11px] sm:text-xs font-bold text-slate-900 truncate group-hover:text-emerald-700 transition-colors" dir="ltr">
                            {{ $contactPhone }}
                        </p>
                    </a>

                    {{-- Address --}}
                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                        <div class="flex items-center gap-2 mb-1.5">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-sm flex items-center justify-center shrink-0">
                                <i class="fas fa-map-marker-alt text-white text-[9px]"></i>
                            </div>
                            <p class="text-[10px] font-bold text-slate-500">العنوان</p>
                        </div>
                        <p class="text-[11px] sm:text-xs font-bold text-slate-900 leading-relaxed">
                            {{ $contactAddress }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection