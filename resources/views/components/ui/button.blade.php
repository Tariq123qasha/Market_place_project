@props([
    'type' => 'default',
    'size' => 'md',
    'rounded' => true,
])

@php
    $classes = match($type) {
        'success' => 'bg-green-100 text-green-700',
        'warning' => 'bg-yellow-100 text-yellow-700',
        'danger' => 'bg-red-100 text-red-700',
        'info' => 'bg-blue-100 text-blue-700',
        'primary' => 'bg-indigo-100 text-indigo-700',
        default => 'bg-gray-100 text-gray-700',
    };
    
    $sizeClasses = match($size) {
        'sm' => 'px-2 py-0.5 text-xs',
        'md' => 'px-3 py-1 text-sm',
        'lg' => 'px-4 py-1.5 text-base',
        default => 'px-3 py-1 text-sm',
    };
    
    $roundedClass = $rounded ? 'rounded-full' : 'rounded-lg';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-medium {$classes} {$sizeClasses} {$roundedClass}"]) }}>
    {{ $slot }}
</span>