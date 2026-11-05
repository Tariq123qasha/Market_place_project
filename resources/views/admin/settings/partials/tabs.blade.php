<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-2 overflow-x-auto">
    <div class="flex gap-1.5 min-w-max">
        @foreach($groups as $g)
        <a href="{{ route('admin.settings.index', $g['code']) }}"
           class="group inline-flex items-center gap-2
                  min-h-[44px]
                  px-3 sm:px-5
                  rounded-xl
                  text-[11px] sm:text-sm font-bold
                  whitespace-nowrap
                  transition-all duration-200
                  {{ $g['active']
                      ? 'bg-gradient-to-l from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/30'
                      : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fas {{ $g['icon'] ?? 'fa-cog' }} text-xs
                      {{ $g['active'] ? '' : 'group-hover:scale-110' }}
                      transition-transform duration-300"></i>
            <span>{{ $g['name'] }}</span>
        </a>
        @endforeach
    </div>
</div>