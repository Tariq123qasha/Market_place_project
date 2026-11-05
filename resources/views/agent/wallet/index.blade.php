@extends('layouts.agent')

@section('title', 'المحفظة')
@section('page-title', 'المحفظة')

@section('content')
<div x-data="walletPage()" x-init="init()" class="space-y-4 sm:space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Hero Header --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 shadow-xl shadow-emerald-950/10 p-5 sm:p-6">
        <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-teal-500/15 rounded-full blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative flex items-center gap-3 sm:gap-4">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas fa-wallet text-white text-base sm:text-xl"></i>
                </div>
            </div>
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">المحفظة</h1>
                <p class="text-[10px] sm:text-xs text-emerald-200 mt-0.5 flex items-center gap-2">
                    <i class="fas fa-info-circle text-[9px]"></i>
                    <span>تابع أرباحك وطلبات السحب</span>
                </p>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Balance Cards --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">

        {{-- Available Balance --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-emerald-500 via-emerald-600 to-teal-700 shadow-xl shadow-emerald-500/30 p-5 sm:p-6">
            <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-2xl"></div>
            <div class="relative">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <p class="text-[11px] text-emerald-100 font-bold">رصيد متاح للسحب</p>
                        <p class="text-3xl sm:text-4xl font-black text-white mt-1 tabular-nums">
                            {{ number_format($withdrawableBalance, 2) }}
                        </p>
                        <p class="text-[10px] text-emerald-200 mt-1 font-bold">ريال سعودي</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center shrink-0">
                        <i class="fas fa-wallet text-white text-xl"></i>
                    </div>
                </div>

                @if($withdrawableBalance >= $minWithdrawalAmount)
                <button @click="openWithdrawModal()"
                        class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-white hover:bg-emerald-50 active:scale-95 text-emerald-700 font-bold text-sm rounded-xl shadow-lg transition-all">
                    <i class="fas fa-money-bill-wave text-xs"></i>
                    <span>طلب سحب</span>
                </button>
                @else
                <div class="mt-3 p-3 bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-xl text-[11px] text-emerald-50 text-center font-bold flex items-center justify-center gap-1.5">
                    <i class="fas fa-info-circle text-[10px]"></i>
                    <span>الحد الأدنى للسحب: {{ number_format($minWithdrawalAmount, 2) }} ر.س</span>
                </div>
                @endif
            </div>
        </div>

        {{-- Pending Balance --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-amber-500 via-orange-500 to-orange-600 shadow-xl shadow-amber-500/30 p-5 sm:p-6">
            <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-2xl"></div>
            <div class="relative">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <p class="text-[11px] text-amber-100 font-bold">أرباح معلقة</p>
                        <p class="text-3xl sm:text-4xl font-black text-white mt-1 tabular-nums">
                            {{ number_format($wallet->pending_balance ?? 0, 2) }}
                        </p>
                        <p class="text-[10px] text-amber-100 mt-1 font-bold">ريال سعودي</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center shrink-0">
                        <i class="fas fa-hourglass-half text-white text-xl"></i>
                    </div>
                </div>

                <div class="p-3 bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-xl text-[11px] text-amber-50 flex items-start gap-1.5">
                    <i class="fas fa-clock mt-0.5 text-[10px] shrink-0"></i>
                    <span>تُحرَّر تلقائياً بعد <strong class="text-white">{{ $holdingPeriodDays }}</strong> يوم من التسليم</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Quick Stats --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 text-center">
            <p class="text-xl sm:text-2xl font-bold text-indigo-600 tabular-nums">
                {{ number_format($wallet->total_earned ?? 0, 0) }}
            </p>
            <p class="text-[10px] text-slate-500 font-bold mt-1">إجمالي الأرباح</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 text-center">
            <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">
                {{ number_format($wallet->total_withdrawn ?? 0, 0) }}
            </p>
            <p class="text-[10px] text-slate-500 font-bold mt-1">إجمالي المسحوب</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 text-center">
            <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">
                {{ number_format($wallet->frozen_balance ?? 0, 0) }}
            </p>
            <p class="text-[10px] text-slate-500 font-bold mt-1">مجمّد</p>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Commissions Log --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

        {{-- Header --}}
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-coins text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">سجل العمولات</h3>
            </div>

            <form method="GET" class="flex items-center gap-2">
                <select name="status"
                        class="min-h-[36px] px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:border-indigo-400 outline-none transition-all">
                    <option value="">كل الحالات</option>
                    <option value="pending"  @selected(request('status') === 'pending')>معلقة</option>
                    <option value="approved" @selected(request('status') === 'approved')>معتمدة</option>
                    <option value="paid"     @selected(request('status') === 'paid')>مدفوعة</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>مرفوضة</option>
                </select>
                <button type="submit"
                        class="min-h-[36px] px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs font-bold rounded-lg transition-all inline-flex items-center justify-center">
                    <i class="fas fa-filter text-[10px]"></i>
                </button>
            </form>
        </div>

        @if($commissions->isEmpty())
            <div class="p-12 sm:p-16 text-center">
                <div class="w-20 h-20 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                    <i class="fas fa-coins text-slate-400 text-3xl"></i>
                </div>
                <p class="text-slate-700 font-bold text-sm">لا توجد عمولات بعد</p>
                <p class="text-slate-500 text-[11px] mt-1">ستظهر هنا بعد إتمام أول توصيل</p>
            </div>
        @else
            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المهمة</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($commissions as $commission)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <span class="text-xs font-bold text-slate-700">{{ $commission->type->label() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if($commission->task)
                                <a href="{{ route('agent.tasks.show', $commission->task) }}"
                                   class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg hover:bg-indigo-100 transition-colors">
                                    {{ $commission->task->task_number }}
                                </a>
                                @else
                                <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <span class="font-bold tabular-nums text-sm {{ $commission->amount >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $commission->amount >= 0 ? '+' : '' }}{{ number_format($commission->amount, 2) }}
                                </span>
                                <span class="text-[10px] text-slate-500 ms-1 font-normal">ر.س</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $statusConfig = match($commission->status) {
                                        'pending'  => ['bg-slate-100 text-slate-700 ring-slate-200/50', 'fa-hourglass-half'],
                                        'approved' => ['bg-sky-100 text-sky-700 ring-sky-200/50',       'fa-check'],
                                        'paid'     => ['bg-emerald-100 text-emerald-700 ring-emerald-200/50', 'fa-check-double'],
                                        'rejected' => ['bg-rose-100 text-rose-700 ring-rose-200/50',   'fa-times'],
                                        default    => ['bg-slate-100 text-slate-600 ring-slate-200/50', 'fa-circle'],
                                    };
                                    $statusLabel = match($commission->status) {
                                        'pending'  => 'معلقة',
                                        'approved' => 'معتمدة',
                                        'paid'     => 'مدفوعة',
                                        'rejected' => 'مرفوضة',
                                        default    => $commission->status,
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1 {{ $statusConfig[0] }}">
                                    <i class="fas {{ $statusConfig[1] }} text-[8px]"></i>
                                    <span>{{ $statusLabel }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-500 font-bold tabular-nums">
                                {{ $commission->created_at->format('Y-m-d') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($commissions as $commission)
                @php
                    $statusConfig = match($commission->status) {
                        'pending'  => ['bg-slate-100 text-slate-700', 'fa-hourglass-half'],
                        'approved' => ['bg-sky-100 text-sky-700',       'fa-check'],
                        'paid'     => ['bg-emerald-100 text-emerald-700', 'fa-check-double'],
                        'rejected' => ['bg-rose-100 text-rose-700',   'fa-times'],
                        default    => ['bg-slate-100 text-slate-600', 'fa-circle'],
                    };
                    $statusLabel = match($commission->status) {
                        'pending'  => 'معلقة',
                        'approved' => 'معتمدة',
                        'paid'     => 'مدفوعة',
                        'rejected' => 'مرفوضة',
                        default    => $commission->status,
                    };
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-slate-700">{{ $commission->type->label() }}</p>
                            @if($commission->task)
                            <a href="{{ route('agent.tasks.show', $commission->task) }}"
                               class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded inline-block mt-1">
                                {{ $commission->task->task_number }}
                            </a>
                            @endif
                        </div>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $statusConfig[0] }}">
                            <i class="fas {{ $statusConfig[1] }} text-[8px]"></i>
                            <span>{{ $statusLabel }}</span>
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">المبلغ</p>
                            <p class="font-bold tabular-nums text-xs {{ $commission->amount >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $commission->amount >= 0 ? '+' : '' }}{{ number_format($commission->amount, 2) }}
                            </p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">التاريخ</p>
                            <p class="font-bold tabular-nums text-xs">{{ $commission->created_at->format('Y-m-d') }}</p>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $commissions->links() }}
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Modal: Withdraw --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="showWithdrawModal"
         x-cloak
         @keydown.escape.window="closeWithdrawModal()"
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4">

        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeWithdrawModal()"></div>

        {{-- Content --}}
        <div x-show="showWithdrawModal"
             x-transition.scale
             @click.stop
             class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200/50">

            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 p-5">
                <div class="absolute -top-16 -end-16 w-40 h-40 bg-emerald-500/20 rounded-full blur-3xl"></div>
                <div class="relative flex items-center gap-3">
                    <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-money-bill-wave text-white"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-white text-base">طلب سحب</h3>
                        <p class="text-[11px] text-emerald-200 mt-0.5">حوّل أرباحك إلى حسابك البنكي</p>
                    </div>
                </div>
            </div>

            {{-- Body --}}
            <form method="POST" action="{{ route('agent.wallet.withdraw') }}" class="p-5 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">المبلغ (ر.س)</label>
                    <div class="relative">
                        <input type="number"
                               name="amount"
                               x-model="withdrawAmount"
                               step="0.01"
                               min="{{ $minWithdrawalAmount }}"
                               max="{{ $withdrawableBalance }}"
                               required
                               placeholder="{{ $minWithdrawalAmount }}"
                               class="w-full min-h-[64px] px-4 pe-14 bg-slate-50 border-2 border-slate-200 rounded-2xl text-2xl font-bold text-center tabular-nums focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                        <span class="absolute end-4 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">ر.س</span>
                    </div>

                    {{-- Quick amounts --}}
                    <div class="flex gap-2 mt-3">
                        @foreach([$minWithdrawalAmount, 500, 1000, 2000] as $quick)
                            @if($quick <= $withdrawableBalance)
                            <button type="button"
                                    @click="withdrawAmount = {{ $quick }}"
                                    class="flex-1 min-h-[40px] px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-indigo-300 text-slate-700 text-[11px] font-bold rounded-lg active:scale-95 transition-all">
                                {{ number_format($quick, 0) }}
                            </button>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Balance Info --}}
                <div class="bg-emerald-50 border border-emerald-200/60 rounded-xl p-3 flex items-center justify-between">
                    <div class="flex items-center gap-1.5 text-[11px] text-emerald-800 font-bold">
                        <i class="fas fa-wallet text-[10px]"></i>
                        <span>رصيدك المتاح</span>
                    </div>
                    <strong class="text-emerald-900 text-sm tabular-nums">{{ number_format($withdrawableBalance, 2) }} ر.س</strong>
                </div>

                {{-- Bank Info --}}
                @if($agent->bank_iban)
                <div class="bg-sky-50 border border-sky-200/60 rounded-xl p-3">
                    <div class="flex items-center gap-1.5 text-[11px] text-sky-900 mb-1.5 font-bold">
                        <i class="fas fa-university text-[10px]"></i>
                        <span>سيتم التحويل إلى:</span>
                    </div>
                    <p class="text-sky-800 font-mono text-[10px] break-all" dir="ltr">
                        {{ $agent->bank_name }} — {{ substr($agent->bank_iban, 0, 8) }}****{{ substr($agent->bank_iban, -4) }}
                    </p>
                </div>
                @else
                <div class="bg-amber-50 border border-amber-200/60 rounded-xl p-3 text-[11px] text-amber-800 flex items-start gap-1.5">
                    <i class="fas fa-exclamation-triangle text-[10px] mt-0.5 shrink-0"></i>
                    <span>
                        لم تُسجِّل بياناتك البنكية بعد.
                        <a href="{{ route('agent.profile.edit') }}" class="font-bold underline hover:text-amber-900">أضفها الآن</a>
                    </span>
                </div>
                @endif

                {{-- Info --}}
                <div class="text-[11px] text-slate-500 flex items-start gap-1.5 font-bold">
                    <i class="fas fa-info-circle text-indigo-500 text-[10px] mt-0.5 shrink-0"></i>
                    <span>سيتم مراجعة الطلب خلال 2-5 أيام عمل قبل التحويل البنكي.</span>
                </div>

                {{-- Actions --}}
                <div class="flex gap-2 pt-2 border-t border-slate-100">
                    <button type="submit"
                            :disabled="withdrawAmount < {{ $minWithdrawalAmount }} || withdrawAmount > {{ $withdrawableBalance }}"
                            class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:from-slate-300 disabled:to-slate-400 disabled:cursor-not-allowed text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                        <i class="fas fa-paper-plane text-xs"></i>
                        <span>إرسال الطلب</span>
                    </button>
                    <button type="button"
                            @click="closeWithdrawModal()"
                            class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function walletPage() {
    return {
        showWithdrawModal: false,
        withdrawAmount: {{ $minWithdrawalAmount }},

        init() {
            // فتح المودال تلقائياً إذا كان هناك flash? (اختياري)
        },

        openWithdrawModal() {
            this.withdrawAmount = {{ $minWithdrawalAmount }};
            this.showWithdrawModal = true;
            document.body.style.overflow = 'hidden';
        },

        closeWithdrawModal() {
            this.showWithdrawModal = false;
            document.body.style.overflow = '';
        },
    };
}
</script>
@endpush