@props(['key', 'value', 'label'])

<div class="space-y-2">
    <label class="block text-[11px] sm:text-xs font-bold text-slate-700">
        <i class="fas fa-image text-indigo-500 text-[10px] me-1"></i>
        {{ $label ?? ucwords(str_replace('_', ' ', $key)) }}
    </label>

    <div class="flex items-center gap-3">
        @if($value)
        <div class="shrink-0 w-16 h-16 rounded-xl overflow-hidden
                    ring-2 ring-slate-200 bg-slate-100">
            <img src="{{ $value }}" alt="{{ $label }}"
                 class="w-full h-full object-cover">
        </div>
        @else
        <div class="shrink-0 w-16 h-16 rounded-xl
                    bg-gradient-to-br from-slate-100 to-slate-200
                    ring-1 ring-slate-200/50
                    flex items-center justify-center">
            <i class="fas fa-image text-slate-400 text-xl"></i>
        </div>
        @endif

        <div class="flex-1 min-w-0">
            <input type="file" name="{{ $key }}" id="{{ $key }}" accept="image/*"
                   class="block w-full text-xs sm:text-sm text-slate-500
                          file:me-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0
                          file:text-xs file:font-bold
                          file:bg-gradient-to-br file:from-indigo-600 file:to-purple-600
                          file:text-white
                          hover:file:from-indigo-700 hover:file:to-purple-700
                          file:cursor-pointer file:transition-all file:duration-200">
        </div>
    </div>

    @if($value)
    <p class="text-[10px] sm:text-[11px] text-slate-400 flex items-center gap-1.5">
        <i class="fas fa-info-circle text-[10px]"></i>
        <span>اترك الحقل فارغاً للإبقاء على الصورة الحالية</span>
    </p>
    @endif
</div>