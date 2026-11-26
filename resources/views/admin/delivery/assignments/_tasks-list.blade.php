@forelse($tasks as $task)
<div data-task-id="{{ $task->id }}" data-task-status="{{ $task->status->value }}"
     @class([
        'bg-white rounded-2xl border-2 p-4 transition-all hover:shadow-md task-card',
        'border-slate-200/70' => $task->status->value === 'pending_assignment',
        'border-amber-200 bg-amber-50/30' => $task->status->value === 'offered_to_agent',
        'border-rose-200 bg-rose-50/30' => $task->status->value === 'rejected',
        'border-orange-200 bg-orange-50/30' => $task->status->value === 'expired_offer',
    ])>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-3 mb-3">
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-1 flex-wrap">
                <span class="font-mono text-[11px] text-slate-500 bg-slate-100 px-2 py-0.5 rounded font-bold">{{ $task->task_number }}</span>
                <span @class([
                    'inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full',
                    'bg-slate-100 text-slate-700' => $task->status->value === 'pending_assignment',
                    'bg-amber-100 text-amber-700' => $task->status->value === 'offered_to_agent',
                    'bg-rose-100 text-rose-700' => $task->status->value === 'rejected',
                    'bg-orange-100 text-orange-700' => $task->status->value === 'expired_offer',
                ])>
                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                    {{ $task->status->label() }}
                </span>
            </div>
            <p class="font-bold text-slate-900 truncate text-sm">{{ $task->customer->user->full_name ?? '—' }}</p>
            <p class="text-[11px] text-slate-500 truncate mt-0.5 flex items-center gap-1">
                <i class="fas fa-map-marker-alt text-[10px] text-rose-400"></i>
                <span>{{ data_get($task->delivery_address_snapshot, 'city', '—') }}</span>
            </p>
        </div>
        @if($task->priority->value !== 'normal')
            <span @class([
                'shrink-0 px-2 py-1 text-[10px] font-bold rounded-full',
                'bg-rose-100 text-rose-700' => $task->priority->value === 'urgent',
                'bg-amber-100 text-amber-700' => $task->priority->value === 'high',
            ])>
                {{ $task->priority->label() }}
            </span>
        @endif
    </div>

    {{-- Meta Info --}}
    <div class="grid grid-cols-3 gap-2 text-xs mb-3">
        <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-2 text-center">
            <p class="font-bold text-slate-800 tabular-nums">{{ $task->pieces_count }}</p>
            <p class="text-[9px] text-slate-500 font-bold">قطعة</p>
        </div>
        <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-2 text-center">
            <p class="font-bold text-slate-800 tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) : '—' }}</p>
            <p class="text-[9px] text-slate-500 font-bold">كجم</p>
        </div>
        <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg py-2 text-center">
            <p class="font-bold text-emerald-700 tabular-nums">{{ number_format($task->base_commission, 0) }}</p>
            <p class="text-[9px] text-slate-500 font-bold">ر.س</p>
        </div>
    </div>

    {{-- Offer Info --}}
    @if($task->status->value === 'offered_to_agent' && $task->currentOfferedAgent)
    <div class="bg-white border border-amber-200 rounded-xl p-2.5 mb-3 text-xs shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <span class="text-amber-800 truncate text-[11px] font-bold">معروضة على: <strong>{{ $task->currentOfferedAgent->short_name ?: $task->currentOfferedAgent->full_name }}</strong></span>
            @if($task->current_offer_expires_at)
            <span class="text-amber-600 font-mono text-[10px] flex-shrink-0 font-bold" data-expires="{{ $task->current_offer_expires_at->timestamp }}">
                ⏱ <span class="countdown">...</span>
            </span>
            @endif
        </div>
    </div>
    @endif

    {{-- Rejection Info --}}
    @if($task->status->value === 'rejected' && $task->rejection_count > 0)
    <div class="bg-white border border-rose-200 rounded-xl p-2.5 mb-3 text-[11px] text-rose-700 shadow-sm">
        <i class="fas fa-times-circle me-1"></i>
        تم رفضها <strong>{{ $task->rejection_count }}</strong> مرة
    </div>
    @endif

    {{-- Actions --}}
    <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
        {{-- ✅ أزرار تعمل بـ AJAX وتمرر الأحداث لـ Alpine --}}
        <button type="button" onclick="event.preventDefault(); AssignmentActions.suggestFor({{ $task->id }}, '{{ $task->task_number }}')" class="flex-1 min-h-[40px] px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold rounded-xl transition-colors flex items-center justify-center gap-1.5 active:scale-95">
            <i class="fas fa-magic text-[10px]"></i> اقتراح ذكي
        </button>
        <button type="button" onclick="event.preventDefault(); AssignmentActions.openManualAssign({{ $task->id }}, '{{ $task->task_number }}')" class="w-10 h-10 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-colors active:scale-95" title="إسناد يدوي">
            <i class="fas fa-hand-pointer text-[11px]"></i>
        </button>
        <a href="{{ route('admin.delivery.tasks.show', $task) }}" class="w-10 h-10 inline-flex items-center justify-center bg-sky-50 hover:bg-sky-100 text-sky-700 rounded-xl transition-colors active:scale-95" title="عرض">
            <i class="fas fa-eye text-[11px]"></i>
        </a>
    </div>
</div>
@empty
<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-12 text-center">
    <div class="w-20 h-20 bg-emerald-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
        <i class="fas fa-check-double text-3xl text-emerald-500"></i>
    </div>
    <p class="text-slate-800 text-lg font-bold mb-1">لا توجد مهام معلقة</p>
    <p class="text-sm text-slate-500">جميع المهام تم إسنادها أو معالجتها بنجاح</p>
</div>
@endforelse

{{-- ✅ مكون الترقيم الجديد --}}
<x-pagination :paginator="$tasks" loading-state="loadingTable" />