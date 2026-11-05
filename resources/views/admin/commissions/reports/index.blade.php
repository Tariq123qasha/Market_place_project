@extends('layouts.app')
@section('title', 'تقرير العمولات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-file-invoice-dollar text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تقرير العمولات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> ملخص العمولات والطلبات</p>
                    </div>
                </div>
                <a href="{{ route('admin.commissions.reports.export', request()->query()) }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                          bg-white hover:bg-slate-50 text-slate-900 font-bold text-xs sm:text-sm rounded-xl
                          shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-file-export text-xs text-indigo-600 group-hover:translate-x-1 transition-transform"></i>
                    <span>تصدير CSV</span>
                </a>
            </div>
        </div>

        {{-- ═══ ملخص الإحصائيات ═══ --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                        <i class="fas fa-coins text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-bold">إجمالي العمولات</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ number_format($summary['total_commissions'], 2) }} <span class="text-xs text-slate-500 font-normal">ر.س</span></p>
            </div>
            
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-shopping-bag text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-bold">عدد الطلبات</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['total_orders'] }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                        <i class="fas fa-percentage text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-bold">متوسط النسبة</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['average_rate'], 2) }}%</p>
            </div>
        </div>

        {{-- ═══ فلترة ═══ --}}
        <form class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-end">
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">من تاريخ</label>
                    <input type="date" name="date_from" value="{{ request('date_from', now()->startOfMonth()->format('Y-m-d')) }}" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all" dir="ltr">
                </div>
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                    <input type="date" name="date_to" value="{{ request('date_to', now()->endOfMonth()->format('Y-m-d')) }}" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all" dir="ltr">
                </div>
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">الفرع</label>
                    <select name="branch_id" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                        <option value="">كل الفروع</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->user->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="w-full min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all duration-200">
                    <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                </button>
            </div>
        </form>

        {{-- ═══ جدول العمولات ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الطلب الفرعي</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النسبة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($commissions as $commission)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5 font-mono text-xs text-indigo-700 bg-indigo-50/50 rounded-lg inline-block mt-2 ms-5">{{ $commission->sub_order_id }}</td>
                            <td class="px-5 py-3.5 text-sm text-slate-800 font-medium">{{ $commission->branch->user->full_name ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $commission->commission_type }}</td>
                            <td class="px-5 py-3.5 text-center text-sm text-slate-700 tabular-nums">{{ $commission->commission_rate }}%</td>
                            <td class="px-5 py-3.5 text-end font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($commission->commission_amount, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></td>
                            <td class="px-5 py-3.5 text-center">
                                @if($commission->status === 'collected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> محصلة</span>
                                @elseif($commission->status === 'reversed')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> معكوسة</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> جزئية</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-end text-xs text-slate-500 tabular-nums">{{ $commission->created_at->format('Y-m-d') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="p-12 text-center text-slate-500 font-bold text-sm">لا توجد بيانات</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- بطاقات الموبايل --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($commissions as $commission)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono text-xs text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg inline-block mb-1">{{ $commission->sub_order_id }}</span>
                            <p class="font-bold text-slate-900 text-sm">{{ $commission->branch->user->full_name ?? '—' }}</p>
                        </div>
                        @if($commission->status === 'collected')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> محصلة</span>
                        @elseif($commission->status === 'reversed')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-rose-500"></span> معكوسة</span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-amber-500"></span> جزئية</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">المبلغ</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs">{{ number_format($commission->commission_amount, 2) }} ر.س</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">النوع / النسبة</p>
                            <p class="font-bold text-slate-800 text-xs">{{ $commission->commission_type }} ({{ $commission->commission_rate }}%)</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-[10px] text-slate-500 border-t border-slate-100 pt-2">
                        <span>التاريخ: {{ $commission->created_at->format('Y-m-d') }}</span>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center text-slate-500 font-bold text-sm">لا توجد بيانات</div>
                @endforelse
            </div>

            @if($commissions->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $commissions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection