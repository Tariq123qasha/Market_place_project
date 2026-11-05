@extends('layouts.app')

@section('title', 'اتصل بنا')

@section('content')
@php
    $contactEmail = $appSettings['general']['contact_email'] ?? 'info@platform.com';
    $contactPhone = $appSettings['general']['contact_phone'] ?? '+966 5xxxxxxxx';
    $contactAddress = $appSettings['general']['contact_address'] ?? 'الرياض، المملكة العربية السعودية';
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════ Hero ═══════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-cyan-950 to-slate-900 shadow-xl shadow-cyan-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-cyan-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-blue-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-cyan-400 to-blue-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-envelope text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold text-white tracking-tight truncate">اتصل بنا</h1>
                    <p class="text-[10px] sm:text-xs text-cyan-200 mt-0.5">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        نحن هنا لمساعدتك — تواصل معنا
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 md:gap-6">

            {{-- ═══════ Contact Info ═══════ --}}
            <div class="space-y-3 sm:space-y-4">
                {{-- Phone --}}
                <a href="tel:{{ $contactPhone }}" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-cyan-500/5 transition p-4 sm:p-5 flex items-center gap-3 sm:gap-4 active:scale-[0.98]">
                    <div class="shrink-0 w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-cyan-500 to-blue-600 flex items-center justify-center shadow-md shadow-cyan-500/30">
                        <i class="fas fa-phone text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] sm:text-xs text-slate-500 mb-0.5">اتصل بنا</div>
                        <div class="text-xs sm:text-sm md:text-base font-bold text-slate-900" dir="ltr">{{ $contactPhone }}</div>
                    </div>
                </a>

                {{-- Email --}}
                <a href="mailto:{{ $contactEmail }}" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-indigo-500/5 transition p-4 sm:p-5 flex items-center gap-3 sm:gap-4 active:scale-[0.98]">
                    <div class="shrink-0 w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md shadow-indigo-500/30">
                        <i class="fas fa-envelope text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] sm:text-xs text-slate-500 mb-0.5">البريد الإلكتروني</div>
                        <div class="text-xs sm:text-sm md:text-base font-bold text-slate-900 truncate" dir="ltr">{{ $contactEmail }}</div>
                    </div>
                </a>

                {{-- Address --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-emerald-500/5 transition p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
                    <div class="shrink-0 w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30">
                        <i class="fas fa-map-marker-alt text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] sm:text-xs text-slate-500 mb-0.5">العنوان</div>
                        <div class="text-xs sm:text-sm md:text-base font-bold text-slate-900">{{ $contactAddress }}</div>
                    </div>
                </div>

                {{-- Working hours --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
                    <div class="shrink-0 w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-md shadow-amber-500/30">
                        <i class="fas fa-clock text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[10px] sm:text-xs text-slate-500 mb-0.5">ساعات العمل</div>
                        <div class="text-xs sm:text-sm md:text-base font-bold text-slate-900">الأحد - الخميس · 9ص - 6م</div>
                    </div>
                </div>
            </div>

            {{-- ═══════ Form ═══════ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6 md:p-8">
                <div class="flex items-center gap-2 sm:gap-3 mb-5 sm:mb-6">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-cyan-500 to-blue-600 flex items-center justify-center shadow-md shadow-cyan-500/30">
                        <i class="fas fa-paper-plane text-white text-xs sm:text-sm"></i>
                    </div>
                    <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900">أرسل لنا رسالة</h2>
                </div>

                <form class="space-y-3 sm:space-y-4">
                    <div>
                        <label for="contact-name" class="sr-only">الاسم</label>
                        <input id="contact-name" type="text" placeholder="الاسم" aria-label="الاسم" class="w-full min-h-[48px] px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition">
                    </div>
                    <div>
                        <label for="contact-email" class="sr-only">البريد الإلكتروني</label>
                        <input id="contact-email" type="email" placeholder="البريد الإلكتروني" aria-label="البريد الإلكتروني" dir="ltr" class="w-full min-h-[48px] px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition text-end" style="text-align: right;">
                    </div>
                    <div>
                        <label for="contact-message" class="sr-only">رسالتك</label>
                        <textarea id="contact-message" rows="4" placeholder="رسالتك" aria-label="رسالتك" class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition resize-none"></textarea>
                    </div>
                    <button type="submit" class="w-full min-h-[52px] px-6 py-3 bg-gradient-to-br from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white rounded-xl font-bold text-sm sm:text-base shadow-lg shadow-indigo-500/30 transition active:scale-[0.98]">
                        <i class="fas fa-paper-plane text-xs me-2"></i>
                        إرسال
                    </button>
                </form>
            </div>

        </div>

    </div>
</div>
@endsection