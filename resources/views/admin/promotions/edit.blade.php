@extends('layouts.app')

@section('title', 'تعديل عرض — ' . $promotion->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="promotionForm()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-edit text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل: {{ $promotion->name }}</h1>
                        <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5"><i class="fas fa-clock text-[9px]"></i> آخر تحديث: {{ $promotion->updated_at->locale('ar')->diffForHumans() }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    @if($promotion->branch_id)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-purple-500/20 text-purple-300 ring-1 ring-purple-400/30">🏪 {{ $promotion->branch?->store?->name ?? '—' }}</span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10 text-white ring-1 ring-white/20">🌐 المنصة</span>
                    @endif

                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $promotion->is_active ? 'bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-400/30' : 'bg-slate-500/20 text-slate-300 ring-1 ring-slate-400/30' }}">{{ $promotion->is_active ? 'نشط' : 'معطل' }}</span>
                </div>
            </div>
        </div>

        {{-- ═══ Breadcrumbs ═══ --}}
        <nav class="flex items-center gap-2 text-[11px] sm:text-xs text-slate-500 flex-wrap px-1">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600 transition">الرئيسية</a>
            <i class="fas fa-chevron-left text-[9px]"></i>
            <a href="{{ route('admin.promotions.index') }}" class="hover:text-indigo-600 transition">العروض</a>
            <i class="fas fa-chevron-left text-[9px]"></i>
            <span class="text-slate-800 font-bold">تعديل: {{ $promotion->name }}</span>
        </nav>

        {{-- ═══ Usage Warning ═══ --}}
        @if($promotion->used_count > 0)
        <div class="bg-amber-50 border border-amber-200/60 rounded-2xl p-4 flex items-start gap-3">
            <i class="fas fa-exclamation-triangle text-amber-600 mt-0.5"></i>
            <div>
                <p class="font-bold text-amber-800 text-sm">هذا العرض مُستخدم ({{ $promotion->used_count }} مرة)</p>
                <p class="text-xs text-amber-700 mt-0.5">لا يمكن تغيير نوع العرض أو الفرع بعد الاستخدام</p>
            </div>
        </div>
        @endif

        {{-- ═══ Errors ═══ --}}
        @if($errors->any())
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
                <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5"><i class="fas fa-exclamation-triangle text-white text-sm"></i></div>
                    <div class="flex-1">
                        <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء:</p>
                        <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('admin.promotions.update', $promotion) }}" method="POST" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-5xl mx-auto w-full">
            @csrf @method('PUT')
            <div class="p-4 sm:p-5 md:p-6 space-y-6">

                {{-- 1) Branch + Type --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الفرع</label>
                        <select name="branch_id" {{ $promotion->used_count > 0 ? 'disabled' : '' }}
                                class="w-full min-h-[48px] px-4 py-3 border-2 rounded-xl text-sm outline-none transition-all
                                       {{ $promotion->used_count > 0 ? 'bg-slate-100 border-slate-200 cursor-not-allowed text-slate-500' : 'bg-slate-50 border-slate-200 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50' }}">
                            <option value="">🌐 المنصة (شامل)</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $promotion->branch_id) == $branch->id)>
                                    🏪 {{ $branch->store?->name ?? $branch->user?->full_name }}
                                </option>
                            @endforeach
                        </select>
                        @if($promotion->used_count > 0)
                            <input type="hidden" name="branch_id" value="{{ $promotion->branch_id }}">
                            <p class="text-[11px] text-amber-600 mt-1.5 font-bold"><i class="fas fa-lock text-[9px]"></i> مقفل</p>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">نوع العرض</label>
                        <select name="type" x-model="type" @change="onTypeChange" {{ $promotion->used_count > 0 ? 'disabled' : '' }}
                                class="w-full min-h-[48px] px-4 py-3 border-2 rounded-xl text-sm outline-none transition-all
                                       {{ $promotion->used_count > 0 ? 'bg-slate-100 border-slate-200 cursor-not-allowed text-slate-500' : 'bg-slate-50 border-slate-200 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50' }}">
                            <optgroup label="أساسي">
                                <option value="percentage_discount">خصم نسبي</option>
                                <option value="fixed_discount">خصم ثابت</option>
                                <option value="buy_x_get_y">اشترِ X احصل Y</option>
                                <option value="free_shipping">شحن مجاني</option>
                                <option value="bundle_discount">خصم حزمة</option>
                            </optgroup>
                            <optgroup label="متقدم">
                                <option value="tiered_discount">خصم متدرج</option>
                                <option value="second_item_discount">القطعة الثانية</option>
                                <option value="volume_discount">خصم الكمية</option>
                                <option value="cross_sell_discount">بيع متقاطع</option>
                                <option value="cheapest_free">أرخص مجاناً</option>
                            </optgroup>
                        </select>
                        @if($promotion->used_count > 0)
                            <input type="hidden" name="type" value="{{ $promotion->type }}">
                        @endif
                    </div>
                </div>

                {{-- Name + Description --}}
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم العرض</label>
                    <input type="text" name="name" value="{{ old('name', $promotion->name) }}" required
                           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                    <textarea name="description" rows="2" class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('description', $promotion->description) }}</textarea>
                </div>

                {{-- Code + Order --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">كود الكوبون</label>
                        <input type="text" name="code" value="{{ old('code', $promotion->code) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono uppercase focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">ترتيب التطبيق التلقائي</label>
                        <input type="number" name="auto_apply_order" value="{{ old('auto_apply_order', $promotion->auto_apply_order ?? 0) }}" min="0" max="100"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>

                {{-- 2) SCOPE (Hybrid) --}}
                <div class="bg-gradient-to-br from-purple-50 to-pink-50 rounded-2xl p-4 sm:p-5 border-2 border-purple-200 space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-bullseye text-purple-600"></i> نطاق تطبيق العرض
                    </h3>

                    @php $currentScope = old('scope_type', $promotion->scope_type ?? 'platform'); @endphp

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @php
                            $scopeOptions = [
                                'platform' => ['icon' => '🌐', 'label' => 'كل المنصة'],
                                'branch'   => ['icon' => '🏪', 'label' => 'الفرع'],
                                'category' => ['icon' => '📂', 'label' => 'تصنيفات'],
                                'brand'    => ['icon' => '🏷️', 'label' => 'ماركات'],
                                'products' => ['icon' => '📦', 'label' => 'منتجات'],
                                'rules'    => ['icon' => '⚙️', 'label' => 'قواعد'],
                            ];
                        @endphp

                        @foreach($scopeOptions as $value => $opt)
                            <label class="cursor-pointer">
                                <input type="radio" name="scope_type" value="{{ $value }}" x-model="scopeType" class="peer sr-only">
                                <div class="p-3 border-2 border-slate-200 rounded-xl transition-all peer-checked:border-purple-500 peer-checked:bg-white peer-checked:shadow-md hover:border-purple-300 text-center bg-white/50">
                                    <div class="text-2xl mb-1">{{ $opt['icon'] }}</div>
                                    <div class="text-xs font-bold text-slate-900">{{ $opt['label'] }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    @php $selectedScopeIds = old('scope_ids', $promotion->scope_ids ?? []); @endphp

                    {{-- Products --}}
                    <div x-show="scopeType === 'products'" x-cloak x-transition class="pt-4 border-t border-purple-200">
                        <label class="block text-sm font-bold mb-2 text-slate-700">اختر المنتجات</label>
                        <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl p-3 bg-white space-y-1">
                            @foreach($products as $product)
                                <label class="flex items-center gap-2 p-2 hover:bg-slate-50 rounded-lg cursor-pointer">
                                    <input type="checkbox" name="scope_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, $selectedScopeIds))
                                           class="w-4 h-4 rounded border-slate-300 text-purple-600 focus:ring-purple-500 cursor-pointer">
                                    <span class="text-sm text-slate-700 flex-1">{{ $product->name }}</span>
                                    <span class="text-xs text-slate-400">🏪 {{ $product->branch?->store?->name ?? '—' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Categories --}}
                    <div x-show="scopeType === 'category'" x-cloak x-transition class="pt-4 border-t border-purple-200">
                        <label class="block text-sm font-bold mb-2 text-slate-700">اختر التصنيفات</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2">
                            @foreach($categories as $category)
                                <label class="flex items-center gap-2 p-2 border border-slate-200 rounded-lg bg-white hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" name="scope_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedScopeIds))
                                           class="w-4 h-4 rounded border-slate-300 text-purple-600 focus:ring-purple-500 cursor-pointer">
                                    <span class="text-sm text-slate-700 truncate">{{ $category->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Brands --}}
                    <div x-show="scopeType === 'brand'" x-cloak x-transition class="pt-4 border-t border-purple-200">
                        <label class="block text-sm font-bold mb-2 text-slate-700">اختر الماركات</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2">
                            @foreach($brands as $brand)
                                <label class="flex items-center gap-2 p-2 border border-slate-200 rounded-lg bg-white hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" name="scope_ids[]" value="{{ $brand->id }}" @checked(in_array($brand->id, $selectedScopeIds))
                                           class="w-4 h-4 rounded border-slate-300 text-purple-600 focus:ring-purple-500 cursor-pointer">
                                    <span class="text-sm text-slate-700 truncate">{{ $brand->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 3) Discount Config --}}
                <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-2xl p-4 sm:p-5 border-2 border-indigo-200 space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-percentage text-indigo-600"></i> إعدادات الخصم
                    </h3>

                    <template x-if="!['percentage_discount', 'fixed_discount'].includes(type)">
                        <div>
                            <input type="hidden" name="discount_type" :value="getDiscountType(type)">
                            <input type="hidden" name="discount_value" :value="getDiscountValue(type)">
                        </div>
                    </template>

                    <template x-if="['percentage_discount', 'fixed_discount', 'bundle_discount'].includes(type)">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">نوع الخصم</label>
                                <select name="discount_type" class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                                    <option value="percentage" @selected(old('discount_type', $promotion->discount_type) == 'percentage')>نسبة مئوية</option>
                                    <option value="fixed" @selected(old('discount_type', $promotion->discount_type) == 'fixed')>مبلغ ثابت</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">قيمة الخصم</label>
                                <input type="number" step="0.01" min="0" name="discount_value" value="{{ old('discount_value', $promotion->discount_value) }}"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                            </div>
                        </div>
                    </template>

                    <template x-if="type === 'buy_x_get_y'">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اشترِ</label>
                                <input type="number" name="buy_quantity" value="{{ old('buy_quantity', $promotion->buy_quantity ?? 1) }}" min="1"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">احصل على</label>
                                <input type="number" name="get_quantity" value="{{ old('get_quantity', $promotion->get_quantity ?? 1) }}" min="1"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                            </div>
                        </div>
                    </template>

                    <template x-if="type === 'tiered_discount'">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs sm:text-sm font-bold text-slate-700">مستويات الخصم</label>
                                <button type="button" @click="addTier" class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:text-indigo-700 font-bold px-2 py-1 bg-white border border-indigo-200 rounded-lg active:scale-95 transition"><i class="fas fa-plus text-[9px]"></i> إضافة</button>
                            </div>

                            <template x-for="(tier, i) in tiers" :key="i">
                                <div class="grid grid-cols-12 gap-2 items-center">
                                    <div class="col-span-4">
                                        <input type="number" step="0.01" min="0" :name="`tiers[${i}][min_amount]`" x-model="tier.min_amount" placeholder="من"
                                               class="w-full min-h-[40px] px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none">
                                    </div>
                                    <div class="col-span-4">
                                        <input type="number" step="0.01" min="0" :name="`tiers[${i}][max_amount]`" x-model="tier.max_amount" placeholder="إلى"
                                               class="w-full min-h-[40px] px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none">
                                    </div>
                                    <div class="col-span-3">
                                        <input type="number" step="0.01" min="0" max="100" :name="`tiers[${i}][rate]`" x-model="tier.rate" placeholder="%"
                                               class="w-full min-h-[40px] px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none">
                                    </div>
                                    <div class="col-span-1">
                                        <button type="button" @click="removeTier(i)" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-100 transition-colors"><i class="fas fa-times text-xs"></i></button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="type === 'second_item_discount'">
                        <div>
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">نسبة الخصم على القطعة الثانية</label>
                            <input type="number" step="0.01" min="0" max="100" name="get_discount_percent" value="{{ old('get_discount_percent', $promotion->get_discount_percent ?? 50) }}"
                                   class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                        </div>
                    </template>

                    <template x-if="type === 'volume_discount'">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الحد الأدنى للكمية</label>
                                <input type="number" name="min_quantity" value="{{ old('min_quantity', $promotion->min_quantity ?? 3) }}" min="1"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">نسبة الخصم</label>
                                <input type="number" step="0.01" min="0" max="100" name="discount_value" value="{{ old('discount_value', $promotion->discount_value) }}"
                                       class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                            </div>
                        </div>
                    </template>

                    <template x-if="type === 'cheapest_free'">
                        <div>
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اشترِ (كمية)</label>
                            <input type="number" name="buy_quantity" value="{{ old('buy_quantity', $promotion->buy_quantity ?? 3) }}" min="2"
                                   class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                        </div>
                    </template>

                    <template x-if="type === 'cross_sell_discount'">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">المنتجات المطلوبة</label>
                                <textarea name="required_products" rows="3" class="w-full px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 outline-none resize-none">{{ old('required_products', implode(',', $promotion->settings['required_products'] ?? [])) }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">المنتجات المخفّضة</label>
                                <textarea name="discounted_products" rows="3" class="w-full px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 outline-none resize-none">{{ old('discounted_products', implode(',', $promotion->settings['discounted_products'] ?? [])) }}</textarea>
                            </div>
                        </div>
                    </template>

                    <div x-show="type !== 'free_shipping'">
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الحد الأقصى للخصم</label>
                        <input type="number" step="0.01" min="0" name="max_discount_amount" value="{{ old('max_discount_amount', $promotion->max_discount_amount) }}"
                               class="w-full min-h-[44px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                    </div>
                </div>

                {{-- Order Constraints --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الحد الأدنى للطلب</label>
                        <input type="number" step="0.01" min="0" name="min_order_amount" value="{{ old('min_order_amount', $promotion->min_order_amount) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الحد الأقصى للطلب</label>
                        <input type="number" step="0.01" min="0" name="max_order_amount" value="{{ old('max_order_amount', $promotion->max_order_amount) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>

                {{-- Usage Limits --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">حد إجمالي</label>
                        <input type="number" min="1" name="usage_limit_total" value="{{ old('usage_limit_total', $promotion->usage_limit_total) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">حد لكل عميل</label>
                        <input type="number" min="1" name="usage_limit_per_customer" value="{{ old('usage_limit_per_customer', $promotion->usage_limit_per_customer) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">حد لكل طلب</label>
                        <input type="number" min="1" max="20" name="max_uses_per_order" value="{{ old('max_uses_per_order', $promotion->max_uses_per_order) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">حد لكل منتج</label>
                        <input type="number" min="1" max="50" name="max_uses_per_product" value="{{ old('max_uses_per_product', $promotion->max_uses_per_product) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>

                {{-- Dates --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تاريخ البداية</label>
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $promotion->starts_at?->format('Y-m-d\TH:i')) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تاريخ النهاية</label>
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at', $promotion->expires_at?->format('Y-m-d\TH:i')) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>

                {{-- Behavior --}}
                <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 space-y-4 border border-slate-200">
                    <h3 class="text-sm font-bold text-slate-700">التحكم والأولوية</h3>

                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الأولوية</label>
                        <input type="number" min="0" max="100" name="priority" value="{{ old('priority', $promotion->priority) }}"
                               class="w-full md:w-1/2 min-h-[48px] px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 cursor-pointer p-3 bg-white border border-slate-200 rounded-xl hover:bg-indigo-50/50 transition">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promotion->is_active))
                                   class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="font-bold text-slate-700 text-sm">نشط</span>
                        </label>
                        <label class="flex items-start gap-3 cursor-pointer p-3 bg-white border border-slate-200 rounded-xl hover:bg-indigo-50/50 transition">
                            <input type="checkbox" name="is_auto_apply" value="1" @checked(old('is_auto_apply', $promotion->is_auto_apply))
                                   class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="font-bold text-slate-700 text-sm">تطبيق تلقائي</span>
                        </label>
                        <label class="flex items-start gap-3 cursor-pointer p-3 bg-white border border-slate-200 rounded-xl hover:bg-indigo-50/50 transition">
                            <input type="checkbox" name="stackable" value="1" @checked(old('stackable', $promotion->stackable))
                                   class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="font-bold text-slate-700 text-sm">قابل للدمج</span>
                        </label>
                        <label class="flex items-start gap-3 cursor-pointer p-3 bg-rose-50 border border-rose-200 rounded-xl hover:bg-rose-100 transition">
                            <input type="checkbox" name="exclusive" value="1" @checked(old('exclusive', $promotion->exclusive))
                                   class="mt-0.5 w-5 h-5 rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                            <span class="font-bold text-rose-700 text-sm"><i class="fas fa-lock text-[10px]"></i> حصري</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all duration-300">
                    <i class="fas fa-check text-xs"></i> حفظ التعديلات
                </button>
                <a href="{{ route('admin.promotions.index') }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all duration-200">إلغاء</a>
            </div>
        </form>
    </div>
</div>

@php
    $defaultTiers = old('tiers', $promotion->settings['tiers'] ?? [
        ['min_amount' => 100, 'max_amount' => 500, 'rate' => 5],
    ]);
    $initialType = old('type', $promotion->type);
@endphp

<script>
function promotionForm() {
    return {
        type: @json($initialType),
        scopeType: @json($currentScope ?? 'platform'),
        tiers: @json($defaultTiers),

        getDiscountType(type) {
            const map = {
                'buy_x_get_y':          'free_item',
                'free_shipping':        'free_shipping',
                'tiered_discount':      'percentage',
                'second_item_discount': 'percentage',
                'volume_discount':      'percentage',
                'cross_sell_discount':  'percentage',
                'cheapest_free':        'free_item',
                'bundle_discount':      'percentage',
            };
            return map[type] || 'percentage';
        },

        getDiscountValue(type) { return 0; },

        onTypeChange() {
            if (this.type !== 'tiered_discount' && this.tiers.length === 0) {
                this.tiers = [{ min_amount: 100, max_amount: 500, rate: 5 }];
            }
        },

        addTier() {
            if (this.tiers.length < 10) {
                this.tiers.push({ min_amount: '', max_amount: '', rate: '' });
            }
        },

        removeTier(index) {
            if (this.tiers.length > 1) this.tiers.splice(index, 1);
        }
    }
}
</script>
@endsection