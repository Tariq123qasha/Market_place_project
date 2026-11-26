@props([
    'show' => 'loadingTable',      // اسم متغير Alpine الذي يتحكم في الظهور
    'message' => 'جارٍ التحديث...',
    'color' => 'indigo',           // indigo, emerald, rose, amber, cyan
    'zIndex' => 'z-30',
    'rounded' => 'rounded-2xl md:rounded-3xl',
])

<div 
    x-show="{{ $show }}" 
    x-cloak
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-100"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="absolute inset-0 bg-white/70 backdrop-blur-sm {{ $zIndex }} flex items-center justify-center {{ $rounded }}"
    style="display: none;">
    
    <div class="flex flex-col items-center gap-3">
        {{-- حلقة دوران --}}
        <div class="w-10 h-10 border-4 border-{{ $color }}-200 border-t-{{ $color }}-600 rounded-full animate-spin"></div>
        
        {{-- رسالة التحميل --}}
        <span class="text-xs font-bold text-{{ $color }}-600">{{ $message }}</span>
    </div>
</div>