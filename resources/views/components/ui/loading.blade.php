@props(['type' => 'spinner', 'size' => 'md', 'text' => null])

@php
    $sizeClasses = match($size) {
        'sm' => 'w-4 h-4',
        'md' => 'w-8 h-8',
        'lg' => 'w-12 h-12',
        'xl' => 'w-16 h-16',
        default => 'w-8 h-8',
    };
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-3']) }}>
    @if($type === 'spinner')
        <div class="{{ $sizeClasses }} border-4 border-gray-200 border-t-indigo-600 rounded-full animate-spin"></div>
    @elseif($type === 'dots')
        <div class="flex gap-2">
            <div class="w-3 h-3 bg-indigo-600 rounded-full animate-bounce" style="animation-delay: 0s;"></div>
            <div class="w-3 h-3 bg-indigo-600 rounded-full animate-bounce" style="animation-delay: 0.1s;"></div>
            <div class="w-3 h-3 bg-indigo-600 rounded-full animate-bounce" style="animation-delay: 0.2s;"></div>
        </div>
    @elseif($type === 'pulse')
        <div class="{{ $sizeClasses }} bg-indigo-100 rounded-full animate-ping"></div>
    @endif
    
    @if($text)
        <p class="text-sm text-gray-500">{{ $text }}</p>
    @endif
</div>