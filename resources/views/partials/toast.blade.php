{{-- ═══════════════════════════════════════════════════════════
     Toast Notification — Performance Edition
     ✅ CSS-only progress bar (بدون setInterval)
     ✅ Per-toast timers (بدون تعارض)
     ✅ @once (يمنع تحميل السكربت مرتين)
═══════════════════════════════════════════════════════════ --}}

<div x-data="toastHandler()"
     @show-toast.window="add($event.detail.message, $event.detail.type, $event.detail.duration)"
     class="fixed top-16 sm:top-20 start-3 sm:start-4 z-[100] space-y-2.5 pointer-events-none"
     style="max-width: 380px; width: calc(100% - 1.5rem);">

    <template x-for="toast in toasts" :key="toast.id">
        <div x-show="toast.show"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @mouseenter="pause(toast.id)"
             @mouseleave="resume(toast.id)"
             @click="remove(toast.id)"
             :class="{
                 'bg-emerald-50 border-emerald-200 text-emerald-900': toast.type === 'success',
                 'bg-rose-50 border-rose-200 text-rose-900': toast.type === 'error',
                 'bg-amber-50 border-amber-200 text-amber-900': toast.type === 'warning',
                 'bg-cyan-50 border-cyan-200 text-cyan-900': toast.type === 'info',
             }"
             class="relative pointer-events-auto border rounded-2xl p-3.5 sm:p-4 shadow-lg flex items-start gap-3 cursor-pointer hover:shadow-xl transition-shadow duration-200"
             role="alert"
             aria-live="polite">

            <div class="flex-shrink-0 mt-0.5">
                <i :class="{
                    'fas fa-check-circle text-emerald-500': toast.type === 'success',
                    'fas fa-exclamation-circle text-rose-500': toast.type === 'error',
                    'fas fa-exclamation-triangle text-amber-500': toast.type === 'warning',
                    'fas fa-info-circle text-cyan-500': toast.type === 'info',
                }" class="text-base sm:text-lg"></i>
            </div>

            <div class="flex-1 min-w-0">
                <p x-text="toast.message" class="text-xs sm:text-sm font-bold leading-relaxed break-words"></p>
            </div>

            <button @click.stop="remove(toast.id)"
                    class="flex-shrink-0 w-7 h-7 rounded-lg hover:bg-black/5 flex items-center justify-center transition-colors"
                    aria-label="إغلاق">
                <i class="fas fa-times text-[10px]"></i>
            </button>

            {{-- ✅ Progress Bar: CSS Animation فقط — بدون setInterval --}}
            <div class="absolute bottom-0 start-0 end-0 h-1 rounded-b-2xl overflow-hidden bg-black/5"
                 x-show="toast.show">
                <div class="h-full toast-progress"
                     :class="{
                         'bg-emerald-500': toast.type === 'success',
                         'bg-rose-500': toast.type === 'error',
                         'bg-amber-500': toast.type === 'warning',
                         'bg-cyan-500': toast.type === 'info',
                         'toast-paused': toast.paused,
                     }"
                     :style="`animation-duration: ${toast.duration}ms`"
                     x-init="$el.style.animation = 'none'; $el.offsetHeight; $el.style.animation = `"></div>
            </div>
        </div>
    </template>
</div>

@once
@push('styles')
<style>
    @keyframes toastProgress {
        from { width: 100%; }
        to   { width: 0%; }
    }
    .toast-progress {
        width: 100%;
        animation: toastProgress linear forwards;
    }
    .toast-paused {
        animation-play-state: paused;
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/toast.js') }}" defer></script>
@endpush
@endonce