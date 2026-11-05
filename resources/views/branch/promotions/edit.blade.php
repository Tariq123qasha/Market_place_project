@extends('layouts.app')

@section('title', 'تعديل عرض — ' . $promotion->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
  <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="promotionForm()" x-init="init()">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
      <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
      <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
          <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-edit text-white text-base sm:text-xl"></i></div>
          </div>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل: {{ $promotion->name }}</h1>
            <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5">آخر تحديث: {{ $promotion->updated_at->locale('ar')->diffForHumans() }}</p>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $promotion->is_active ? 'bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-400/30' : 'bg-slate-500/20 text-slate-300 ring-1 ring-slate-400/30' }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $promotion->is_active ? 'bg-emerald-400 animate-pulse' : 'bg-slate-400' }}"></span>
            {{ $promotion->is_active ? 'نشط' : 'معطل' }}
          </span>
          <a href="{{ route('branch.promotions.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs rounded-xl backdrop-blur-sm transition-all"><i class="fas fa-arrow-right text-xs"></i> العودة</a>
        </div>
      </div>
    </div>

    {{-- Usage Warning --}}
    @if($promotion->used_count > 0)
    <div class="bg-amber-50 border border-amber-200/60 rounded-2xl p-4 flex items-start gap-3">
      <i class="fas fa-exclamation-triangle text-amber-600 mt-0.5"></i>
      <div><p class="font-bold text-amber-900 text-sm">هذا العرض مُستخدم ({{ $promotion->used_count }} مرة)</p><p class="text-[11px] text-amber-700 mt-0.5">لا يمكن تغيير نوع العرض بعد الاستخدام</p></div>
    </div>
    @endif

    {{-- Errors --}}
    @if($errors->any())
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
      <div class="relative flex items-start gap-3">
        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-exclamation-triangle text-white text-sm"></i></div>
        <div class="flex-1"><p class="text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء:</p><ul class="list-disc list-inside text-xs text-rose-700 space-y-0.5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      </div>
    </div>
    @endif

    <form action="{{ route('branch.promotions.update', $promotion) }}" method="POST" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-4xl mx-auto w-full">
      @csrf @method('PUT')

      <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">نوع العرض <span class="text-rose-500">*</span></label>
            <select name="type" x-model="type" @change="onTypeChange" {{ $promotion->used_count > 0 ? 'disabled' : '' }} class="w-full min-h-[48px] px-4 py-3 border-2 rounded-xl text-sm outline-none transition-all {{ $promotion->used_count > 0 ? 'bg-slate-100 border-slate-200 cursor-not-allowed text-slate-500' : 'bg-slate-50 border-slate-200 focus:border-indigo-400 focus:bg-white' }}">
              <option value="percentage_discount">خصم نسبي (%)</option>
              <option value="fixed_discount">خصم ثابت (مبلغ)</option>
              <option value="buy_x_get_y">اشترِ X واحصل على Y</option>
              <option value="free_shipping">شحن مجاني</option>
              <option value="tiered_discount">خصم متدرج</option>
              <option value="second_item_discount">خصم على القطعة الثانية</option>
              <option value="volume_discount">خصم على الكمية</option>
              <option value="cheapest_free">أرخص قطعة مجاناً</option>
            </select>
            @if($promotion->used_count > 0)<input type="hidden" name="type" value="{{ $promotion->type }}"><p class="text-[10px] text-amber-600 mt-1 font-bold"><i class="fas fa-lock text-[9px]"></i> مقفل — تم استخدام العرض</p>@endif
          </div>
          <div><label class="block text-xs font-bold text-slate-700 mb-2">اسم العرض <span class="text-rose-500">*</span></label><input type="text" name="name" value="{{ old('name', $promotion->name) }}" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none"></div>
        </div>
        <div class="mt-4"><label class="block text-xs font-bold text-slate-700 mb-2">الوصف</label><textarea name="description" rows="2" class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none resize-none">{{ old('description', $promotion->description) }}</textarea></div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
          <div><label class="block text-xs font-bold text-slate-700 mb-2">كود الكوبون</label><input type="text" name="code" value="{{ old('code', $promotion->code) }}" dir="ltr" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono uppercase focus:border-indigo-400 focus:bg-white outline-none"></div>
          <div><label class="block text-xs font-bold text-slate-700 mb-2">ترتيب التطبيق التلقائي</label><input type="number" name="auto_apply_order" value="{{ old('auto_apply_order', $promotion->auto_apply_order ?? 0) }}" min="0" max="100" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none"></div>
        </div>
      </div>

      {{-- Scope --}}
      <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100 bg-gradient-to-br from-slate-50 to-blue-50">
        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-4"><i class="fas fa-bullseye text-blue-600"></i> على ماذا يُطبَّق العرض؟</h3>
        @php $currentScope = old('scope_type', $promotion->scope_type ?? 'branch'); @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          @foreach([
            ['val' => 'branch', 'icon' => '🏪', 'label' => 'كل منتجاتي', 'desc' => 'الأنسب لمعظم العروض'],
            ['val' => 'products', 'icon' => '📦', 'label' => 'منتجات محددة', 'desc' => 'اختر منتجات معينة'],
            ['val' => 'category', 'icon' => '📂', 'label' => 'تصنيفات محددة', 'desc' => 'مثل: هواتف، ملابس'],
            ['val' => 'brand', 'icon' => '🏷️', 'label' => 'ماركات محددة', 'desc' => 'مثل: Apple, Samsung'],
          ] as $scope)
          <label class="cursor-pointer">
            <input type="radio" name="scope_type" value="{{ $scope['val'] }}" x-model="scopeType" class="peer sr-only">
            <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:shadow-lg hover:border-indigo-300">
              <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center text-lg">{{ $scope['icon'] }}</div><div><p class="font-bold text-slate-900 text-sm">{{ $scope['label'] }}</p><p class="text-[10px] text-slate-500">{{ $scope['desc'] }}</p></div></div>
            </div>
          </label>
          @endforeach
        </div>

        @php $selectedScopeIds = old('scope_ids', $promotion->scope_ids ?? []); $selectedScopeIds = is_array($selectedScopeIds) ? array_map('intval', $selectedScopeIds) : []; @endphp

        <div x-show="scopeType === 'products'" x-cloak x-transition class="pt-4 mt-4 border-t border-blue-200">
          <label class="block text-xs font-bold text-slate-700 mb-2">اختر المنتجات <span class="text-rose-500">*</span></label>
          <input type="text" x-model="productSearch" placeholder="ابحث..." class="w-full min-h-[44px] px-4 py-2 mb-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
          <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl p-3 bg-white space-y-1">
            <template x-for="product in filteredProducts" :key="product.id">
              <label class="flex items-center gap-2 p-2 hover:bg-slate-50 rounded-lg cursor-pointer">
                <input type="checkbox" name="scope_ids[]" :value="product.id" :checked="selectedProductIds.includes(product.id)" :disabled="scopeType !== 'products'" @change="toggleProduct(product.id, $event.target.checked)" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="text-sm text-slate-700 flex-1" x-text="product.name"></span>
                <span class="text-[10px] text-slate-400 font-bold" x-text="product.price + ' ر.س'"></span>
              </label>
            </template>
            <p x-show="filteredProducts.length === 0" class="text-center text-sm text-slate-500 py-4">لا توجد نتائج</p>
          </div>
        </div>

        <div x-show="scopeType === 'category'" x-cloak x-transition class="pt-4 mt-4 border-t border-blue-200">
          <label class="block text-xs font-bold text-slate-700 mb-2">اختر التصنيفات <span class="text-rose-500">*</span></label>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-2">@foreach($categories as $category)<label class="flex items-center gap-2 p-2.5 border border-slate-200 rounded-lg hover:bg-white cursor-pointer bg-white"><input type="checkbox" name="scope_ids[]" value="{{ $category->id }}" @checked(in_array((int) $category->id, $selectedScopeIds, true)) :disabled="scopeType !== 'category'" class="w-4 h-4 rounded border-slate-300 text-indigo-600"><span class="text-sm text-slate-700">{{ $category->name }}</span></label>@endforeach</div>
        </div>

        <div x-show="scopeType === 'brand'" x-cloak x-transition class="pt-4 mt-4 border-t border-blue-200">
          <label class="block text-xs font-bold text-slate-700 mb-2">اختر الماركات <span class="text-rose-500">*</span></label>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-2">@foreach($brands as $brand)<label class="flex items-center gap-2 p-2.5 border border-slate-200 rounded-lg hover:bg-white cursor-pointer bg-white"><input type="checkbox" name="scope_ids[]" value="{{ $brand->id }}" @checked(in_array((int) $brand->id, $selectedScopeIds, true)) :disabled="scopeType !== 'brand'" class="w-4 h-4 rounded border-slate-300 text-indigo-600"><span class="text-sm text-slate-700">{{ $brand->name }}</span></label>@endforeach</div>
        </div>
      </div>

      {{-- Discount --}}
      <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100 bg-gradient-to-br from-indigo-50 to-purple-50">
        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-4"><i class="fas fa-percentage text-indigo-600"></i> إعدادات الخصم</h3>
        <template x-if="!['percentage_discount', 'fixed_discount'].includes(type)"><div><input type="hidden" name="discount_type" :value="getDiscountType(type)"><input type="hidden" name="discount_value" :value="getDiscountValue(type)"></div></template>

        <template x-if="['percentage_discount', 'fixed_discount'].includes(type)">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 mb-2">نوع الخصم</label><select name="discount_type" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none"><option value="percentage" @selected(old('discount_type', $promotion->discount_type) == 'percentage')>نسبة مئوية</option><option value="fixed" @selected(old('discount_type', $promotion->discount_type) == 'fixed')>مبلغ ثابت</option></select></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-2">قيمة الخصم</label><input type="number" step="0.01" min="0" max="50" name="discount_value" value="{{ old('discount_value', $promotion->discount_value) }}" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none"></div>
          </div>
        </template>

        <template x-if="type === 'buy_x_get_y'">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 mb-2">اشترِ</label><input type="number" name="buy_quantity" value="{{ old('buy_quantity', $promotion->buy_quantity ?? 1) }}" min="1" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-2">احصل على</label><input type="number" name="get_quantity" value="{{ old('get_quantity', $promotion->get_quantity ?? 1) }}" min="1" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
          </div>
        </template>

        <template x-if="type === 'tiered_discount'">
          <div class="space-y-3">
            <div class="flex items-center justify-between"><label class="text-xs font-bold text-slate-700">مستويات الخصم</label><button type="button" @click="addTier" class="inline-flex items-center gap-1 px-2.5 py-1 bg-white border border-indigo-200 text-indigo-700 font-bold text-[10px] rounded-lg hover:bg-indigo-50 active:scale-95 transition"><i class="fas fa-plus text-[8px]"></i> إضافة</button></div>
            <template x-for="(tier, i) in tiers" :key="i">
              <div class="grid grid-cols-12 gap-2 items-center">
                <div class="col-span-4"><input type="number" step="0.01" min="0" :name="`tiers[${i}][min_amount]`" x-model="tier.min_amount" placeholder="من" class="w-full min-h-[40px] px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm"></div>
                <div class="col-span-4"><input type="number" step="0.01" min="0" :name="`tiers[${i}][max_amount]`" x-model="tier.max_amount" placeholder="إلى" class="w-full min-h-[40px] px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm"></div>
                <div class="col-span-3"><input type="number" step="0.01" min="0" max="50" :name="`tiers[${i}][rate]`" x-model="tier.rate" placeholder="%" class="w-full min-h-[40px] px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm"></div>
                <div class="col-span-1"><button type="button" @click="removeTier(i)" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-100 transition"><i class="fas fa-times text-xs"></i></button></div>
              </div>
            </template>
          </div>
        </template>

        <template x-if="type === 'second_item_discount'">
          <div><label class="block text-xs font-bold text-slate-700 mb-2">نسبة الخصم على القطعة الثانية</label><input type="number" step="0.01" min="0" max="50" name="get_discount_percent" value="{{ old('get_discount_percent', $promotion->get_discount_percent ?? 50) }}" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
        </template>

        <template x-if="type === 'volume_discount'">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 mb-2">الحد الأدنى للكمية</label><input type="number" name="min_quantity" value="{{ old('min_quantity', $promotion->min_quantity ?? 3) }}" min="1" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
            <div><label class="block text-xs font-bold text-slate-700 mb-2">نسبة الخصم</label><input type="number" step="0.01" min="0" max="50" name="discount_value" value="{{ old('discount_value', $promotion->discount_value) }}" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
          </div>
        </template>

        <template x-if="type === 'cheapest_free'">
          <div><label class="block text-xs font-bold text-slate-700 mb-2">اشترِ (كمية)</label><input type="number" name="buy_quantity" value="{{ old('buy_quantity', $promotion->buy_quantity ?? 3) }}" min="2" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
        </template>

        <div x-show="type !== 'free_shipping'" class="mt-4"><label class="block text-xs font-bold text-slate-700 mb-2">الحد الأقصى للخصم</label><input type="number" step="0.01" min="0" name="max_discount_amount" value="{{ old('max_discount_amount', $promotion->max_discount_amount) }}" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
      </div>

      {{-- Order & Usage & Dates --}}
      <div class="p-4 sm:p-5 md:p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div><label class="block text-xs font-bold text-slate-700 mb-2">الحد الأدنى للطلب</label><input type="number" step="0.01" min="0" name="min_order_amount" value="{{ old('min_order_amount', $promotion->min_order_amount) }}" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none"></div>
          <div><label class="block text-xs font-bold text-slate-700 mb-2">الحد الأقصى للطلب</label><input type="number" step="0.01" min="0" name="max_order_amount" value="{{ old('max_order_amount', $promotion->max_order_amount) }}" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div><label class="block text-xs font-bold text-slate-700 mb-2">حد الاستخدام</label><input type="number" min="1" name="usage_limit_total" value="{{ old('usage_limit_total', $promotion->usage_limit_total) }}" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
          <div><label class="block text-xs font-bold text-slate-700 mb-2">حد لكل عميل</label><input type="number" min="1" name="usage_limit_per_customer" value="{{ old('usage_limit_per_customer', $promotion->usage_limit_per_customer) }}" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
          <div><label class="block text-xs font-bold text-slate-700 mb-2">حد لكل طلب</label><input type="number" min="1" max="5" name="max_uses_per_order" value="{{ old('max_uses_per_order', $promotion->max_uses_per_order) }}" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div><label class="block text-xs font-bold text-slate-700 mb-2">تاريخ البداية</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $promotion->starts_at?->format('Y-m-d\TH:i')) }}" dir="ltr" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
          <div><label class="block text-xs font-bold text-slate-700 mb-2">تاريخ النهاية</label><input type="datetime-local" name="expires_at" value="{{ old('expires_at', $promotion->expires_at?->format('Y-m-d\TH:i')) }}" dir="ltr" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
        </div>
      </div>

      {{-- Behavior --}}
      <div class="p-4 sm:p-5 md:p-6 bg-slate-50 border-t border-slate-100">
        <h3 class="text-sm font-bold text-slate-700 mb-4">التحكم والأولوية</h3>
        <div class="mb-4"><label class="block text-xs font-bold text-slate-700 mb-2">الأولوية</label><input type="number" min="0" max="100" name="priority" value="{{ old('priority', $promotion->priority) }}" class="w-full md:w-1/2 min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm outline-none"></div>
        <div class="space-y-2">
          <label class="flex items-start gap-3 p-3 bg-white rounded-xl border border-slate-200 cursor-pointer hover:bg-indigo-50/50 transition"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promotion->is_active)) class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600"><span class="font-bold text-slate-700 text-sm">نشط</span></label>
          <label class="flex items-start gap-3 p-3 bg-white rounded-xl border border-slate-200 cursor-pointer hover:bg-indigo-50/50 transition"><input type="checkbox" name="is_auto_apply" value="1" @checked(old('is_auto_apply', $promotion->is_auto_apply)) class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600"><span class="font-bold text-slate-700 text-sm">تطبيق تلقائي</span></label>
          <label class="flex items-start gap-3 p-3 bg-white rounded-xl border border-slate-200 cursor-pointer hover:bg-indigo-50/50 transition"><input type="checkbox" name="stackable" value="1" @checked(old('stackable', $promotion->stackable)) class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600"><span class="font-bold text-slate-700 text-sm">قابل للدمج</span></label>
        </div>
      </div>

      {{-- Submit --}}
      <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 flex gap-3">
        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all"><i class="fas fa-sync text-xs"></i> حفظ التعديلات</button>
        <a href="{{ route('branch.promotions.index') }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</a>
      </div>
    </form>
  </div>
