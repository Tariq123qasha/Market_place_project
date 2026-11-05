@extends('layouts.app')
@section('title', 'طلب سحب')
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-6">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 shadow-xl shadow-emerald-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-teal-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-hand-holding-usd text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلب سحب</h1>
                    <p class="text-[10px] sm:text-xs text-emerald-200 mt-0.5">اسحب أرباحك إلى حسابك البنكي أو محفظتك</p>
                </div>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">

            {{-- Balance Summary --}}
            <div class="grid grid-cols-2 gap-2.5 sm:gap-4 mb-5">
                <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 rounded-xl p-3 sm:p-4 border border-indigo-200/60">
                    <p class="text-[10px] sm:text-xs text-indigo-700 font-bold mb-1">الرصيد المتاح</p>
                    <p class="text-xl sm:text-2xl font-bold text-indigo-700 tabular-nums">
                        {{ number_format($wallet->available_balance, 2) }}
                        <span class="text-[10px] font-bold text-indigo-600">ر.س</span>
                    </p>
                </div>
                <div class="bg-gradient-to-br from-amber-50 to-amber-100 rounded-xl p-3 sm:p-4 border border-amber-200/60">
                    <p class="text-[10px] sm:text-xs text-amber-700 font-bold mb-1">الرصيد المعلق</p>
                    <p class="text-xl sm:text-2xl font-bold text-amber-700 tabular-nums">
                        {{ number_format($wallet->pending_balance, 2) }}
                        <span class="text-[10px] font-bold text-amber-600">ر.س</span>
                    </p>
                </div>
            </div>

            <form action="{{ route('wallet.withdraw') }}" method="POST">
                @csrf

                <div class="space-y-5">

                    {{-- Amount --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">
                            <i class="fas fa-money-bill-wave text-emerald-500 text-[10px] me-1.5"></i>
                            مبلغ السحب
                        </label>
                        <div class="relative">
                            <input type="number" name="amount" min="100" step="0.01" required dir="ltr"
                                   class="w-full min-h-[52px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-base sm:text-lg font-bold text-slate-900 text-center tabular-nums focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">
                            <span class="absolute end-4 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold">ر.س</span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 flex items-start gap-1">
                            <i class="fas fa-info-circle text-[9px] text-emerald-500 mt-0.5"></i>
                            <span>الحد الأدنى 100 ريال — رسوم 2% (حد أدنى 5 ريال)</span>
                        </p>
                    </div>

                    {{-- Method --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">
                            <i class="fas fa-university text-indigo-500 text-[10px] me-1.5"></i>
                            طريقة السحب
                        </label>
                        <select name="method"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">
                            <option value="bank_transfer">حوالة بنكية</option>
                            <option value="paypal">PayPal</option>
                            <option value="western_union">Western Union</option>
                            <option value="other">أخرى</option>
                        </select>
                    </div>

                    {{-- Bank Fields --}}
                    <div id="bank_fields" class="space-y-3 pt-2">
                        <input type="text" name="bank_name" placeholder="اسم البنك"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">

                        <input type="text" name="bank_iban" placeholder="رقم الآيبان" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 font-mono tabular-nums focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">

                        <input type="text" name="bank_account_name" placeholder="اسم المستفيد"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">
                    </div>

                    {{-- Submit --}}
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] py-3.5 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm sm:text-base rounded-xl shadow-lg shadow-emerald-500/30 hover:shadow-xl active:scale-[0.98] transition-all">
                        <i class="fas fa-paper-plane text-xs"></i>
                        <span>تقديم طلب السحب</span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
@endsection