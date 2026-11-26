@php
    $headers = ['المنتج', 'التصنيف', 'السعر', 'الحالة', 'المتغيرات', 'المشاهدات', 'الطلبات', 'الكمية المباعة', 'إجراءات'];

    $statusConfig = [
        'active'         => ['label' => 'نشط',          'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'pending_review' => ['label' => 'قيد المراجعة', 'color' => 'amber',   'icon' => 'fa-clock'],
        'draft'          => ['label' => 'مسودة',        'color' => 'slate',   'icon' => 'fa-pen'],
        'rejected'       => ['label' => 'مرفوض',        'color' => 'rose',    'icon' => 'fa-times-circle'],
    ];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد منتجات مطابقة">
    @foreach($products as $product)
        @php
            $st = $statusConfig[$product->status] ?? ['label' => $product->status, 'color' => 'slate', 'icon' => 'fa-info-circle'];
            $hasDiscount = $product->compare_at_price > $product->price;
        @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

            {{-- ═══ المنتج ═══ --}}
            <td class="px-4 py-3.5">
                <div class="flex items-center gap-3 min-w-0">
                    <img
                        src="{{ $product->thumbnail_url }}"
                        alt="{{ $product->name }}"
                        loading="lazy"
                        class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 text-sm truncate max-w-[200px]">{{ $product->name }}</p>
                        <p class="text-[10px] text-slate-400 mt-0.5 font-mono truncate" dir="ltr">
                            SKU: {{ $product->sku ?: 'غير محدد' }}
                        </p>
                    </div>
                </div>
            </td>

            {{-- ═══ التصنيف ═══ --}}
            <td class="px-4 py-3.5">
                <span class="text-xs font-semibold text-slate-600 truncate max-w-[120px] inline-block">
                    {{ $product->category?->name ?? 'بدون تصنيف' }}
                </span>
            </td>

            {{-- ═══ السعر (مع السعر المشطوب) ═══ --}}
            <td class="px-4 py-3.5">
                <p class="font-bold text-sm text-slate-900 tabular-nums">
                    {{ number_format((float) $product->price, 2) }}
                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                </p>
                @if($hasDiscount)
                    <p class="text-[10px] text-slate-400 line-through mt-0.5 tabular-nums">
                        {{ number_format((float) $product->compare_at_price, 2) }}
                    </p>
                @endif
            </td>

            {{-- ═══ الحالة ═══ --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $st['color'] }}-100 text-{{ $st['color'] }}-700 rounded-full text-[11px] font-bold">
                    <i class="fas {{ $st['icon'] }} text-[9px]"></i> {{ $st['label'] }}
                </span>
            </td>

            {{-- ═══ المتغيرات ═══ --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center justify-center min-w-[32px] px-2 py-1 bg-violet-50 border border-violet-200/60 text-violet-700 rounded-lg text-xs font-bold tabular-nums">
                    {{ number_format($product->variants_count ?? 0) }}
                </span>
            </td>

            {{-- ═══ المشاهدات ═══ --}}
            <td class="px-4 py-3.5 text-center">
                <div class="flex items-center justify-center gap-1 text-sm font-bold text-sky-700 tabular-nums">
                    <i class="fas fa-eye text-[10px]"></i>
                    {{ number_format($product->views_count ?? 0) }}
                </div>
            </td>

            {{-- ═══ الطلبات ═══ --}}
            <td class="px-4 py-3.5 text-center">
                <p class="font-bold text-sm text-violet-700 tabular-nums">{{ number_format($product->orders_count ?? 0) }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">
                    تم تسليم {{ number_format($product->delivered_orders_count ?? 0) }}
                </p>
            </td>

            {{-- ═══ الكمية المباعة ═══ --}}
            <td class="px-4 py-3.5 text-center">
                <span class="font-bold text-sm text-rose-600 tabular-nums">{{ number_format($product->sold_quantity ?? 0) }}</span>
                <span class="text-[10px] text-slate-400">قطعة</span>
            </td>

            {{-- ═══ إجراءات ═══ --}}
            <td class="px-4 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('branch.products.show', $product) }}"
                       title="عرض المنتج"
                       class="inline-flex items-center justify-center w-8 h-8 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 hover:border-sky-200 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    <a href="{{ route('branch.products.edit', $product) }}"
                       title="تعديل المنتج"
                       class="inline-flex items-center justify-center w-8 h-8 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    {{-- ✅ الحذف عبر Global Actions (يعمل بعد AJAX) --}}
                    <button type="button"
                            onclick="event.preventDefault(); BranchProductActions.delete({{ $product->id }}, @js(route('branch.products.destroy', $product)), @js($product->name))"
                            title="حذف المنتج"
                            class="inline-flex items-center justify-center w-8 h-8 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- Mobile Cards --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <x-slot:mobile>
        @foreach($products as $product)
            @php
                $st = $statusConfig[$product->status] ?? ['label' => $product->status, 'color' => 'slate', 'icon' => 'fa-info-circle'];
                $hasDiscount = $product->compare_at_price > $product->price;
            @endphp
            <x-mobile-card
                :image="$product->thumbnail_url"
                :title="$product->name"
                :subtitle="'SKU: ' . ($product->sku ?: 'غير محدد')"
                :status-color="$st['color']"
                :status-label="$st['label']"
                type-color="indigo"
                :type-label="$product->category?->name ?? 'بدون تصنيف'"
                :url="route('branch.products.show', $product)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    {{-- السعر --}}
                    <div class="bg-emerald-50 rounded-lg p-2.5 border border-emerald-200/50">
                        <p class="text-[10px] text-emerald-700 mb-0.5">السعر</p>
                        <p class="font-bold text-emerald-700 text-xs tabular-nums">
                            {{ number_format((float) $product->price, 2) }} ر.س
                        </p>
                        @if($hasDiscount)
                            <p class="text-[9px] text-slate-400 line-through mt-0.5 tabular-nums">
                                {{ number_format((float) $product->compare_at_price, 2) }}
                            </p>
                        @endif
                    </div>

                    {{-- المتغيرات --}}
                    <div class="bg-violet-50 rounded-lg p-2.5 border border-violet-200/50">
                        <p class="text-[10px] text-violet-700 mb-0.5">المتغيرات</p>
                        <p class="font-bold text-violet-700 text-xs tabular-nums">
                            {{ number_format($product->variants_count ?? 0) }}
                        </p>
                    </div>

                    {{-- المشاهدات --}}
                    <div class="bg-sky-50 rounded-lg p-2.5 border border-sky-200/50">
                        <p class="text-[10px] text-sky-700 mb-0.5">المشاهدات</p>
                        <p class="font-bold text-sky-700 text-xs tabular-nums">
                            {{ number_format($product->views_count ?? 0) }}
                        </p>
                    </div>

                    {{-- الكمية المباعة --}}
                    <div class="bg-rose-50 rounded-lg p-2.5 border border-rose-200/50">
                        <p class="text-[10px] text-rose-700 mb-0.5">الكمية المباعة</p>
                        <p class="font-bold text-rose-700 text-xs tabular-nums">
                            {{ number_format($product->sold_quantity ?? 0) }} قطعة
                        </p>
                    </div>

                    {{-- الطلبات (عرض كامل) --}}
                    <div class="col-span-2 bg-slate-50 rounded-lg p-2.5 border border-slate-200/60 flex items-center justify-between">
                        <span class="text-[10px] text-slate-500 font-bold">
                            <i class="fas fa-shopping-cart text-violet-500 text-[9px] me-1"></i>
                            إجمالي الطلبات
                        </span>
                        <span class="text-[11px] text-slate-800 font-bold tabular-nums">
                            {{ number_format($product->orders_count ?? 0) }}
                            <span class="text-[10px] text-slate-400 font-normal">
                                (مُسلَّم: {{ number_format($product->delivered_orders_count ?? 0) }})
                            </span>
                        </span>
                    </div>
                </div>

                <x-slot:actions>
                    <a href="{{ route('branch.products.show', $product) }}"
                       class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i> عرض
                    </a>
                    <a href="{{ route('branch.products.edit', $product) }}"
                       class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button"
                            onclick="BranchProductActions.delete({{ $product->id }}, @js(route('branch.products.destroy', $product)), @js($product->name))"
                            class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all"
                            title="حذف">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

{{-- ✅ الترقيم الموحد (بدون loader مكرر) --}}
<x-pagination :paginator="$products" />