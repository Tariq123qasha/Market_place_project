<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SearchHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SearchService
{
    private const CACHE_TTL = 3600; // ساعة واحدة

    // ═══════════════════════════════════════════════════════════════
    // 🔍 البحث الكامل (Full Search)
    // ═══════════════════════════════════════════════════════════════

    /**
     * البحث المتقدم في المنتجات.
     */
 public function searchProducts(string $query = '', array $filters = [], int $perPage = 24)
{
    // ═══════════════════════════════════════════════════════════
    // 1️⃣ الاستعلام الأساسي + Eager Loading
    // ═══════════════════════════════════════════════════════════
    $builder = Product::query()
        ->where('status', 'active')
        ->with([
            'images',
            'branch',
            'variants',
        ]);

    // ═══════════════════════════════════════════════════════════
    // 2️⃣ withSum: حساب المبيعات مرة واحدة (لا N+1)
    // ═══════════════════════════════════════════════════════════
    $builder->withSum([
        'orderItems as delivered_sales_sum' => function ($q) {
            $q->whereHas('subOrder', fn ($sq) => $sq->where('status', 'delivered'));
        }
    ], 'quantity');

    // ═══════════════════════════════════════════════════════════
    // 3️⃣ البحث النصي (Full-text أو LIKE)
    // ═══════════════════════════════════════════════════════════
    if (! empty($query)) {
        $builder->where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('short_description', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%")
              ->orWhere('sku', 'like', "%{$query}%")
              ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$query}%"))
              ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$query}%"));
        });
    }

    // ═══════════════════════════════════════════════════════════
    // 4️⃣ الفلاتر
    // ═══════════════════════════════════════════════════════════

    // الفئة
    if (! empty($filters['category_id'])) {
        $builder->where('category_id', $filters['category_id']);
    }

    // الماركة
    if (! empty($filters['brand_id'])) {
        $builder->where('brand_id', $filters['brand_id']);
    }

    // نوع المنتج
    if (! empty($filters['product_type'])) {
        $builder->where('product_type', $filters['product_type']);
    }

    // السعر
    if (! empty($filters['min_price'])) {
        $builder->where('price', '>=', (float) $filters['min_price']);
    }
    if (! empty($filters['max_price'])) {
        $builder->where('price', '<=', (float) $filters['max_price']);
    }

    // ═══════════════════════════════════════════════════════════
    // 5️⃣ الترتيب
    // ═══════════════════════════════════════════════════════════
    $sort = $filters['sort'] ?? 'latest';

    switch ($sort) {
        case 'bestselling':
            $this->applyBestsellingSort($builder);
            break;

        case 'price_asc':
            $builder->orderBy('price', 'asc');
            break;

        case 'price_desc':
            $builder->orderBy('price', 'desc');
            break;

        case 'rating':
            $builder->orderByDesc('average_rating')->orderByDesc('total_reviews');
            break;

        case 'discount':
            $builder->whereNotNull('compare_at_price')
                    ->whereColumn('compare_at_price', '>', 'price')
                    ->orderByRaw('((compare_at_price - price) / compare_at_price) DESC');
            break;

        case 'latest':
        default:
            $builder->latest('created_at');
            break;
    }

    return $builder->paginate($perPage)->withQueryString();
}

    // ═══════════════════════════════════════════════════════════════
    // 🎯 البحث الذكي — استراتيجية متعددة الطبقات
    // ═══════════════════════════════════════════════════════════════

    /**
     * تطبيق البحث الذكي متعدد الطبقات.
     *
     * الطبقات (بالترتيب من الأقوى للأضعف):
     *   1. بحث دقيق في الاسم
     *   2. بحث في SKU / الباركود
     *   3. بحث في التصنيف
     *   4. بحث في الماركة
     *   5. بحث في الوصف / النوع
     */
    private function applySmartSearch($query, string $search): void
    {
        $terms = $this->extractTerms($search);

        $query->where(function ($q) use ($terms, $search) {

            // ═══ 1) الاسم (الأولوية القصوى) ═══
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('slug', 'LIKE', "%{$search}%");
            });

            // ═══ 2) SKU / الباركود ═══
            $q->orWhere('sku', 'LIKE', "%{$search}%")
              ->orWhere('barcode', 'LIKE', "%{$search}%");

            // ═══ 3) الوصف القصير / الكامل ═══
            $q->orWhere('short_description', 'LIKE', "%{$search}%")
              ->orWhere('description', 'LIKE', "%{$search}%");

            // ═══ 4) التصنيف ═══
            $q->orWhereHas('category', function ($catQ) use ($search) {
                $catQ->where('name', 'LIKE', "%{$search}%");
            });

            // ═══ 5) الماركة ═══
            $q->orWhereHas('brand', function ($brandQ) use ($search) {
                $brandQ->where('name', 'LIKE', "%{$search}%");
            });

            // ═══ 6) المتجر (الفرع) ═══
            $q->orWhereHas('branch.store', function ($storeQ) use ($search) {
                $storeQ->where('name', 'LIKE', "%{$search}%");
            });

            // ═══ 7) البحث بالكلمات المنفصلة (كل كلمة على حدة — OR) ═══
            if (count($terms) > 1) {
                $q->orWhere(function ($sub) use ($terms) {
                    foreach ($terms as $term) {
                        $sub->orWhere('name', 'LIKE', "%{$term}%");
                    }
                });
            }
        });
    }

    /**
     * تقسيم النص إلى كلمات.
     */
    private function extractTerms(string $search): array
    {
        $terms = preg_split('/[\s,،؛;]+/u', $search, -1, PREG_SPLIT_NO_EMPTY);
        return array_filter(array_map('trim', $terms), fn ($t) => mb_strlen($t) >= 2);
    }

    // ═══════════════════════════════════════════════════════════════
    // ↕️ الترتيب
    // ═══════════════════════════════════════════════════════════════

   /**
 * تطبيق الترتيب.
 */
