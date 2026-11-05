@extends('layouts.app')
@section('title', 'طلبات السحب')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-rose-950 to-slate-900 shadow-xl shadow-rose-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-rose-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-rose-400 to-orange-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-arrow-up text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلبات السحب</h1>
                        <p class="text-[10px] sm:text-xs text-rose-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>مراجعة وإدارة طلبات سحب الأرباح</span>
                            @if($withdrawals->total() > 0)
                            <span class="w-1 h-1 rounded-full bg-rose-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($withdrawals->total()) }} طلب</span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">رقم الطلب</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($withdrawals as $withdrawal)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-[11px] font-bold text-rose-700 bg-rose-50 px-2 py-1 rounded-lg">{{ $withdrawal->withdrawal_number }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center shrink-0 text-slate-500">
                                        <i class="fas fa-store text-xs"></i>
                                    </div>
                                    <span class="font-bold text-slate-900 text-sm truncate">{{ $withdrawal->branch->store->name ?? '—' }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <span class="font-bold text-rose-700 tabular-nums text-sm">{{ number_format($withdrawal->amount, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if(in_array(strtolower($withdrawal->status), ['pending', 'review', 'قيد المراجعة'])) bg-amber-100 text-amber-700
                                    @elseif(in_array(strtolower($withdrawal->status), ['approved', 'completed', 'success', 'مقبول'])) bg-emerald-100 text-emerald-700
                                    @elseif(in_array(strtolower($withdrawal->status), ['rejected', 'failed', 'مرفوض'])) bg-rose-100 text-rose-700
                                    @else bg-slate-100 text-slate-600 @endif">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                    {{ $withdrawal->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <a href="#" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-eye text-[10px]"></i> مراجعة
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-arrow-up text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد طلبات</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($withdrawals as $withdrawal)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10px] font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded inline-block mb-1">{{ $withdrawal->withdrawal_number }}</span>
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $withdrawal->branch->store->name ?? '—' }}</p>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            @if(in_array(strtolower($withdrawal->status), ['pending', 'review', 'قيد المراجعة'])) bg-amber-100 text-amber-700
                            @elseif(in_array(strtolower($withdrawal->status), ['approved', 'completed', 'success', 'مقبول'])) bg-emerald-100 text-emerald-700
                            @elseif(in_array(strtolower($withdrawal->status), ['rejected', 'failed', 'مرفوض'])) bg-rose-100 text-rose-700
                            @else bg-slate-100 text-slate-600 @endif">
                            {{ $withdrawal->status }}
                        </span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center">
                        <span class="text-[10px] text-slate-500">المبلغ</span>
                        <span class="font-bold text-rose-700 tabular-nums text-xs">{{ number_format($withdrawal->amount, 2) }} ر.س</span>
                    </div>
                    <a href="#" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i> مراجعة
                    </a>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-arrow-up text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد طلبات</p>
                </div>
                @endforelse
            </div>

            @if($withdrawals->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $withdrawals->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection