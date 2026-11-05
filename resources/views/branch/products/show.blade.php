@extends('layouts.app')
@section('title', $product->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-7xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Breadcrumb + Actions --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('branch.products.index') }}"
               class="group inline-flex items-center gap-1.5 min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600 transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للمنتجات</span>
            </a>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('branch.products.edit', $product) }}"
                   class="group inline-flex items-center justify-center gap-2 min-h-[40px] px-4
                          bg-white border-2 border-slate-200 hover:border-indigo-300
                          text-slate-700 hover:text-indigo-600 font-bold text-xs rounded-xl
                          hover:shadow-md transition-all duration-300">
                    <i class="fas fa-pen text-[10px] group-hover:rotate-12 transition-transform"></i>
                    <span>تعديل المنتج</span>
                </a>
                <a href="{{ route('branch.inventory.product-movements', $product) }}"
                   class="group inline-flex items-center justify-center gap-2 min-h-[40px] px-4
                          bg-indigo-50 hover:bg-indigo-100 border border-indigo-100 hover:border-indigo-200
                          text-indigo-700 font-bold text-xs rounded-xl transition-all duration-300">
                    <i class="fas fa-history text-[10px]"></i>
                    <span>حركات المخزون</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             HERO CARD
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-3">

                {{-- Image Section --}}
                <div class="lg:col-span-1 bg-gradient-to-br from-slate-100 to-slate-200/60 p-4 sm:p-6 flex items-center justify-center">
                    <div class="relative w-full max-w-[280px] aspect-square rounded-2xl overflow-hidden
                                bg-white ring-2 ring-white shadow-lg">
                        <img src="{{ $product->primary_image_url }}"
                             alt="{{ $product->name }}"
                             class="w-full h-full object-cover">
                        @if($product->images->count() > 1)
                        <span class="absolute top-2 end-2 px-2 py-1 bg-slate-900/70 backdrop-blur-sm rounded-md text-white text-[10px] font-bold">
                            <i class="fas fa-images text-[9px] me-1"></i>
                            {{ $product->images->count() }}
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Info Section --}}
                <div class="lg:col-span-2 p-4 sm:p-6 md:p-8 flex flex-col">

                    {{-- Status Badges --}}
                    <div class="flex items-center gap-2 mb-3 flex-wrap">
                        @php
                            $statusMap = [
                                'active'   => ['label' => 'نشط',   'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'icon' => 'fa-check-circle'],
                                'draft'    => ['label' => 'مسودة', 'bg' => 'bg-slate-100',   'text' => 'text-slate-600',   'icon' => 'fa-pen'],
                                'inactive' => ['label' => 'مخفي',  'bg' => 'bg-slate-200',   'text' => 'text-slate-700',   'icon' => 'fa-eye-slash'],
                            ];
                            $st = $statusMap[$product->status] ?? $statusMap['draft'];
                        @endphp
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 {{ $st['bg'] }} {{ $st['text'] }} rounded-full text-[11px] font-bold">
                            <i class="fas {{ $st['icon'] }} text-[9px]"></i>
                            {{ $st['label'] }}
                        </span>

                        @if($product->is_featured)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold">
                            <i class="fas fa-star text-[9px]"></i>
                            مميز
                        </span>
                        @endif

                        @if($product->has_variants)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-full text-[11px] font-bold">
                            <i class="fas fa-layer-group text-[9px]"></i>
                            له متغيرات
                        </span>
                        @endif
                    </div>

                    {{-- Title --}}
                    <h1 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight leading-tight">
                        {{ $product->name }}
                    </h1>

                    {{-- SKU --}}
                    @if($product->sku)
                    <p class="text-xs sm:text-sm text-slate-500 mt-2 font-mono">
                        <i class="fas fa-barcode text-slate-400 text-[10px] me-1"></i>
                        SKU: {{ $product->sku }}
                    </p>
                    @endif

                    {{-- Price --}}
                    <div class="flex items-baseline gap-2 mt-4">
                        <span class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">
                            {{ number_format($product->price, 2) }}
                            <span class="text-sm text-slate-500 font-normal">ر.س</span>
                        </span>
                        @if($product->compare_at_price && $product->compare_at_price > $product->price)
                        <span class="text-sm sm:text-base text-slate-400 line-through tabular-nums">
                            {{ number_format($product->compare_at_price, 2) }}
                        </span>
                        @php
                            $discount = round((($product->compare_at_price - $product->price) / $product->compare_at_price) * 100);
                        @endphp
                        <span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded-md text-[10px] font-bold">
                            -{{ $discount }}%
                        </span>
                        @endif
                    </div>

                    {{-- Meta --}}
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 mt-5 pt-4 border-t border-slate-100">
                        @if($product->category)
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <i class="fas fa-folder text-amber-500 text-[11px]"></i>
                            {{ $product->category->name }}
                        </span>
                        @endif
                        @if($product->brand)
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <i class="fas fa-award text-indigo-500 text-[11px]"></i>
                            {{ $product->brand->name }}
                        </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <i class="fas fa-calendar text-slate-400 text-[11px]"></i>
                            {{ $product->created_at->locale('ar')->translatedFormat('d M Y') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             STATS GRID
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- Variants --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-indigo-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-layer-group text-indigo-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">المتغيرات</span>
                </div>
                <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['variants_count'] }}</p>
            </div>

            {{-- Total Stock --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-emerald-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 ring-1 ring-emerald-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-cubes text-emerald-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">إجمالي المخزون</span>
                </div>
                <p class="text-2xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['total_stock']) }}</p>
            </div>

            {{-- Reserved --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-amber-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 ring-1 ring-amber-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-lock text-amber-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">محجوز</span>
                </div>
                <p class="text-2xl font-bold text-amber-600 tabular-nums">{{ number_format($stats['reserved_stock']) }}</p>
            </div>

            {{-- Price Range --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-slate-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-slate-50 ring-1 ring-slate-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-money-bill-wave text-slate-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">نطاق السعر</span>
                </div>
                @if($stats['price_min'] == $stats['price_max'])
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">
                        {{ number_format($stats['price_min'], 0) }}
                        <span class="text-sm text-slate-500">ر.س</span>
                    </p>
                @else
                    <p class="text-lg font-bold text-slate-900 tabular-nums">
                        {{ number_format($stats['price_min'], 0) }}
                        <span class="text-slate-400 mx-1">→</span>
                        {{ number_format($stats['price_max'], 0) }}
                        <span class="text-xs text-slate-500">ر.س</span>
                    </p>
                @endif
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             DESCRIPTION + DETAILS (2 columns)
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- Description & Attributes (Left - 2 cols) --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                {{-- Description --}}
                @if($product->short_description || $product->description)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-align-right text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الوصف</h2>
                    </div>

                    @if($product->short_description)
                    <p class="text-sm text-slate-600 leading-relaxed mb-3 font-medium">
                        {{ $product->short_description }}
                    </p>
                    @endif

                    @if($product->description)
                    <div class="prose prose-sm max-w-none text-slate-700 leading-relaxed
                                prose-headings:font-bold prose-headings:text-slate-900
                                prose-p:my-2 prose-ul:my-2 prose-ol:my-2
                                prose-a:text-indigo-600 prose-a:no-underline hover:prose-a:underline">
                        {!! $product->safe_description !!}
                    </div>
                    @endif
                </div>
                @endif

                {{-- Attributes --}}
                @if($product->attributeValues->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-cog text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الخصائص</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($product->attributeValues as $av)
                            @php
                                $attrName = optional($av->attribute)->name ?? '—';
                                $attrValue = $av->attributeValue?->value ?? $av->custom_value ?? '—';
                                if (is_string($attrValue) && str_starts_with($attrValue, '[')) {
                                    $decoded = json_decode($attrValue, true);
                                    if (is_array($decoded)) {
                                        $attrValue = collect($decoded)->map(fn($id) => \App\Models\AttributeValue::find($id)?->value)->filter()->implode(', ');
                                    }
                                }
                                if ($attrValue === '1') $attrValue = 'نعم';
                                if ($attrValue === '0') $attrValue = 'لا';
                            @endphp
                            <div class="flex flex-col gap-1 p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">{{ $attrName }}</span>
                                <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $attrValue }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Options & Values --}}
                @if($product->options->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-list text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الخيارات والقيم</h2>
                    </div>

                    <div class="space-y-3">
                        @foreach($product->options as $option)
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <div class="flex items-center justify-between mb-2 flex-wrap gap-2">
                                <span class="text-xs sm:text-sm font-bold text-slate-800">{{ $option->name }}</span>
                                <span class="text-[10px] text-slate-500 px-2 py-0.5 bg-white rounded-md border border-slate-200">
                                    {{ $option->values->count() }} قيمة
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($option->values as $value)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700">
                                    @if($option->display_type === 'color' && $value->color_hex)
                                    <span class="w-3 h-3 rounded-full border border-slate-300" style="background-color: {{ $value->color_hex }}"></span>
                                    @endif
                                    {{ $value->value }}
                                </span>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- Side Panel: Dimensions & Info (Right - 1 col) --}}
            <div class="lg:col-span-1 space-y-4 sm:space-y-6">

                {{-- Dimensions --}}
                @if($product->weight || $product->length || $product->width || $product->height)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 shadow-md shadow-teal-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-weight-hanging text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الأبعاد والوزن</h2>
                    </div>

                    <div class="space-y-2">
                        @if($product->weight)
                        <div class="flex justify-between items-center py-1.5 border-b border-slate-100 last:border-0">
                            <span class="text-xs text-slate-500"><i class="fas fa-weight text-slate-400 text-[10px] me-1"></i> الوزن</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->weight }} كجم</span>
                        </div>
                        @endif
                        @if($product->length)
                        <div class="flex justify-between items-center py-1.5 border-b border-slate-100 last:border-0">
                            <span class="text-xs text-slate-500"><i class="fas fa-ruler-horizontal text-slate-400 text-[10px] me-1"></i> الطول</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->length }} سم</span>
                        </div>
                        @endif
                        @if($product->width)
                        <div class="flex justify-between items-center py-1.5 border-b border-slate-100 last:border-0">
                            <span class="text-xs text-slate-500"><i class="fas fa-ruler-horizontal text-slate-400 text-[10px] me-1"></i> العرض</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->width }} سم</span>
                        </div>
                        @endif
                        @if($product->height)
                        <div class="flex justify-between items-center py-1.5">
                            <span class="text-xs text-slate-500"><i class="fas fa-ruler-vertical text-slate-400 text-[10px] me-1"></i> الارتفاع</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->height }} سم</span>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Cost & Timestamps --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-info-circle text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">معلومات إضافية</h2>
                    </div>

                    <div class="space-y-2">
                        @if($product->cost_price)
                        <div class="flex justify-between items-center py-1.5 border-b border-slate-100 last:border-0">
                            <span class="text-xs text-slate-500">سعر التكلفة</span>
                            <span class="text-xs font-bold text-slate-800">{{ number_format($product->cost_price, 2) }} ر.س</span>
                        </div>
                        @endif
                        <div class="flex justify-between items-center py-1.5 border-b border-slate-100 last:border-0">
                            <span class="text-xs text-slate-500">تاريخ الإنشاء</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->created_at->format('Y-m-d') }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1.5">
                            <span class="text-xs text-slate-500">آخر تحديث</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->updated_at->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             VARIANTS TABLE
        ═══════════════════════════════════════════════════════════════ --}}
        @if($product->variants->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-layer-group text-white text-xs"></i>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">المتغيرات</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 tabular-nums">{{ $product->variants->count() }} متغير</p>
                    </div>
                </div>
                <a href="{{ route('branch.products.edit', $product) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                    <i class="fas fa-pen text-[10px]"></i>
                    <span>إدارة المتغيرات</span>
                </a>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">#</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">الصورة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">التوليفة</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">SKU</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">السعر</th>
                            <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">الكمية</th>
                            <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-end text-[10px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($product->variants as $index => $variant)
                        @php
                            $labelParts = [];
                            foreach ($variant->optionValues as $optionValue) {
                                $optName = $optionValue->option?->name;
                                if ($optName) $labelParts[] = $optName . ' - ' . $optionValue->value;
                                else $labelParts[] = $optionValue->value;
                            }
                            $displayLabel = $variant->label ?: ($labelParts ? implode(' / ', $labelParts) : 'غير محدد');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3 text-sm font-bold text-slate-500" >{{ $index + 1 }}</td>
                            <td class="px-4 py-3">
                                <div class="w-12 h-12 rounded-lg overflow-hidden bg-slate-100 ring-1 ring-slate-200/50">
                                    @if($variant->image_url)
                                    <img src="{{ $variant->image_url }}" alt="" class="w-full h-full object-cover">
                                    @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <i class="fas fa-image text-slate-300 text-sm"></i>
                                    </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-lg text-[11px] font-bold">
                                    {{ $displayLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-600">{{ $variant->sku ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-slate-900 text-sm tabular-nums">{{ number_format($variant->price, 2) }}</span>
                                <span class="text-[10px] text-slate-500">ر.س</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php $qty = (int) $variant->quantity; @endphp
                                <span class="inline-flex items-center justify-center min-w-[52px] px-2.5 py-1 rounded-lg font-bold text-sm tabular-nums
                                             {{ $qty > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ number_format($qty) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($variant->is_active)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        نشط
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        مخفي
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <a href="{{ route('branch.inventory.product-movements', ['product' => $product, 'variant_id' => $variant->id]) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-[10px] font-bold transition-colors">
                                    <i class="fas fa-history text-[9px]"></i>
                                    الحركات
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($product->variants as $index => $variant)
                @php
                    $labelParts = [];
                    foreach ($variant->optionValues as $optionValue) {
                        $optName = $optionValue->option?->name;
                        if ($optName) $labelParts[] = $optName . ' - ' . $optionValue->value;
                        else $labelParts[] = $optionValue->value;
                    }
                    $displayLabel = $variant->label ?: ($labelParts ? implode(' / ', $labelParts) : 'غير محدد');
                    $qty = (int) $variant->quantity;
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start gap-3">
                        <div class="w-14 h-14 rounded-lg overflow-hidden bg-slate-100 ring-1 ring-slate-200/50 shrink-0">
                            @if($variant->image_url)
                            <img src="{{ $variant->image_url }}" alt="" class="w-full h-full object-cover">
                            @else
                            <div class="w-full h-full flex items-center justify-center"><i class="fas fa-image text-slate-300"></i></div>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-md text-[10px] font-bold">
                                {{ $displayLabel }}
                            </span>
                            <p class="text-[11px] text-slate-500 font-mono mt-1">SKU: {{ $variant->sku ?? '—' }}</p>
                        </div>
                        @if($variant->is_active)
                            <span class="shrink-0 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">نشط</span>
                        @else
                            <span class="shrink-0 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">مخفي</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/60 text-center">
                            <p class="text-[9px] text-slate-500 mb-0.5">السعر</p>
                            <p class="text-xs font-bold text-slate-900 tabular-nums">{{ number_format($variant->price, 2) }} <span class="text-[9px] text-slate-500">ر.س</span></p>
                        </div>
                        <div class="p-2 {{ $qty > 0 ? 'bg-emerald-50 border-emerald-100' : 'bg-rose-50 border-rose-100' }} rounded-lg border text-center">
                            <p class="text-[9px] {{ $qty > 0 ? 'text-emerald-700' : 'text-rose-700' }} mb-0.5">الكمية</p>
                            <p class="text-xs font-bold tabular-nums {{ $qty > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($qty) }}</p>
                        </div>
                    </div>
                    <a href="{{ route('branch.inventory.product-movements', ['product' => $product, 'variant_id' => $variant->id]) }}"
                       class="flex items-center justify-center gap-2 w-full py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl font-bold text-xs transition-colors">
                        <i class="fas fa-history text-[10px]"></i>
                        <span>عرض الحركات</span>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             INVENTORY BREAKDOWN (per warehouse)
        ═══════════════════════════════════════════════════════════════ --}}
        @if($product->inventory->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-600 shadow-md shadow-blue-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-warehouse text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">المخزون حسب المستودع</h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 tabular-nums">{{ $product->inventory->count() }} سجل</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">المستودع</th>
                            <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase tracking-wider">المتغير</th>
                            <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">الكمية</th>
                            <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">محجوز</th>
                            <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase tracking-wider">متاح</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($product->inventory as $inv)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-lg text-[11px] font-medium">
                                    <i class="fas fa-warehouse text-[9px]"></i>
                                    {{ $inv->warehouse->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $inv->variant?->option_summary ?? 'بدون متغير' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold text-slate-900 tabular-nums text-sm">{{ number_format($inv->quantity) }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold text-amber-600 tabular-nums text-sm">{{ number_format($inv->reserved_quantity) }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold tabular-nums text-sm {{ $inv->available_quantity > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ number_format($inv->available_quantity) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             IMAGES GALLERY
        ═══════════════════════════════════════════════════════════════ --}}
        @if($product->images->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-images text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">معرض الصور</h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 tabular-nums">{{ $product->images->count() }} صورة</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                @foreach($product->images as $image)
                <div class="group relative aspect-square rounded-xl overflow-hidden bg-slate-100 ring-1 ring-slate-200/50 hover:ring-2 hover:ring-indigo-300 transition-all">
                    <img src="{{ $image->medium_url }}" alt="{{ $image->alt_text }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    @if($image->is_primary)
                    <span class="absolute top-1.5 start-1.5 px-1.5 py-0.5 bg-gradient-to-br from-indigo-500 to-purple-600 text-white text-[9px] font-bold rounded-md shadow-md">
                        <i class="fas fa-star text-[7px]"></i> رئيسية
                    </span>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</div>
@endsection