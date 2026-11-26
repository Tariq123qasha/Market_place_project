{{-- resources/views/branch/products/_pricing-table-body.blade.php --}}
@php
$priceFields = [
    'cost_price'       => ['label' => 'سعر التكلفة', 'color' => 'amber',   'hideOnMd' => false],
    'price'            => ['label' => 'سعر البيع',   'color' => 'emerald', 'hideOnMd' => false],
    'compare_at_price' => ['label' => 'قبل الخصم',   'color' => 'slate',   'hideOnMd' => true],
    'wholesale_price'  => ['label' => 'سعر الجملة',  'color' => 'indigo',  'hideOnMd' => true],
];
@endphp

@forelse($products as $product)

    @if($product->variants->isEmpty())
        {{-- ═══ منتج بسيط (بدون متغيرات) ═══ --}}
        @php
            $isLoss = ($product->cost_price ?? 0) > 0 && ($product->price ?? 0) < ($product->cost_price ?? 0);
        @endphp

        <tr class="group relative block md:table-row
                   mb-3 md:mb-0
                   bg-white md:bg-transparent
                   border border-slate-200/80 md:border-0 md:border-b md:border-slate-100
                   rounded-2xl md:rounded-none
                   shadow-sm md:shadow-none
                   overflow-hidden md:overflow-visible
                   transition-all duration-200
                   md:hover:bg-slate-50/60">

            {{-- Checkbox --}}
            <td class="absolute top-3 end-3 z-20
                       md:sticky md:start-0 md:top-auto md:end-auto md:z-[1] md:bg-white
                       md:px-2 md:py-3">
                <input type="checkbox" class="product-checkbox w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer" value="{{ $product->id }}">
            </td>

            {{-- Product name --}}
            <td class="block md:table-cell
                       px-4 pt-3 pb-1 pe-14 md:px-3 md:py-2 md:pe-3
                       text-sm md:text-xs font-bold md:font-semibold text-slate-800">
                {{ $product->name }}
                @if($isLoss)
                    <i class="fas fa-exclamation-triangle text-rose-500 text-[10px] ms-1" title="السعر أقل من التكلفة"></i>
                @endif
            </td>

            {{-- SKU (desktop only) --}}
            <td class="hidden md:table-cell md:px-3 md:py-2 text-slate-500 text-xs">{{ $product->sku ?? '—' }}</td>

            {{-- Variant --}}
            <td class="block md:table-cell px-4 pb-2 md:px-3 md:py-2">
                <span class="text-[11px] md:text-[11px] text-slate-400">— بدون متغيرات</span>
            </td>

            {{-- Price fields --}}
            @foreach($priceFields as $field => $meta)
                <td class="flex md:table-cell items-center justify-between md:justify-normal
                           px-4 py-2 md:px-2 md:py-1.5
                           border-t border-slate-100 md:border-0
                           text-xs
                           {{ $meta['hideOnMd'] ? 'md:hidden lg:table-cell' : '' }}
                           price-cell-{{ $field }}">
                    <span class="md:hidden font-bold text-slate-500 text-xs">{{ $meta['label'] }}</span>
                    <div class="price-input-wrap relative w-28 sm:w-32 md:w-full">
                        <input type="number" step="0.01" min="0"
                               data-product-id="{{ $product->id }}"
                               data-variant-id=""
                               data-field="{{ $field }}"
                               data-original="{{ number_format($product->{$field} ?? 0, 2, '.', '') }}"
                               value="{{ number_format($product->{$field} ?? 0, 2, '.', '') }}"
                               class="price-input w-full px-2 py-1.5 min-h-[34px] md:min-h-[34px]
                                      text-xs md:text-xs text-center tabular-nums
                                      bg-slate-50 md:bg-transparent
                                      border border-slate-200 md:border-transparent
                                      rounded-md md:rounded-md
                                      hover:border-slate-300 hover:bg-white
                                      focus:bg-white focus:border-{{ $meta['color'] }}-500 focus:ring-2 focus:ring-{{ $meta['color'] }}-500/20
                                      outline-none transition-all">
                        <span class="price-badge hidden absolute -top-2 -end-1 text-[8px] font-bold px-1 py-0.5 rounded-full bg-{{ $meta['color'] }}-500 text-white shadow-sm pointer-events-none">•</span>
                        <span class="price-original hidden absolute -bottom-1.5 end-1 text-[8px] text-slate-400 line-through tabular-nums pointer-events-none"></span>
                    </div>
                </td>
            @endforeach

            {{-- Stock --}}
            <td class="flex md:table-cell items-center justify-between md:justify-normal
                       px-4 py-2 md:px-3 md:py-2
                       border-t border-slate-100 md:border-0
                       text-xs">
                <span class="md:hidden font-bold text-slate-500">المخزون المتوفر</span>
                <span class="tabular-nums text-slate-600 md:text-slate-500">{{ $product->current_stock }}</span>
            </td>
        </tr>

    @else
        {{-- ═══ منتج بمتغيرات ═══ --}}
        @foreach($product->variants as $vi => $variant)
            @php
                $isLoss = ($variant->cost_price ?? 0) > 0 && ($variant->price ?? 0) < ($variant->cost_price ?? 0);
            @endphp

            <tr class="group relative block md:table-row
                       mb-3 md:mb-0
                       bg-white md:bg-transparent
                       border border-slate-200/80 md:border-0 md:border-b md:border-slate-100
                       rounded-2xl md:rounded-none
                       shadow-sm md:shadow-none
                       overflow-hidden md:overflow-visible
                       transition-all duration-200
                       md:hover:bg-slate-50/60
                       {{ $vi > 0 ? 'md:border-t md:border-dashed md:border-slate-200' : '' }}">

                {{-- Checkbox --}}
                <td class="absolute top-3 end-3 z-20
                           md:sticky md:start-0 md:top-auto md:end-auto md:z-[1] md:bg-white
                           md:px-2 md:py-3">
                    @if($vi === 0)
                        <input type="checkbox" class="product-checkbox w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer" value="{{ $product->id }}">
                    @endif
                </td>

                {{-- Product name --}}
                <td class="block md:table-cell
                           px-4 pt-3 pb-1 pe-14 md:px-3 md:py-2 md:pe-3
                           text-sm md:text-xs font-bold md:font-semibold text-slate-800">
                    {{ $vi === 0 ? $product->name : '' }}
                    @if($isLoss)
                        <i class="fas fa-exclamation-triangle text-rose-500 text-[10px] ms-1" title="السعر أقل من التكلفة"></i>
                    @endif
                </td>

                {{-- SKU (desktop only) --}}
                <td class="hidden md:table-cell md:px-3 md:py-2 text-slate-500 text-xs">{{ $variant->sku ?? '—' }}</td>

                {{-- Variant --}}
                <td class="block md:table-cell px-4 pb-2 md:px-3 md:py-2">
                    <span class="inline-block bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded text-[10px] md:text-[11px] font-medium">
                        {{ $variant->label ?? 'افتراضي' }}
                    </span>
                </td>

                {{-- Price fields --}}
                @foreach($priceFields as $field => $meta)
                    <td class="flex md:table-cell items-center justify-between md:justify-normal
                               px-4 py-2 md:px-2 md:py-1.5
                               border-t border-slate-100 md:border-0
                               text-xs
                               {{ $meta['hideOnMd'] ? 'md:hidden lg:table-cell' : '' }}
                               price-cell-{{ $field }}">
                        <span class="md:hidden font-bold text-slate-500 text-xs">{{ $meta['label'] }}</span>
                        <div class="price-input-wrap relative w-28 sm:w-32 md:w-full">
                            <input type="number" step="0.01" min="0"
                                   data-product-id="{{ $product->id }}"
                                   data-variant-id="{{ $variant->id }}"
                                   data-field="{{ $field }}"
                                   data-original="{{ number_format($variant->{$field} ?? 0, 2, '.', '') }}"
                                   value="{{ number_format($variant->{$field} ?? 0, 2, '.', '') }}"
                                   class="price-input w-full px-2 py-1.5 min-h-[34px] md:min-h-[34px]
                                          text-xs md:text-xs text-center tabular-nums
                                          bg-slate-50 md:bg-transparent
                                          border border-slate-200 md:border-transparent
                                          rounded-md md:rounded-md
                                          hover:border-slate-300 hover:bg-white
                                          focus:bg-white focus:border-{{ $meta['color'] }}-500 focus:ring-2 focus:ring-{{ $meta['color'] }}-500/20
                                          outline-none transition-all">
                            <span class="price-badge hidden absolute -top-2 -end-1 text-[8px] font-bold px-1 py-0.5 rounded-full bg-{{ $meta['color'] }}-500 text-white shadow-sm pointer-events-none">•</span>
                            <span class="price-original hidden absolute -bottom-1.5 end-1 text-[8px] text-slate-400 line-through tabular-nums pointer-events-none"></span>
                        </div>
                    </td>
                @endforeach

                {{-- Stock --}}
                <td class="flex md:table-cell items-center justify-between md:justify-normal
                           px-4 py-2 md:px-3 md:py-2
                           border-t border-slate-100 md:border-0
                           text-xs">
                    <span class="md:hidden font-bold text-slate-500">المخزون المتوفر</span>
                    <span class="tabular-nums text-slate-600 md:text-slate-500">{{ $variant->quantity }}</span>
                </td>
            </tr>
        @endforeach
    @endif

@empty
    <tr class="block md:table-row">
        <td colspan="9" class="block md:table-cell px-4 py-16 text-center">
            <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                <i class="fas fa-inbox text-3xl text-slate-300"></i>
            </div>
            <p class="text-sm font-semibold text-slate-700 mb-1">لا توجد منتجات</p>
            <p class="text-xs text-slate-500">جرّب تعديل الفلاتر أو البحث</p>
        </td>
    </tr>
@endforelse