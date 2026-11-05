@extends('layouts.app')
@section('title', 'إدارة المرتجعات - المشرف')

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
                            <i class="fas fa-box-open text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة المرتجعات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>مراجعة وإدارة جميع طلبات الإرجاع</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.returns.reasons') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-cog text-xs"></i> إدارة أسباب الإرجاع
                </a>
            </div>
        </div>

        {{-- Stats --}}
        @include('admin.returns.partials.stats-cards')

        {{-- Filters --}}
        @include('admin.returns.partials.filters')

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الرقم</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتج</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($returns as $return)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3.5">
                                <span class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg">{{ $return->return_number }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-900 text-sm truncate max-w-[200px]">{{ $return->product->name ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-sm text-slate-800">{{ $return->customer->user->full_name ?? '—' }}</td>
                            <td class="px-4 py-3.5 text-sm text-slate-800">{{ $return->branch->user->full_name ?? '—' }}</td>
                            <td class="px-4 py-3.5 text-center">
                                @switch($return->request_type)
                                    @case('return') <span class="inline-flex items-center px-2.5 py-1 bg-sky-100 text-sky-700 rounded-full text-[11px] font-bold">إرجاع</span> @break
                                    @case('replacement') <span class="inline-flex items-center px-2.5 py-1 bg-violet-100 text-violet-700 rounded-full text-[11px] font-bold">استبدال</span> @break
                                    @case('refund_only') <span class="inline-flex items-center px-2.5 py-1 bg-orange-100 text-orange-700 rounded-full text-[11px] font-bold">استرداد فقط</span> @break
                                @endswitch
                            </td>
                            <td class="px-4 py-3.5 text-center">@include('admin.returns.partials.status-badge', ['status' => $return->status])</td>
                            <td class="px-4 py-3.5 text-end font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($return->refund_amount ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></td>
                            <td class="px-4 py-3.5 text-center text-[11px] text-slate-500 tabular-nums">{{ $return->created_at->format('Y-m-d') }}</td>
                            <td class="px-4 py-3.5 text-end">
                                <a href="{{ route('admin.returns.show', $return) }}" title="عرض"
                                   class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-eye text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-inbox text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد طلبات</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($returns as $return)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg inline-block mb-1">{{ $return->return_number }}</span>
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $return->product->name ?? '—' }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $return->customer->user->full_name ?? '—' }}</p>
                        </div>
                        <div class="shrink-0">@include('admin.returns.partials.status-badge', ['status' => $return->status])</div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">الفرع</p>
                            <p class="font-bold text-slate-800 text-xs truncate">{{ $return->branch->user->full_name ?? '—' }}</p>
                        </div>
                        <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-emerald-700 mb-0.5">المبلغ</p>
                            <p class="font-bold text-emerald-700 text-xs tabular-nums">{{ number_format($return->refund_amount ?? 0, 2) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="{{ route('admin.returns.show', $return) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-eye text-[10px]"></i> عرض
                        </a>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-inbox text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد طلبات</p>
                </div>
                @endforelse
            </div>

            @if($returns->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $returns->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection