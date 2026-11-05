<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        protected SearchService $searchService
    ) {}

    /**
     * GET /api/search/suggest?q=...
     * اقتراحات تلقائية أثناء الكتابة.
     */
    public function suggest(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $suggestions = $this->searchService->suggest($request->input('q'), 6);

        return response()->json([
            'query' => $request->input('q'),
            ...$suggestions,
        ]);
    }

    /**
     * GET /api/search?q=...
     * البحث الكامل (JSON).
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
        ]);

        $products = $this->searchService->searchProducts(
            $request->input('q', ''),
            $request->only(['category_id', 'brand_id', 'product_type', 'min_price', 'max_price', 'sort']),
            (int) $request->input('per_page', 24)
        );

        return response()->json([
            'total'    => $products->total(),
            'per_page' => $products->perPage(),
            'page'     => $products->currentPage(),
            'items'    => $products->items(),
        ]);
    }

    /**
     * POST /api/search/record
     * تسجيل عملية بحث.
     */
    public function record(Request $request): JsonResponse
    {
        $request->validate([
            'q'             => ['required', 'string', 'min:2', 'max:200'],
            'results_count' => ['nullable', 'integer', 'min:0'],
            'source'        => ['nullable', 'in:navbar,products_page,api'],
        ]);

        $this->searchService->recordSearch(
            $request->input('q'),
            $request->user()?->id,
            session()->getId(),
            (int) $request->input('results_count', 0),
            $request->input('source', 'api')
        );

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/search/history
     * آخر عمليات البحث.
     */
    public function history(Request $request): JsonResponse
    {
        $history = $this->searchService->getRecentSearches(
            $request->user()?->id,
            session()->getId(),
            8
        );

        return response()->json([
            'history' => $history->map(fn ($h) => [
                'query' => $h->query,
                'url'   => route('products.index', ['search' => $h->query]),
            ]),
        ]);
    }

    /**
     * DELETE /api/search/history
     * مسح سجل البحث.
     */
    public function clearHistory(Request $request): JsonResponse
    {
        $this->searchService->clearHistory(
            $request->user()?->id,
            session()->getId()
        );

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/search/popular
     * أشهر عمليات البحث.
     */
    public function popular(): JsonResponse
    {
        $popular = $this->searchService->getPopularSearches(8);

        return response()->json([
            'popular' => $popular->map(fn ($p) => [
                'query' => $p->query,
                'count' => $p->search_count,
                'url'   => route('products.index', ['search' => $p->query]),
            ]),
        ]);
    }
}