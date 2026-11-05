@if ($paginator->hasPages())
<nav role="navigation" aria-label="التنقل بين الصفحات" class="flex items-center justify-between">
    <div class="flex-1 flex sm:hidden">
        @if ($paginator->onFirstPage())
            <span class="px-4 py-2 text-gray-400 bg-gray-100 rounded-xl cursor-not-allowed">السابق</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="px-4 py-2 text-indigo-600 bg-indigo-50 rounded-xl hover:bg-indigo-100 transition-colors">السابق</a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="px-4 py-2 text-indigo-600 bg-indigo-50 rounded-xl hover:bg-indigo-100 transition-colors">التالي</a>
        @else
            <span class="px-4 py-2 text-gray-400 bg-gray-100 rounded-xl cursor-not-allowed">التالي</span>
        @endif
    </div>

    <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
        <p class="text-sm text-gray-600">
            عرض
            <span class="font-medium">{{ $paginator->firstItem() }}</span>
            إلى
            <span class="font-medium">{{ $paginator->lastItem() }}</span>
            من
            <span class="font-medium">{{ $paginator->total() }}</span>
            نتيجة
        </p>

        <div class="flex gap-2">
            @foreach ($elements as $element)
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="w-10 h-10 bg-indigo-600 text-white rounded-xl flex items-center justify-center font-medium">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="w-10 h-10 bg-white text-gray-700 rounded-xl flex items-center justify-center hover:bg-indigo-50 transition-colors">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>
    </div>
</nav>
@endif