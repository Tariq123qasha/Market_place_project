@props(['for'])

@error($for)
    <p {{ $attributes->merge(['class' => 'mt-2 text-sm text-red-600 flex items-center gap-1 animate-slide-down']) }}>
        <i class="fas fa-exclamation-circle text-xs flex-shrink-0"></i>
        <span>{{ $message }}</span>
    </p>
@enderror