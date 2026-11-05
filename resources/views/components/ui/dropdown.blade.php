@props(['align' => 'right', 'width' => '48'])

@php
    $alignmentClasses = match ($align) {
        'left' => 'origin-top-left left-0',
        'top' => 'origin-top',
        default => 'origin-top-right right-0',
    };
    
    $widthClasses = match ($width) {
        '48' => 'w-48',
        '56' => 'w-56',
        '64' => 'w-64',
        '72' => 'w-72',
        '96' => 'w-96',
        default => 'w-48',
    };
@endphp

<div x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false" class="relative">
    <div @click="open = !open">
        {{ $trigger }}
    </div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute z-50 mt-2 {{ $widthClasses }} {{ $alignmentClasses }} bg-white rounded-2xl shadow-xl border border-gray-100 py-2"
         style="display: none;"
         @click="open = false">
        {{ $content }}
    </div>
</div>