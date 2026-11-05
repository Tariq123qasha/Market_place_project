@extends('layouts.app')
@section('title', 'شحن المحفظة')
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-6">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-wallet text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">شحن المحفظة</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">أضف رصيداً لمحفظتك بسهولة وأمان</p>
                </div>
            </div>

            {{-- Current Balance --}}
            <div class="relative mt-5 pt-4 border-t border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="fas fa-coins text-amber-300 text-sm"></i>
                    <span class="text-[10px] sm:text-xs text-indigo-200 font-bold">الرصيد الحالي</span>
                </div>
                <p class="text-lg sm:text-2xl md:text-3xl font-bold text-white tabular-nums">
                    {{ number_format(auth()->user()->wallet?->available_balance ?? 0, 2) }}
                    <span class="text-xs sm:text-sm text-indigo-200 font-bold">ر.س</span>
                </p>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
            <form action="{{ route('wallet.deposit.submit') }}" method="POST" enctype="multipart/form-data" id="deposit-form">
                @csrf

                <div class="space-y-5 sm:space-y-6">

                    {{-- Amount --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-3">
                            <i class="fas fa-money-bill-wave text-emerald-500 text-[10px] me-1.5"></i>
                            اختر المبلغ
                        </label>

                        <div class="grid grid-cols-4 gap-2 sm:gap-3 mb-3">
                            @foreach([100, 200, 500, 1000] as $value)
                            <button type="button" onclick="setAmount({{ $value }})"
                                    class="group min-h-[48px] py-2.5 px-2 bg-slate-50 hover:bg-indigo-50
                                           border-2 border-slate-200 hover:border-indigo-400 rounded-xl
                                           text-sm sm:text-lg font-bold text-slate-700 hover:text-indigo-700
                                           tabular-nums active:scale-95 transition-all">
                                {{ $value }}
                            </button>
                            @endforeach
                        </div>

                        <div class="relative">
                            <input type="number" name="amount" id="amount" min="50" max="50000" step="0.01"
                                   placeholder="مبلغ مخصص" required dir="ltr"
                                   class="w-full min-h-[52px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl
                                          text-base sm:text-lg font-bold text-slate-900 text-center tabular-nums
                                          placeholder:text-slate-400 placeholder:text-sm placeholder:font-normal
                                          focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white
                                          outline-none transition-all">
                            <span class="absolute end-4 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold">ر.س</span>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px] text-indigo-500"></i>
                            الحد الأدنى 50 ر.س — الأقصى 50,000 ر.س
                        </p>
                    </div>

                    {{-- Payment Method --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-3">
                            <i class="fas fa-credit-card text-indigo-500 text-[10px] me-1.5"></i>
                            طريقة الدفع
                        </label>

                        <div class="space-y-2">
                            <label class="flex items-center gap-3 p-3 sm:p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 hover:border-indigo-300 has-[:checked]:bg-indigo-50/70 has-[:checked]:border-indigo-400 has-[:checked]:shadow-md has-[:checked]:shadow-indigo-500/10 transition-all min-h-[52px]">
                                <input type="radio" name="payment_method" value="card" class="w-4 h-4 accent-indigo-600" checked>
                                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                    <i class="fas fa-credit-card text-white text-xs"></i>
                                </div>
                                <span class="text-xs sm:text-sm font-bold text-slate-800">بطاقة ائتمانية / مدى</span>
                            </label>

                            <label class="flex items-center gap-3 p-3 sm:p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-emerald-50/50 hover:border-emerald-300 has-[:checked]:bg-emerald-50/70 has-[:checked]:border-emerald-400 has-[:checked]:shadow-md has-[:checked]:shadow-emerald-500/10 transition-all min-h-[52px]"
                                   onclick="toggleBankFields(false)">
                                <input type="radio" name="payment_method" value="bank_transfer" class="w-4 h-4 accent-emerald-600">
                                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                                    <i class="fas fa-university text-white text-xs"></i>
                                </div>
                                <span class="text-xs sm:text-sm font-bold text-slate-800">تحويل بنكي (تأكيد يدوي)</span>
                            </label>
                        </div>
                    </div>

                    {{-- Card Fields --}}
                    <div id="card_fields" class="space-y-3 pt-2">
                        <input type="text" name="card_holder_name" placeholder="اسم حامل البطاقة"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">

                        <input type="text" name="card_number" placeholder="رقم البطاقة" maxlength="19" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 font-mono tabular-nums focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">

                        <div class="grid grid-cols-2 gap-3">
                            <input type="text" name="expiry_month" placeholder="MM" maxlength="2" dir="ltr"
                                   class="min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 font-mono tabular-nums text-center focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">

                            <input type="text" name="expiry_year" placeholder="YY" maxlength="2" dir="ltr"
                                   class="min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 font-mono tabular-nums text-center focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        </div>

                        <input type="password" name="cvc" placeholder="CVV" maxlength="4" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 font-mono tabular-nums focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    </div>

                    {{-- Bank Fields --}}
                    <div id="bank_fields" class="hidden space-y-3 pt-2">
                        <input type="text" name="sender_name" placeholder="اسم المحول"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">

                        <input type="text" name="sender_bank" placeholder="البنك"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">

                        <input type="date" name="transfer_date" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 tabular-nums focus:border-emerald-400 focus:ring-4 focus:ring-emerald-500/10 focus:bg-white outline-none transition-all">

                        <input type="file" name="receipt" accept="image/*"
                               class="w-full text-sm text-slate-600 file:me-3 file:min-h-[40px] file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-bold file:cursor-pointer hover:file:bg-emerald-100 transition-all">
                    </div>

                    {{-- Submit --}}
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm sm:text-base rounded-xl shadow-lg shadow-indigo-500/30 hover:shadow-xl active:scale-[0.98] transition-all">
                        <i class="fas fa-arrow-left rtl:rotate-180 text-xs"></i>
                        <span>متابعة الدفع</span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function setAmount(value) {
    document.getElementById('amount').value = value;
}

document.addEventListener('DOMContentLoaded', function () {
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    const cardFields = document.getElementById('card_fields');
    const bankFields = document.getElementById('bank_fields');

    paymentMethods.forEach(method => {
        method.addEventListener('change', function () {
            if (this.value === 'card') {
                cardFields.classList.remove('hidden');
                bankFields.classList.add('hidden');
            } else {
                cardFields.classList.add('hidden');
                bankFields.classList.remove('hidden');
            }
        });
    });
});
</script>
@endsection