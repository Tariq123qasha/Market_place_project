@php
    /*
    |--------------------------------------------------------------------------
    | Table Headers
    |--------------------------------------------------------------------------
    */

    $headers = [
        'المنتج',
        'الفرع',
        'السعر',
        'الحالة',
        'المشاهدات',
        'الطلبات',
        'طلبات التسليم',
        'الكمية المباعة',
        'التاريخ',
        'إجراءات',
    ];

    /*
    |--------------------------------------------------------------------------
    | Product Status Configuration
    |--------------------------------------------------------------------------
    */

    $statusConfig = [

        'active' => [
            'label' => 'نشط',
            'color' => 'emerald',
            'icon' => 'fa-check-circle',
        ],

        'draft' => [
            'label' => 'مسودة',
            'color' => 'slate',
            'icon' => 'fa-pen',
        ],

        'pending_review' => [
            'label' => 'بانتظار المراجعة',
            'color' => 'amber',
            'icon' => 'fa-clock',
        ],

    ];

@endphp


<x-desktop-table
    :headers="$headers"
    loading-state="loadingTable"
    empty-message="لا توجد منتجات مطابقة"
>

    {{-- =========================================================
         DESKTOP TABLE
    ========================================================== --}}

    @foreach($products as $product)

        @php

            $status = $statusConfig[$product->status] ?? [
                'label' => $product->status,
                'color' => 'slate',
                'icon' => 'fa-circle',
            ];

            $viewsCount = (int) ($product->views_count ?? 0);

            $ordersCount = (int) ($product->orders_count ?? 0);

            $deliveredOrdersCount = (int) (
                $product->delivered_orders_count ?? 0
            );

            $soldQuantity = (int) (
                $product->sold_quantity ?? 0
            );

        @endphp

        <tr class="group hover:bg-slate-50/70 transition-colors">

            {{-- =================================================
                 PRODUCT
            ================================================== --}}

            <td class="px-5 py-3.5">

                <div class="flex items-center gap-3 min-w-0">

                    <div class="w-11 h-11 rounded-xl bg-slate-100 overflow-hidden shrink-0 border border-slate-200">

                        <img
                            src="{{ $product->primary_image_url }}"
                            alt="{{ $product->name }}"
                            loading="lazy"
                            class="w-full h-full object-cover"
                        >

                    </div>

                    <div class="min-w-0">

                        <p class="font-bold text-slate-900 text-sm truncate max-w-[200px]">
                            {{ $product->name }}
                        </p>

                        <p
                            class="text-[10px] text-slate-500 font-mono mt-0.5"
                            dir="ltr"
                        >
                            #{{ $product->id }}
                            ·
                            {{ $product->category?->name ?? 'عام' }}
                        </p>

                    </div>

                </div>

            </td>


            {{-- =================================================
                 BRANCH
            ================================================== --}}

            <td class="px-5 py-3.5">

                <p class="text-xs text-slate-700 font-bold truncate max-w-[150px]">
                    {{ $product->branch?->user?->full_name ?? '—' }}
                </p>

            </td>


            {{-- =================================================
                 PRICE
            ================================================== --}}

            <td class="px-5 py-3.5 text-end">

                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 border border-emerald-200/60 rounded-lg font-bold text-emerald-700 tabular-nums text-sm">

                    {{ number_format($product->price, 2) }}

                    <span class="text-[10px] text-slate-500 font-normal">
                        ر.س
                    </span>

                </span>

            </td>


            {{-- =================================================
                 STATUS
            ================================================== --}}

            <td class="px-5 py-3.5 text-center">

                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $status['color'] }}-100 text-{{ $status['color'] }}-700 rounded-full text-[11px] font-bold">

                    <i class="fas {{ $status['icon'] }} text-[9px]"></i>

                    {{ $status['label'] }}

                </span>

            </td>


            {{-- =================================================
                 VIEWS
            ================================================== --}}

            <td class="px-5 py-3.5 text-center">

                <span class="inline-flex items-center justify-center min-w-[42px] px-2 py-1 bg-sky-50 text-sky-700 rounded-lg text-xs font-bold tabular-nums">

                    {{ number_format($viewsCount) }}

                </span>

            </td>


            {{-- =================================================
                 ORDERS
            ================================================== --}}

            <td class="px-5 py-3.5 text-center">

                <span class="inline-flex items-center justify-center min-w-[42px] px-2 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-bold tabular-nums">

                    {{ number_format($ordersCount) }}

                </span>

            </td>


            {{-- =================================================
                 DELIVERED ORDERS
            ================================================== --}}

            <td class="px-5 py-3.5 text-center">

                <span class="inline-flex items-center justify-center min-w-[42px] px-2 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-bold tabular-nums">

                    {{ number_format($deliveredOrdersCount) }}

                </span>

            </td>


            {{-- =================================================
                 SOLD QUANTITY
            ================================================== --}}

            <td class="px-5 py-3.5 text-center">

                <span class="inline-flex items-center justify-center min-w-[42px] px-2 py-1 bg-violet-50 text-violet-700 rounded-lg text-xs font-bold tabular-nums">

                    {{ number_format($soldQuantity) }}

                </span>

            </td>


            {{-- =================================================
                 CREATED DATE
            ================================================== --}}

            <td class="px-5 py-3.5 text-center text-xs text-slate-600 tabular-nums">

                {{ $product->created_at?->format('Y-m-d') ?? '—' }}

            </td>


            {{-- =================================================
                 ACTIONS
            ================================================== --}}

            <td class="px-5 py-3.5 text-end">

                <div class="inline-flex items-center gap-1.5">

                    {{-- عرض --}}
                    <a
                        href="{{ route('admin.products.show', $product) }}"
                        class="inline-flex items-center justify-center w-8 h-8 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg transition-colors"
                        title="عرض"
                    >

                        <i class="fas fa-eye text-[10px]"></i>

                    </a>


                    {{-- الموافقة --}}
                    @if($product->status === 'pending_review')

                        <button
                            type="button"
                            onclick="event.preventDefault(); ProductActions.approve({{ $product->id }}, @js(route('admin.products.approve', $product)))"
                            class="inline-flex items-center justify-center w-8 h-8 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg transition-colors"
                            title="موافقة"
                        >

                            <i class="fas fa-check text-[10px]"></i>

                        </button>

                    @endif

                </div>

            </td>

        </tr>

    @endforeach


    {{-- =========================================================
         MOBILE CARDS
    ========================================================== --}}

    <x-slot:mobile>

        @foreach($products as $product)

            @php

                $status = $statusConfig[$product->status] ?? [
                    'label' => $product->status,
                    'color' => 'slate',
                    'icon' => 'fa-circle',
                ];

                $viewsCount = (int) ($product->views_count ?? 0);

                $ordersCount = (int) ($product->orders_count ?? 0);

                $deliveredOrdersCount = (int) (
                    $product->delivered_orders_count ?? 0
                );

                $soldQuantity = (int) (
                    $product->sold_quantity ?? 0
                );

            @endphp

            <x-mobile-card

                :image="$product->primary_image_url"

                :title="$product->name"

                :subtitle="'#' . $product->id . ' · ' . ($product->category?->name ?? 'عام')"

                :status-color="$status['color']"

                :status-label="$status['label']"

                type-color="indigo"

                type-label="منتج"

                :url="route('admin.products.show', $product)"

            >

                {{-- =================================================
                     MOBILE PRODUCT INFORMATION
                ================================================== --}}

                <div class="grid grid-cols-2 gap-2 mt-1">

                    {{-- الفرع --}}
                    <div class="bg-slate-50 rounded-lg p-2.5">

                        <p class="text-[10px] text-slate-500 mb-0.5">
                            الفرع
                        </p>

                        <p class="font-bold text-slate-800 text-xs truncate">

                            {{ $product->branch?->user?->full_name ?? '—' }}

                        </p>

                    </div>


                    {{-- السعر --}}
                    <div class="bg-emerald-50 rounded-lg p-2.5">

                        <p class="text-[10px] text-emerald-700 mb-0.5">
                            السعر
                        </p>

                        <p class="font-bold text-emerald-700 text-xs tabular-nums">

                            {{ number_format($product->price, 2) }}

                            ر.س

                        </p>

                    </div>


                    {{-- المشاهدات --}}
                    <div class="bg-sky-50 rounded-lg p-2.5">

                        <p class="text-[10px] text-sky-700 mb-0.5">
                            المشاهدات
                        </p>

                        <p class="font-bold text-sky-800 text-sm tabular-nums">

                            {{ number_format($viewsCount) }}

                        </p>

                    </div>


                    {{-- الطلبات --}}
                    <div class="bg-indigo-50 rounded-lg p-2.5">

                        <p class="text-[10px] text-indigo-700 mb-0.5">
                            عدد الطلبات
                        </p>

                        <p class="font-bold text-indigo-800 text-sm tabular-nums">

                            {{ number_format($ordersCount) }}

                        </p>

                    </div>


                    {{-- طلبات التسليم --}}
                    <div class="bg-emerald-50 rounded-lg p-2.5">

                        <p class="text-[10px] text-emerald-700 mb-0.5">
                            طلبات التسليم
                        </p>

                        <p class="font-bold text-emerald-800 text-sm tabular-nums">

                            {{ number_format($deliveredOrdersCount) }}

                        </p>

                    </div>


                    {{-- الكمية المباعة --}}
                    <div class="bg-violet-50 rounded-lg p-2.5">

                        <p class="text-[10px] text-violet-700 mb-0.5">
                            الكمية المباعة
                        </p>

                        <p class="font-bold text-violet-800 text-sm tabular-nums">

                            {{ number_format($soldQuantity) }}

                        </p>

                    </div>


                    {{-- تاريخ الإضافة --}}
                    <div class="col-span-2 bg-slate-50 rounded-lg p-2.5 flex items-center justify-between">

                        <span class="text-[10px] text-slate-500">

                            <i class="far fa-calendar-alt me-1"></i>

                            تاريخ الإضافة

                        </span>

                        <span class="font-bold text-slate-700 text-xs tabular-nums">

                            {{ $product->created_at?->format('Y-m-d') ?? '—' }}

                        </span>

                    </div>

                </div>


                {{-- =================================================
                     MOBILE ACTIONS
                ================================================== --}}

                <x-slot:actions>

                    {{-- عرض --}}
                    <a
                        href="{{ route('admin.products.show', $product) }}"
                        class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-bold text-xs rounded-xl transition-colors"
                    >

                        <i class="fas fa-eye text-[10px] me-1"></i>

                        عرض

                    </a>


                    {{-- الموافقة --}}
                    @if($product->status === 'pending_review')

                        <button
                            type="button"
                            onclick="ProductActions.approve({{ $product->id }}, @js(route('admin.products.approve', $product)))"
                            class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-xl transition-colors"
                        >

                            <i class="fas fa-check text-[10px] me-1"></i>

                            موافقة

                        </button>

                    @endif

                </x-slot:actions>

            </x-mobile-card>

        @endforeach

    </x-slot:mobile>

</x-desktop-table>


{{-- =========================================================
     PAGINATION
========================================================= --}}

<x-pagination
    :paginator="$products"
    loading-state="loadingTable"
/>