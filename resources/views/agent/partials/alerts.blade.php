@php
    $agent = auth()->user()->deliveryAgent;
@endphp

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- KYC Alert --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($agent && $agent->kyc_status !== 'verified')
<div class="relative overflow-hidden mb-4 sm:mb-6 bg-gradient-to-l from-amber-50 to-orange-50 border border-amber-200/60 rounded-2xl p-4 shadow-sm">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>

    <div class="relative flex flex-col sm:flex-row items-start gap-3">
        <div class="w-10 h-10 bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 rounded-xl flex items-center justify-center flex-shrink-0">
            <i class="fas fa-id-card text-white text-sm"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-bold text-amber-900 text-sm">توثيق الحساب مطلوب</p>
            <p class="text-[11px] sm:text-xs text-amber-700 mt-0.5 leading-relaxed">
                @if($agent->kyc_status === 'pending')
                    جاري مراجعة وثائقك.
                @elseif($agent->kyc_status === 'rejected')
                    تم رفض بعض الوثائق. {{ $agent->kyc_notes }}
                @elseif($agent->kyc_status === 'expired')
                    وثائقك منتهية. يرجى تحديثها.
                @endif
            </p>
        </div>
        <a href="{{ route('agent.profile.edit') }}"
           class="shrink-0 inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold rounded-lg active:scale-95 transition-all">
            <i class="fas fa-upload text-[10px]"></i>
            <span>إدارة الوثائق</span>
        </a>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Shift Alert --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($agent && !$agent->in_shift)
<div class="relative overflow-hidden mb-4 sm:mb-6 bg-gradient-to-l from-sky-50 to-blue-50 border border-sky-200/60 rounded-2xl p-4 shadow-sm">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-sky-200/30 rounded-full blur-2xl"></div>

    <div class="relative flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <div class="w-10 h-10 bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 rounded-xl flex items-center justify-center flex-shrink-0">
            <i class="fas fa-clock text-white text-sm"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-bold text-sky-900 text-sm">لم تبدأ ورديتك بعد</p>
            <p class="text-[11px] sm:text-xs text-sky-700 mt-0.5">ابدأ الوردية لاستقبال المهام تلقائياً</p>
        </div>
        <a href="{{ route('agent.shifts.index') }}"
           class="shrink-0 inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold rounded-lg active:scale-95 transition-all">
            <i class="fas fa-play text-[10px]"></i>
            <span>بدء الوردية</span>
        </a>
    </div>
</div>
@endif