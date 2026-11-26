@props([
    'id', 
    'title', 
    'height' => 'h-[260px]'
])

<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col {{ $height }} relative overflow-hidden">
    <h3 class="text-xs font-bold text-slate-700 mb-2">{{ $title }}</h3>
    <div id="{{ $id }}" class="w-full flex-1"></div>
</div>