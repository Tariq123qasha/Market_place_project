{{-- resources/views/admin/settings/partials/_audit-log-table.blade.php --}}
@php
    $hasActiveFilters = request()->hasAny(['key', 'days']);
@endphp

@if($auditLogs->isEmpty())
    <div class="p-8 sm:p-12 text-center">
        <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center">
            <i class="fas fa-inbox text-slate-400 text-xl"></i>
        </div>
        <p class="text-slate-700 font-semibold text-sm">
            {{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد تغييرات مسجلة' }}
        </p>
        <p class="text-slate-500 text-xs mt-1">
            {{ $hasActiveFilters ? 'جرّب تعديل الفلاتر' : 'لم يتم تسجيل أي تعديل بعد' }}
        </p>
    </div>
@else
    {{-- Desktop Table --}}
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase w-12">#</th>
                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">الإعداد</th>
                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">القيمة القديمة</th>
                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">القيمة الجديدة</th>
                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">بواسطة</th>
                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">التاريخ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($auditLogs as $log)
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-4 py-3 text-sm text-slate-500 tabular-nums font-bold">
                        {{ $auditLogs->firstItem() + $loop->index }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                {{ ucwords(str_replace('_', ' ', $log->setting_key)) }}
                            </p>
                            <code class="inline-block text-[9px] text-slate-400 font-mono mt-0.5" dir="ltr">{{ $log->setting_key }}</code>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @if($log->old_value)
                        <span class="inline-block max-w-[220px] text-[11px] text-rose-700 font-mono bg-rose-50/70 border border-rose-100 px-2 py-1 rounded-md truncate">
                            {{ Str::limit($log->old_value, 50) }}
                        </span>
                        @else
                        <span class="text-[10px] text-slate-400 italic">— فارغ —</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-block max-w-[220px] text-[11px] text-emerald-700 font-mono bg-emerald-50/70 border border-emerald-100 px-2 py-1 rounded-md truncate">
                            {{ Str::limit($log->new_value, 50) }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-full bg-indigo-500 text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                {{ mb_substr($log->user?->full_name ?? 'ن', 0, 1) }}
                            </div>
                            <span class="text-xs text-slate-700 font-medium truncate">{{ $log->user?->full_name ?? 'نظام' }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-[11px] text-slate-600 tabular-nums whitespace-nowrap">
                            <i class="far fa-clock text-slate-400 text-[9px] me-0.5"></i>
                            {{ $log->created_at->format('Y-m-d H:i') }}
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="lg:hidden divide-y divide-slate-100">
        @foreach($auditLogs as $log)
        <div class="p-3.5 sm:p-4 space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ ucwords(str_replace('_', ' ', $log->setting_key)) }}</p>
                    <code class="text-[9px] text-slate-400 font-mono block mt-0.5 truncate" dir="ltr">{{ $log->setting_key }}</code>
                </div>
                <span class="text-[10px] text-slate-500 tabular-nums shrink-0 whitespace-nowrap">
                    {{ $log->created_at->format('Y-m-d H:i') }}
                </span>
            </div>
            <div class="grid grid-cols-1 gap-2">
                @if($log->old_value)
                <div class="rounded-lg border border-rose-100 bg-rose-50/50 p-2.5">
                    <p class="text-[9px] font-bold text-rose-600 uppercase mb-1 flex items-center gap-1"><i class="fas fa-minus-circle"></i> القيمة القديمة</p>
                    <code class="text-[10px] text-rose-800 font-mono break-all">{{ Str::limit($log->old_value, 50) }}</code>
                </div>
                @endif
                <div class="rounded-lg border border-emerald-100 bg-emerald-50/50 p-2.5">
                    <p class="text-[9px] font-bold text-emerald-600 uppercase mb-1 flex items-center gap-1"><i class="fas fa-plus-circle"></i> القيمة الجديدة</p>
                    <code class="text-[10px] text-emerald-800 font-mono break-all">{{ Str::limit($log->new_value, 50) }}</code>
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-dashed border-slate-200">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-6 h-6 rounded-full bg-indigo-500 text-white text-[9px] font-bold flex items-center justify-center shrink-0">
                        {{ mb_substr($log->user?->full_name ?? 'ن', 0, 1) }}
                    </div>
                    <span class="text-[11px] text-slate-700 font-medium truncate">{{ $log->user?->full_name ?? 'نظام' }}</span>
                </div>
                @if($log->ip_address)
                <span class="text-[10px] text-slate-500 font-mono tabular-nums shrink-0" dir="ltr">{{ $log->ip_address }}</span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
@endif