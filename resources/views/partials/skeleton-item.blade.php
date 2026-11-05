{{-- ═══════════════════════════════════════════════════════════════════
     Skeleton Item v2 — نوع واحد فقط حسب $type
     ─────────────────────────────────────────────────────────────────
     الأنواع الأساسية:
       product-card | category-tile | brand-tile | store-card
       review-card  | banner-card   | promo-card | search-item
       table-row    | list-item     | text-block | chat-item
       cart-item    | order-card    | notification-item

     ملاحظة: بعض الأنواع تحتوي wrapper (flex-none w-...) لتعمل
             داخل sliders أو قوائم أفقية.
═══════════════════════════════════════════════════════════════════ --}}
@switch($type ?? 'product-card')

    {{-- ═══════════════ 1. Product Card (grid) ═══════════════ --}}
    @case('product-card')
        <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <div class="gl-sk aspect-square w-full"></div>
            <div class="p-3 sm:p-4 space-y-2">
                <div class="gl-sk gl-sk-line w-3/4"></div>
                <div class="gl-sk gl-sk-line w-1/2"></div>
                <div class="gl-sk gl-sk-line w-1/3 !h-5 mt-3"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 2. Category Tile ═══════════════ --}}
    @case('category-tile')
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-4 border border-gray-100 flex flex-col items-center">
            <div class="gl-sk gl-sk-img w-14 h-14 rounded-[14px] mb-2.5"></div>
            <div class="gl-sk gl-sk-line w-16"></div>
            <div class="gl-sk gl-sk-line w-10 !h-2 mt-1"></div>
        </div>
    @break

    {{-- ═══════════════ 3. Brand Tile — مع wrapper flex لـ slider ═══════════════ --}}
    @case('brand-tile')
        <div class="snap-start flex-none w-[110px] sm:w-[130px] md:w-[150px]">
            <div class="bg-white rounded-2xl p-3 sm:p-4 border border-gray-100">
                <div class="gl-sk gl-sk-img w-full aspect-square rounded-xl mb-3"></div>
                <div class="gl-sk gl-sk-line w-3/4 mx-auto"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 4. Store Card ═══════════════ --}}
    @case('store-card')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 text-center">
            <div class="gl-sk gl-sk-avatar w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3"></div>
            <div class="gl-sk gl-sk-line w-2/3 mx-auto mb-1.5"></div>
            <div class="gl-sk gl-sk-line w-1/3 mx-auto !h-2"></div>
            <div class="gl-sk gl-sk-line w-1/2 mx-auto !h-2 mt-2"></div>
        </div>
    @break

    {{-- ═══════════════ 5. Review Card ═══════════════ --}}
    @case('review-card')
        <div class="bg-gray-50 rounded-2xl p-5 border border-gray-100">
            <div class="flex items-center gap-3 mb-3">
                <div class="gl-sk gl-sk-avatar w-11 h-11"></div>
                <div class="flex-1">
                    <div class="gl-sk gl-sk-line w-1/2 mb-1.5"></div>
                    <div class="gl-sk gl-sk-line w-1/3 !h-2"></div>
                </div>
            </div>
            <div class="space-y-1.5">
                <div class="gl-sk gl-sk-line w-full"></div>
                <div class="gl-sk gl-sk-line w-full"></div>
                <div class="gl-sk gl-sk-line w-3/5"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 6. Banner Card — مع wrapper snap-start ═══════════════ --}}
    @case('banner-card')
        <div class="snap-start flex-none w-[85%] sm:w-1/2 lg:w-1/3 xl:w-1/4">
            <div class="relative rounded-2xl overflow-hidden h-[160px] sm:h-[200px] lg:h-[240px] bg-white border border-gray-100">
                <div class="gl-sk w-full h-full"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 7. Promo Card — مع wrapper snap-start ═══════════════ --}}
    @case('promo-card')
        <div class="promo-slide snap-start flex-none w-[85%] sm:w-[48%] lg:w-1/3">
            <div class="rounded-2xl p-5 sm:p-6 lg:p-7 min-h-[180px] sm:min-h-[200px] lg:min-h-[220px] bg-white border border-gray-100 space-y-3">
                <div class="gl-sk gl-sk-line w-24 !h-5 rounded-full"></div>
                <div class="gl-sk gl-sk-line w-3/4 !h-5 mt-4"></div>
                <div class="gl-sk gl-sk-line w-full"></div>
                <div class="gl-sk gl-sk-line w-2/3"></div>
                <div class="gl-sk gl-sk-line w-32 !h-8 rounded-lg mt-6"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 8. Table Row ═══════════════ --}}
    @case('table-row')
        <tr class="border-b border-gray-100">
            <td class="p-3"><div class="gl-sk gl-sk-line w-24"></div></td>
            <td class="p-3"><div class="gl-sk gl-sk-line w-32"></div></td>
            <td class="p-3"><div class="gl-sk gl-sk-line w-20"></div></td>
            <td class="p-3"><div class="gl-sk gl-sk-line w-16"></div></td>
        </tr>
    @break

    {{-- ═══════════════ 9. List Item ═══════════════ --}}
    @case('list-item')
        <div class="flex items-center gap-3 py-3">
            <div class="gl-sk gl-sk-avatar w-12 h-12 flex-shrink-0"></div>
            <div class="flex-1 min-w-0">
                <div class="gl-sk gl-sk-line w-3/4 mb-2"></div>
                <div class="gl-sk gl-sk-line w-1/2 !h-2"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 10. Text Block ═══════════════ --}}
    @case('text-block')
        <div class="space-y-2">
            <div class="gl-sk gl-sk-line w-full"></div>
            <div class="gl-sk gl-sk-line w-full"></div>
            <div class="gl-sk gl-sk-line w-2/3"></div>
        </div>
    @break

    {{-- ═══════════════ 11. Search Item — لـ dropdown البحث ═══════════════ --}}
    @case('search-item')
        <div class="flex items-center gap-3 px-3 py-2">
            <div class="gl-sk w-9 h-9 rounded-lg flex-shrink-0"></div>
            <div class="flex-1 min-w-0">
                <div class="gl-sk gl-sk-line w-3/4 mb-1.5"></div>
                <div class="gl-sk gl-sk-line w-1/2 !h-2"></div>
            </div>
            <div class="gl-sk gl-sk-line w-3 h-3 !rounded-full flex-shrink-0"></div>
        </div>
    @break

    {{-- ═══════════════ 12. Chat Item — للمحادثات ═══════════════ --}}
    @case('chat-item')
        <div class="flex items-start gap-3 p-3">
            <div class="relative flex-shrink-0">
                <div class="gl-sk gl-sk-avatar w-12 h-12"></div>
                <div class="gl-sk absolute bottom-0 left-0 w-3 h-3 !rounded-full ring-2 ring-white"></div>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between mb-1.5">
                    <div class="gl-sk gl-sk-line w-24"></div>
                    <div class="gl-sk gl-sk-line w-10 !h-2"></div>
                </div>
                <div class="gl-sk gl-sk-line w-full mb-1"></div>
                <div class="gl-sk gl-sk-line w-2/3 !h-2"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 13. Cart Item — لعنصر في السلة ═══════════════ --}}
    @case('cart-item')
        <div class="flex gap-3 py-4">
            <div class="gl-sk w-20 h-20 rounded-xl flex-shrink-0"></div>
            <div class="flex-1 min-w-0 space-y-2">
                <div class="gl-sk gl-sk-line w-3/4"></div>
                <div class="gl-sk gl-sk-line w-1/2 !h-2"></div>
                <div class="flex items-center justify-between gap-2 mt-3">
                    <div class="gl-sk gl-sk-line w-24 !h-8 rounded-lg"></div>
                    <div class="gl-sk gl-sk-line w-16 !h-5"></div>
                </div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 14. Order Card — لبطاقة طلب ═══════════════ --}}
    @case('order-card')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 space-y-3">
            <div class="flex items-center justify-between">
                <div class="gl-sk gl-sk-line w-32"></div>
                <div class="gl-sk gl-sk-line w-20 !h-5 rounded-full"></div>
            </div>
            <div class="flex gap-3">
                <div class="gl-sk w-14 h-14 rounded-lg flex-shrink-0"></div>
                <div class="gl-sk w-14 h-14 rounded-lg flex-shrink-0"></div>
                <div class="gl-sk w-14 h-14 rounded-lg flex-shrink-0"></div>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                <div class="gl-sk gl-sk-line w-24"></div>
                <div class="gl-sk gl-sk-line w-20 !h-5"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 15. Notification Item ═══════════════ --}}
    @case('notification-item')
        <div class="flex items-start gap-3 p-3 border-b border-gray-100">
            <div class="gl-sk w-10 h-10 rounded-full flex-shrink-0"></div>
            <div class="flex-1 min-w-0 space-y-2">
                <div class="gl-sk gl-sk-line w-2/3"></div>
                <div class="gl-sk gl-sk-line w-full !h-2"></div>
                <div class="gl-sk gl-sk-line w-16 !h-2"></div>
            </div>
        </div>
    @break

    {{-- ═══════════════ 16. Navbar Item — لعنصر منيو ═══════════════ --}}
    @case('navbar-item')
        <div class="flex items-center gap-3 px-4 py-3">
            <div class="gl-sk w-5 h-5 rounded flex-shrink-0"></div>
            <div class="gl-sk gl-sk-line w-28"></div>
        </div>
    @break

    {{-- ═══════════════ 17. Form Field ═══════════════ --}}
    @case('form-field')
        <div class="space-y-2">
            <div class="gl-sk gl-sk-line w-24"></div>
            <div class="gl-sk w-full h-11 rounded-lg"></div>
        </div>
    @break

    {{-- ═══════════════ 18. Stat Card — للـ dashboard ═══════════════ --}}
    @case('stat-card')
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100">
            <div class="flex items-start justify-between mb-3">
                <div class="gl-sk w-10 h-10 rounded-xl"></div>
                <div class="gl-sk gl-sk-line w-12 !h-2"></div>
            </div>
            <div class="gl-sk gl-sk-line w-20 !h-7 mb-2"></div>
            <div class="gl-sk gl-sk-line w-24 !h-2"></div>
        </div>
    @break

    {{-- ═══════════════ Default ═══════════════ --}}
    @default
        <div class="gl-sk gl-sk-line w-full h-10"></div>
@endswitch