@props(['id' => 'modal', 'maxWidth' => 'lg', 'closeable' => true])

<div x-data="{ open: false }" x-show="open" x-on:open-modal.window="if ($event.detail.id === '{{ $id }}') open = true"
     x-on:close-modal.window="if ($event.detail.id === '{{ $id }}') open = false"
     class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
    
    {{-- Overlay --}}
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" x-show="open"
         x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="{{ $closeable ? 'open = false' : '' }}"></div>

    {{-- Modal Content --}}
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div x-show="open" x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95"
             @click.away="{{ $closeable ? 'open = false' : '' }}"
             class="bg-white rounded-3xl shadow-2xl max-w-{{ $maxWidth }} w-full p-6 relative">
            
            @if($closeable)
            <button @click="open = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>