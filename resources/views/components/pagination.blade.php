{{-- resources/views/components/pagination.blade.php --}}
@props(['paginator'])

@if ($paginator->hasPages())
    <div class="p-4 border-t border-slate-100 bg-slate-50/50 pagination-container">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-xs text-slate-500 tabular-nums">
                عرض {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} من {{ $paginator->total() }}
            </p>
            <div class="flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-300 flex items-center justify-center"><i class="fas fa-chevron-right text-[10px]"></i></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 flex items-center justify-center transition-colors duration-150"><i class="fas fa-chevron-right text-[10px]"></i></a>
                @endif

                <span class="px-3 h-9 rounded-lg bg-slate-50 text-slate-700 font-bold text-xs flex items-center justify-center tabular-nums">
                    {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                </span>

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 flex items-center justify-center transition-colors duration-150"><i class="fas fa-chevron-left text-[10px]"></i></a>
                @else
                    <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-300 flex items-center justify-center"><i class="fas fa-chevron-left text-[10px]"></i></span>
                @endif
            </div>
        </div>
    </div>
@endif