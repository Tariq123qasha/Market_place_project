@props(['key', 'value', 'fieldCfg' => [], 'label', 'hint' => null])

<label for="setting_{{ $key }}"
       class="group flex items-start gap-3
              p-3.5 sm:p-4
              bg-gradient-to-l from-indigo-50/50 via-purple-50/30 to-indigo-50/50
              border-2 border-slate-200/70 hover:border-indigo-300
              rounded-xl
              cursor-pointer
              transition-all duration-200">

    {{-- Info Section --}}
    <div class="min-w-0 flex-1">
        <p class="font-bold text-slate-900 text-xs sm:text-sm leading-tight">
            {{ $label }}
        </p>
        @if($hint)
        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 leading-relaxed">
            {{ $hint }}
        </p>
        @endif
    </div>

    {{-- Hidden input (يُرسل 0 عند عدم التحديد) --}}
    <input type="hidden" name="{{ $key }}" value="0">

    {{-- Toggle Checkbox (باستخدام appearance-none + checked:) --}}
    <input type="checkbox"
           id="setting_{{ $key }}"
           name="{{ $key }}"
           value="1"
           class="toggle-switch shrink-0 mt-0.5"
           {{ old($key, $value) ? 'checked' : '' }}>
</label>

@once
@push('styles')
<style>
    .toggle-switch {
        /* Reset native appearance */
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;

        /* Dimensions */
        width: 2.75rem;    /* 44px */
        height: 1.5rem;    /* 24px */
        border-radius: 9999px;

        /* Background */
        background-color: #cbd5e1; /* slate-300 */

        /* Position for ::after */
        position: relative;
        cursor: pointer;

        /* Transition */
        transition: background-color 0.3s ease;

        /* Reset border */
        border: none;
        outline: none;

        /* Flex to prevent layout shifts */
        flex-shrink: 0;
    }

    /* Track when checked */
    .toggle-switch:checked {
        background-color: #4f46e5; /* indigo-600 */
    }

    /* Knob (::after) */
    .toggle-switch::after {
        content: '';
        position: absolute;
        top: 2px;
        inset-inline-start: 2px;

        width: 1.25rem;   /* 20px */
        height: 1.25rem;  /* 20px */
        border-radius: 9999px;

        background-color: #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);

        transition: transform 0.3s ease;
    }

    /* Move knob when checked (RTL) */
    .toggle-switch:checked::after {
        transform: translateX(-1.25rem);
    }

    /* LTR override (في حال تغيير dir) */
    html[dir="ltr"] .toggle-switch:checked::after,
    body[dir="ltr"] .toggle-switch:checked::after {
        transform: translateX(1.25rem);
    }

    /* Hover */
    .toggle-switch:hover {
        background-color: #94a3b8; /* slate-400 */
    }

    .toggle-switch:checked:hover {
        background-color: #4338ca; /* indigo-700 */
    }

    /* Focus */
    .toggle-switch:focus-visible {
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.3);
    }
</style>
@endpush
@endonce