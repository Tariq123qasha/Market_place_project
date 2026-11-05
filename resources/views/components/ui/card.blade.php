@props([
    'padding' => true,
    'hover' => true,
    'border' => true,
])

@php
    $classes = 'bg-white rounded-2xl';
    $classes .= $padding ? ' p-6' : '';
    $classes .= $hover ? ' hover:shadow-xl transition-all duration-300' : ' shadow-sm';
    $classes .= $border ? ' border border-gray-100' : '';
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>