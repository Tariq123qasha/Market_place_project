<div class="relative w-full">

    {{-- Search Input --}}
    <div class="relative">

        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            wire:click="openDropdown"
            wire:keydown.escape="closeDropdown"
            wire:keydown.arrow-down.prevent="openDropdown"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            class="w-full px-3 py-2.5 pe-10 min-h-[44px]
                   text-sm bg-slate-50 border-2 border-slate-200
                   rounded-xl focus:border-indigo-500
                   focus:ring-2 focus:ring-indigo-500/20
                   focus:bg-white outline-none transition duration-150"
        >

        {{-- Search Icon --}}
        <span
            class="absolute end-3 top-1/2 -translate-y-1/2
                   text-slate-400 pointer-events-none"
        >

            @if($search)
                <i class="fas fa-search text-xs"></i>
            @else
                <i class="fas fa-chevron-down text-xs"></i>
            @endif

        </span>


        {{-- Clear Button --}}
        @if($search || $selectedId !== null)

            <button
                type="button"
                wire:click="clearSelection"
                class="absolute end-9 top-1/2 -translate-y-1/2
                       w-6 h-6 rounded-full hover:bg-slate-200
                       flex items-center justify-center
                       text-slate-400 hover:text-slate-700
                       transition z-10"
                title="مسح الاختيار"
                aria-label="مسح الاختيار"
            >

                <i class="fas fa-times text-[10px]"></i>

            </button>

        @endif


        {{-- Hidden Input --}}
        <input
            type="hidden"
            name="{{ $name }}"
            value="{{ $selectedId ?? '' }}"
        >

    </div>


    {{-- Outside Click Overlay --}}
    @if($isOpen)

        <div
            class="fixed inset-0 z-[90]"
            wire:click="closeDropdown"
        ></div>

    @endif


    {{-- Dropdown --}}
    @if($isOpen)

        <div
            class="absolute z-[100] top-full start-0 end-0 mt-1
                   bg-white border border-slate-200 rounded-xl
                   shadow-xl max-h-64 overflow-y-auto"
        >

            <div class="py-1">


                {{-- Empty Option --}}
                @if($emptyLabel)

                    <button
                        type="button"
                        wire:click="clearSelection"
                        class="w-full text-right px-4 py-3
                               text-sm text-slate-500 italic
                               cursor-pointer hover:bg-slate-50
                               transition"
                    >

                        <i class="fas fa-list-ul me-2 text-slate-400"></i>

                        {{ $emptyLabel }}

                    </button>

                @endif


                {{-- Results --}}
                @forelse($items as $item)

                    <button
                        type="button"

                        wire:key="smart-select-item-{{ md5((string) $item['id']) }}"

                        wire:click="selectItem(@js($item['id']))"

                        class="w-full text-right px-4 py-3
                               text-sm text-slate-700
                               cursor-pointer hover:bg-indigo-50
                               hover:text-indigo-700
                               flex items-center justify-between
                               gap-3 transition duration-150
                               {{ $selectedId === $item['id']
                                    ? 'bg-indigo-50 text-indigo-700'
                                    : '' }}"
                    >

                        <span class="flex items-center gap-2 min-w-0">

                            <span
                                class="w-8 h-8 shrink-0 rounded-lg
                                       bg-indigo-50 text-indigo-500
                                       flex items-center justify-center"
                            >

                                <i class="fas fa-list text-xs"></i>

                            </span>

                            <span class="truncate font-medium">
                                {{ $item['name'] }}
                            </span>

                        </span>


                        @if($selectedId === $item['id'])

                            <i class="fas fa-check text-indigo-500 text-xs"></i>

                        @else

                            <i class="fas fa-chevron-left text-slate-300 text-[10px]"></i>

                        @endif

                    </button>

                @empty

                    <div class="px-4 py-6 text-center">

                        <div
                            class="w-10 h-10 mx-auto mb-2 rounded-xl
                                   bg-slate-100 flex items-center justify-center"
                        >

                            <i class="fas fa-search text-slate-400"></i>

                        </div>

                        <p class="text-sm font-bold text-slate-600">
                            لا توجد نتائج
                        </p>

                        <p class="text-xs text-slate-400 mt-1">
                            جرّب البحث بكلمة أخرى.
                        </p>

                    </div>

                @endforelse

            </div>

        </div>

    @endif

</div>