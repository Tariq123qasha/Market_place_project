@extends('layouts.app')
@section('title', 'مناطق الشحن')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8 max-w-5xl">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 shadow-xl shadow-emerald-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-map-marked-alt text-white text-base sm:text-xl"></i></div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">مناطق الشحن</h1>
                        <p class="text-[10px] sm:text-xs text-emerald-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة المناطق الجغرافية للشحن</span>
                            @if($zones->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-emerald-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($zones->total()) }} منطقة</span>
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('branch.shipping.zones.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-emerald-50 text-emerald-700 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all active:scale-95">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                    <span>منطقة جديدة</span>
                </a>
            </div>
        </div>

        <div class="space-y-3 sm:space-y-4">
            @forelse($zones as $zone)
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-md transition-all overflow-hidden">
                <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <h3 class="font-bold text-slate-900 text-sm sm:text-base">{{ $zone->name }}</h3>
                            <span @class([
                                'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold ring-1',
                                'bg-emerald-100 text-emerald-700 ring-emerald-200/50' => $zone->is_active,
                                'bg-slate-100 text-slate-600 ring-slate-200/50' => !$zone->is_active,
                            ])>
                                <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70 {{ $zone->is_active ? 'animate-pulse' : '' }}"></span>
                                <span>{{ $zone->is_active ? 'نشطة' : 'معطلة' }}</span>
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-bold truncate">{{ implode('، ', $zone->cities ?? []) ?: 'كل المدن' }}</p>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
                        <a href="{{ route('branch.shipping.zones.edit', $zone) }}" class="inline-flex items-center justify-center w-9 h-9 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 hover:border-sky-200 rounded-lg active:scale-95 transition-all" title="تعديل">
                            <i class="fas fa-edit text-[10px]"></i>
                        </a>
                        <form action="{{ route('branch.shipping.zones.destroy', $zone) }}" method="POST" onsubmit="return confirm('حذف المنطقة؟')" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all" title="حذف">
                                <i class="fas fa-trash text-[10px]"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-12 text-center">
                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-map-marked-alt text-slate-400 text-2xl"></i></div>
                <p class="text-slate-700 font-bold text-sm">لا توجد مناطق شحن بعد</p>
                <p class="text-slate-500 text-xs mt-1">ابدأ بإنشاء أول منطقة شحن</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection