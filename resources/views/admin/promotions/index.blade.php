@extends('layouts.app')

@section('title', 'العروض والكوبونات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Flash Messages ═══ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-ticket-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">العروض والكوبونات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة جميع العروض، الكوبونات، والخصومات على مستوى المنصة</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.promotions.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> إضافة عرض جديد
                </a>
            </div>
        </div>

        {{-- ═══ Info Banner ═══ --}}
        <div class="bg-purple-50 border border-purple-200/60 rounded-2xl p-4 flex items-start gap-3">
            <i class="fas fa-info-circle text-purple-600 mt-0.5"></i>
            <div class="text-xs sm:text-sm text-purple-800">
                <p class="font-bold mb-1">ملاحظات مهمة (Admin):</p>
                <ul class="space-y-0.5 text-[11px] sm:text-xs text-purple-700 list-disc list-inside">
                    <li>يمكنك إنشاء عروض على <strong>كل المنصة</strong> أو <strong>فرع معين</strong></li>
                    <li>العروض على مستوى المنصة تنطبق على جميع الفروع</li>
                    <li>العروض على مستوى الفرع تنطبق فقط على منتجات ذلك الفرع</li>
                    <li>لا يوجد حد أقصى للخصم أو لعدد العروض النشطة</li>
                </ul>
            </div>
        </div>

        {{-- ═══ Stats ═══ --}}
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center"><i class="fas fa-chart-bar text-slate-500 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">الإجمالي</span></div>
                <p class="text-xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-check-circle text-emerald-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">نشطة</span></div>
                <p class="text-xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['active']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-sky-100 flex items-center justify-center"><i class="fas fa-bolt text-sky-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">تلقائية</span></div>
                <p class="text-xl font-bold text-sky-600 tabular-nums">{{ number_format($stats['auto_apply']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-rose-100 flex items-center justify-center"><i class="fas fa-lock text-rose-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">حصرية</span></div>
                <p class="text-xl font-bold text-rose-600 tabular-nums">{{ number_format($stats['exclusive']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-indigo-100 flex items-center justify-center"><i class="fas fa-globe text-indigo-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">المنصة</span></div>
                <p class="text-xl font-bold text-indigo-600 tabular-nums">{{ number_format($stats['platform']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fas fa-store text-purple-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">الفروع</span></div>
                <p class="text-xl font-bold text-purple-600 tabular-nums">{{ number_format($stats['branch']) }}</p>
            </div>
        </div>

        {{-- ═══ Filters ═══ --}}
        <form method="GET" action="{{ route('admin.promotions.index') }}" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div class="lg:col-span-2">
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث بالاسم أو الكود..."
                               class="w-full min-h-[44px] ps-10 pe-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                        <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    </div>
                </div>
                <select name="branch_id" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    <option value="">كل الفروع + المنصة</option>
                    <option value="platform" @selected(request('branch_id') === 'platform')>🌐 عروض المنصة فقط</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>🏪 {{ $branch->store?->name ?? $branch->user?->full_name }}</option>
                    @endforeach
                </select>
                <select name="type" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    <option value="">كل الأنواع</option>
                    <option value="percentage_discount"  @selected(request('type') == 'percentage_discount')>خصم نسبي</option>
                    <option value="fixed_discount"       @selected(request('type') == 'fixed_discount')>خصم ثابت</option>
                    <option value="buy_x_get_y"          @selected(request('type') == 'buy_x_get_y')>اشترِ X احصل Y</option>
                    <option value="free_shipping"        @selected(request('type') == 'free_shipping')>شحن مجاني</option>
                    <option value="bundle_discount"      @selected(request('type') == 'bundle_discount')>خصم حزمة</option>
                    <option value="tiered_discount"      @selected(request('type') == 'tiered_discount')>خصم متدرج</option>
                    <option value="second_item_discount" @selected(request('type') == 'second_item_discount')>القطعة الثانية</option>
                    <option value="volume_discount"      @selected(request('type') == 'volume_discount')>خصم الكمية</option>
                    <option value="cross_sell_discount"  @selected(request('type') == 'cross_sell_discount')>بيع متقاطع</option>
                    <option value="cheapest_free"        @selected(request('type') == 'cheapest_free')>أرخص مجاناً</option>
                </select>
                <select name="is_active" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    <option value="">كل الحالات</option>
                    <option value="1" @selected(request('is_active') === '1')>نشط</option>
                    <option value="0" @selected(request('is_active') === '0')>معطل</option>
                </select>
            </div>

            <div class="flex items-center gap-3 mt-4 pt-4 border-t border-slate-100 flex-wrap">
                <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-filter text-xs"></i> تصفية
                </button>
                @if(request()->hasAny(['search', 'type', 'is_active', 'branch_id']))
                    <a href="{{ route('admin.promotions.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 text-rose-600 hover:bg-rose-50 rounded-xl text-sm font-bold transition-all">
                        <i class="fas fa-times text-xs"></i> مسح الفلاتر
                    </a>
                @endif
            </div>
        </form>

        {{-- ═══ Table ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العرض</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النطاق</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الخصم</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاستخدام</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($promotions as $promotion)
                            @php
                                $typeConfig = match($promotion->type) {
                                    'percentage_discount'  => ['label' => 'خصم نسبي',      'bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => '%'],
                                    'fixed_discount'       => ['label' => 'خصم ثابت',      'bg' => 'bg-blue-50 text-blue-700 border-blue-200',          'icon' => 'ر.س'],
                                    'buy_x_get_y'          => ['label' => 'اشترِ X احصل على Y', 'bg' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎁'],
                                    'free_shipping'        => ['label' => 'شحن مجاني',     'bg' => 'bg-cyan-50 text-cyan-700 border-cyan-200',          'icon' => '🚚'],
                                    'bundle_discount'      => ['label' => 'خصم حزمة',      'bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200',    'icon' => '📦'],
                                    'tiered_discount'      => ['label' => 'خصم متدرج',     'bg' => 'bg-amber-50 text-amber-700 border-amber-200',       'icon' => '📊'],
                                    'second_item_discount' => ['label' => 'القطعة الثانية','bg' => 'bg-pink-50 text-pink-700 border-pink-200',          'icon' => '2️⃣'],
                                    'volume_discount'      => ['label' => 'خصم الكمية',    'bg' => 'bg-teal-50 text-teal-700 border-teal-200',          'icon' => '📈'],
                                    'cross_sell_discount'  => ['label' => 'بيع متقاطع',   'bg' => 'bg-orange-50 text-orange-700 border-orange-200',    'icon' => '🔗'],
                                    'cheapest_free'        => ['label' => 'أرخص مجاناً',   'bg' => 'bg-rose-50 text-rose-700 border-rose-200',          'icon' => '💎'],
                                    default                => ['label' => $promotion->type, 'bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => '?'],
                                };

                                $scopeConfig = match($promotion->scope_type) {
                                    'platform' => ['label' => '🌐 المنصة',       'bg' => 'bg-purple-50 text-purple-700'],
                                    'branch'   => ['label' => '🏪 كل منتجات الفرع', 'bg' => 'bg-indigo-50 text-indigo-700'],
                                    'category' => ['label' => '📂 تصنيفات',      'bg' => 'bg-amber-50 text-amber-700'],
                                    'brand'    => ['label' => '🏷️ ماركات',       'bg' => 'bg-emerald-50 text-emerald-700'],
                                    'products' => ['label' => '📦 منتجات محددة', 'bg' => 'bg-blue-50 text-blue-700'],
                                    'rules'    => ['label' => '⚙️ قواعد متقدمة', 'bg' => 'bg-slate-100 text-slate-700'],
                                    default    => ['label' => $promotion->scope_type, 'bg' => 'bg-slate-100 text-slate-700'],
                                };
                            @endphp

                            <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-slate-900 text-sm">{{ $promotion->name }}</div>
                                    <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                                        @if($promotion->code)
                                            <span class="font-mono text-[10px] bg-slate-900 text-white px-1.5 py-0.5 rounded font-bold" dir="ltr">{{ $promotion->code }}</span>
                                        @else
                                            <span class="text-[10px] text-slate-400 italic">تلقائي</span>
                                        @endif
                                        @if($promotion->branch_id)
                                            <span class="text-[10px] text-purple-700 bg-purple-50 px-1.5 py-0.5 rounded font-bold">🏪 {{ $promotion->branch?->store?->name ?? '—' }}</span>
                                        @else
                                            <span class="text-[10px] text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded font-bold">🌐 المنصة</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $typeConfig['bg'] }}">
                                        <span>{{ $typeConfig['icon'] }}</span> {{ $typeConfig['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $scopeConfig['bg'] }}">
                                        {{ $scopeConfig['label'] }}
                                        @if($promotion->uses_explicit_scope && count($promotion->scope_ids ?? []) > 0)
                                            <span class="text-[10px] opacity-75">({{ count($promotion->scope_ids) }})</span>
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="font-bold tabular-nums text-slate-900 text-sm">
                                        @if($promotion->type === 'buy_x_get_y') {{ $promotion->buy_quantity }}+{{ $promotion->get_quantity }}
                                        @elseif($promotion->type === 'second_item_discount') {{ $promotion->discount_value }}%
                                        @elseif($promotion->type === 'cheapest_free') {{ $promotion->buy_quantity }}+
                                        @elseif($promotion->type === 'volume_discount') {{ $promotion->discount_value }}%
                                        @else {{ number_format($promotion->discount_value, 0) }}{{ $promotion->discount_type === 'percentage' ? '%' : '' }}
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="text-xs text-slate-700 font-bold tabular-nums">{{ number_format($promotion->used_count) }}</span>
                                        <span class="text-[10px] text-slate-400">/ {{ $promotion->usage_limit_total ?? '∞' }}</span>
                                    </div>
                                    @if($promotion->usage_limit_total)
                                        <div class="w-16 h-1 bg-slate-200 rounded-full mt-1 overflow-hidden mx-auto">
                                            <div class="h-full bg-indigo-500 rounded-full" style="width: {{ min(100, $promotion->usage_percentage) }}%"></div>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $promotion->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $promotion->is_active ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span> {{ $promotion->is_active ? 'نشط' : 'معطل' }}
                                        </span>
                                        @if($promotion->is_auto_apply) <span class="text-[10px] text-sky-600 font-bold">⚡ تلقائي</span> @endif
                                        @if($promotion->exclusive) <span class="text-[10px] text-rose-600 font-bold">🔒 حصري</span> @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-end">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.promotions.edit', $promotion) }}" title="تعديل"
                                           class="inline-flex items-center justify-center w-9 h-9 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 hover:border-sky-200 rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-edit text-[10px]"></i>
                                        </a>
                                        <form action="{{ route('admin.promotions.toggle', $promotion) }}" method="POST" class="inline-flex">
                                            @csrf
                                            <button type="submit" title="{{ $promotion->is_active ? 'تعطيل' : 'تفعيل' }}"
                                                    class="inline-flex items-center justify-center w-9 h-9 border rounded-lg active:scale-95 transition-all
                                                           {{ $promotion->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-100 hover:border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-100 hover:border-emerald-200' }}">
                                                <i class="fas fa-exchange-alt text-[10px]"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.promotions.destroy', $promotion) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف العرض؟')">
                                            @csrf @method('DELETE')
                                            <button type="submit" title="حذف"
                                                    class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all">
                                                <i class="fas fa-trash text-[10px]"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <div class="w-16 h-16 mx-auto bg-slate-100 rounded-2xl flex items-center justify-center mb-3"><i class="fas fa-ticket-alt text-slate-400 text-2xl"></i></div>
                                    <p class="text-slate-700 font-bold mb-1">{{ request()->hasAny(['search', 'type', 'is_active', 'branch_id']) ? 'لا توجد نتائج مطابقة' : 'لا توجد عروض بعد' }}</p>
                                    <p class="text-sm text-slate-500 mb-6">{{ request()->hasAny(['search', 'type', 'is_active', 'branch_id']) ? 'جرب تعديل الفلاتر' : 'ابدأ بإنشاء أول عرض للعملاء' }}</p>
                                    @if(!request()->hasAny(['search', 'type', 'is_active', 'branch_id']))
                                        <a href="{{ route('admin.promotions.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 transition">
                                            <i class="fas fa-plus"></i> إنشاء عرض
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($promotions as $promotion)
                    @php
                        $typeConfig = match($promotion->type) {
                            'percentage_discount'  => ['label' => 'خصم نسبي',      'bg' => 'text-emerald-700 bg-emerald-50', 'icon' => '%'],
                            'fixed_discount'       => ['label' => 'خصم ثابت',      'bg' => 'text-blue-700 bg-blue-50',       'icon' => 'ر.س'],
                            'buy_x_get_y'          => ['label' => 'اشترِ X احصل على Y', 'bg' => 'text-purple-700 bg-purple-50',   'icon' => '🎁'],
                            'free_shipping'        => ['label' => 'شحن مجاني',     'bg' => 'text-cyan-700 bg-cyan-50',       'icon' => '🚚'],
                            'bundle_discount'      => ['label' => 'خصم حزمة',      'bg' => 'text-indigo-700 bg-indigo-50',   'icon' => '📦'],
                            'tiered_discount'      => ['label' => 'خصم متدرج',     'bg' => 'text-amber-700 bg-amber-50',     'icon' => '📊'],
                            'second_item_discount' => ['label' => 'القطعة الثانية','bg' => 'text-pink-700 bg-pink-50',       'icon' => '2️⃣'],
                            'volume_discount'      => ['label' => 'خصم الكمية',    'bg' => 'text-teal-700 bg-teal-50',       'icon' => '📈'],
                            'cross_sell_discount'  => ['label' => 'بيع متقاطع',   'bg' => 'text-orange-700 bg-orange-50',   'icon' => '🔗'],
                            'cheapest_free'        => ['label' => 'أرخص مجاناً',   'bg' => 'text-rose-700 bg-rose-50',       'icon' => '💎'],
                            default                => ['label' => $promotion->type, 'bg' => 'text-slate-700 bg-slate-100',   'icon' => '?'],
                        };
                        $scopeConfig = match($promotion->scope_type) {
                            'platform' => ['label' => '🌐 المنصة',       'bg' => 'text-purple-700 bg-purple-50'],
                            'branch'   => ['label' => '🏪 كل منتجات الفرع', 'bg' => 'text-indigo-700 bg-indigo-50'],
                            'category' => ['label' => '📂 تصنيفات',      'bg' => 'text-amber-700 bg-amber-50'],
                            'brand'    => ['label' => '🏷️ ماركات',       'bg' => 'text-emerald-700 bg-emerald-50'],
                            'products' => ['label' => '📦 منتجات محددة', 'bg' => 'text-blue-700 bg-blue-50'],
                            'rules'    => ['label' => '⚙️ قواعد متقدمة', 'bg' => 'text-slate-700 bg-slate-100'],
                            default    => ['label' => $promotion->scope_type, 'bg' => 'text-slate-700 bg-slate-100'],
                        };
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $promotion->name }}</p>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    @if($promotion->code)
                                        <span class="font-mono text-[10px] bg-slate-900 text-white px-1.5 py-0.5 rounded font-bold" dir="ltr">{{ $promotion->code }}</span>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">تلقائي</span>
                                    @endif
                                    @if($promotion->branch_id)
                                        <span class="text-[10px] text-purple-700 bg-purple-50 px-1.5 py-0.5 rounded font-bold">🏪 {{ $promotion->branch?->store?->name ?? '—' }}</span>
                                    @else
                                        <span class="text-[10px] text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded font-bold">🌐 المنصة</span>
                                    @endif
                                </div>
                            </div>
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $promotion->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                <span class="w-1 h-1 rounded-full {{ $promotion->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span> {{ $promotion->is_active ? 'نشط' : 'معطل' }}
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold {{ $typeConfig['bg'] }}"><span>{{ $typeConfig['icon'] }}</span> {{ $typeConfig['label'] }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold {{ $scopeConfig['bg'] }}">{{ $scopeConfig['label'] }}</span>
                            @if($promotion->is_auto_apply) <span class="text-[10px] text-sky-600 font-bold">⚡ تلقائي</span> @endif
                            @if($promotion->exclusive) <span class="text-[10px] text-rose-600 font-bold">🔒 حصري</span> @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                                <p class="text-[10px] text-slate-500 mb-0.5">القيمة</p>
                                <p class="font-bold text-slate-900 text-xs tabular-nums">
                                    @if($promotion->type === 'buy_x_get_y') {{ $promotion->buy_quantity }}+{{ $promotion->get_quantity }}
                                    @elseif($promotion->type === 'second_item_discount') {{ $promotion->discount_value }}%
                                    @elseif($promotion->type === 'cheapest_free') {{ $promotion->buy_quantity }}+
                                    @elseif($promotion->type === 'volume_discount') {{ $promotion->discount_value }}%
                                    @else {{ number_format($promotion->discount_value, 0) }}{{ $promotion->discount_type === 'percentage' ? '%' : '' }}
                                    @endif
                                </p>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                                <p class="text-[10px] text-slate-500 mb-0.5">الاستخدام</p>
                                <p class="font-bold text-slate-900 text-xs tabular-nums">{{ number_format($promotion->used_count) }} <span class="text-[9px] text-slate-400 font-normal">/ {{ $promotion->usage_limit_total ?? '∞' }}</span></p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 pt-1">
                            <a href="{{ route('admin.promotions.edit', $promotion) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl active:scale-95 transition-all"><i class="fas fa-edit text-[10px]"></i> تعديل</a>
                            <form action="{{ route('admin.promotions.toggle', $promotion) }}" method="POST" class="inline-flex">
                                @csrf
                                <button type="submit" title="{{ $promotion->is_active ? 'تعطيل' : 'تفعيل' }}"
                                        class="inline-flex items-center justify-center w-11 h-11 rounded-xl active:scale-95 transition-all
                                               {{ $promotion->is_active ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    <i class="fas fa-exchange-alt text-xs"></i>
                                </button>
                            </form>
                            <form action="{{ route('admin.promotions.destroy', $promotion) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف العرض؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all"><i class="fas fa-trash text-xs"></i></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center">
                        <div class="w-16 h-16 mx-auto bg-slate-100 rounded-2xl flex items-center justify-center mb-3"><i class="fas fa-ticket-alt text-slate-400 text-2xl"></i></div>
                        <p class="text-slate-700 font-bold mb-1">{{ request()->hasAny(['search', 'type', 'is_active', 'branch_id']) ? 'لا توجد نتائج مطابقة' : 'لا توجد عروض بعد' }}</p>
                        <p class="text-sm text-slate-500 mb-4">{{ request()->hasAny(['search', 'type', 'is_active', 'branch_id']) ? 'جرب تعديل الفلاتر' : 'ابدأ بإنشاء أول عرض للعملاء' }}</p>
                        @if(!request()->hasAny(['search', 'type', 'is_active', 'branch_id']))
                            <a href="{{ route('admin.promotions.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 transition">
                                <i class="fas fa-plus"></i> إنشاء عرض
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if($promotions->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $promotions->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection