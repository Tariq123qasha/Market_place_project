@extends('license.layout')

@section('title', 'حالة الترخيص')

@section('content')
@php
    $status = $info['status'] ?? 'unknown';
    $statusConfig = match($status) {
        'active' => [
            'gradient' => 'from-emerald-500 via-teal-500 to-emerald-600',
            'icon' => 'fa-check-circle',
            'title' => 'الترخيص نشط',
            'subtitle' => 'المنصة تعمل بشكل طبيعي',
        ],
        'grace' => [
            'gradient' => 'from-amber-500 via-orange-500 to-orange-600',
            'icon' => 'fa-exclamation-triangle',
            'title' => 'الترخيص في فترة السماح',
            'subtitle' => 'يُرجى تجديد الترخيص قريباً',
        ],
        'expired', 'grace_period_ended' => [
            'gradient' => 'from-amber-500 via-orange-500 to-rose-600',
            'icon' => 'fa-clock',
            'title' => 'الترخيص منتهي',
            'subtitle' => 'يجب تجديد الترخيص',
        ],
        'domain_mismatch' => [
            'gradient' => 'from-violet-500 via-purple-500 to-fuchsia-600',
            'icon' => 'fa-globe',
            'title' => 'النطاق غير مطابق',
            'subtitle' => 'الترخيص مسجّل لنطاق آخر',
        ],
        'missing_key' => [
            'gradient' => 'from-cyan-500 via-blue-500 to-indigo-600',
            'icon' => 'fa-key',
            'title' => 'الترخيص مفقود',
            'subtitle' => 'لم يتم تفعيل المنصة بعد',
        ],
        default => [
            'gradient' => 'from-rose-500 via-red-500 to-red-700',
            'icon' => 'fa-times-circle',
            'title' => 'الترخيص غير صالح',
            'subtitle' => 'يُرجى التواصل مع الدعم',
        ],
    };
@endphp

<div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">

    {{-- Hero --}}
    <div class="hero-gradient bg-gradient-to-br {{ $statusConfig['gradient'] }} p-6 sm:p-8 text-center text-white">
        <div class="relative inline-block mb-4">
            <div class="absolute inset-0 rounded-2xl bg-white/30 blur-lg"></div>
            <div class="relative w-16 h-16 sm:w-20 sm:h-20 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas {{ $statusConfig['icon'] }} text-3xl sm:text-4xl"></i>
            </div>
        </div>
        <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">{{ $statusConfig['title'] }}</h1>
        <p class="relative text-xs sm:text-sm text-white/90">{{ $statusConfig['subtitle'] }}</p>
    </div>

    <div class="p-5 sm:p-6 md:p-8">

        @if($info['valid'] ?? false)
        {{-- Info Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 mb-5">
            @if(!empty($info['customer']))
            <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                <p class="text-[10px] text-slate-500 font-bold mb-1">اسم الشركة</p>
                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $info['customer'] }}</p>
            </div>
            @endif

            @if(!empty($info['email']))
            <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                <p class="text-[10px] text-slate-500 font-bold mb-1">البريد الإلكتروني</p>
                <p class="font-bold text-slate-900 text-xs sm:text-sm break-all" dir="ltr">{{ $info['email'] }}</p>
            </div>
            @endif

            @if(!empty($info['domain']))
            <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                <p class="text-[10px] text-slate-500 font-bold mb-1">النطاق المسجّل</p>
                <p class="font-bold text-slate-900 font-mono text-xs sm:text-sm break-all" dir="ltr">{{ $info['domain'] }}</p>
            </div>
            @endif

            @if(!empty($info['license_id']))
            <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                <p class="text-[10px] text-slate-500 font-bold mb-1">معرّف الترخيص</p>
                <p class="font-bold text-slate-900 font-mono text-xs sm:text-sm break-all" dir="ltr">{{ $info['license_id'] }}</p>
            </div>
            @endif

            @if(!empty($info['expires_at']))
            <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                <p class="text-[10px] text-slate-500 font-bold mb-1">تاريخ الانتهاء</p>
                <p class="font-bold text-slate-900 text-xs sm:text-sm tabular-nums" dir="ltr">{{ $info['expires_at'] }}</p>
            </div>
            @endif

            @if(isset($info['days_until_expiry']))
            <div class="bg-gradient-to-br {{ $info['days_until_expiry'] <= 30 ? 'from-amber-50 to-orange-50 border-amber-200/60' : 'from-emerald-50 to-teal-50 border-emerald-200/60' }} rounded-xl p-3 border">
                <p class="text-[10px] text-slate-500 font-bold mb-1">الأيام المتبقية</p>
                <p class="font-bold text-xs sm:text-sm tabular-nums {{ $info['days_until_expiry'] <= 30 ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $info['days_until_expiry'] }} يوم
                </p>
            </div>
            @endif
        </div>

        {{-- Warning: Nearing Expiry --}}
        @if(isset($info['days_until_expiry']) && $info['days_until_expiry'] <= 30 && $info['days_until_expiry'] > 0)
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/60 p-3.5 sm:p-4 mb-4">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-bell text-white text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-amber-900 mb-1 text-xs">تنبيه: الترخيص قارب على الانتهاء</p>
                    <p class="text-[10px] sm:text-xs text-amber-800 leading-relaxed">
                        سيتم إقفال المنصة بعد {{ $info['days_until_expiry'] }} يوم.
                        يُرجى تجديد الترخيص لتجنب توقف الخدمة.
                    </p>
                </div>
            </div>
        </div>
        @endif

        {{-- Grace Period --}}
        @if($info['in_grace_period'] ?? false)
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-50 to-yellow-50 border border-amber-200/60 p-3.5 sm:p-4 mb-4">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-yellow-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-hourglass-half text-white text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-amber-900 mb-1 text-xs">الترخيص في فترة السماح</p>
                    <p class="text-[10px] sm:text-xs text-amber-800 leading-relaxed">
                        انتهى الترخيص الرسمي لكن ما زال بإمكانك استخدام المنصة خلال فترة السماح.
                        يُرجى التجديد فوراً.
                    </p>
                </div>
            </div>
        </div>
        @endif
        @endif

        {{-- Invalid Reason --}}
        @if(!($info['valid'] ?? false))
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4 mb-4">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-xs"></i>
                </div>
                <p class="text-[11px] sm:text-xs text-rose-900 font-bold pt-1">
                    <strong>السبب:</strong> {{ $info['message'] ?? 'غير معروف' }}
                </p>
            </div>
        </div>
        @endif

        {{-- Actions --}}
        <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            <a href="{{ route('license.show') }}"
               class="flex-1 inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs sm:text-sm rounded-xl transition-all active:scale-[0.98]">
                <i class="fas fa-sync-alt text-[10px]"></i>
                تحديث
            </a>
            @if($info['valid'] ?? false)
            <a href="{{ route('home') }}"
               class="flex-1 inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-xs sm:text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98]">
                <i class="fas fa-arrow-left rtl:rotate-180 text-[10px]"></i>
                العودة للمنصة
            </a>
            @else
            <a href="mailto:{{ config('license.support.email', 'support@your-platform.com') }}"
               class="flex-1 inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-xs sm:text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98]">
                <i class="fas fa-envelope text-[10px]"></i>
                تواصل مع الدعم
            </a>
            @endif
        </div>

    </div>
</div>
@endsection