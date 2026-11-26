@extends('layouts.app')
@section('title', $product->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-7xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             Breadcrumb + Actions
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('branch.products.index') }}"
               class="group inline-flex items-center gap-1.5 min-h-[44px] px-2 -mx-2 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i>
                <span>العودة للمنتجات</span>
            </a>

            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('branch.products.edit', $product) }}"
                   class="group inline-flex items-center justify-center gap-2 min-h-[40px] px-4 bg-white border-2 border-slate-200 hover:border-indigo-300 text-slate-700 hover:text-indigo-600 font-bold text-xs rounded-xl hover:shadow-md transition-all">
                    <i class="fas fa-pen text-[10px] group-hover:rotate-12 transition-transform"></i>
                    <span>تعديل</span>
                </a>
                <a href="{{ route('branch.inventory.product-movements', $product) }}"
                   class="group inline-flex items-center justify-center gap-2 min-h-[40px] px-4 bg-indigo-50 hover:bg-indigo-100 border border-indigo-100 hover:border-indigo-200 text-indigo-700 font-bold text-xs rounded-xl transition-all">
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

                {{-- Image --}}
                <div class="lg:col-span-1 bg-gradient-to-br from-slate-100 to-slate-200/60 p-4 sm:p-6 flex items-center justify-center relative">
                    <div class="relative w-full max-w-[280px] aspect-square rounded-2xl overflow-hidden bg-white ring-2 ring-white shadow-lg">
                        <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        @if($product->images->count() > 1)
                            <span class="absolute top-2 end-2 px-2 py-1 bg-slate-900/70 backdrop-blur-sm rounded-md text-white text-[10px] font-bold">
                                <i class="fas fa-images text-[9px] me-1"></i> {{ $product->images->count() }}
                            </span>
                        @endif
                    </div>
                    {{-- ✅ شارة نسبة الخصم الكبيرة --}}
                    @if($stats['discount_pct'])
                        <div class="absolute top-6 start-6 bg-gradient-to-br from-rose-500 to-red-600 text-white rounded-full w-16 h-16 flex flex-col items-center justify-center shadow-lg">
                            <span class="text-lg font-black leading-none">-{{ $stats['discount_pct'] }}%</span>
                            <span class="text-[8px] font-bold mt-0.5">خصم</span>
                        </div>
                    @endif
                </div>

                {{-- Info --}}
                <div class="lg:col-span-2 p-4 sm:p-6 md:p-8 flex flex-col">

                    {{-- Badges --}}
                    <div class="flex items-center gap-2 mb-3 flex-wrap">
                        @php
                            $statusMap = [
                                'active'         => ['label' => 'نشط', 'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'icon' => 'fa-check-circle'],
                                'pending_review' => ['label' => 'قيد المراجعة', 'bg' => 'bg-amber-100', 'text' => 'text-amber-700', 'icon' => 'fa-clock'],
                                'draft'          => ['label' => 'مسودة', 'bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'icon' => 'fa-pen'],
                                'rejected'       => ['label' => 'مرفوض', 'bg' => 'bg-rose-100', 'text' => 'text-rose-700', 'icon' => 'fa-times-circle'],
                                'inactive'       => ['label' => 'مخفي', 'bg' => 'bg-slate-200', 'text' => 'text-slate-700', 'icon' => 'fa-eye-slash'],
                            ];
                            $st = $statusMap[$product->status] ?? $statusMap['draft'];
                        @endphp
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 {{ $st['bg'] }} {{ $st['text'] }} rounded-full text-[11px] font-bold">
                            <i class="fas {{ $st['icon'] }} text-[9px]"></i> {{ $st['label'] }}
                        </span>
                        @if($product->is_featured)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold">
                                <i class="fas fa-star text-[9px]"></i> مميز
                            </span>
                        @endif
                        @if($product->has_variants)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-full text-[11px] font-bold">
                                <i class="fas fa-layer-group text-[9px]"></i> {{ $stats['variants_count'] }} متغير
                            </span>
                        @endif
                        @if($stats['out_of_stock'])
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold">
                                <i class="fas fa-exclamation-triangle text-[9px]"></i> نفد المخزون
                            </span>
                        @elseif($stats['low_stock'])
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-orange-100 text-orange-700 rounded-full text-[11px] font-bold">
                                <i class="fas fa-exclamation-circle text-[9px]"></i> مخزون منخفض
                            </span>
                        @endif
                    </div>

                    {{-- Title --}}
                    <h1 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight leading-tight">
                        {{ $product->name }}
                    </h1>

                    {{-- SKU + Barcode --}}
                    <div class="flex items-center gap-3 mt-2 flex-wrap">
                        @if($product->sku)
                            <p class="text-xs text-slate-500 font-mono">
                                <i class="fas fa-barcode text-slate-400 text-[10px] me-1"></i> {{ $product->sku }}
                            </p>
                        @endif
                        @if($product->barcode)
                            <p class="text-xs text-slate-500 font-mono">
                                <i class="fas fa-qrcode text-slate-400 text-[10px] me-1"></i> {{ $product->barcode }}
                            </p>
                        @endif
                    </div>

                    {{-- Price --}}
                    <div class="flex items-baseline gap-2 mt-4 flex-wrap">
                        <span class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">
                            {{ number_format($product->price, 2) }}
                            <span class="text-sm text-slate-500 font-normal">ر.س</span>
                        </span>
                        @if($product->compare_at_price && $product->compare_at_price > $product->price)
                            <span class="text-sm sm:text-base text-slate-400 line-through tabular-nums">
                                {{ number_format($product->compare_at_price, 2) }}
                            </span>
                        @endif
                        @if($product->price_includes_tax)
                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-md text-[10px] font-bold">
                                <i class="fas fa-check text-[8px]"></i> يشمل الضريبة
                            </span>
                        @endif
                    </div>

                    {{-- Short Description --}}
                    @if($product->short_description)
                        <p class="text-sm text-slate-600 leading-relaxed mt-3">{{ $product->short_description }}</p>
                    @endif

                    {{-- Meta Row --}}
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 mt-5 pt-4 border-t border-slate-100">
                        @if($product->category)
                            <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                <i class="fas fa-folder text-amber-500 text-[11px]"></i>
                                {{ $product->category->parent ? $product->category->parent->name . ' › ' : '' }}{{ $product->category->name }}
                            </span>
                        @endif
                        @if($product->brand)
                            <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                <i class="fas fa-award text-indigo-500 text-[11px]"></i> {{ $product->brand->name }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                            <i class="fas fa-calendar text-slate-400 text-[11px]"></i>
                            {{ $product->created_at->locale('ar')->translatedFormat('d M Y') }}
                        </span>
                        @if($product->free_shipping)
                            <span class="inline-flex items-center gap-1.5 text-xs text-emerald-600 font-bold">
                                <i class="fas fa-truck text-[11px]"></i> شحن مجاني
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             8 STAT CARDS (بدلاً من 4)
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">

            {{-- المشاهدات --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-sky-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-sky-50 ring-1 ring-sky-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-eye text-sky-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">المشاهدات</span>
                </div>
                <p class="text-2xl font-bold text-sky-600 tabular-nums">{{ number_format($stats['views_count']) }}</p>
            </div>

            {{-- إجمالي المبيعات --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-violet-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-violet-50 ring-1 ring-violet-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-shopping-bag text-violet-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">إجمالي المبيعات</span>
                </div>
                <p class="text-2xl font-bold text-violet-600 tabular-nums">{{ number_format($stats['sales_count']) }}</p>
            </div>

            {{-- التقييم --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-amber-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 ring-1 ring-amber-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-star text-amber-500 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">التقييم</span>
                </div>
                <p class="text-2xl font-bold text-amber-500 tabular-nums">{{ number_format($stats['average_rating'], 1) }}
                    <span class="text-xs text-slate-400">/5</span>
                </p>
                <p class="text-[10px] text-slate-400 mt-0.5">{{ number_format($stats['total_reviews']) }} مراجعة</p>
            </div>

            {{-- المخزون --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-emerald-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 ring-1 ring-emerald-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-cubes text-emerald-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">المخزون</span>
                </div>
                <p class="text-2xl font-bold {{ $stats['out_of_stock'] ? 'text-rose-600' : 'text-emerald-600' }} tabular-nums">
                    {{ number_format($stats['total_stock']) }}
                </p>
                <p class="text-[10px] text-slate-400 mt-0.5">محجوز: {{ number_format($stats['reserved_stock']) }}</p>
            </div>

            {{-- المتغيرات --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-indigo-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-layer-group text-indigo-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">المتغيرات</span>
                </div>
                <p class="text-2xl font-bold text-indigo-600 tabular-nums">{{ number_format($stats['variants_count']) }}</p>
            </div>

            {{-- نطاق السعر --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-slate-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-slate-50 ring-1 ring-slate-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-money-bill-wave text-slate-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">السعر</span>
                </div>
                @if($stats['price_min'] == $stats['price_max'])
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['price_min'], 0) }} <span class="text-xs text-slate-500">ر.س</span></p>
                @else
                    <p class="text-base font-bold text-slate-900 tabular-nums">
                        {{ number_format($stats['price_min'], 0) }} <span class="text-slate-400">→</span> {{ number_format($stats['price_max'], 0) }}
                        <span class="text-xs text-slate-500">ر.س</span>
                    </p>
                @endif
            </div>

            {{-- هامش الربح --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-teal-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-teal-50 ring-1 ring-teal-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-line text-teal-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">هامش الربح</span>
                </div>
                @if($stats['profit_margin'] !== null)
                    <p class="text-2xl font-bold {{ $stats['profit_margin'] > 0 ? 'text-emerald-600' : 'text-rose-600' }} tabular-nums">
                        {{ $stats['profit_margin'] }}%
                    </p>
                @else
                    <p class="text-xs text-slate-400">لا توجد تكلفة</p>
                @endif
            </div>

            {{-- الكمية المباعة --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:border-rose-300 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-xl bg-rose-50 ring-1 ring-rose-200/50 flex items-center justify-center shrink-0">
                        <i class="fas fa-fire text-rose-600 text-xs"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">المُسلَّم</span>
                </div>
                <p class="text-2xl font-bold text-rose-600 tabular-nums">{{ number_format($stats['total_sold']) }}</p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             SOLD PERCENTAGE BAR
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
            <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-pie text-white text-xs"></i>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">معدل البيع</h2>
                        <p class="text-[10px] text-slate-500">نسبة ما تم بيعه من إجمالي الوارد</p>
                    </div>
                </div>
                <span class="text-2xl font-black text-indigo-600 tabular-nums">{{ $stats['sold_percentage'] }}%</span>
            </div>
            <div class="w-full h-4 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-indigo-500 to-purple-600 rounded-full transition-all duration-500"
                     style="width: {{ $stats['sold_percentage'] }}%"></div>
            </div>
            <div class="flex items-center justify-between mt-2 text-[11px] text-slate-500">
                <span>مُباع: <strong class="text-rose-600">{{ number_format($stats['total_sold']) }}</strong></span>
                <span>متبقي: <strong class="text-emerald-600">{{ number_format($stats['current_stock']) }}</strong></span>
                <span>الإجمالي: <strong class="text-slate-700">{{ number_format($stats['total_incoming']) }}</strong></span>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             MAIN GRID
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- Left Column (2/3) --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                {{-- Description --}}
                @if($product->description)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-align-right text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الوصف الكامل</h2>
                    </div>
                    <div class="prose prose-sm max-w-none text-slate-700 leading-relaxed prose-headings:font-bold prose-a:text-indigo-600">
                        {!! $product->safe_description !!}
                    </div>
                </div>
                @endif

                {{-- Pricing Details --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-money-bill-wave text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">تفاصيل الأسعار</h2>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mb-1">سعر البيع</p>
                            <p class="text-sm font-bold text-slate-900 tabular-nums">{{ number_format($product->price, 2) }} ر.س</p>
                        </div>
                        @if($product->compare_at_price)
                        <div class="p-3 bg-rose-50 rounded-xl border border-rose-200/60">
                            <p class="text-[10px] text-rose-600 font-bold uppercase tracking-wider mb-1">السعر قبل الخصم</p>
                            <p class="text-sm font-bold text-rose-700 tabular-nums line-through">{{ number_format($product->compare_at_price, 2) }} ر.س</p>
                        </div>
                        @endif
                        @if($product->cost_price)
                        <div class="p-3 bg-amber-50 rounded-xl border border-amber-200/60">
                            <p class="text-[10px] text-amber-600 font-bold uppercase tracking-wider mb-1">سعر التكلفة</p>
                            <p class="text-sm font-bold text-amber-700 tabular-nums">{{ number_format($product->cost_price, 2) }} ر.س</p>
                        </div>
                        @endif
                        @if($product->wholesale_price)
                        <div class="p-3 bg-blue-50 rounded-xl border border-blue-200/60">
                            <p class="text-[10px] text-blue-600 font-bold uppercase tracking-wider mb-1">سعر الجملة</p>
                            <p class="text-sm font-bold text-blue-700 tabular-nums">{{ number_format($product->wholesale_price, 2) }} ر.س</p>
                        </div>
                        @endif
                        @if($stats['profit_margin'] !== null)
                        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200/60">
                            <p class="text-[10px] text-emerald-600 font-bold uppercase tracking-wider mb-1">هامش الربح</p>
                            <p class="text-sm font-bold text-emerald-700 tabular-nums">{{ $stats['profit_margin'] }}%</p>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Attributes --}}
                @if($product->attributeValues->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-cog text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الخصائص ({{ $product->attributeValues->count() }})</h2>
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
                                <span class="text-[10px] font-bold text-slate-500 uppercase">{{ $attrName }}</span>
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
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-list text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">الخيارات والقيم ({{ $product->options->count() }})</h2>
                    </div>
                    <div class="space-y-3">
                        @foreach($product->options as $option)
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                            <div class="flex items-center justify-between mb-2 flex-wrap gap-2">
                                <span class="text-sm font-bold text-slate-800">{{ $option->name }}</span>
                                <span class="text-[10px] text-slate-500 px-2 py-0.5 bg-white rounded-md border">{{ $option->values->count() }} قيمة</span>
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

                {{-- Variants Table --}}
                @if($product->variants->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                                <i class="fas fa-layer-group text-white text-xs"></i>
                            </div>
                            <div>
                                <h2 class="font-bold text-slate-900 text-sm sm:text-base">المتغيرات</h2>
                                <p class="text-[10px] text-slate-500 tabular-nums">{{ $product->variants->count() }} متغير</p>
                            </div>
                        </div>
                        <a href="{{ route('branch.products.edit', $product) }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                            <i class="fas fa-pen text-[10px]"></i> إدارة
                        </a>
                    </div>

                    {{-- Desktop --}}
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200">
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">#</th>
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">الصورة</th>
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">التوليفة</th>
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">SKU</th>
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">السعر</th>
                                    <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase">الكمية</th>
                                    <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase">الحالة</th>
                                    <th class="px-4 py-3 text-end text-[10px] font-bold text-slate-500 uppercase">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($product->variants as $index => $variant)
                                @php
                                    $labelParts = [];
                                    foreach ($variant->optionValues as $optionValue) {
                                        $optName = $optionValue->option?->name;
                                        $labelParts[] = $optName ? "{$optName}: {$optionValue->value}" : $optionValue->value;
                                    }
                                    $displayLabel = $variant->label ?: ($labelParts ? implode(' / ', $labelParts) : 'غير محدد');
                                    $qty = (int) $variant->quantity;
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-4 py-3 text-sm font-bold text-slate-500">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <div class="w-12 h-12 rounded-lg overflow-hidden bg-slate-100 ring-1 ring-slate-200/50">
                                            @if($variant->image_url)
                                                <img src="{{ $variant->image_url }}" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center"><i class="fas fa-image text-slate-300 text-sm"></i></div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-lg text-[11px] font-bold">{{ $displayLabel }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-mono text-slate-600">{{ $variant->sku ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="font-bold text-slate-900 text-sm tabular-nums">{{ number_format($variant->price, 2) }}</span>
                                        <span class="text-[10px] text-slate-500">ر.س</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[52px] px-2.5 py-1 rounded-lg font-bold text-sm tabular-nums {{ $qty > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ number_format($qty) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($variant->is_active)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> نشط
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> مخفي
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-end">
                                        <a href="{{ route('branch.inventory.product-movements', ['product' => $product, 'variant_id' => $variant->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-[10px] font-bold transition-colors">
                                            <i class="fas fa-history text-[9px]"></i> الحركات
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile --}}
                    <div class="lg:hidden divide-y divide-slate-100">
                        @foreach($product->variants as $variant)
                        @php
                            $labelParts = [];
                            foreach ($variant->optionValues as $optionValue) {
                                $optName = $optionValue->option?->name;
                                $labelParts[] = $optName ? "{$optName}: {$optionValue->value}" : $optionValue->value;
                            }
                            $displayLabel = $variant->label ?: ($labelParts ? implode(' / ', $labelParts) : 'غير محدد');
                            $qty = (int) $variant->quantity;
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="w-14 h-14 rounded-lg overflow-hidden bg-slate-100 ring-1 ring-slate-200/50 shrink-0">
                                    @if($variant->image_url)
                                        <img src="{{ $variant->image_url }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center"><i class="fas fa-image text-slate-300"></i></div>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-md text-[10px] font-bold">{{ $displayLabel }}</span>
                                    <p class="text-[11px] text-slate-500 font-mono mt-1">SKU: {{ $variant->sku ?? '—' }}</p>
                                </div>
                                @if($variant->is_active)
                                    <span class="shrink-0 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">نشط</span>
                                @else
                                    <span class="shrink-0 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">مخفي</span>
                                @endif
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div class="p-2 bg-slate-50 rounded-lg border text-center">
                                    <p class="text-[9px] text-slate-500 mb-0.5">السعر</p>
                                    <p class="text-xs font-bold text-slate-900 tabular-nums">{{ number_format($variant->price, 2) }} ر.س</p>
                                </div>
                                <div class="p-2 {{ $qty > 0 ? 'bg-emerald-50 border-emerald-100' : 'bg-rose-50 border-rose-100' }} rounded-lg border text-center">
                                    <p class="text-[9px] {{ $qty > 0 ? 'text-emerald-700' : 'text-rose-700' }} mb-0.5">الكمية</p>
                                    <p class="text-xs font-bold tabular-nums {{ $qty > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($qty) }}</p>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Inventory Breakdown --}}
                @if($product->inventory->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-warehouse text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base">المخزون حسب المستودع</h2>
                            <p class="text-[10px] text-slate-500 tabular-nums">{{ $product->inventory->count() }} سجل</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200">
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">المستودع</th>
                                    <th class="px-4 py-3 text-start text-[10px] font-bold text-slate-500 uppercase">المتغير</th>
                                    <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase">الكمية</th>
                                    <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase">محجوز</th>
                                    <th class="px-4 py-3 text-center text-[10px] font-bold text-slate-500 uppercase">متاح</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($product->inventory as $inv)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-lg text-[11px] font-medium">
                                            <i class="fas fa-warehouse text-[9px]"></i> {{ $inv->warehouse->name ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-700">{{ $inv->variant?->option_summary ?? 'بدون متغير' }}</td>
                                    <td class="px-4 py-3 text-center"><span class="font-bold text-slate-900 tabular-nums text-sm">{{ number_format($inv->quantity) }}</span></td>
                                    <td class="px-4 py-3 text-center"><span class="font-bold text-amber-600 tabular-nums text-sm">{{ number_format($inv->reserved_quantity) }}</span></td>
                                    <td class="px-4 py-3 text-center"><span class="font-bold tabular-nums text-sm {{ $inv->available_quantity > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format($inv->available_quantity) }}</span></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Recent Orders --}}
                @if($product->orderItems->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-orange-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-shopping-cart text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base">آخر الطلبات</h2>
                            <p class="text-[10px] text-slate-500">آخر {{ $product->orderItems->count() }} طلب يحتوي هذا المنتج</p>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($product->orderItems as $item)
                        <div class="p-4 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                                    <i class="fas fa-receipt text-indigo-600 text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-bold text-indigo-700 truncate">
                                        {{ $item->order?->order_number ?? '—' }}
                                    </p>
                                    <p class="text-[10px] text-slate-500 mt-0.5">
                                        <i class="fas fa-box text-[9px] me-0.5"></i> الكمية: {{ $item->quantity }}
                                    </p>
                                </div>
                            </div>
                            <div class="text-end shrink-0">
                                <p class="text-[10px] text-slate-500">
                                    {{ $item->created_at?->format('Y-m-d') ?? '—' }}
                                </p>
                                @if($item->subOrder)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 mt-1 bg-slate-100 text-slate-700 rounded text-[9px] font-bold">{{ $item->subOrder->status }}</span>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- Right Column (1/3) --}}
            <div class="lg:col-span-1 space-y-4 sm:space-y-6">

                {{-- Dimensions --}}
                @if($product->weight || $product->length || $product->width || $product->height)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-weight-hanging text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">الأبعاد والوزن</h2>
                    </div>
                    <div class="space-y-2">
                        @if($product->weight)
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500"><i class="fas fa-weight text-slate-400 text-[10px] me-1"></i> الوزن</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->weight }} كجم</span>
                        </div>
                        @endif
                        @if($product->length)
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500"><i class="fas fa-ruler-horizontal text-slate-400 text-[10px] me-1"></i> الطول</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->length }} سم</span>
                        </div>
                        @endif
                        @if($product->width)
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500"><i class="fas fa-ruler-horizontal text-slate-400 text-[10px] me-1"></i> العرض</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->width }} سم</span>
                        </div>
                        @endif
                        @if($product->height)
                        <div class="flex justify-between py-1.5">
                            <span class="text-xs text-slate-500"><i class="fas fa-ruler-vertical text-slate-400 text-[10px] me-1"></i> الارتفاع</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->height }} سم</span>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Shipping & Tax --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-truck text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">الشحن والضرائب</h2>
                    </div>
                    <div class="space-y-2">
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500">شحن مجاني</span>
                            @if($product->free_shipping)
                                <span class="text-xs font-bold text-emerald-600"><i class="fas fa-check text-[9px]"></i> نعم</span>
                            @else
                                <span class="text-xs font-bold text-slate-500">لا</span>
                            @endif
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500">قابل للإرجاع</span>
                            @if($product->is_returnable)
                                <span class="text-xs font-bold text-emerald-600"><i class="fas fa-check text-[9px]"></i> نعم</span>
                            @else
                                <span class="text-xs font-bold text-slate-500">لا</span>
                            @endif
                        </div>
                        @if($product->tax_rate)
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500">نسبة الضريبة</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->tax_rate }}%</span>
                        </div>
                        @endif
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500">السعر يشمل الضريبة</span>
                            <span class="text-xs font-bold {{ $product->price_includes_tax ? 'text-emerald-600' : 'text-slate-500' }}">
                                {{ $product->price_includes_tax ? 'نعم' : 'لا' }}
                            </span>
                        </div>
                        @if($product->processing_days)
                        <div class="flex justify-between py-1.5">
                            <span class="text-xs text-slate-500">أيام التجهيز</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->processing_days }} يوم</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- SEO --}}
                @if($product->meta_title || $product->meta_description || $product->meta_keywords)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-purple-500 to-pink-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-search text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">SEO</h2>
                    </div>
                    <div class="space-y-3">
                        @if($product->meta_title)
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold uppercase mb-1">العنوان</p>
                            <p class="text-xs text-slate-800 font-medium">{{ $product->meta_title }}</p>
                        </div>
                        @endif
                        @if($product->meta_description)
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold uppercase mb-1">الوصف</p>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $product->meta_description }}</p>
                        </div>
                        @endif
                        @if($product->meta_keywords)
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold uppercase mb-1">الكلمات المفتاحية</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach(explode(',', $product->meta_keywords) as $kw)
                                    <span class="px-1.5 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] font-medium">{{ trim($kw) }}</span>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Timestamps --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-clock text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm">التواريخ</h2>
                    </div>
                    <div class="space-y-2">
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500">تاريخ الإنشاء</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->created_at->format('Y-m-d') }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-xs text-slate-500">آخر تحديث</span>
                            <span class="text-xs font-bold text-slate-800">{{ $product->updated_at->format('Y-m-d') }}</span>
                        </div>
                        @if($product->published_at)
                        <div class="flex justify-between py-1.5">
                            <span class="text-xs text-slate-500">تاريخ النشر</span>
                            <span class="text-xs font-bold text-emerald-600">{{ $product->published_at->format('Y-m-d') }}</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Price History --}}
                @if($product->priceHistory->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-lime-500 to-green-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-history text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm">سجل الأسعار</h2>
                            <p class="text-[10px] text-slate-500">{{ $product->priceHistory->count() }} تغيير</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        @foreach($product->priceHistory as $ph)
                        <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/60">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold text-slate-600">{{ $ph->field ?? 'price' }}</span>
                                <span class="text-[9px] text-slate-400">{{ $ph->created_at->format('Y-m-d') }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="text-slate-500 line-through tabular-nums">{{ number_format($ph->old_value ?? 0, 2) }}</span>
                                <i class="fas fa-arrow-left text-slate-400 text-[8px]"></i>
                                <span class="font-bold text-slate-900 tabular-nums">{{ number_format($ph->new_value ?? 0, 2) }}</span>
                            </div>
                            @if($ph->user)
                            <p class="text-[9px] text-slate-400 mt-1">بواسطة: {{ $ph->user->full_name }}</p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             AUDIT LOGS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($product->auditLogs->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-clipboard-list text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">سجل التعديلات</h2>
                    <p class="text-[10px] text-slate-500">{{ $product->auditLogs->count() }} عملية مسجلة</p>
                </div>
            </div>
            <div class="relative space-y-4 before:absolute before:inset-0 before:ms-3.5 before:w-0.5 before:bg-slate-200">
                @foreach($product->auditLogs as $log)
                <div class="relative ps-8">
                    <div class="absolute start-0 top-1 w-7 h-7 bg-slate-100 text-slate-600 rounded-full flex items-center justify-center ring-4 ring-white">
                        <i class="fas fa-circle text-[6px]"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <p class="text-sm font-bold text-slate-800">{{ $log->action }}</p>
                            <span class="text-[10px] text-slate-400 font-mono">{{ $log->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-500">بواسطة: {{ $log->user?->full_name ?? 'النظام' }}</p>
                        @if($log->changes)
                        <details class="mt-1">
                            <summary class="text-[10px] text-indigo-600 cursor-pointer font-bold">عرض التفاصيل</summary>
                            <pre class="text-[9px] text-slate-600 bg-slate-50 p-2 rounded mt-1 overflow-x-auto" dir="ltr">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             IMAGES GALLERY
        ═══════════════════════════════════════════════════════════════ --}}
        @if($product->images->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-images text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">معرض الصور</h2>
                    <p class="text-[10px] text-slate-500">{{ $product->images->count() }} صورة</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                @foreach($product->images as $image)
                <div class="group relative aspect-square rounded-xl overflow-hidden bg-slate-100 ring-1 ring-slate-200/50 hover:ring-2 hover:ring-indigo-300 transition-all">
                    <img src="{{ $image->medium_url }}" alt="{{ $image->alt_text }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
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