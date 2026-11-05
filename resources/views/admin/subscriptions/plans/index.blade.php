@extends('layouts.app')
@section('title', 'خطط الاشتراك')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-layer-group text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">خطط الاشتراك</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة خطط الاشتراك المتاحة للفروع</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.subscriptions.plans.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> خطة جديدة
                </a>
            </div>
        </div>

        {{-- Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            @forelse($plans as $plan)
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden flex flex-col hover:shadow-lg hover:-translate-y-1 transition-all duration-300">
                <div class="p-5 border-b border-slate-100 flex-1">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="font-bold text-lg text-slate-900">{{ $plan->name }}</h3>
                        @if($plan->is_active)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                        @endif
                    </div>
                    <div class="mb-4">
                        <span class="text-3xl font-bold text-indigo-600 tabular-nums">{{ number_format($plan->price, 2) }}</span>
                        <span class="text-sm text-slate-500 font-medium ms-1">ر.س / {{ $plan->billing_cycle === 'monthly' ? 'شهر' : ($plan->billing_cycle === 'quarterly' ? 'ربع' : 'سنة') }}</span>
                    </div>
                    @if($plan->description)
                        <p class="text-sm text-slate-600 line-clamp-2 mb-4">{{ $plan->description }}</p>
                    @endif
                    @if($plan->commission_discount)
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200/60 rounded-lg text-xs font-bold mt-2">
                            <i class="fas fa-percentage text-[10px]"></i> خصم عمولة: {{ $plan->commission_discount }}%
                        </div>
                    @endif
                </div>
                <div class="px-5 py-3 bg-slate-50 flex items-center justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('admin.subscriptions.plans.edit', $plan) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-200 text-indigo-600 hover:text-indigo-700 hover:bg-indigo-50 rounded-xl text-sm font-bold transition-all shadow-sm">
                        <i class="fas fa-edit text-xs"></i> تعديل
                    </a>
                    <form action="{{ route('admin.subscriptions.plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه الخطة؟')">
                        @csrf @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-200 text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded-xl text-sm font-bold transition-all shadow-sm">
                            <i class="fas fa-trash text-xs"></i> حذف
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="col-span-1 md:col-span-2 lg:col-span-3 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-12 text-center">
                <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-layer-group text-slate-300 text-3xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 mb-2 text-lg">لا توجد خطط</h3>
                <p class="text-slate-500 text-sm mb-6">ابدأ بإضافة خطة اشتراك جديدة للفروع.</p>
                <a href="{{ route('admin.subscriptions.plans.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 transition">
                    <i class="fas fa-plus"></i> إضافة خطة
                </a>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection