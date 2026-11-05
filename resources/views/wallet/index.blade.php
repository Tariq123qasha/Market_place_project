@extends('layouts.app')
@section('title', 'محفظتي')
@section('content')

<div class="bg-slate-50/70 min-h-screen" x-data="{ showFilters: {{ request()->hasAny(['type','affects_balance_type','date_from','date_to','min_amount','max_amount']) ? 'true' : 'false' }} }">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-wallet text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">محفظتي</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">إدارة رصيدك وكشف الحساب</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 shrink-0">
                    <a href="{{ route('wallet.deposit') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/15 hover:bg-white/25 text-white border border-white/20 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all">
                        <i class="fas fa-plus text-[10px]"></i>
                        <span>شحن المحفظة</span>
                    </a>

                    @if(auth()->user()->isBranch() && $wallet->available_balance >= 100)
                    <a href="{{ route('wallet.withdraw') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-100 border border-emerald-400/30 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all">
                        <i class="fas fa-arrow-up text-[10px]"></i>
                        <span>طلب سحب</span>
                    </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">

            {{-- Available (Featured) --}}
            <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-purple-600 shadow-xl shadow-indigo-500/30 p-5 sm:p-6 text-white lg:col-span-2">
                <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-16 -start-16 w-48 h-48 bg-purple-400/20 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px;"></div>

                <div class="relative">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-9 h-9 rounded-lg bg-white/20 backdrop-blur-sm ring-1 ring-white/30 flex items-center justify-center">
                                <i class="fas fa-coins text-white text-xs"></i>
                            </div>
                            <span class="text-[10px] sm:text-xs text-indigo-100 font-bold">الرصيد المتاح</span>
                        </div>
                        <span class="text-[9px] sm:text-[10px] bg-white/20 px-2 py-0.5 rounded-full font-bold">قابل للسحب</span>
                    </div>

                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl sm:text-4xl md:text-5xl font-black tracking-tight tabular-nums">{{ number_format($wallet->available_balance, 2) }}</span>
                        <span class="text-indigo-200 text-sm sm:text-lg font-bold">ر.س</span>
                    </div>

                    <div class="mt-4 pt-4 border-t border-white/20 grid grid-cols-2 gap-3 text-[10px] sm:text-xs">
                        <div>
                            <p class="text-indigo-200 font-bold">إجمالي الإيداعات</p>
                            <p class="font-bold tabular-nums mt-0.5 text-sm sm:text-base">{{ number_format($wallet->total_deposited, 2) }} ر.س</p>
                        </div>
                        <div class="text-end">
                            <p class="text-indigo-200 font-bold">إجمالي المسحوب</p>
                            <p class="font-bold tabular-nums mt-0.5 text-sm sm:text-base">{{ number_format($wallet->total_withdrawn, 2) }} ر.س</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pending --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] sm:text-xs text-slate-500 font-bold">الرصيد المعلّق</span>
                    <div class="w-9 h-9 rounded-lg bg-amber-100 flex items-center justify-center">
                        <i class="fas fa-clock text-amber-600 text-xs"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($wallet->pending_balance, 2) }}</p>
                <p class="text-[10px] sm:text-[11px] text-amber-600 mt-2 flex items-center gap-1.5 font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    أرباح قيد المراجعة
                </p>
            </div>

            {{-- Frozen --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] sm:text-xs text-slate-500 font-bold">الرصيد المجمّد</span>
                    <div class="w-9 h-9 rounded-lg bg-cyan-100 flex items-center justify-center">
                        <i class="fas fa-lock text-cyan-600 text-xs"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($wallet->frozen_balance, 2) }}</p>
                <p class="text-[10px] sm:text-[11px] text-cyan-600 mt-2 flex items-center gap-1.5 font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span>
                    سحوبات قيد المعالجة
                </p>
            </div>
        </div>

        {{-- Secondary Stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
            <div class="bg-white rounded-xl border border-slate-200/70 shadow-sm p-3 sm:p-4">
                <p class="text-[10px] text-slate-500 font-bold mb-1">إجمالي الأرباح</p>
                <p class="text-base sm:text-lg font-bold text-emerald-600 tabular-nums">{{ number_format($wallet->total_earned, 2) }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/70 shadow-sm p-3 sm:p-4">
                <p class="text-[10px] text-slate-500 font-bold mb-1">إجمالي الشراء</p>
                <p class="text-base sm:text-lg font-bold text-rose-600 tabular-nums">{{ number_format($wallet->total_spent, 2) }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/70 shadow-sm p-3 sm:p-4">
                <p class="text-[10px] text-slate-500 font-bold mb-1">حركات المتاح</p>
                <p class="text-base sm:text-lg font-bold text-slate-900 tabular-nums">{{ $countByType['available'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/70 shadow-sm p-3 sm:p-4">
                <p class="text-[10px] text-slate-500 font-bold mb-1">حركات المعلّق</p>
                <p class="text-base sm:text-lg font-bold text-amber-600 tabular-nums">{{ $countByType['pending'] ?? 0 }}</p>
            </div>
        </div>

        {{-- Filters --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <button type="button" @click="showFilters = !showFilters"
                    class="w-full px-4 sm:px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition min-h-[64px]">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-indigo-50 border border-indigo-200/60 flex items-center justify-center shrink-0">
                        <i class="fas fa-filter text-indigo-600 text-xs"></i>
                    </div>
                    <div class="text-start">
                        <h3 class="font-bold text-slate-900 text-xs sm:text-sm">فلترة العمليات</h3>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">تصفية حسب النوع، الرصيد، التاريخ، والمبلغ</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if(request()->hasAny(['type','affects_balance_type','date_from','date_to','min_amount','max_amount']))
                    <span class="hidden sm:inline text-[10px] bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full font-bold">فلاتر مُفعَّلة</span>
                    @endif
                    <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform duration-300" :class="{ 'rotate-180': showFilters }"></i>
                </div>
            </button>

            <div x-show="showFilters" x-collapse class="border-t border-slate-100 bg-slate-50/50">
                <form action="{{ route('wallet.index') }}" method="GET" class="p-4 sm:p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">

                        <div>
                            <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">نوع العملية</label>
                            <select name="type" class="w-full min-h-[44px] px-3 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                                <option value="">كل الأنواع</option>
                                <optgroup label="عام">
                                    <option value="deposit"    @selected(request('type') == 'deposit')>إيداع</option>
                                    <option value="withdrawal" @selected(request('type') == 'withdrawal')>سحب</option>
                                    <option value="refund"     @selected(request('type') == 'refund')>استرداد</option>
                                    <option value="adjustment" @selected(request('type') == 'adjustment')>تسوية</option>
                                    <option value="bonus"      @selected(request('type') == 'bonus')>مكافأة</option>
                                </optgroup>
                                <optgroup label="تجاري">
                                    <option value="spending"        @selected(request('type') == 'spending')>شراء</option>
                                    <option value="earning"         @selected(request('type') == 'earning')>ربح</option>
                                    <option value="earning_release" @selected(request('type') == 'earning_release')>تحرير ربح</option>
                                    <option value="earning_reversal"@selected(request('type') == 'earning_reversal')>عكس ربح</option>
                                </optgroup>
                                <optgroup label="عمولات">
                                    <option value="commission_charge"  @selected(request('type') == 'commission_charge')>عمولة</option>
                                    <option value="commission_refund"  @selected(request('type') == 'commission_refund')>استرداد عمولة</option>
                                    <option value="commission_reversal"@selected(request('type') == 'commission_reversal')>عكس عمولة</option>
                                </optgroup>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">نوع الرصيد المتأثر</label>
                            <select name="affects_balance_type" class="w-full min-h-[44px] px-3 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                                <option value="">كل الأرصدة</option>
                                <option value="available" @selected(request('affects_balance_type') == 'available')>🟢 الرصيد المتاح</option>
                                <option value="pending"   @selected(request('affects_balance_type') == 'pending')>🟡 الرصيد المعلّق</option>
                                <option value="frozen"    @selected(request('affects_balance_type') == 'frozen')>🔵 الرصيد المجمّد</option>
                                <option value="none"      @selected(request('affects_balance_type') == 'none')>⚪ معلوماتي فقط</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">أدنى مبلغ (ر.س)</label>
                            <input type="number" step="0.01" name="min_amount" value="{{ request('min_amount') }}" placeholder="0.00"
                                   class="w-full min-h-[44px] px-3 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm text-slate-900 tabular-nums focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">من تاريخ</label>
                            <input type="date" name="date_from" value="{{ request('date_from') }}" dir="ltr"
                                   class="w-full min-h-[44px] px-3 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm text-slate-900 tabular-nums focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">إلى تاريخ</label>
                            <input type="date" name="date_to" value="{{ request('date_to') }}" dir="ltr"
                                   class="w-full min-h-[44px] px-3 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm text-slate-900 tabular-nums focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">أقصى مبلغ (ر.س)</label>
                            <input type="number" step="0.01" name="max_amount" value="{{ request('max_amount') }}" placeholder="∞"
                                   class="w-full min-h-[44px] px-3 py-2.5 bg-white border-2 border-slate-200 rounded-xl text-sm text-slate-900 tabular-nums focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 mt-5 pt-4 border-t border-slate-200">
                        <button type="submit"
                                class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                            <i class="fas fa-search text-xs"></i>
                            تطبيق الفلاتر
                        </button>

                        @if(request()->hasAny(['type','affects_balance_type','date_from','date_to','min_amount','max_amount']))
                        <a href="{{ route('wallet.index') }}"
                           class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2.5 text-rose-700 hover:bg-rose-50 border border-rose-200/70 text-sm font-bold rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-times text-xs"></i>
                            مسح الفلاتر
                        </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- Transactions --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="px-4 sm:px-6 py-3.5 bg-gradient-to-l from-slate-50 via-white to-slate-50 border-b border-slate-100 flex items-center justify-between gap-3">
                <h3 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-[10px]"></i>
                    </span>
                    كشف الحساب
                </h3>
                <span class="text-[10px] sm:text-xs text-slate-500 font-bold tabular-nums">{{ $transactions->total() }} حركة</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($transactions as $transaction)
                @php
                    $isCredit = $transaction->amount > 0;
                    $balanceType = $transaction->affects_balance_type ?? 'available';
                    $balanceBadge = match ($balanceType) {
                        'available' => ['label' => 'المتاح',  'bg' => 'bg-emerald-50 border-emerald-200 text-emerald-700', 'dot' => '🟢'],
                        'pending'   => ['label' => 'المعلّق', 'bg' => 'bg-amber-50 border-amber-200 text-amber-700',       'dot' => '🟡'],
                        'frozen'    => ['label' => 'المجمّد', 'bg' => 'bg-blue-50 border-blue-200 text-blue-700',          'dot' => '🔵'],
                        'none'      => ['label' => 'معلوماتي','bg' => 'bg-slate-50 border-slate-200 text-slate-600',        'dot' => '⚪'],
                        default     => ['label' => 'عام',     'bg' => 'bg-slate-50 border-slate-200 text-slate-600',        'dot' => '⚪'],
                    };
                    $typeLabel = [
                        'deposit'             => 'إيداع',
                        'withdrawal'          => 'سحب',
                        'refund'              => 'استرداد',
                        'adjustment'          => 'تسوية',
                        'bonus'               => 'مكافأة',
                        'spending'            => 'شراء',
                        'earning'             => 'ربح',
                        'earning_release'     => 'تحرير ربح',
                        'earning_reversal'    => 'عكس ربح',
                        'commission_charge'   => 'عمولة',
                        'commission_refund'   => 'استرداد عمولة',
                        'commission_credit'   => 'استلام عمولة',
                        'commission_reversal' => 'عكس عمولة',
                        'transfer_in'         => 'تحويل وارد',
                        'transfer_out'        => 'تحويل صادر',
                        'return_shipping'     => 'شحن إرجاع',
                        'cod_earning_info'    => 'ربح COD',
                        'cod_collection'      => 'تحصيل COD',
                        'platform_credit'     => 'إيداع المنصة',
                        'platform_debit'      => 'خصم المنصة',
                    ][$transaction->type] ?? $transaction->type;
                @endphp

                <div class="px-4 sm:px-6 py-3.5 sm:py-4 hover:bg-slate-50/60 transition-colors">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4">

                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0
                                        {{ $isCredit ? 'bg-emerald-50 text-emerald-600 border border-emerald-200/60' : 'bg-rose-50 text-rose-600 border border-rose-200/60' }}">
                                <i class="fas {{ $isCredit ? 'fa-arrow-down' : 'fa-arrow-up' }} text-sm"></i>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                        {{ $transaction->description ?? $typeLabel }}
                                    </p>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full border {{ $balanceBadge['bg'] }}">
                                        <span>{{ $balanceBadge['dot'] }}</span>
                                        <span>{{ $balanceBadge['label'] }}</span>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 mt-1 text-[10px] sm:text-xs text-slate-500 font-bold">
                                    <span class="tabular-nums">{{ $transaction->created_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</span>
                                    @if($transaction->transaction_id)
                                    <span class="hidden sm:inline font-mono text-[9px] bg-slate-100 px-1.5 py-0.5 rounded">{{ $transaction->transaction_id }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="text-end sm:text-end flex-shrink-0">
                            <p class="text-base sm:text-lg font-bold tabular-nums {{ $isCredit ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $isCredit ? '+' : '' }}{{ number_format($transaction->amount, 2) }}
                                <span class="text-[10px] font-bold text-slate-500">ر.س</span>
                            </p>

                            @if($balanceType === 'pending')
                            <p class="text-[10px] text-amber-600 tabular-nums mt-0.5 font-bold">🟡 معلق: {{ number_format($transaction->balance_after, 2) }}</p>
                            @elseif($balanceType === 'none')
                            <p class="text-[10px] text-slate-400 mt-0.5 font-bold">⚪ بدون تأثير</p>
                            @else
                            <p class="text-[10px] text-slate-500 tabular-nums mt-0.5 font-bold">🟢 متاح: {{ number_format($transaction->balance_after, 2) }}</p>
                            @endif
                        </div>

                    </div>
                </div>
                @empty
                <div class="px-6 py-16 sm:py-20 text-center">
                    <div class="w-20 h-20 mx-auto bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fas fa-receipt text-indigo-400 text-3xl"></i>
                    </div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-1">
                        {{ request()->hasAny(['type','affects_balance_type','date_from','date_to','min_amount','max_amount'])
                            ? 'لا توجد نتائج مطابقة'
                            : 'لا توجد حركات مالية بعد' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-500 mb-5 max-w-md mx-auto">
                        {{ request()->hasAny(['type','affects_balance_type','date_from','date_to','min_amount','max_amount'])
                            ? 'جرّب تعديل الفلاتر للعثور على النتائج.'
                            : 'ابدأ بشحن محفظتك أو قم بعملية شراء لتظهر الحركات هنا.' }}
                    </p>

                    @if(!request()->hasAny(['type','affects_balance_type','date_from','date_to','min_amount','max_amount']))
                    <a href="{{ route('wallet.deposit') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        شحن المحفظة الآن
                    </a>
                    @endif
                </div>
                @endforelse
            </div>
        </div>

        @if($transactions->hasPages())
        <div class="mt-6">{{ $transactions->withQueryString()->links() }}</div>
        @endif

    </div>
</div>
@endsection