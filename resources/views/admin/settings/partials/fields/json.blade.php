@props(['key', 'value', 'label', 'rows' => 4])

@php
    $jsonValue = is_array($value)
        ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        : $value;
@endphp

<div class="md:col-span-2">
    <label for="{{ $key }}" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
        <i class="fas fa-code text-indigo-500 text-[10px] me-1"></i>
        {{ $label ?? ucwords(str_replace('_', ' ', $key)) }}
    </label>

    <textarea name="{{ $key }}"
              id="{{ $key }}"
              rows="{{ $rows }}"
              dir="ltr"
              class="w-full px-3 sm:px-4 py-3
                     font-mono text-xs sm:text-sm
                     border-2 border-slate-200 rounded-xl
                     bg-slate-50 hover:bg-slate-100
                     text-slate-800
                     focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                     outline-none resize-none
                     transition-all duration-200
                     @error($key) border-rose-300 @enderror">{{ old($key, $jsonValue) }}</textarea>

    <p class="text-[10px] sm:text-[11px] text-slate-400 mt-1.5 flex items-center gap-1.5">
        <i class="fas fa-info-circle text-[10px]"></i>
        <span>أدخل قيمة JSON صحيحة</span>
    </p>

    @error($key)
    <p class="text-[11px] text-rose-500 mt-1.5">{{ $message }}</p>
    @enderror
</div>