private function applySorting($query, string $sort, string $search): void
{
    match ($sort) {
        'price_asc'   => $query->orderBy('products.price', 'asc'),
        'price_desc'  => $query->orderBy('products.price', 'desc'),
        'top_rated'   => $query->orderByDesc('products.average_rating'),
        'latest'      => $query->latest('products.created_at'),
        'bestselling' => $this->applyBestsellingSort($query),
        default       => $this->applyRelevanceSorting($query, $search),
    };
}

/**
 * ✅ ترتيب حسب الأكثر مبيعاً — حساب فعلي من الطلبات المُسلَّمة.
 */
private function applyBestsellingSort($query): void
{
    // ✅ withSum موجود في searchProducts — نستخدمه للترتيب فقط
    $query
        ->reorder()
        ->orderByDesc('delivered_sales_sum')
        ->orderByDesc('products.created_at');
}

/**
 * ✅ ترتيب حسب الصلة (Relevance).
 */
private function applyRelevanceSorting($query, string $search): void
{
    if (empty($search)) {
        $query->latest('products.created_at');
        return;
    }

    $startsWith = $search . '%';
    $contains   = '%' . $search . '%';

    $query
        ->orderByRaw(
            "CASE
                WHEN products.name LIKE ? THEN 3
                WHEN products.name LIKE ? THEN 2
                WHEN products.sku  LIKE ? THEN 1
                ELSE 0
            END DESC",
            [$startsWith, $contains, $contains]
        )
        ->orderByDesc('products.average_rating')
        ->orderByDesc('products.created_at');
}

    // ═══════════════════════════════════════════════════════════════
    // 💡 الاقتراحات التلقائية (Autocomplete)
    // ═══════════════════════════════════════════════════════════════

    /**
     * الاقتراحات التلقائية أثناء الكتابة.
     *
     * @return array{products: array, categories: array, brands: array, did_you_mean: ?string}
     */
    public function suggest(string $query, int $limit = 6): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return [
                'products'     => [],
                'categories'   => [],
                'brands'       => [],
                'did_you_mean' => null,
            ];
        }

        // ═══ تصحيح إملائي ═══
        $corrected = $this->correctSpelling($query);
        $didYouMean = $corrected !== $query ? $corrected : null;
        $searchTerm = $didYouMean ?? $query;

        return [
            'products'     => $this->suggestProducts($searchTerm, $limit),
            'categories'   => $this->suggestCategories($searchTerm, 4),
            'brands'       => $this->suggestBrands($searchTerm, 4),
            'did_you_mean' => $didYouMean,
        ];
    }

    private function suggestProducts(string $term, int $limit): array
    {
        return Product::query()
            ->where('status', 'active')
            ->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', "%{$term}%")
                  ->orWhere('sku', 'LIKE', "%{$term}%");
            })
            ->with(['images' => fn ($q) => $q->where('is_primary', true)->take(1)])
            ->orderByRaw("CASE WHEN name LIKE ? THEN 1 ELSE 2 END", [$term . '%'])
            ->take($limit)
            ->get()
            ->map(fn ($p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'price' => number_format((float) $p->price, 2),
                'image' => $this->productImageUrl($p),
                'url'   => route('products.show', $p->slug),
            ])
            ->toArray();
    }

    private function suggestCategories(string $term, int $limit): array
    {
        return Category::query()
            ->where('is_active', true)
            ->where('name', 'LIKE', "%{$term}%")
            ->orderBy('position')
            ->take($limit)
            ->get(['id', 'name', 'slug', 'image_url'])
            ->map(fn ($c) => [
                'id'    => $c->id,
                'name'  => $c->name,
                'image' => $this->categoryImageUrl($c),
                'url'   => route('categories.show', $c->slug),
            ])
            ->toArray();
    }

    private function suggestBrands(string $term, int $limit): array
    {
        return Brand::query()
            ->where('is_active', true)
            ->where('name', 'LIKE', "%{$term}%")
            ->orderBy('position')
            ->take($limit)
            ->get(['id', 'name', 'slug', 'logo_url'])
            ->map(fn ($b) => [
                'id'    => $b->id,
                'name'  => $b->name,
                'image' => $this->brandLogoUrl($b),
                'url'   => route('products.index', ['brand_id' => $b->id]),
            ])
            ->toArray();
    }

    // ═══════════════════════════════════════════════════════════════
    // 🔤 تصحيح الأخطاء الإملائية
    // ═══════════════════════════════════════════════════════════════

    /**
     * تصحيح الأخطاء الإملائية باستخدام Levenshtein Distance.
     */
    public function correctSpelling(string $query): string
    {
        $query = trim($query);

        if (mb_strlen($query) < 3) {
            return $query;
        }

        $dictionary = $this->getDictionary();

        // ═══ إذا كان النص موجوداً تماماً → لا تصحيح ═══
        if (isset($dictionary[mb_strtolower($query, 'UTF-8')])) {
            return $query;
        }

        $words = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY);
        $corrected = [];

        foreach ($words as $word) {
            $lowerWord = mb_strtolower($word, 'UTF-8');

            // الكلمة موجودة → احتفظ بها
            if (isset($dictionary[$lowerWord])) {
                $corrected[] = $word;
                continue;
            }

            // ═══ ابحث عن أقرب كلمة ═══
            $bestMatch = null;
            $bestDistance = PHP_INT_MAX;
            $maxDistance = mb_strlen($word) <= 4 ? 1 : 2;

            foreach ($dictionary as $knownWord => $originalForm) {
                // تجاهل الكلمات ذات الطول المختلف كثيراً
                if (abs(mb_strlen($knownWord) - mb_strlen($lowerWord)) > $maxDistance) {
                    continue;
                }

                $distance = $this->levenshteinUtf8($lowerWord, $knownWord);

                if ($distance < $bestDistance && $distance <= $maxDistance) {
                    $bestDistance = $distance;
                    $bestMatch = $originalForm;

                    if ($distance === 1) break; // تحسين الأداء
                }
            }

            $corrected[] = $bestMatch ?? $word;
        }

        return implode(' ', $corrected);
    }

    /**
     * بناء قاموس الكلمات من المنتجات والتصنيفات والماركات.
     */
    private function getDictionary(): array
    {
        return Cache::remember('search_dictionary', self::CACHE_TTL, function () {
            $dictionary = [];

            // ═══ من أسماء المنتجات ═══
            Product::where('status', 'active')
                ->select('name')
                ->chunk(500, function ($products) use (&$dictionary) {
                    foreach ($products as $product) {
                        foreach (preg_split('/[\s,،؛;]+/u', $product->name, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                            $word = trim($word);
                            if (mb_strlen($word) >= 3) {
                                $dictionary[mb_strtolower($word, 'UTF-8')] = $word;
                            }
                        }
                    }
                });

            // ═══ من التصنيفات ═══
            Category::where('is_active', true)
                ->select('name')
                ->each(function ($cat) use (&$dictionary) {
                    $word = trim($cat->name);
                    if (mb_strlen($word) >= 2) {
                        $dictionary[mb_strtolower($word, 'UTF-8')] = $word;
                    }
                });

            // ═══ من الماركات ═══
            Brand::where('is_active', true)
                ->select('name')
                ->each(function ($brand) use (&$dictionary) {
                    $word = trim($brand->name);
                    if (mb_strlen($word) >= 2) {
                        $dictionary[mb_strtolower($word, 'UTF-8')] = $word;
                    }
                });

            return $dictionary;
        });
    }

    /**
     * Levenshtein مسافة تدعم UTF-8 (للعربية).
     */
    private function levenshteinUtf8(string $s1, string $s2): int
    {
        $s1 = preg_split('//u', $s1, -1, PREG_SPLIT_NO_EMPTY);
        $s2 = preg_split('//u', $s2, -1, PREG_SPLIT_NO_EMPTY);

        $len1 = count($s1);
        $len2 = count($s2);

        if ($len1 === 0) return $len2;
        if ($len2 === 0) return $len1;

        $matrix = [];
        for ($i = 0; $i <= $len1; $i++) $matrix[$i][0] = $i;
        for ($j = 0; $j <= $len2; $j++) $matrix[0][$j] = $j;

        for ($i = 1; $i <= $len1; $i++) {
            for ($j = 1; $j <= $len2; $j++) {
                $cost = $s1[$i - 1] === $s2[$j - 1] ? 0 : 1;
                $matrix[$i][$j] = min(
                    $matrix[$i - 1][$j] + 1,
                    $matrix[$i][$j - 1] + 1,
                    $matrix[$i - 1][$j - 1] + $cost
                );
            }
        }

        return $matrix[$len1][$len2];
    }

    // ═══════════════════════════════════════════════════════════════
    // 📝 سجل البحث (Search History)
    // ═══════════════════════════════════════════════════════════════

    /**
     * تسجيل عملية بحث.
     */
    public function recordSearch(
        string $query,
        ?int $userId = null,
        ?string $sessionId = null,
        int $resultsCount = 0,
        string $source = 'products_page'
    ): void {
        $query = trim($query);

        if (mb_strlen($query) < 2) return;

        SearchHistory::create([
            'user_id'          => $userId,
            'session_id'       => $sessionId,
            'query'            => $query,
            'normalized_query' => SearchHistory::normalize($query),
            'results_count'    => $resultsCount,
            'source'           => $source,
            'ip_address'       => request()?->ip(),
            'user_agent'       => request()?->userAgent(),
        ]);
    }

    /**
     * جلب آخر عمليات البحث للمستخدم.
     */
    public function getRecentSearches(?int $userId, ?string $sessionId, int $limit = 8): Collection
    {
        $query = SearchHistory::query()
            ->recent(30)
            ->orderByDesc('created_at');

        if ($userId) {
            $query->forUser($userId);
        } elseif ($sessionId) {
            $query->forSession($sessionId);
        } else {
            return collect();
        }

        return $query
            ->get(['query', 'normalized_query', 'created_at'])
            ->unique('normalized_query')
            ->take($limit)
            ->values();
    }

    /**
     * أشهر عمليات البحث (Global Trending).
     */
  /**
 * أشهر عمليات البحث (Global Trending) — آخر 7 أيام.
 */
public function getPopularSearches(int $limit = 8): Collection
{
    $cacheKey = "search:popular:{$limit}";

    $data = Cache::remember($cacheKey, 600, function () use ($limit) {
        return SearchHistory::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->select('normalized_query', 'query', DB::raw('COUNT(*) as search_count'))
            ->groupBy('normalized_query', 'query')
            ->orderByDesc('search_count')
            ->take($limit)
            ->get()
            ->map(fn ($item) => [
                'query'            => (string) $item->query,
                'normalized_query' => (string) $item->normalized_query,
                'search_count'     => (int) $item->search_count,
            ])
            ->all();
    });

    return collect($data)->map(fn ($item) => (object) $item);
}
    

    /**
     * حذف سجل البحث للمستخدم.
     */
    public function clearHistory(?int $userId, ?string $sessionId): void
    {
        $query = SearchHistory::query();

        if ($userId) {
            $query->forUser($userId);
        } elseif ($sessionId) {
            $query->forSession($sessionId);
        } else {
            return;
        }

        $query->delete();
    }

    // ═══════════════════════════════════════════════════════════════
    // 🖼️ Helpers — روابط الصور
    // ═══════════════════════════════════════════════════════════════

 private function productImageUrl(Product $product): string
{
    $placeholder = asset('images/placeholder-product.png');

    $primary = $product->images->firstWhere('is_primary', true)
        ?? $product->images->first();

    if (!$primary) {
        return $placeholder;
    }

    // ✅ الحقول الصحيحة
    $raw = $primary->medium_url
        ?: $primary->original_url
        ?: $primary->thumbnail_url
        ?: $primary->large_url
        ?: '';

    $raw = trim((string) $raw);

    if ($raw === '') {
        return $placeholder;
    }

    if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
        return $raw;
    }

    if (str_starts_with($raw, 'storage/') || str_starts_with($raw, '/storage/')) {
        return asset(ltrim($raw, '/'));
    }

    if (str_starts_with($raw, 'products_images/') || str_starts_with($raw, '/products_images/')) {
        return asset(ltrim($raw, '/'));
    }

    return asset('products_images/' . basename($raw));
}
    private function categoryImageUrl(Category $category): ?string
    {
        $raw = $category->getRawOriginal('image_url');
        return !empty($raw) ? asset('category_image/' . basename($raw)) : null;
    }

    private function brandLogoUrl(Brand $brand): ?string
    {
        $raw = $brand->getRawOriginal('logo_url');
        return !empty($raw) ? asset('brand_image/' . basename($raw)) : null;
    }
}