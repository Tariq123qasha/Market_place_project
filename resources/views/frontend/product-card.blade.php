{{--
    ═══════════════════════════════════════════════════════════════
    🎴 Product Card Partial

    المتغيرات المتوقعة:
        $product : App\Models\Product (مع images, branch.store, variants محمّلة)

    📸 الصور: public/products_images/
    ═══════════════════════════════════════════════════════════════
--}}

@php
    // ═══════════════════════════════════════════════════════════
    // 📊 حساب القيم مرة واحدة
    // ═══════════════════════════════════════════════════════════

    $productId     = $product->id;
    $productUrl    = route('products.show', $product->slug ?? $product->id);

    // المخزون
    $totalStock    = (int) ($product->current_stock ?? ($product->variants->sum('quantity') ?? 0));
    $isOutOfStock  = $totalStock <= 0;
    $isLowStock    = !$isOutOfStock && $totalStock <= 5;

    // المبيعات
    $soldCount     = (int) ($product->total_sold ?? 0);
    $totalIncoming = (int) ($product->total_incoming ?? ($soldCount + $totalStock));
    $soldPercent   = (int) ($product->sold_percentage ?? ($totalIncoming > 0 ? round(($soldCount / $totalIncoming) * 100) : 0));
    $soldPercent   = max(0, min(100, $soldPercent));

    // الخصم
    $discount      = (int) ($product->discount_percentage ?? 0);
    $hasDiscount   = $discount > 0;

    // ═══════════════════════════════════════════════════════════
    // 🖼️ صور المنتج — من public/products_images/
    // ═══════════════════════════════════════════════════════════
    $placeholder   = asset('images/placeholder-product.png');
    $primaryImage  = $placeholder; // افتراضي

    if ($product->relationLoaded('images') && $product->images->count() > 0) {
        $primary = $product->images->firstWhere('is_primary', true)
            ?? $product->images->first();

        if ($primary) {
            $raw = $primary->getRawOriginal('image_url') ?? $primary->image_url ?? '';

            if (!empty($raw)) {
                // 1) رابط خارجي كامل
                if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                    $primaryImage = $raw;
                }
                // 2) مسار يبدأ بـ products_images/ (مخزّن في DB مسبقاً)
                elseif (str_starts_with($raw, 'products_images/')) {
                    $primaryImage = asset($raw);
                }
                // 3) مسار يبدأ بـ /products_images/
                elseif (str_starts_with($raw, '/products_images/')) {
                    $primaryImage = asset(ltrim($raw, '/'));
                }
                // 4) اسم ملف فقط → products_images/
                else {
                    $primaryImage = asset('products_images/' . basename($raw));
                }
            }
        }
    }

    // المتغير الأول
    $firstVariant  = $product->relationLoaded('variants')
        ? $product->variants->firstWhere('is_active', true)
        : null;

    // المتجر
    $storeName     = $product->branch->store->name ?? ($product->branch->name ?? 'متجر');

    // التقييمات
    $rating        = (float) ($product->average_rating ?? 0);
    $reviewsCount  = (int) ($product->total_reviews ?? 0);

    // السعر
    $price         = (float) $product->price;
    $comparePrice  = (float) ($product->compare_at_price ?? 0);
    $showCompare   = $comparePrice > $price;
@endphp

