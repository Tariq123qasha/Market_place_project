@php
    $headers = [
        'المنتج',
        'الفرع',
        'النوع',
        'الشارة',
        'البداية',
        'النهاية',
        'الترتيب',
        'الحالة',
        'المشاهدات',
        'الطلبات',
        'طلبات التسليم',
        'الكمية المباعة',
        'إجراءات',
    ];

    $typeMap = [
        'admin_featured' => [
            'label' => 'إداري',
            'badge' => 'bg-sky-100 text-sky-700',
        ],
        'branch_paid' => [
            'label' => 'مدفوع',
            'badge' => 'bg-violet-100 text-violet-700',
        ],
        'campaign' => [
            'label' => 'حملة',
            'badge' => 'bg-amber-100 text-amber-700',
        ],
    ];
@endphp

<x-desktop-table
    :headers="$headers"
    loading-state="loadingTable"
    empty-message="لا توجد منتجات مميزة"
>
    @foreach($featured as $item)

        @php
            $t = $typeMap[$item->type] ?? [
                'label' => $item->type,
                'badge' => 'bg-slate-100 text-slate-700',
            ];

            $productName = $item->product?->name ?? 'Product';

            $fallbackImage = 'https://ui-avatars.com/api/?name='
                . urlencode($productName)
                . '&background=fef3c7&color=d97706';

            $productImage = $item->product?->primary_image_url ?: $fallbackImage;

            $viewsCount = $item->product?->views_count ?? 0;

            $ordersCount = $item->orders_count ?? 0;

            $deliveredOrdersCount = $item->delivered_orders_count ?? 0;

            $soldQuantity = $item->sold_quantity ?? 0;
        @endphp

        <tr class="group hover:bg-amber-50/30 transition-colors duration-200">

            {{-- المنتج --}}
            <td class="px-4 py-3.5">
                <div class="flex items-center gap-3 min-w-0">

                    <div class="w-12 h-12 rounded-xl bg-white border border-slate-200/70 p-1 shadow-sm shrink-0 overflow-hidden">
                        <img
                            src="{{ $productImage }}"
                            data-fallback="{{ $fallbackImage }}"
                            alt="{{ $productName }}"
                            loading="lazy"
                            class="w-full h-full object-cover rounded-lg"
                            onerror="this.onerror=null;this.src=this.dataset.fallback;"
                        >
                    </div>

                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 text-sm truncate max-w-[180px]">
                            {{ $productName }}
                        </p>

                        <p class="text-[10px] text-slate-500 font-mono mt-0.5">
                            SKU: {{ $item->product?->sku ?? '—' }}
                        </p>
                    </div>

                </div>
            </td>

            {{-- الفرع --}}
            <td class="px-4 py-3.5">
                <p class="text-sm font-bold text-slate-800 truncate max-w-[120px]">
                    {{ $item->branch?->user?->full_name ?? '—' }}
                </p>

                <p class="text-[10px] text-slate-500 truncate max-w-[120px]">
                    {{ $item->branch?->store?->name ?? '' }}
                </p>
            </td>

            {{-- النوع --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex px-2.5 py-1 {{ $t['badge'] }} rounded-full text-[11px] font-bold">
                    {{ $t['label'] }}
                </span>
            </td>

            {{-- الشارة --}}
            <td class="px-4 py-3.5 text-center text-sm text-slate-700">
                {{ $item->featured_label ?? '—' }}
            </td>

            {{-- البداية --}}
            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">
                {{ $item->starts_at ? $item->starts_at->format('Y-m-d') : 'فوري' }}
            </td>

            {{-- النهاية --}}
            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">
                {{ $item->expires_at ? $item->expires_at->format('Y-m-d') : 'بدون' }}
            </td>

            {{-- الترتيب --}}
            <td class="px-4 py-3.5 text-center font-bold text-slate-700 tabular-nums">
                {{ $item->position }}
            </td>

            {{-- الحالة --}}
            <td class="px-4 py-3.5 text-center">
                @if($item->is_active)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        نشط
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        معطل
                    </span>
                @endif
            </td>

            {{-- المشاهدات --}}
            <td class="px-4 py-3.5 text-center text-sm font-bold text-slate-700 tabular-nums">
                {{ number_format($viewsCount) }}
            </td>

            {{-- عدد الطلبات --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center justify-center min-w-[38px] px-2 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-bold tabular-nums">
                    {{ number_format($ordersCount) }}
                </span>
            </td>

            {{-- طلبات التسليم --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center justify-center min-w-[38px] px-2 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-bold tabular-nums">
                    {{ number_format($deliveredOrdersCount) }}
                </span>
            </td>

            {{-- الكمية المباعة --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center justify-center min-w-[38px] px-2 py-1 bg-violet-50 text-violet-700 rounded-lg text-xs font-bold tabular-nums">
                    {{ number_format($soldQuantity) }}
                </span>
            </td>

            {{-- الإجراءات --}}
            <td class="px-4 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">

                    <button
                        type="button"
                        onclick="openEditModal({{ $item->id }})"
                        class="inline-flex items-center justify-center w-8 h-8 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg transition-colors"
                        title="تعديل"
                    >
                        <i class="fas fa-edit text-[10px]"></i>
                    </button>

                    <button
                        type="button"
                        onclick="event.preventDefault(); FeaturedProductActions.destroy({{ $item->id }}, @js(route('admin.featured-products.destroy', $item)))"
                        class="inline-flex items-center justify-center w-8 h-8 bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg transition-colors"
                        title="إلغاء التمييز"
                    >
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>

                </div>
            </td>

        </tr>
    @endforeach

    {{-- =========================================================
         MOBILE CARDS
    ========================================================== --}}

    <x-slot:mobile>

        @foreach($featured as $item)

            @php
                $t = $typeMap[$item->type] ?? [
                    'label' => $item->type,
                    'badge' => 'bg-slate-100 text-slate-700',
                ];

                $productName = $item->product?->name ?? 'Product';

                $fallbackImage = 'https://ui-avatars.com/api/?name='
                    . urlencode($productName)
                    . '&background=fef3c7&color=d97706';

                $productImage = $item->product?->primary_image_url ?: $fallbackImage;

                $viewsCount = $item->product?->views_count ?? 0;

                $ordersCount = $item->orders_count ?? 0;

                $deliveredOrdersCount = $item->delivered_orders_count ?? 0;

                $soldQuantity = $item->sold_quantity ?? 0;
            @endphp

            <x-mobile-card
                :image="$productImage"
                :title="$productName"
                :subtitle="'SKU: ' . ($item->product?->sku ?? '—')"
                :status-color="$item->is_active ? 'emerald' : 'rose'"
                :status-label="$item->is_active ? 'نشط' : 'معطل'"
                :type-color="$item->type === 'admin_featured' ? 'sky' : ($item->type === 'branch_paid' ? 'violet' : ($item->type === 'campaign' ? 'amber' : 'slate'))"
                :type-label="$t['label']"
                :url="'#'"
            >

                {{-- بيانات الفرع --}}
                <div class="grid grid-cols-2 gap-2 mt-1">

                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">
                            الفرع
                        </p>

                        <p class="font-bold text-slate-800 text-xs truncate">
                            {{ $item->branch?->user?->full_name ?? '—' }}
                        </p>

                        <p class="text-[10px] text-slate-500 truncate mt-0.5">
                            {{ $item->branch?->store?->name ?? '' }}
                        </p>
                    </div>

                    {{-- المشاهدات --}}
                    <div class="bg-sky-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-sky-600 mb-0.5">
                            المشاهدات
                        </p>

                        <p class="font-bold text-sky-800 text-sm tabular-nums">
                            {{ number_format($viewsCount) }}
                        </p>
                    </div>

                    {{-- عدد الطلبات --}}
                    <div class="bg-indigo-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-indigo-600 mb-0.5">
                            عدد الطلبات
                        </p>

                        <p class="font-bold text-indigo-800 text-sm tabular-nums">
                            {{ number_format($ordersCount) }}
                        </p>
                    </div>

                    {{-- طلبات التسليم --}}
                    <div class="bg-emerald-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-emerald-600 mb-0.5">
                            طلبات التسليم
                        </p>

                        <p class="font-bold text-emerald-800 text-sm tabular-nums">
                            {{ number_format($deliveredOrdersCount) }}
                        </p>
                    </div>

                    {{-- الكمية المباعة --}}
                    <div class="col-span-2 bg-violet-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-violet-600 mb-0.5">
                            إجمالي الكمية المباعة
                        </p>

                        <p class="font-bold text-violet-800 text-sm tabular-nums">
                            {{ number_format($soldQuantity) }}
                        </p>
                    </div>

                    {{-- فترة التمييز --}}
                    <div class="col-span-2 bg-amber-50/70 rounded-lg p-2.5 border border-amber-100 text-[10px] text-amber-800 flex items-center justify-between gap-2">

                        <span>
                            <i class="far fa-calendar-alt ml-1"></i>
                            البداية:
                            {{ $item->starts_at ? $item->starts_at->format('Y-m-d') : 'فوري' }}
                        </span>

                        <span>
                            <i class="far fa-calendar-check ml-1"></i>
                            النهاية:
                            {{ $item->expires_at ? $item->expires_at->format('Y-m-d') : 'بدون' }}
                        </span>

                    </div>

                    {{-- الترتيب والشارة --}}
                    <div class="col-span-2 flex items-center justify-between px-1">

                        <span class="text-xs text-slate-500">
                            الشارة:
                            <strong class="text-slate-700">
                                {{ $item->featured_label ?? '—' }}
                            </strong>
                        </span>

                        <span class="text-xs text-slate-500">
                            الترتيب:
                            <strong class="text-slate-700 tabular-nums">
                                {{ $item->position }}
                            </strong>
                        </span>

                    </div>

                </div>

                {{-- أزرار الإجراءات --}}
                <x-slot:actions>

                    <button
                        type="button"
                        onclick="openEditModal({{ $item->id }})"
                        class="flex-1 inline-flex items-center justify-center gap-2 min-h-[44px] bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-bold text-xs rounded-xl transition-colors"
                    >
                        <i class="fas fa-edit text-[10px]"></i>
                        تعديل
                    </button>

                    <button
                        type="button"
                        onclick="event.preventDefault(); FeaturedProductActions.destroy({{ $item->id }}, @js(route('admin.featured-products.destroy', $item)))"
                        class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-xl transition-colors"
                        title="إلغاء التمييز"
                    >
                        <i class="fas fa-trash text-xs"></i>
                    </button>

                </x-slot:actions>

            </x-mobile-card>

        @endforeach

    </x-slot:mobile>

</x-desktop-table>

{{-- Pagination --}}
<x-pagination :paginator="$featured" color="amber" />