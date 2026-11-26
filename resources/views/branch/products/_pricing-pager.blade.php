@if ($products->hasPages())
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
        <p class="text-xs text-slate-500 tabular-nums">
            عرض <strong class="text-slate-700">{{ $products->firstItem() ?? 0 }}</strong>
            – <strong class="text-slate-700">{{ $products->lastItem() ?? 0 }}</strong>
            من <strong class="text-slate-700">{{ $products->total() }}</strong>
        </p>
        <nav class="flex items-center gap-1" aria-label="التنقل بين الصفحات">
            @if ($products->onFirstPage())
                <span class="px-2.5 py-1.5 min-h-[36px] min-w-[36px] inline-flex items-center justify-center text-xs rounded-lg bg-slate-100 text-slate-400 cursor-not-allowed">
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </span>
            @else
                <a href="{{ $products->previousPageUrl() }}" class="px-2.5 py-1.5 min-h-[36px] min-w-[36px] inline-flex items-center justify-center text-xs rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 active:scale-95 transition-all">
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </a>
            @endif
            <span class="px-3 py-1.5 min-h-[36px] inline-flex items-center justify-center text-xs font-bold text-slate-700 tabular-nums bg-slate-50 rounded-lg">
                {{ $products->currentPage() }} / {{ $products->lastPage() }}
            </span>
            @if ($products->hasMorePages())
                <a href="{{ $products->nextPageUrl() }}" class="px-2.5 py-1.5 min-h-[36px] min-w-[36px] inline-flex items-center justify-center text-xs rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 active:scale-95 transition-all">
                    <i class="fas fa-chevron-left text-[10px]"></i>
                </a>
            @else
                <span class="px-2.5 py-1.5 min-h-[36px] min-w-[36px] inline-flex items-center justify-center text-xs rounded-lg bg-slate-100 text-slate-400 cursor-not-allowed">
                    <i class="fas fa-chevron-left text-[10px]"></i>
                </span>
            @endif
        </nav>
    </div>
@endif