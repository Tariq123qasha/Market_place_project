@extends('layouts.app')
@section('title', 'لوحة الدعم - المشرف')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-sky-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-sky-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-headset text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">لوحة الدعم - المشرف</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> نظرة عامة على أداء فريق الدعم وحالة التذاكر</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center"><i class="fas fa-ticket-alt text-indigo-600 text-[10px]"></i></div>
                    <span class="text-[10px] text-slate-500 font-bold">الإجمالي</span>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['total_tickets'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-sky-100 flex items-center justify-center"><i class="fas fa-folder-open text-sky-600 text-[10px]"></i></div>
                    <span class="text-[10px] text-slate-500 font-bold">مفتوحة</span>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-sky-600 tabular-nums">{{ $stats['open_tickets'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center"><i class="fas fa-exclamation-triangle text-rose-600 text-[10px]"></i></div>
                    <span class="text-[10px] text-slate-500 font-bold">عاجلة</span>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-rose-600 tabular-nums">{{ $stats['urgent_tickets'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center"><i class="fas fa-clock text-amber-600 text-[10px]"></i></div>
                    <span class="text-[10px] text-slate-500 font-bold">متأخرة (+24س)</span>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ $stats['late_tickets'] ?? 0 }}</p>
            </div>
        </div>

        {{-- Quick Links --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-bolt text-white text-xs"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">إدارة الدعم السريعة</h2>
            </div>
            <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <a href="{{ route('admin.support.tickets') }}" class="group flex items-center gap-3 p-4 bg-indigo-50 border border-indigo-100 rounded-xl hover:bg-indigo-100 transition-all">
                    <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform"><i class="fas fa-ticket-alt text-indigo-600 text-lg"></i></div>
                    <div>
                        <span class="font-bold text-slate-900 block text-sm">التذاكر</span>
                        <span class="text-[11px] text-slate-500">إدارة جميع التذاكر</span>
                    </div>
                </a>
                <a href="{{ route('admin.support.agents') }}" class="group flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-100 rounded-xl hover:bg-emerald-100 transition-all">
                    <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform"><i class="fas fa-user-tie text-emerald-600 text-lg"></i></div>
                    <div>
                        <span class="font-bold text-slate-900 block text-sm">الموظفون</span>
                        <span class="text-[11px] text-slate-500">فريق الدعم الفني</span>
                    </div>
                </a>
                <a href="{{ route('admin.support.departments') }}" class="group flex items-center gap-3 p-4 bg-purple-50 border border-purple-100 rounded-xl hover:bg-purple-100 transition-all">
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform"><i class="fas fa-layer-group text-purple-600 text-lg"></i></div>
                    <div>
                        <span class="font-bold text-slate-900 block text-sm">الأقسام</span>
                        <span class="text-[11px] text-slate-500">أقسام الدعم</span>
                    </div>
                </a>
            </div>
        </div>

        {{-- Note --}}
        <div class="bg-amber-50 border border-amber-200/60 rounded-2xl p-4 flex items-start gap-3">
            <i class="fas fa-info-circle text-amber-600 mt-0.5"></i>
            <p class="text-xs sm:text-sm text-amber-800 leading-relaxed">التذاكر المتأخرة تحتاج مراجعة فورية لضمان جودة الخدمة. يمكنك متابعتها من صفحة التذاكر.</p>
        </div>

    </div>
</div>
@endsection