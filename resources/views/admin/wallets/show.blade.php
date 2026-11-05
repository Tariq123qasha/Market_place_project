@extends('layouts.app')
@section('title', 'تفاصيل المحفظة')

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
                            <i class="fas fa-wallet text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">محفظة {{ $wallet->user->full_name }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>تفاصيل الرصيد والمعاملات</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.wallets.index') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة للمحافظ
                </a>
            </div>
        </div>

        <div class="max-w-5xl mx-auto w-full space-y-4 sm:space-y-6">

            {{-- Stats --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-coins text-emerald-600 text-[10px]"></i></div>
                        <p class="text-[11px] text-slate-500 font-bold">الرصيد المتاح</p>
                    </div>
                    <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ number_format($wallet->available_balance, 2) }} <span class="text-xs text-slate-500 font-normal">ر.س</span></p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center"><i class="fas fa-clock text-amber-600 text-[10px]"></i></div>
                        <p class="text-[11px] text-slate-500 font-bold">الرصيد المعلق</p>
                    </div>
                    <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ number_format($wallet->pending_balance, 2) }} <span class="text-xs text-slate-500 font-normal">ر.س</span></p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center"><i class="fas fa-info text-slate-600 text-[10px]"></i></div>
                        <p class="text-[11px] text-slate-500 font-bold">الحالة</p>
                    </div>
                    @if($wallet->status === 'active')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> {{ $wallet->status }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> {{ $wallet->status }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Manual Actions --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">

                {{-- Credit Form --}}
                <form action="{{ route('admin.wallets.credit', $wallet) }}" method="POST" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    @csrf
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0"><i class="fas fa-plus text-white text-[10px]"></i></div>
                        <h3 class="font-bold text-slate-900 text-sm">إضافة رصيد</h3>
                    </div>
                    <div class="p-4 sm:p-5 space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">المبلغ (ر.س)</label>
                            <input type="number" step="0.01" name="amount" required placeholder="0.00"
                                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">الوصف</label>
                            <input type="text" name="description" required placeholder="سبب الإضافة..."
                                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                        </div>
                        <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-95 transition-all">
                            <i class="fas fa-plus me-1.5 text-xs"></i> إضافة
                        </button>
                    </div>
                </form>

                {{-- Debit Form --}}
                <form action="{{ route('admin.wallets.debit', $wallet) }}" method="POST" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    @csrf
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-rose-50 via-white to-rose-50/30 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0"><i class="fas fa-minus text-white text-[10px]"></i></div>
                        <h3 class="font-bold text-slate-900 text-sm">خصم رصيد</h3>
                    </div>
                    <div class="p-4 sm:p-5 space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">المبلغ (ر.س)</label>
                            <input type="number" step="0.01" name="amount" required placeholder="0.00"
                                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">الوصف</label>
                            <input type="text" name="description" required placeholder="سبب الخصم..."
                                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all">
                        </div>
                        <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all">
                            <i class="fas fa-minus me-1.5 text-xs"></i> خصم
                        </button>
                    </div>
                </form>
            </div>

            {{-- Transactions --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0"><i class="fas fa-history text-white text-xs"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">كشف الحساب</h2>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($transactions as $transaction)
                    <div class="p-4 sm:px-5 flex items-center justify-between gap-3 hover:bg-slate-50/50 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $transaction->amount > 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                <i class="fas {{ $transaction->amount > 0 ? 'fa-arrow-down' : 'fa-arrow-up' }} text-[10px]"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-800 text-sm truncate">{{ $transaction->description ?? $transaction->type }}</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">{{ $transaction->created_at?->format('Y-m-d H:i') }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 font-bold tabular-nums text-sm {{ $transaction->amount > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $transaction->amount > 0 ? '+' : '' }}{{ number_format($transaction->amount, 2) }} <span class="text-[10px] font-normal">ر.س</span>
                        </span>
                    </div>
                    @empty
                    <div class="p-12 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-history text-slate-400 text-xl"></i></div>
                        <p class="text-slate-700 font-bold text-sm">لا توجد معاملات</p>
                    </div>
                    @endforelse
                </div>

                @if($transactions->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $transactions->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection