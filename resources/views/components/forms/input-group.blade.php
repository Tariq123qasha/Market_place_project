@props([
    'type' => 'text',
    'name',
    'id' => null,
    'label' => null,
    'placeholder' => null,
    'value' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'autocomplete' => null,
    'icon' => null,
    'iconPosition' => 'right',
    'hint' => null,
    'error' => null,
    'size' => 'md',
])

@php
    $id = $id ?? $name;
    
    $sizeClasses = match($size) {
        'sm' => 'px-3 py-2 text-sm',
        'md' => 'px-4 py-3.5',
        'lg' => 'px-5 py-4 text-lg',
        default => 'px-4 py-3.5',
    };
    
    $iconPadding = $icon ? ($iconPosition === 'right' ? 'pr-12' : 'pl-12') : '';
    
    $stateClasses = '';
    if ($error) {
        $stateClasses = 'border-red-300 focus:border-red-500 focus:ring-red-50';
    } else {
        $stateClasses = 'border-gray-200 focus:border-indigo-500 focus:ring-indigo-50';
    }
    
    if ($disabled) {
        $stateClasses = 'bg-gray-100 border-gray-200 cursor-not-allowed opacity-60';
    }
    
    if ($readonly) {
        $stateClasses = 'bg-gray-50 border-gray-200 cursor-default';
    }
@endphp

<div class="w-full" x-data="{ focused: false, hasValue: '{{ $value }}'.length > 0 }">
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 mb-2">
            @if($icon && $iconPosition === 'left')
                <i class="fas {{ $icon }} ml-1 text-gray-400"></i>
            @endif
            {{ $label }}
            @if($required)
                <span class="text-red-500 mr-0.5">*</span>
            @endif
        </label>
    @endif

    <div class="relative group" 
         :class="{ 'is-focused': focused }">
        
        {{-- Left Icon --}}
        @if($icon && $iconPosition === 'left')
            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-[.is-focused]:text-indigo-500 transition-colors z-10">
                <i class="fas {{ $icon }}"></i>
            </div>
        @endif

        {{-- Input Element --}}
        <input 
            type="{{ $type }}" 
            id="{{ $id }}"
            name="{{ $name }}" 
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder ?? $label }}"
            @if($required) required @endif
            @if($disabled) disabled @endif
            @if($readonly) readonly @endif
            @if($autofocus) autofocus @endif
            @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @focus="focused = true"
            @blur="focused = false; hasValue = $el.value.length > 0"
            {{ $attributes->merge([
                'class' => "w-full {$sizeClasses} {$iconPadding} bg-gray-50 border-2 {$stateClasses} rounded-2xl text-gray-900 placeholder-gray-400 transition-all duration-200 focus:bg-white focus:ring-4 focus:outline-none"
            ]) }}
        >

        {{-- Right Icon --}}
        @if($icon && $iconPosition === 'right')
            <div class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 group-[.is-focused]:text-indigo-500 transition-colors z-10">
                <i class="fas {{ $icon }}"></i>
            </div>
        @endif

        {{-- Clear Button --}}
        @if(!$required && !$disabled && !$readonly)
            <button type="button" 
                    x-show="hasValue && focused"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-75"
                    x-transition:enter-end="opacity-100 scale-100"
                    @click="hasValue = false; $el.closest('.relative').querySelector('input').value = ''; $el.closest('.relative').querySelector('input').focus()"
                    class="absolute {{ $icon && $iconPosition === 'right' ? 'left-4' : 'left-4' }} top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors z-10">
                <i class="fas fa-times-circle"></i>
            </button>
        @endif
    </div>

    {{-- Hint Text --}}
    @if($hint && !$error)
        <p class="mt-1.5 text-xs text-gray-400 flex items-center gap-1">
            <i class="fas fa-info-circle text-xs"></i>
            {{ $hint }}
        </p>
    @endif

    {{-- Error Message --}}
    @if($error)
        <p class="mt-1.5 text-sm text-red-600 flex items-center gap-1 animate-slide-down">
            <i class="fas fa-exclamation-circle text-xs flex-shrink-0"></i>
            <span>{{ $error }}</span>
        </p>
    @else
        {{-- Laravel Validation Error --}}
        @error($name)
            <p class="mt-1.5 text-sm text-red-600 flex items-center gap-1 animate-slide-down">
                <i class="fas fa-exclamation-circle text-xs flex-shrink-0"></i>
                <span>{{ $message }}</span>
            </p>
        @enderror
    @endif
</div>