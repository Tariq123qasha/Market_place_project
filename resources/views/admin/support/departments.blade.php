@extends('layouts.app')
@section('title', 'أقسام الدعم')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-violet-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-fuchsia-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-violet-400 to-fuchsia-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-layer-group text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">أقسام الدعم</h1>
                        <p class="text-[10px] sm:text-xs text-violet-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> إدارة تصنيفات وأقسام التذاكر</p>
                    </div>
                </div>
                <a href="{{ route('admin.support.dashboard') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة للوحة
                </a>
            </div>
        </div>

        {{-- Add Form --}}
        <form action="{{ route('admin.support.departments.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 max-w-3xl mx-auto w-full">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">اسم القسم</label>
                    <input type="text" name="name" placeholder="مثال: الدعم الفني" required
                           class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                </div>
                <div class="flex gap-2 w-full">
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">الكود</label>
                        <input type="text" name="code" placeholder="tech" dir="ltr" required
                               class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 outline-none">
                    </div>
                    <button type="submit" class="shrink-0 min-h-[44px] px-4 py-2 mt-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        إضافة
                    </button>
                </div>
            </div>
        </form>

        {{-- List --}}
        <div class="max-w-3xl mx-auto w-full space-y-3">
            @forelse($departments as $dept)
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex items-center justify-between gap-3 hover:shadow-md transition-shadow">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0 text-slate-500">
                        <i class="fas fa-folder text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 text-sm truncate">{{ $dept->name }}</p>
                        <span class="inline-block font-mono text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded mt-0.5">{{ $dept->code }}</span>
                    </div>
                </div>
                <div class="shrink-0">
                    @if($dept->is_active)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> معطل</span>
                    @endif
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-12 text-center">
                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-layer-group text-slate-400 text-2xl"></i></div>
                <p class="text-slate-700 font-bold text-sm">لا توجد أقسام</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection