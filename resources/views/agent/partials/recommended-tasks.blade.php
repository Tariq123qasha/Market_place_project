{{-- Partial: Recommended Tasks --}}
{{-- يحتاج: $recommendedTasks, $agent --}}

@if($recommendedTasks->isNotEmpty())
<div>
    <div class="flex items-center justify-between mb-3 sm:mb-4 flex-wrap gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-magic text-white"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 flex items-center gap-2 flex-wrap">
                    <span>موصى بها لك</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full ring-1 ring-emerald-200/50">
                        <i class="fas fa-star text-[8px]"></i>
                        <span>أنت الأفضل</span>
                    </span>
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-[10px] font-bold rounded-full tabular-nums">
                        {{ $recommendedTasks->count() }}
                    </span>
                </h3>
                <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 truncate">
                    مهام تطابق مهاراتك — أنت صاحب أعلى نقاط ملاءمة
                </p>
            </div>
        </div>

        <a href="{{ route('agent.tasks.available') }}"
           class="group inline-flex items-center gap-1 text-[11px] text-indigo-600 hover:text-indigo-700 font-bold transition-colors shrink-0">
            <span>عرض الكل</span>
            <i class="fas fa-arrow-left text-[9px] group-hover:-translate-x-1 transition-transform rtl:group-hover:translate-x-1"></i>
        </a>
    </div>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        @foreach($recommendedTasks as $task)
        @php
            $score       = $task->my_score['total'] ?? 0;
            $gap         = $task->score_gap ?? 0;
            $breakdown   = $task->my_score['breakdown'] ?? [];
            $bonus       = (float) config('delivery.self_assign_bonus_per_task', 5);
            $totalCommission = $task->base_commission + $bonus;
            $slaBreached = $task->due_at && $task->due_at->isPast() && !$task->status->isTerminal();

            $priorityConfig = match($task->priority->value) {
                'urgent' => ['bg-rose-500 text-white', 'fa-fire', 'عاجل'],
                'high'   => ['bg-amber-500 text-white', 'fa-arrow-up', 'عالي'],
                'normal' => null,
                'low'    => ['bg-slate-200 text-slate-700', null, 'منخفض'],
            };
        @endphp

        <div data-recommend-card="{{ $task->id }}"
             @class([
                'relative overflow-hidden bg-white rounded-2xl border-2 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300',
                'border-rose-200/70 hover:border-rose-400' => $slaBreached,
                'border-emerald-200/70 hover:border-emerald-400' => !$slaBreached,
             ])>

            {{-- Score Ribbon --}}
            <div @class([
                'absolute top-0 end-0 text-white text-[9px] font-bold px-3 py-1 rounded-es-xl shadow-sm',
                'bg-gradient-to-l from-rose-500 to-red-600' => $slaBreached,
                'bg-gradient-to-l from-emerald-500 to-teal-600' => !$slaBreached,
            ])>
                <i class="fas fa-star text-[8px] me-0.5"></i>
                <span class="tabular-nums">نقاطك: {{ round($score) }}</span>
                @if($gap > 0)
                <span class="opacity-80 tabular-nums">(+{{ $gap }})</span>
                @endif
            </div>

            <div class="p-4 pt-8">
                {{-- Header --}}
                <div class="mb-3">
                    <div class="flex items-center gap-1.5 mb-1.5 flex-wrap">
                        <span class="font-mono text-[10px] text-slate-600 font-bold bg-slate-100 px-1.5 py-0.5 rounded">{{ $task->task_number }}</span>

                        @if($priorityConfig)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold {{ $priorityConfig[0] }}">
                            @if($priorityConfig[1])
                            <i class="fas {{ $priorityConfig[1] }} text-[7px]"></i>
                            @endif
                            <span>{{ $priorityConfig[2] }}</span>
                        </span>
                        @endif

                        @if($slaBreached)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[9px] font-bold animate-pulse">
                            <i class="fas fa-exclamation-triangle text-[7px]"></i>
                            <span>متأخر</span>
                        </span>
                        @endif
                    </div>

                    <p class="font-bold text-slate-900 text-sm truncate">{{ $task->customer->user->full_name ?? '—' }}</p>

                    <p class="text-[10px] text-slate-500 truncate mt-0.5 flex items-center gap-1">
                        <i class="fas fa-map-marker-alt text-slate-400 text-[9px]"></i>
                        <span>{{ data_get($task->delivery_address_snapshot, 'city', '—') }}
                        @if(data_get($task->delivery_address_snapshot, 'district'))
                            ، {{ data_get($task->delivery_address_snapshot, 'district') }}
                        @endif</span>
                    </p>
                </div>

                {{-- Meta --}}
                <div class="grid grid-cols-3 gap-1.5 text-center text-[10px] mb-3">
                    <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-1.5">
                        <p class="font-bold text-slate-800 tabular-nums">{{ $task->pieces_count }}</p>
                        <p class="text-[8px] text-slate-500 font-bold">قطعة</p>
                    </div>
                    <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-1.5">
                        <p class="font-bold text-slate-800 tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) : '—' }}</p>
                        <p class="text-[8px] text-slate-500 font-bold">كجم</p>
                    </div>
                    <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg py-1.5">
                        <p class="font-bold text-emerald-700 tabular-nums">{{ number_format($totalCommission, 0) }}</p>
                        <p class="text-[8px] text-slate-500 font-bold">ر.س</p>
                    </div>
                </div>

                {{-- Score Breakdown --}}
                @if(!empty($breakdown))
                <div class="mb-3">
                    <p class="text-[9px] text-slate-500 font-bold mb-1.5">مكونات النقاط:</p>
                    <div class="grid grid-cols-5 gap-1">
                        @php
                            $breakdownLabels = [
                                'zone_match'   => ['التغطية', 'fa-map-marker-alt'],
                                'availability' => ['التوفر', 'fa-check-circle'],
                                'load_balance' => ['الحمل', 'fa-balance-scale'],
                                'distance'     => ['المسافة', 'fa-route'],
                                'rating'       => ['التقييم', 'fa-star'],
                            ];
                        @endphp
                        @foreach($breakdownLabels as $key => $info)
                            @php $val = $breakdown[$key] ?? 0; @endphp
                            <div class="text-center bg-slate-50 border border-slate-200/60 rounded-md py-1" title="{{ $info[0] }}: {{ round($val) }}">
                                <i class="fas {{ $info[1] }} text-[7px] text-slate-400"></i>
                                <p @class([
                                    'text-[9px] font-bold tabular-nums',
                                    'text-emerald-600' => $val > 0,
                                    'text-slate-400' => $val <= 0,
                                ])>{{ round($val) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Bonus --}}
                @if($bonus > 0)
                <div class="bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 rounded-lg p-2 mb-3 text-[10px]">
                    <div class="flex items-center justify-between">
                        <span class="text-emerald-800 font-bold inline-flex items-center gap-1">
                            <i class="fas fa-coins text-emerald-600 text-[9px]"></i>
                            <span>مكافأة الإسناد الذاتي</span>
                        </span>
                        <span class="font-bold text-emerald-700 tabular-nums">+{{ number_format($bonus, 0) }} ر.س</span>
                    </div>
                </div>
                @endif

                {{-- Due --}}
                @if($task->due_at)
                <div class="flex items-center justify-between text-[10px] text-slate-500 mb-3">
                    <span class="inline-flex items-center gap-1 font-bold">
                        <i class="fas fa-clock text-[9px]"></i>
                        <span>التسليم</span>
                    </span>
                    <span @class([
                        'font-bold tabular-nums',
                        'text-rose-600' => $slaBreached,
                        'text-slate-700' => !$slaBreached,
                    ])>{{ $task->due_at->diffForHumans() }}</span>
                </div>
                @endif

                {{-- Action --}}
                <button type="button"
                        data-self-assign
                        data-task-id="{{ $task->id }}"
                        data-task-number="{{ $task->task_number }}"
                        class="w-full inline-flex items-center justify-center gap-2 min-h-[40px] px-3 py-2.5 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:from-slate-300 disabled:to-slate-400 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl shadow-md shadow-emerald-500/30 active:scale-95 transition-all">
                    <i class="fas fa-hand-pointer text-[10px]"></i>
                    <span>أسند لنفسي</span>
                </button>
            </div>
        </div>
        @endforeach
    </div>
</div>
@elseif($agent->is_available_for_task && $agent->in_shift)
{{-- Empty state --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-sky-50 to-blue-50 border border-sky-200/60 shadow-sm p-5">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-sky-200/30 rounded-full blur-2xl"></div>
    <div class="relative flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
            <i class="fas fa-search text-white text-lg"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-bold text-sky-900 text-sm">لا توجد مهام موصى بها حالياً</p>
            <p class="text-[11px] text-sky-700 mt-0.5">أنت جاهز لاستقبال المهام — سيصلك إشعار فور وجود مهام تطابق مهاراتك</p>
        </div>
        <a href="{{ route('agent.tasks.available') }}"
           class="shrink-0 inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold rounded-xl shadow-md shadow-sky-500/30 active:scale-95 transition-all">
            <i class="fas fa-eye text-[9px]"></i>
            <span>استعرض كل المهام</span>
        </a>
    </div>
</div>
@endif