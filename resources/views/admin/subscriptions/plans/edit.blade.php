@extends('layouts.app')
@section('title', 'تعديل خطة اشتراك')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-edit text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل: {{ $plan->name }}</h1>
                        <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> تحديث بيانات الخطة</p>
                    </div>
                </div>
                <a href="{{ route('admin.subscriptions.plans.index') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة
                </a>
            </div>
        </div>

        {{-- Errors --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5"><i class="fas fa-exclamation-triangle text-white text-sm"></i></div>
                <div class="flex-1">
                    <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء:</p>
                    <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        <form action="{{ route('admin.subscriptions.plans.update', $plan) }}" method="POST" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-3xl mx-auto w-full">
            @csrf @method('PUT')
            <div class="p-4 sm:p-5 md:p-6">
                @include('admin.subscriptions.plans._form', ['plan' => $plan])
            </div>
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-sync-alt text-xs"></i> تحديث الخطة
                </button>
                <a href="{{ route('admin.subscriptions.plans.index') }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</a>
            </div>
        </form>
    </div>
</div>
@endsection