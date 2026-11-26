{{-- resources/views/components/charts-grid.blade.php --}}
@props(['items' => []])

@php
    $count = count($items);
    // تحديد عدد الأعمدة للمخططات
    $gridClass = match($count) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 md:grid-cols-2',
        3 => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
        default => 'grid-cols-1 md:grid-cols-2 xl:grid-cols-4',
    };
@endphp

<div {{ $attributes->merge(['class' => "grid {$gridClass} gap-4"]) }}>
    @foreach($items as $item)
        <x-chart-card 
            :id="$item['id']"
            :title="$item['title']"
            :height="$item['height'] ?? 'h-[260px]'"
        />
    @endforeach
</div>