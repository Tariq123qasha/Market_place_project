@extends('layouts.app')

@section('title', 'قيد المراجعة')

@section('content')
<div class="bg-slate-50/70 min-h-screen flex items-center justify-center px-3 sm:px-5 md:px-6 lg:px-8 py-6 sm:py-8 md:py-10">
    <div class="max-w-md w-full mx-auto space-y-4 sm:space-y-5">

        {{-- Hero — Status Card (Bento داكن) --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-6 sm:p-8 text-center">
            {{-- Orbs --}}
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>

            {{-- Dotted pattern --}}
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            {{-- Icon with pulsing glow --}}
            <div class="relative inline-flex mb-5">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60 animate-pulse"></div>
                <div class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas fa-clock text-white text-2xl sm:text-3xl"></i>
                </div>
            </div>

            <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold text-white tracking-tight mb-2">
                حسابك قيد المراجعة
            </h1>
            <p class="relative text-xs sm:text-sm text-amber-100/80 leading-relaxed flex items-center justify-center gap-1.5">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-amber-400"></span>
                </span>
                فريقنا يراجع طلبك حالياً
            </p>
        </div>

        {{-- Message Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
            <p class="text-sm sm:text-base text-slate-600 leading-relaxed text-center">
                شكراً لتسجيلك كفرع في منصتنا. حسابك حالياً قيد المراجعة من قبل فريقنا.
                سنقوم بإشعارك فور الانتهاء من المراجعة.
            </p>
        </div>

        {{-- Info Note (Soft UI) --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-indigo-50 to-cyan-50 border border-indigo-200/60 p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-cyan-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info-circle text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-indigo-900 leading-relaxed">
                    يمكنك تصفح المنصة كعميل حتى تتم الموافقة على حسابك كفرع.
                </p>
            </div>
        </div>

    </div>
</div>
@endsection