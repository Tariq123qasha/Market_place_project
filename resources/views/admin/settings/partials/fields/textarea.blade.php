@props(['key', 'value', 'label', 'rows' => 4, 'required' => false])

<div class="md:col-span-2">
    <label for="{{ $key }}" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
        <i class="fas fa-align-right text-indigo-500 text-[10px] me-1"></i>
        {{ $label ?? ucwords(str_replace('_', ' ', $key)) }}
        @if($required) <span class="text-rose-500">*</span> @endif
    </label>

    <textarea name="{{ $key }}"
              id="{{ $key }}"
              rows="{{ $rows }}"
              @if($required) required @endif
              class="w-full px-3 sm:px-4 py-3
                     text-xs sm:text-sm
                     border-2 border-slate-200 rounded-xl
                     bg-slate-50 hover:bg-slate-100
                     text-slate-800 placeholder:text-slate-400
                     focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                     outline-none resize-none
                     transition-all duration-200
                     @error($key) border-rose-300 @enderror">{{ old($key, $value) }}</textarea>

    @error($key)
    <p class="text-[11px] text-rose-500 mt-1.5 flex items-center gap-1.5">
        <i class="fas fa-info-circle text-[10px]"></i>
        <span>{{ $message }}</span>
    </p>
    @enderror
</div>