@props([
    'title', 
    'value', 
    'icon', 
    'color' => 'indigo',
    'id' => null
])

<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col justify-between transition-all duration-200 hover:shadow-md">
    <div class="flex items-center justify-between mb-2">
        <p class="text-[11px] text-slate-500 font-bold">{{ $title }}</p>
        <div class="w-8 h-8 rounded-lg bg-{{ $color }}-50 flex items-center justify-center text-{{ $color }}-600">
            <i class="fas {{ $icon }} text-[10px]"></i>
        </div>
    </div>
 <p
    class="text-2xl font-black text-slate-800 tabular-nums"
    id="{{ $id }}"
    data-value="{{ $value }}"
>
    {{ number_format((int) $value) }}
</p>
</div>