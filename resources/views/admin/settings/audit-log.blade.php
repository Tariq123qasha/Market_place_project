@extends('layouts.app')
@section('title', 'سجل تغييرات الإعدادات')

@section('content')
@include('admin.settings.partials.arabic-labels')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        @php
            $hasActiveFilters = request()->hasAny(['key', 'days']);
            $totalLogs = method_exists($auditLogs, 'total') ? $auditLogs->total() : $auditLogs->count();
        @endphp

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-history text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight truncate">
                        سجل تغييرات الإعدادات
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-info-circle text-indigo-500 text-[10px]"></i>
                        <span>جميع التعديلات التي تمت على إعدادات المنصة</span>
                        @if($totalLogs > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ number_format($totalLogs) }} تغيير</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.settings.index') }}"
               class="group shrink-0 inline-flex items-center gap-2
                      min-h-[44px] px-4 sm:px-5
                      bg-white hover:bg-slate-50
                      border border-slate-200/70 hover:border-slate-300
                      text-slate-700 font-bold text-xs sm:text-sm
                      rounded-xl
                      shadow-sm hover:shadow-md hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>رجوع للإعدادات</span>
            </a>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             FILTERS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                    <i class="fas fa-sliders-h text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">تصفية السجل</h2>
                @if($hasActiveFilters)
                <span class="relative flex w-2 h-2">
                    <span class="absolute inline-flex w-full h-full rounded-full bg-indigo-400 opacity-75 animate-ping"></span>
                    <span class="relative inline-flex rounded-full w-2 h-2 bg-indigo-400"></span>
                </span>
                @endif
            </div>

            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-key text-slate-400 text-[10px] me-1"></i>
                        المفتاح
                    </label>
                    <input type="text" name="key" value="{{ request('key') }}"
                           placeholder="ابحث عن إعداد..."
                           class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                  text-xs sm:text-sm
                                  border border-slate-200 rounded-xl
                                  bg-slate-50
                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                  outline-none transition-all duration-200">
                </div>

                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="far fa-calendar text-slate-400 text-[10px] me-1"></i>
                        عدد الأيام
                    </label>
                    <input type="number" name="days" value="{{ request('days', 30) }}"
                           placeholder="30"
                           class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                  text-xs sm:text-sm tabular-nums
                                  border border-slate-200 rounded-xl
                                  bg-slate-50
                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                  outline-none transition-all duration-200">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="group flex-1 inline-flex items-center justify-center gap-2
                                   min-h-[44px] px-4
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white font-bold text-xs sm:text-sm rounded-xl
                                   shadow-md shadow-indigo-500/30 hover:shadow-lg
                                   active:scale-95 transition-all duration-200">
                        <i class="fas fa-filter text-xs
                                  group-hover:rotate-12 transition-transform duration-300"></i>
                        <span>تصفية</span>
                    </button>

                    @if($hasActiveFilters)
                    <a href="{{ route('admin.settings.audit-log') }}"
                       title="مسح الفلاتر"
                       aria-label="مسح الفلاتر"
                       class="inline-flex items-center justify-center w-11 h-11
                              bg-slate-100 hover:bg-rose-50
                              border border-slate-200 hover:border-rose-200
                              text-slate-600 hover:text-rose-600
                              rounded-xl active:scale-95
                              transition-all duration-200">
                        <i class="fas fa-times text-xs"></i>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             AUDIT LOG LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            قائمة التغييرات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $auditLogs->count() }} من {{ number_format($totalLogs) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider w-12">#</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">الإعداد</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">القيمة القديمة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">القيمة الجديدة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">بواسطة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">IP</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($auditLogs as $log)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3 text-sm text-slate-500 tabular-nums font-bold">
                                {{ $auditLogs->firstItem() + $loop->index }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                        {{ $arabicLabel($log->setting_key) }}
                                    </p>
                                    <code class="inline-block text-[9px] text-slate-400 font-mono mt-0.5"
                                          dir="ltr">
                                        {{ $log->setting_key }}
                                    </code>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if($log->old_value)
                                <span class="inline-block max-w-[220px] text-[11px] text-rose-700 font-mono
                                             bg-rose-50/70 border border-rose-100
                                             px-2 py-1 rounded-md truncate">
                                    {{ Str::limit($log->old_value, 50) }}
                                </span>
                                @else
                                <span class="text-[10px] text-slate-400 italic">— فارغ —</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block max-w-[220px] text-[11px] text-emerald-700 font-mono
                                             bg-emerald-50/70 border border-emerald-100
                                             px-2 py-1 rounded-md truncate">
                                    {{ Str::limit($log->new_value, 50) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-7 h-7 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600
                                                text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                        {{ mb_substr($log->user?->full_name ?? 'ن', 0, 1) }}
                                    </div>
                                    <span class="text-xs text-slate-700 font-medium truncate">
                                        {{ $log->user?->full_name ?? 'نظام' }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-[11px] text-slate-500 font-mono tabular-nums" dir="ltr">
                                    {{ $log->ip_address }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-[11px] text-slate-600 tabular-nums whitespace-nowrap">
                                    <i class="far fa-clock text-slate-400 text-[9px] me-0.5"></i>
                                    {{ $log->created_at->format('Y-m-d H:i') }}
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-inbox text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-semibold text-sm">
                                    {{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد تغييرات مسجلة' }}
                                </p>
                                <p class="text-slate-500 text-xs mt-1">
                                    {{ $hasActiveFilters ? 'جرّب تعديل الفلاتر' : 'لم يتم تسجيل أي تعديل بعد' }}
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($auditLogs as $log)
                <div class="p-3.5 sm:p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                {{ $arabicLabel($log->setting_key) }}
                            </p>
                            <code class="text-[9px] text-slate-400 font-mono block mt-0.5 truncate"
                                  dir="ltr">
                                {{ $log->setting_key }}
                            </code>
                        </div>
                        <span class="text-[10px] text-slate-500 tabular-nums shrink-0 whitespace-nowrap">
                            <i class="far fa-clock text-[9px] me-0.5"></i>
                            {{ $log->created_at->format('Y-m-d H:i') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-2">
                        @if($log->old_value)
                        <div class="rounded-lg border border-rose-100 bg-rose-50/50 p-2.5">
                            <p class="text-[9px] font-bold text-rose-600 uppercase tracking-wider mb-1 flex items-center gap-1">
                                <i class="fas fa-minus-circle text-[8px]"></i>
                                <span>القيمة القديمة</span>
                            </p>
                            <code class="text-[10px] text-rose-800 font-mono break-all">
                                {{ Str::limit($log->old_value, 50) }}
                            </code>
                        </div>
                        @endif

                        <div class="rounded-lg border border-emerald-100 bg-emerald-50/50 p-2.5">
                            <p class="text-[9px] font-bold text-emerald-600 uppercase tracking-wider mb-1 flex items-center gap-1">
                                <i class="fas fa-plus-circle text-[8px]"></i>
                                <span>القيمة الجديدة</span>
                            </p>
                            <code class="text-[10px] text-emerald-800 font-mono break-all">
                                {{ Str::limit($log->new_value, 50) }}
                            </code>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-dashed border-slate-200">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600
                                        text-white text-[9px] font-bold flex items-center justify-center shrink-0">
                                {{ mb_substr($log->user?->full_name ?? 'ن', 0, 1) }}
                            </div>
                            <span class="text-[11px] text-slate-700 font-medium truncate">
                                {{ $log->user?->full_name ?? 'نظام' }}
                            </span>
                        </div>
                        @if($log->ip_address)
                        <span class="text-[10px] text-slate-500 font-mono tabular-nums shrink-0" dir="ltr">
                            {{ $log->ip_address }}
                        </span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3
                                bg-gradient-to-br from-slate-100 to-slate-200
                                rounded-2xl ring-1 ring-slate-200/50
                                flex items-center justify-center">
                        <i class="fas fa-inbox text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-semibold text-sm">
                        {{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد تغييرات مسجلة' }}
                    </p>
                    <p class="text-slate-500 text-xs mt-1">
                        {{ $hasActiveFilters ? 'جرّب تعديل الفلاتر' : 'لم يتم تسجيل أي تعديل بعد' }}
                    </p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if(method_exists($auditLogs, 'hasPages') && $auditLogs->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $auditLogs->links() }}
            </div>
            @endif
        </div>

    </div>
</div>
@endsection