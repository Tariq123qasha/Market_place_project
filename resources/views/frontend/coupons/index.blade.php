@extends('layouts.app')

@section('title', 'الكوبونات والعروض')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
  <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6 lg:p-8">
      <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
      <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
          <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                <i class="fas fa-ticket-alt text-white text-base sm:text-xl"></i>
            </div>
          </div>
          <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl md:text-3xl font-bold text-white tracking-tight truncate">الكوبونات والعروض</h1>
            <p class="text-xs sm:text-sm text-indigo-200 mt-1 flex items-center gap-2">
              <i class="fas fa-gift text-[10px]"></i>
              <span>وفر أكثر مع كوبونات الخصم الحصرية</span>
            </p>
          </div>
        </div>
      </div>
    </div>

    {{-- Info --}}
    <div class="bg-sky-50 border border-sky-200/60 rounded-2xl p-4 flex items-start gap-3">
      <i class="fas fa-lightbulb text-sky-600 mt-0.5"></i>
      <div class="text-xs sm:text-sm text-sky-800">
        <p class="font-bold mb-1">كيف تستخدم الكوبون؟</p>
        <ul class="space-y-0.5 text-[11px] text-sky-700 list-disc list-inside">
          <li>انسخ كود الكوبون الذي تريده بالضغط على زر <strong>"نسخ الكود"</strong></li>
          <li>أضف المنتجات التي ترغب بها إلى سلة التسوق</li>
          <li>الصق الكود في خانة "كوبون الخصم" عند إتمام الطلب</li>
        </ul>
      </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('coupons.index') }}" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
        <div class="md:col-span-2">
            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث بالاسم أو الكود..." class="w-full min-h-[44px] ps-10 pe-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
            </div>
        </div>
        <select name="type" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
          <option value="">كل الأنواع</option>
          <option value="percentage_discount" @selected(request('type') == 'percentage_discount')>خصم نسبي</option>
          <option value="fixed_discount" @selected(request('type') == 'fixed_discount')>خصم ثابت</option>
          <option value="buy_x_get_y" @selected(request('type') == 'buy_x_get_y')>اشترِ X احصل على Y</option>
          <option value="free_shipping" @selected(request('type') == 'free_shipping')>شحن مجاني</option>
          <option value="tiered_discount" @selected(request('type') == 'tiered_discount')>خصم متدرج</option>
          <option value="second_item_discount" @selected(request('type') == 'second_item_discount')>القطعة الثانية</option>
          <option value="volume_discount" @selected(request('type') == 'volume_discount')>خصم الكمية</option>
          <option value="cheapest_free" @selected(request('type') == 'cheapest_free')>أرخص مجاناً</option>
        </select>
      </div>
      <div class="flex items-center gap-3 mt-4 pt-4 border-t border-slate-100 flex-wrap">
        <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition">
            <i class="fas fa-filter text-xs"></i> تصفية
        </button>
        @if(request()->hasAny(['search', 'type']))
        <a href="{{ route('coupons.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 text-rose-600 hover:bg-rose-50 rounded-xl text-sm font-bold transition">
            <i class="fas fa-times text-xs"></i> مسح الفلاتر
        </a>
        @endif
      </div>
    </form>

    {{-- Coupons Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
      @forelse($coupons as $promotion)
        @php
          $typeConfig = match($promotion->type) {
            'percentage_discount' => ['label' => 'خصم نسبي', 'icon' => '%'],
            'fixed_discount' => ['label' => 'خصم ثابت', 'icon' => 'ر.س'],
            'buy_x_get_y' => ['label' => 'اشترِ X احصل على Y', 'icon' => '🎁'],
            'free_shipping' => ['label' => 'شحن مجاني', 'icon' => '🚚'],
            'tiered_discount' => ['label' => 'خصم متدرج', 'icon' => '📊'],
            'second_item_discount' => ['label' => 'القطعة الثانية', 'icon' => '2️⃣'],
            'volume_discount' => ['label' => 'خصم الكمية', 'icon' => '📈'],
            'cheapest_free' => ['label' => 'أرخص مجاناً', 'icon' => '💎'],
            default => ['label' => $promotion->type, 'icon' => '?'],
          };
        @endphp

        {{-- Coupon Ticket --}}
        <div class="group relative bg-white rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col">
            {{-- Ticket Cutouts --}}
            <div class="absolute -start-4 top-[60%] -translate-y-1/2 w-8 h-8 bg-slate-50 rounded-full border-e border-slate-200/70 z-10"></div>
            <div class="absolute -end-4 top-[60%] -translate-y-1/2 w-8 h-8 bg-slate-50 rounded-full border-s border-slate-200/70 z-10"></div>

            {{-- Top Section (Discount) --}}
            <div class="bg-gradient-to-br from-indigo-500 to-purple-600 p-6 text-center text-white relative">
                <div class="absolute inset-0 opacity-10 bg-[radial-gradient(circle_at_1px_1px,white_1px,transparent_0)]" style="background-size: 15px 15px;"></div>
                <div class="relative">
                   <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-[10px] font-bold bg-white/20 backdrop-blur-sm mb-2 border border-white/20">
                       {{ $typeConfig['icon'] }} {{ $typeConfig['label'] }}
                   </span>
                   <h3 class="text-3xl sm:text-4xl font-black tracking-tight drop-shadow-sm">
                       @if($promotion->type === 'buy_x_get_y')
                           {{ $promotion->buy_quantity }} + {{ $promotion->get_quantity }}
                       @elseif($promotion->type === 'second_item_discount')
                           {{ $promotion->discount_value }}%
                       @elseif($promotion->type === 'cheapest_free')
                           {{ $promotion->buy_quantity }}+
                       @elseif($promotion->type === 'volume_discount')
                           {{ $promotion->discount_value }}%
                       @else
                           {{ number_format($promotion->discount_value, 0) }}{{ $promotion->discount_type === 'percentage' ? '%' : ' ر.س' }}
                       @endif
                   </h3>
                   @if($promotion->type === 'free_shipping')
                   <p class="text-xs text-white/90 mt-1 font-medium">توصيل مجاني</p>
                   @endif
                </div>
            </div>

            {{-- Middle Section (Details) --}}
            <div class="p-5 flex-1 flex flex-col justify-between relative">
                {{-- Dashed line --}}
                <div class="absolute top-0 start-4 end-4 border-t-2 border-dashed border-slate-100"></div>

                <div>
                    <h3 class="font-bold text-slate-900 text-base leading-tight mb-1">{{ $promotion->name }}</h3>
                    @if($promotion->description)
                        <p class="text-[11px] text-slate-500 line-clamp-2">{{ $promotion->description }}</p>
                    @endif

                    <div class="space-y-2 mt-4">
                        @if($promotion->min_order_amount)
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <i class="fas fa-shopping-bag text-indigo-400 w-4 text-center"></i>
                            <span>الحد الأدنى للطلب: <strong>{{ number_format($promotion->min_order_amount, 0) }} ر.س</strong></span>
                        </div>
                        @endif
                        @if($promotion->expires_at)
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <i class="fas fa-clock text-rose-400 w-4 text-center"></i>
                            <span>ينتهي: <strong>{{ $promotion->expires_at->locale('ar')->translatedFormat('d M Y') }}</strong></span>
                        </div>
                        @else
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <i class="fas fa-infinity text-emerald-400 w-4 text-center"></i>
                            <span>عرض ساري لفترة محدودة</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Copy Button --}}
                @if($promotion->code)
                <div x-data="{ copied: false }" class="mt-5">
                    <button @click="navigator.clipboard.writeText('{{ $promotion->code }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="w-full flex items-center justify-center gap-2 min-h-[44px] rounded-xl font-bold text-sm transition-all duration-300 border-2 border-dashed"
                            :class="copied ? 'bg-emerald-50 border-emerald-400 text-emerald-700' : 'bg-slate-50 border-slate-300 text-slate-700 hover:border-indigo-400 hover:text-indigo-600 hover:bg-indigo-50'">
                        <i class="fas" :class="copied ? 'fa-check-circle' : 'fa-copy'"></i>
                        <span x-text="copied ? 'تم النسخ بنجاح!' : 'نسخ الكود: {{ $promotion->code }}'"></span>
                    </button>
                </div>
                @endif
            </div>
        </div>
      @empty
        {{-- Empty State --}}
        <div class="col-span-full bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-12 text-center">
          <div class="w-20 h-20 mx-auto bg-gradient-to-br from-indigo-100 to-purple-100 rounded-3xl flex items-center justify-center mb-4">
              <i class="fas fa-ticket-alt text-indigo-400 text-3xl"></i>
          </div>
          @if(request()->hasAny(['search', 'type']))
            <h3 class="text-lg font-bold text-slate-800 mb-2">لا توجد كوبونات مطابقة</h3>
            <p class="text-sm text-slate-500 mb-6">جرب تعديل كلمات البحث أو الفلاتر</p>
            <a href="{{ route('coupons.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 transition">
                <i class="fas fa-times text-xs"></i> مسح الفلاتر
            </a>
          @else
            <h3 class="text-lg font-bold text-slate-800 mb-2">لا توجد كوبونات متاحة حالياً</h3>
            <p class="text-sm text-slate-500 mb-6">تابعنا قريباً للحصول على أحدث العروض والخصومات</p>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition">
                <i class="fas fa-home text-xs"></i> العودة للرئيسية
            </a>
          @endif
        </div>
      @endforelse
    </div>

    {{-- Pagination --}}
    @if($coupons->hasPages())
    <div class="mt-8">{{ $coupons->withQueryString()->links() }}</div>
    @endif
  </div>
</div>
@endsection