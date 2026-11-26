@props([
    'title' => '',
    'subtitle' => null,
    'icon' => 'fa-layer-group',
    'color' => 'indigo', // indigo, emerald, rose, amber, cyan
    'actionUrl' => null,
    'actionLabel' => null,
    'actionIcon' => 'fa-plus',
    'count' => null,
    'countLabel' => null,
])

<div {{ $attributes->merge(['class' => "relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6"]) }}>
    {{-- تأثيرات الخلفية --}}
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-{{ $color }}-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        {{-- الجزء الأيمن: الأيقونة والعنوان --}}
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-{{ $color }}-400 to-purple-500 blur-md opacity-60"></div>
                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas {{ $icon }} text-white text-base sm:text-xl"></i>
                </div>
            </div>
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                    {{ $title }}
                </h1>
                @if($subtitle)
                <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                    <i class="fas fa-info-circle text-[9px]"></i>
                    <span>{{ $subtitle }}</span>
                    
                    @if($count !== null)
                        <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                        <span class="tabular-nums font-bold text-white">{{ number_format($count) }} {{ $countLabel }}</span>
                    @endif
                </p>
                @endif
            </div>
        </div>

        {{-- الجزء الأيسر: الأزرار (إما زر افتراضي أو فتحة مخصصة) --}}
        <div class="flex items-center gap-2 shrink-0">
            @if($actionUrl && $actionLabel)
                <a href="{{ $actionUrl }}" class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-{{ $color }}-50 text-{{ $color }}-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas {{ $actionIcon }} text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>{{ $actionLabel }}</span>
                </a>
            @endif

            {{-- فتحة إضافية لأزرار أخرى --}}
            @if(isset($actions))
                {{ $actions }}
            @endif
        </div>
    </div>
</div>