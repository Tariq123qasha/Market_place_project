@props([
    'id' => 'filterForm',
    'resetEvent' => 'reset-filters'
])

<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 relative z-20">
    {{-- نمرر خصائص الفورم مثل @submit.prevent --}}
    <form id="{{ $id }}" {{ $attributes->merge(['class' => 'flex flex-col lg:flex-row lg:items-end gap-3']) }}>
        
        {{-- الحاوية الذكية للحقول: تتكيف مع أي عدد من الحقول --}}
        <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 w-full">
            {{ $slot }}
        </div>

        {{-- الأزرار --}}
        <div class="flex gap-2 w-full lg:w-auto mt-2 lg:mt-0 shrink-0">
            <button type="submit" class="flex-1 lg:flex-none lg:w-32 min-h-[44px] bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 transition duration-150 flex items-center justify-center gap-2 shadow-md shadow-indigo-500/20">
                <i class="fas fa-search text-xs"></i>
                <span>تصفية</span>
            </button>
            
            {{-- زر المسح يطلق حدثاً للجافاسكريبت --}}
            <button type="button" 
                    @click="window.dispatchEvent(new CustomEvent('{{ $resetEvent }}'))"
                    class="w-11 h-11 flex items-center justify-center bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition duration-150 shrink-0" 
                    title="مسح الفلاتر">
                <i class="fas fa-rotate-left"></i>
            </button>
        </div>
    </form>
</div>