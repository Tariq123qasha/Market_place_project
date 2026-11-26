<div 
    x-data="toastComponent()" 
    @toast.window="addToast($event.detail)"
    class="fixed bottom-24 left-1/2 -translate-x-1/2 z-[9999] flex flex-col items-center gap-2 pointer-events-none"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div 
            x-show="toast.visible"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="pointer-events-auto flex items-center gap-3 px-6 py-3.5 rounded-full shadow-xl backdrop-blur-md"
            :class="{
                'bg-[#059669] text-white': toast.type === 'success',
                'bg-rose-600 text-white': toast.type === 'error',
                'bg-amber-500 text-white': toast.type === 'warning',
                'bg-slate-800 text-white': toast.type === 'info'
            }"
        >
            <div class="w-6 h-6 flex items-center justify-center shrink-0">
                <i class="fas text-lg" :class="{
                    'fa-check-circle': toast.type === 'success',
                    'fa-times-circle': toast.type === 'error',
                    'fa-exclamation-triangle': toast.type === 'warning',
                    'fa-info-circle': toast.type === 'info'
                }"></i>
            </div>
            <span class="font-bold text-sm tracking-wide" x-text="toast.message"></span>
        </div>
    </template>
</div>

@push('scripts')
<script>
    function toastComponent() {
        return {
            toasts: [],
            counter: 0,
            addToast(detail) {
                const id = ++this.counter;
                
                this.toasts.push({
                    id: id,
                    type: detail.type || 'info',
                    message: detail.message || '',
                    visible: false
                });

                setTimeout(() => {
                    const t = this.toasts.find(x => x.id === id);
                    if (t) t.visible = true;
                }, 10);

                setTimeout(() => {
                    const t = this.toasts.find(x => x.id === id);
                    if (t) t.visible = false;
                    
                    setTimeout(() => {
                        this.toasts = this.toasts.filter(x => x.id !== id);
                    }, 300);
                }, 3000);
            }
        }
    }
</script>
@endpush