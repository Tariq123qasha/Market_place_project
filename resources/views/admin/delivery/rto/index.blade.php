@extends('layouts.app')
@section('title', 'الإرجاع (RTO)')
@section('page-title', 'إدارة RTO')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-orange-950 to-slate-900 shadow-xl shadow-orange-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-orange-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-rose-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-orange-400 to-rose-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-undo-alt text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <div class="flex items-baseline gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-2xl md:text-3xl font-black text-white tracking-tight tabular-nums">{{ $rtos->total() }}</h1>
                        <p class="text-sm sm:text-base text-orange-200 font-bold">حالة RTO</p>
                    </div>
                    <p class="text-[10px] sm:text-xs text-orange-200 mt-1 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>متابعة الطلبات المرتجعة للمستودع</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Table --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- ═══ Desktop Table ═══ --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">رقم RTO</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المهمة</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المندوب</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">السبب</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rtos as $rto)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <span class="font-mono text-[11px] font-bold text-orange-700 bg-orange-50 px-2 py-1 rounded-lg">{{ $rto->rto_number }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-mono text-[11px] text-slate-600 bg-slate-100 px-2 py-1 rounded-lg">{{ $rto->task->task_number ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-bold text-slate-800">{{ $rto->agent->short_name ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs text-slate-700">{{ $rto->reason->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $statusColor = match($rto->status) {
                                        'pending'    => 'gray',
                                        'in_transit' => 'blue',
                                        'received'   => 'indigo',
                                        'inspected'  => 'amber',
                                        'closed'     => 'green',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 text-[11px] font-bold rounded-full ring-1 ring-{{ $statusColor }}-200/60">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                    {{ $rto->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-[11px] text-slate-500 tabular-nums">{{ $rto->created_at->format('Y-m-d') }}</span>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <a href="{{ route('admin.delivery.rto.show', $rto) }}"
                                   class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all"
                                   title="عرض">
                                    <i class="fas fa-eye text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                                    <i class="fas fa-undo-alt text-slate-400 text-2xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد حالات RTO</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ═══ Mobile Cards ═══ --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($rtos as $rto)
                @php
                    $statusColor = match($rto->status) {
                        'pending'    => 'gray',
                        'in_transit' => 'blue',
                        'received'   => 'indigo',
                        'inspected'  => 'amber',
                        'closed'     => 'green',
                    };
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10px] font-bold text-orange-700 bg-orange-50 px-2 py-0.5 rounded inline-block mb-1">{{ $rto->rto_number }}</span>
                            <p class="text-xs text-slate-500">
                                المهمة: <span class="font-mono font-bold text-slate-700">{{ $rto->task->task_number ?? '—' }}</span>
                            </p>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 rounded-full text-[10px] font-bold">
                            {{ $rto->status }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">المندوب</p>
                            <p class="font-bold text-slate-800 text-xs truncate">{{ $rto->agent->short_name ?? '—' }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">التاريخ</p>
                            <p class="font-bold text-slate-800 text-xs tabular-nums">{{ $rto->created_at->format('Y-m-d') }}</p>
                        </div>
                    </div>

                    <div class="bg-amber-50 border border-amber-200/60 rounded-lg p-2.5">
                        <p class="text-[10px] text-amber-700 font-bold mb-0.5">سبب الإرجاع</p>
                        <p class="text-xs text-amber-800 font-bold">{{ $rto->reason->label() }}</p>
                    </div>

                    <a href="{{ route('admin.delivery.rto.show', $rto) }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i> عرض التفاصيل
                    </a>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-undo-alt text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد حالات RTO</p>
                </div>
                @endforelse
            </div>

            {{-- ═══ Pagination ═══ --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $rtos->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection