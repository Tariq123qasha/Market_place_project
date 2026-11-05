@props([
    'key', 'value', 'fieldCfg' => [],
    'label', 'suffix' => null, 'hint' => null,
])

<div class="space-y-2">
    <label for="setting_{{ $key }}" class="block text-[11px] sm:text-xs font-bold text-slate-700">
        <i class="fas fa-hashtag text-indigo-500 text-[10px] me-1"></i>
        {{ $label }}
        @if($hint)
        <span class="text-[10px] text-slate-400 font-normal ms-1">· {{ $hint }}</span>
        @endif
    </label>

    <div class="relative">
        <input type="number"
               id="setting_{{ $key }}"
               name="{{ $key }}"
               value="{{ old($key, $value) }}"
               step="any"
               class="w-full px-3 sm:px-4 py-3
                      {{ $suffix ? 'pe-16' : '' }}
                      min-h-[48px]
                      text-xs sm:text-sm tabular-nums
                      border-2 border-slate-200 rounded-xl
                      bg-slate-50 hover:bg-slate-100
                      text-slate-800
                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                      outline-none
                      transition-all duration-200">

        @if($suffix)
        <span class="absolute end-3 top-1/2 -translate-y-1/2
                     text-[10px] sm:text-xs text-slate-500 font-bold
                     pointer-events-none">
            {{ $suffix }}
        </span>
        @endif
    </div>
</div>