</div>

@php
  $defaultTiers = old('tiers', $promotion->settings['tiers'] ?? [['min_amount' => 100, 'max_amount' => 500, 'rate' => 5]]);
  $initialType = old('type', $promotion->type);
  $savedScopeIds = is_array($selectedScopeIds) ? $selectedScopeIds : [];
@endphp

@push('scripts')
<script>
function promotionForm() {
  return {
    type: @json($initialType),
    scopeType: @json($currentScope ?? 'branch'),
    tiers: @json($defaultTiers),
    productSearch: '',
    products: @json($products->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price])),
    selectedProductIds: @json($savedScopeIds),
    init() {},
    get filteredProducts() {
      if (!this.productSearch) return this.products;
      const s = this.productSearch.toLowerCase();
      return this.products.filter(p => p.name.toLowerCase().includes(s));
    },
    toggleProduct(id, checked) {
      if (checked) { if (!this.selectedProductIds.includes(id)) this.selectedProductIds.push(id); }
      else { this.selectedProductIds = this.selectedProductIds.filter(pid => pid !== id); }
    },
    getDiscountType(type) { const m = { 'buy_x_get_y': 'free_item', 'free_shipping': 'free_shipping', 'tiered_discount': 'percentage', 'second_item_discount': 'percentage', 'volume_discount': 'percentage', 'cheapest_free': 'free_item' }; return m[type] || 'percentage'; },
    getDiscountValue(type) { return 0; },
    onTypeChange() { if (this.type !== 'tiered_discount' && this.tiers.length === 0) this.tiers = [{ min_amount: 100, max_amount: 500, rate: 5 }]; },
    addTier() { if (this.tiers.length < 10) this.tiers.push({ min_amount: '', max_amount: '', rate: '' }); },
    removeTier(i) { if (this.tiers.length > 1) this.tiers.splice(i, 1); }
  }
}
</script>
@endpush
@endsection