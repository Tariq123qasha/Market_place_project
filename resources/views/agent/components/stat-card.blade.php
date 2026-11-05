@props([
    'label',
    'value',
    'icon',
    'color' => 'indigo',
    'hint' => null,
    'trend' => null,
])

@php
    $colorConfig = [
        'indigo'  => [
            'bg'      => 'bg-gradient-to-br from-indigo-500 to-purple-600',
            'shadow'  => 'shadow-indigo-500/30',
            'text'    => 'text-indigo-600',
            'soft'    => 'bg-indigo-50',
        ],
        'green'   => [
            'bg'      => 'bg-gradient-to-br from-emerald-500 to-teal-600',
            'shadow'  => 'shadow-emerald-500/30',
            'text'    => 'text-emerald-600',
            'soft'    => 'bg-emerald-50',
        ],
        'red'     => [
            'bg'      => 'bg-gradient-to-br from-rose-500 to-red-600',
            'shadow'  => 'shadow-rose-500/30',
            'text'    => 'text-rose-600',
            'soft'    => 'bg-rose-50',
        ],
        'amber'   => [
            'bg'      => 'bg-gradient-to-br from-amber-500 to-orange-600',
            'shadow'  => 'shadow-amber-500/30',
            'text'    => 'text-amber-600',
            'soft'    => 'bg-amber-50',
        ],
        'blue'    => [
            'bg'      => 'bg-gradient-to-br from-sky-500 to-blue-600',
            'shadow'  => 'shadow-sky-500/30',
            'text'    => 'text-sky-600',
            'soft'    => 'bg-sky-50',
        ],
        'purple'  => [
            'bg'      => 'bg-gradient-to-br from-violet-500 to-purple-600',
            'shadow'  => 'shadow-violet-500/30',
            'text'    => 'text-violet-600',
            'soft'    => 'bg-violet-50',
        ],
    ];

    $c = $colorConfig[$color] ?? $colorConfig['indigo'];
@endphp

<div class="group relative bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">

    <div class="flex items-center gap-3 sm:gap-4">
        {{-- Icon --}}
        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl {{ $c['bg'] }} {{ $c['shadow'] }} shadow-md flex items-center justify-center flex-shrink-0 group-hover:scale-110 transition-transform duration-300">
            <i class="fas {{ $icon }} text-white text-base sm:text-lg"></i>
        </div>

        {{-- Value & Label --}}
        <div class="flex-1 min-w-0">
            <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums truncate leading-tight">{{ $value }}</p>
            <p class="text-[11px] sm:text-xs text-slate-500 font-bold mt-0.5 truncate">{{ $label }}</p>
        </div>

        {{-- Trend --}}
        @if($trend !== null)
        <div @class([
            'shrink-0 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums',
            'bg-emerald-50 text-emerald-600' => $trend > 0,
            'bg-rose-50 text-rose-600' => $trend < 0,
            'bg-slate-50 text-slate-500' => $trend === 0,
        ])>
            @if($trend > 0)
                <i class="fas fa-arrow-up text-[8px]"></i>
                <span>{{ abs($trend) }}%</span>
            @elseif($trend < 0)
                <i class="fas fa-arrow-down text-[8px]"></i>
                <span>{{ abs($trend) }}%</span>
            @else
                <i class="fas fa-minus text-[8px]"></i>
                <span>0%</span>
            @endif
        </div>
        @endif
    </div>

    {{-- Hint --}}
    @if($hint)
    <div class="mt-3 pt-3 border-t border-slate-100 flex items-start gap-1.5">
        <i class="fas fa-info-circle text-[9px] text-slate-400 mt-0.5 shrink-0"></i>
        <p class="text-[10px] sm:text-[11px] text-slate-500 font-medium leading-relaxed">{{ $hint }}</p>
    </div>
    @endif
</div>