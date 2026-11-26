{{-- resources/views/components/stats-grid.blade.php --}}
@props(['items' => []])

@php
    $count = count($items);
    // تحديد عدد الأعمدة تلقائياً بناءً على عدد البطاقات في المصفوفة
    $gridClass = match($count) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-2 md:grid-cols-3',
        4 => 'grid-cols-2 lg:grid-cols-4',
        5 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-5',
        default => $count >= 6 ? 'grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6' : 'grid-cols-2 lg:grid-cols-4',
    };
@endphp

<div {{ $attributes->merge(['class' => "grid {$gridClass} gap-3 sm:gap-4"]) }}>
    @foreach($items as $item)
        <x-stat-card 
            :id="$item['id'] ?? null"
            :title="$item['title']"
            :value="$item['value']"
            :icon="$item['icon']"
            :color="$item['color'] ?? 'indigo'"
        />
    @endforeach
</div>