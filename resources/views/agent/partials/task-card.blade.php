@props(['task', 'compact' => false])

<a href="{{ route('agent.tasks.show', $task) }}"
   class="block bg-white rounded-2xl border border-slate-200/70 hover:border-indigo-300 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 p-4 group">

    {{-- ═══ Header ═══ --}}
    <div class="flex items-start justify-between gap-2 mb-3">
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-1.5 mb-1.5 flex-wrap">
                <span class="font-mono text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded font-bold">
                    {{ $task->task_number }}
                </span>
                @include('agent.components.status-badge', ['status' => $task->status])
            </div>
            <p class="font-bold text-slate-900 text-sm truncate">{{ $task->customer->user->full_name ?? 'عميل' }}</p>
            <p class="text-[11px] text-slate-500 truncate mt-0.5 flex items-center gap-1">
                <i class="fas fa-map-marker-alt text-[9px] text-rose-400"></i>
                <span>{{ \Illuminate\Support\Str::limit(data_get($task->delivery_address_snapshot, 'city', '') . '، ' . data_get($task->delivery_address_snapshot, 'district', ''), 50) }}</span>
            </p>
        </div>

        @if($task->priority->value !== 'normal')
        <span @class([
            'shrink-0 px-2 py-0.5 rounded-md text-[10px] font-bold',
            'bg-rose-100 text-rose-700' => $task->priority->value === 'urgent',
            'bg-amber-100 text-amber-700' => $task->priority->value === 'high',
            'bg-slate-100 text-slate-600' => $task->priority->value === 'low',
        ])>
            {{ $task->priority->label() }}
        </span>
        @endif
    </div>

    {{-- ═══ Stats ═══ --}}
    @unless($compact)
    <div class="grid grid-cols-3 gap-2 text-center text-xs mb-3">
        <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-1.5">
            <p class="font-bold text-slate-800 tabular-nums">{{ $task->pieces_count }}</p>
            <p class="text-[10px] text-slate-500 font-bold">قطعة</p>
        </div>
        <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-1.5">
            <p class="font-bold text-slate-800 tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) : '—' }}</p>
            <p class="text-[10px] text-slate-500 font-bold">كجم</p>
        </div>
        <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg py-1.5">
            <p class="font-bold text-emerald-700 tabular-nums">{{ number_format($task->total_commission, 0) }}</p>
            <p class="text-[10px] text-slate-500 font-bold">ر.س</p>
        </div>
    </div>
    @endunless

    {{-- ═══ Footer ═══ --}}
    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-2 border-t border-slate-100">
        <span class="inline-flex items-center gap-1">
            <i class="far fa-clock text-[10px]"></i>
            <span>{{ $task->created_at->diffForHumans() }}</span>
        </span>
        @if($task->due_at)
        <span @class([
            'inline-flex items-center gap-1 font-bold',
            'text-rose-600' => $task->due_at->isPast(),
            'text-slate-500' => $task->due_at->isFuture(),
        ])>
            <i class="fas fa-hourglass-half text-[10px]"></i>
            <span>التسليم: {{ $task->due_at->format('H:i') }}</span>
        </span>
        @endif
    </div>
</a>