<div class="group relative bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:border-transparent hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col">

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 🖼️ IMAGE BLOCK                                                --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="relative aspect-square overflow-hidden bg-gray-50">

        {{-- Image --}}
        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImage }}"
                 alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                 loading="lazy"
                 decoding="async"
                 onerror="this.onerror=null; this.src='{{ $placeholder }}';">
        </a>

        {{-- ═══ Badges (top-right) ═══ --}}
        <div class="absolute top-3 right-3 z-10 flex flex-col gap-2 pointer-events-none">
            @if($hasDiscount)
                <span class="px-2.5 py-1 bg-red-500 text-white text-xs font-bold rounded-lg shadow-lg">
                    -{{ $discount }}%
                </span>
            @endif

            @if($product->is_featured ?? false)
                <span class="px-2.5 py-1 bg-gradient-to-l from-amber-400 to-amber-500 text-white text-[11px] font-bold rounded-lg shadow-lg flex items-center gap-1">
                    <i class="fas fa-crown text-[10px]"></i>
                    مميز
                </span>
            @endif

            @if($isOutOfStock)
                <span class="px-2.5 py-1 bg-gray-800 text-white text-[11px] font-bold rounded-lg shadow-lg">
                    نفد
                </span>
            @endif
        </div>

        {{-- ═══ Action Buttons (top-left) ═══ --}}
        <div class="absolute top-3 left-3 z-20 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-300">

            {{-- Wishlist --}}
            <button type="button"
                    onclick="event.preventDefault(); event.stopPropagation(); document.getElementById('wishlist-form-{{ $productId }}').submit();"
                    class="w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-red-500 hover:bg-red-50 hover:scale-110 active:scale-95 transition"
                    title="إضافة للمفضلة">
                <i class="far fa-heart text-sm"></i>
            </button>
            <form id="wishlist-form-{{ $productId }}" action="{{ route('wishlist.toggle', $product) }}" method="POST" class="hidden">
                @csrf
                @if($firstVariant)
                    <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                @endif
            </form>

            {{-- Compare --}}
            <button type="button"
                    onclick="event.preventDefault(); event.stopPropagation(); document.getElementById('compare-form-{{ $productId }}').submit();"
                    class="w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-indigo-600 hover:bg-indigo-50 hover:scale-110 active:scale-95 transition"
                    title="إضافة للمقارنة">
                <i class="fas fa-exchange-alt text-xs"></i>
            </button>
            <form id="compare-form-{{ $productId }}" action="{{ route('compare.toggle', $product) }}" method="POST" class="hidden">
                @csrf
            </form>

            {{-- Quick View (optional) --}}
            @if(Route::has('products.quick-view'))
                <a href="{{ route('products.quick-view', $product) }}"
                   class="w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-purple-600 hover:bg-purple-50 hover:scale-110 active:scale-95 transition"
                   title="عرض سريع">
                    <i class="far fa-eye text-sm"></i>
                </a>
            @endif
        </div>

        {{-- ═══ Out of stock overlay ═══ --}}
        @if($isOutOfStock)
            <div class="absolute inset-0 bg-white/70 backdrop-blur-[1px] z-10 flex items-center justify-center">
                <div class="px-4 py-2 bg-red-500 text-white text-sm font-bold rounded-xl shadow-lg flex items-center gap-2">
                    <i class="fas fa-times-circle"></i>
                    نفد المخزون
                </div>
            </div>
        @endif

        {{-- ═══ Quick Add (bottom, appears on hover) ═══ --}}
        @if(!$isOutOfStock)
            <div class="absolute bottom-0 left-0 right-0 p-3 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-20">
                <form action="{{ route('cart.add', $product) }}" method="POST">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    @if($firstVariant)
                        <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                    @endif
                    <button type="submit"
                            class="w-full py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white text-sm font-bold rounded-xl shadow-lg flex items-center justify-center gap-2 transition">
                        <i class="fas fa-cart-plus"></i>
                        <span>أضف للسلة</span>
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 📝 CONTENT BLOCK                                              --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="p-4 flex flex-col flex-1">

        {{-- Store name --}}
        <div class="flex items-center gap-1.5 mb-1.5">
            <i class="fas fa-store text-[10px] text-gray-400"></i>
            <p class="text-xs text-gray-400 truncate">{{ $storeName }}</p>
        </div>

        {{-- Product name --}}
        <a href="{{ $productUrl }}" class="block mb-2">
            <h3 class="font-medium text-gray-800 text-sm leading-snug line-clamp-2 min-h-[2.5rem] group-hover:text-indigo-600 transition">
                {{ $product->name }}
            </h3>
        </a>

        {{-- ═══ Rating ═══ --}}
        <div class="flex items-center gap-1.5 mb-2.5">
            <div class="flex items-center gap-0.5">
                @for($i = 1; $i <= 5; $i++)
                    <i class="fas fa-star text-[10px] {{ $i <= round($rating) ? 'text-yellow-400' : 'text-gray-200' }}"></i>
                @endfor
            </div>
            <span class="text-[11px] text-gray-500">
                {{ number_format($rating, 1) }}
                @if($reviewsCount > 0)
                    <span class="text-gray-300">•</span>
                    ({{ $reviewsCount }})
                @endif
            </span>
        </div>

        {{-- ═══ Sold Progress ═══ --}}
        @if($totalIncoming > 0)
            <div class="mb-3">
                <div class="flex items-center justify-between text-[10px] mb-1.5">
                    <span class="font-medium {{ $soldPercent >= 80 ? 'text-red-600' : 'text-gray-600' }}">
                        <i class="fas fa-fire {{ $soldPercent >= 80 ? 'text-red-500' : 'text-orange-400' }}"></i>
                        مباع <strong>{{ number_format($soldCount) }}</strong>
                    </span>

                    <span class="font-medium {{ $isLowStock ? 'text-red-600' : 'text-gray-500' }}">
                        @if($isLowStock)
                            <i class="fas fa-exclamation-triangle text-[8px]"></i>
                        @endif
                        @if($isOutOfStock)
                            نفد
                        @else
                            متبقي {{ $totalStock }}
                        @endif
                    </span>
                </div>

                <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-500
                        {{ $isOutOfStock
                            ? 'bg-gray-300'
                            : ($soldPercent >= 80
                                ? 'bg-gradient-to-l from-red-500 to-rose-600'
                                : ($soldPercent >= 50
                                    ? 'bg-gradient-to-l from-amber-400 to-orange-500'
                                    : 'bg-gradient-to-l from-indigo-400 to-purple-500')) }}"
                         style="width: {{ max(3, $soldPercent) }}%"></div>
                </div>

                @if($soldPercent >= 80 && !$isOutOfStock)
                    <p class="text-[9px] text-red-600 mt-1 font-semibold">
                        <i class="fas fa-bolt"></i> الكمية تنفد بسرعة!
                    </p>
                @endif
            </div>
        @endif

        {{-- ═══ Price + Cart (bottom) ═══ --}}
        <div class="mt-auto flex items-end justify-between gap-2 pt-3 border-t border-gray-50">

            <div class="flex flex-col min-w-0">
                <span class="text-lg font-black text-gray-900 leading-tight">
                    {{ number_format($price, 2) }}
                    <span class="text-xs font-medium text-gray-500">ر.س</span>
                </span>
                @if($showCompare)
                    <span class="text-xs text-gray-400 line-through">
                        {{ number_format($comparePrice, 2) }}
                    </span>
                @endif
            </div>

            {{-- Quick add for mobile (always visible) --}}
            @if(!$isOutOfStock)
                <form action="{{ route('cart.add', $product) }}" method="POST" class="md:hidden">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    @if($firstVariant)
                        <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                    @endif
                    <button type="submit"
                            class="w-9 h-9 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white shadow-md flex items-center justify-center transition active:scale-95">
                        <i class="fas fa-cart-plus text-xs"></i>
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>