@php
    $menu = [
        ['route' => 'agent.dashboard',         'icon' => 'fa-home',        'label' => 'لوحة التحكم'],
        ['route' => 'agent.tasks.index',       'icon' => 'fa-tasks',       'label' => 'مهامي',        'badge' => auth()->user()->deliveryAgent?->current_load ?? 0],
        ['route' => 'agent.tasks.available',   'icon' => 'fa-plus-circle', 'label' => 'المهام المتاحة'],
        ['route' => 'agent.shifts.index',      'icon' => 'fa-clock',       'label' => 'الورديات'],
        ['route' => 'agent.wallet.index',      'icon' => 'fa-wallet',      'label' => 'المحفظة'],
        ['route' => 'agent.performance.index', 'icon' => 'fa-chart-line',  'label' => 'الأداء'],
        ['route' => 'agent.incidents.index',   'icon' => 'fa-exclamation-triangle', 'label' => 'الحوادث'],
        ['route' => 'agent.support.index',     'icon' => 'fa-headset',     'label' => 'الدعم'],
        ['route' => 'agent.notifications.index','icon'=> 'fa-bell',        'label' => 'الإشعارات'],
        ['route' => 'agent.profile.edit',      'icon' => 'fa-user-cog',    'label' => 'الإعدادات'],
    ];
@endphp

<aside :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
       class="fixed top-0 right-0 bottom-0 w-64 bg-gradient-to-b from-slate-900 via-indigo-950 to-slate-900 text-white z-50 transition-transform duration-300 shadow-2xl">

    {{-- Decorative Orbs --}}
    <div class="absolute -top-24 -end-24 w-48 h-48 bg-indigo-500/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -start-24 w-48 h-48 bg-purple-500/10 rounded-full blur-3xl pointer-events-none"></div>

    {{-- ═══ Logo ═══ --}}
    <div class="relative h-16 px-4 flex items-center gap-3 border-b border-white/10">
        <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
            <div class="relative w-10 h-10 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center">
                <i class="fas fa-motorcycle text-white text-base"></i>
            </div>
        </div>
        <div class="min-w-0">
            <p class="font-bold text-sm tracking-tight truncate">لوحة المندوب</p>
            <p class="text-[10px] text-indigo-300 truncate">{{ config('app.name') }}</p>
        </div>
    </div>

    {{-- ═══ Agent Info ═══ --}}
    @php $agent = auth()->user()->deliveryAgent; @endphp
    @if($agent)
    <div class="relative px-4 py-4 border-b border-white/10">
        <div class="flex items-center gap-3">
            <img src="{{ auth()->user()->avatar_url }}"
                 alt="{{ $agent->full_name }}"
                 class="w-11 h-11 rounded-xl ring-2 ring-white/20 object-cover shrink-0"
                 decoding="async"
                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($agent->full_name) }}&background=6366f1&color=fff';">
            <div class="flex-1 min-w-0">
                <p class="font-bold text-sm truncate">{{ $agent->short_name ?: $agent->full_name }}</p>
                <p class="text-[10px] text-indigo-300 font-mono">{{ $agent->employee_number }}</p>
            </div>
        </div>

        {{-- Mini Stats --}}
        <div class="grid grid-cols-2 gap-2 mt-3">
            <div class="bg-white/5 backdrop-blur-sm ring-1 ring-white/10 rounded-lg py-2 text-center">
                <p class="text-base font-bold tabular-nums">{{ $agent->today_completed }}</p>
                <p class="text-[9px] text-indigo-300 font-bold">اليوم</p>
            </div>
            <div class="bg-white/5 backdrop-blur-sm ring-1 ring-white/10 rounded-lg py-2 text-center">
                <p class="text-base font-bold tabular-nums">
                    {{ number_format($agent->rating_avg, 1) }}<span class="text-amber-400 text-xs">★</span>
                </p>
                <p class="text-[9px] text-indigo-300 font-bold">التقييم</p>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══ Menu ═══ --}}
    <nav class="relative py-3 overflow-y-auto" style="max-height: calc(100vh - 240px);">
        @foreach($menu as $item)
        @php
            $isActive = request()->routeIs(str_replace('.index', '.*', $item['route']))
                || request()->routeIs($item['route']);
        @endphp
        <a href="{{ route($item['route']) }}"
           class="flex items-center gap-3 px-4 py-2.5 hover:bg-white/10 transition-all duration-200 group
                  {{ $isActive ? 'bg-white/15 border-e-4 border-white shadow-sm' : 'border-e-4 border-transparent' }}">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors
                        {{ $isActive ? 'bg-white/20' : 'bg-white/5 group-hover:bg-white/10' }}">
                <i class="fas {{ $item['icon'] }} text-[11px] text-white"></i>
            </div>
            <span class="text-sm font-bold flex-1 truncate {{ $isActive ? 'text-white' : 'text-indigo-100 group-hover:text-white' }}">
                {{ $item['label'] }}
            </span>
            @if(!empty($item['badge']) && $item['badge'] > 0)
            <span class="bg-rose-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full tabular-nums shrink-0">
                {{ $item['badge'] }}
            </span>
            @endif
        </a>
        @endforeach
    </nav>

    {{-- ═══ Footer ═══ --}}
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white/10 bg-black/10">
        <div class="flex items-center justify-between text-[10px] text-indigo-300 font-bold">
            <span>v1.0.0</span>
            <span class="tabular-nums">{{ now()->format('H:i') }}</span>
        </div>
    </div>
</aside>