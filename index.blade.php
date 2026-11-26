@extends('layouts.app')

@section('title', 'العروض والكوبونات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
  <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

    {{-- Flash --}}
    @if(session('success'))
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
      <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
    </div>
    @endif
    @if(session('error'))
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
      <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
    </div>
    @endif

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
      <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
      <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
          <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-tags text-white text-base sm:text-xl"></i></div>
          </div>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">عروض متجري</h1>
            <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
              <i class="fas fa-info-circle text-[9px]"></i>
              <span>إدارة الخصومات والكوبونات على منتجاتك فقط</span>
            </p>
          </div>
        </div>
        <a href="{{ route('branch.promotions.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md active:scale-95 transition-all">
          <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
          <span>إضافة عرض جديد</span>
        </a>
      </div>
    </div>

    {{-- Info --}}
    <div class="bg-sky-50 border border-sky-200/60 rounded-2xl p-4 flex items-start gap-3">
      <i class="fas fa-info-circle text-sky-600 mt-0.5"></i>
      <div class="text-xs sm:text-sm text-sky-800">
        <p class="font-bold mb-1">ملاحظات مهمة:</p>
        <ul class="space-y-0.5 text-[11px] text-sky-700 list-disc list-inside">
          <li>العروض تُطبَّق <strong>فقط</strong> على منتجاتك — لا تؤثر على فروع آخرين</li>
          <li>الحد الأقصى للخصم النسبي: <strong>50%</strong></li>
          <li>يمكنك إنشاء <strong>20 عرض نشط</strong> كحد أقصى</li>
        </ul>
      </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4"><div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center"><i class="fas fa-chart-bar text-slate-600 text-[9px]"></i></div><span class="text-[10px] text-slate-500 font-bold">الإجمالي</span></div><p class="text-xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['total']) }}</p></div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4"><div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-check-circle text-emerald-600 text-[9px]"></i></div><span class="text-[10px] text-slate-500 font-bold">نشطة</span></div><p class="text-xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['active']) }}</p></div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4"><div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-sky-100 flex items-center justify-center"><i class="fas fa-bolt text-sky-600 text-[9px]"></i></div><span class="text-[10px] text-slate-500 font-bold">تلقائية</span></div><p class="text-xl font-bold text-sky-600 tabular-nums">{{ number_format($stats['auto_apply']) }}</p></div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4"><div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-violet-100 flex items-center justify-center"><i class="fas fa-chart-line text-violet-600 text-[9px]"></i></div><span class="text-[10px] text-slate-500 font-bold">مرات الاستخدام</span></div><p class="text-xl font-bold text-violet-600 tabular-nums">{{ number_format($stats['total_used']) }}</p></div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('branch.promotions.index') }}" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="md:col-span-2"><div class="relative"><input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث بالاسم أو الكود..." class="w-full min-h-[44px] ps-10 pe-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none"><i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i></div></div>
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
        <select name="is_active" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
          <option value="">كل الحالات</option>
          <option value="1" @selected(request('is_active') === '1')>نشط</option>
          <option value="0" @selected(request('is_active') === '0')>معطل</option>
        </select>
      </div>
      <div class="flex items-center gap-3 mt-4 pt-4 border-t border-slate-100 flex-wrap">
        <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition"><i class="fas fa-filter text-xs"></i> تصفية</button>
        @if(request()->hasAny(['search', 'type', 'is_active']))
        <a href="{{ route('branch.promotions.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 text-rose-600 hover:bg-rose-50 rounded-xl text-sm font-bold transition"><i class="fas fa-times text-xs"></i> مسح الفلاتر</a>
        @endif
      </div>
    </form>

    {{-- Promotions List --}}
    <div class="space-y-3 sm:space-y-4">
      @forelse($promotions as $promotion)
        @php
          $typeConfig = match($promotion->type) {
            'percentage_discount' => ['label' => 'خصم نسبي', 'bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => '%'],
            'fixed_discount' => ['label' => 'خصم ثابت', 'bg' => 'bg-blue-50 text-blue-700 border-blue-200', 'icon' => 'ر.س'],
            'buy_x_get_y' => ['label' => 'اشترِ X احصل على Y', 'bg' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => '🎁'],
            'free_shipping' => ['label' => 'شحن مجاني', 'bg' => 'bg-cyan-50 text-cyan-700 border-cyan-200', 'icon' => '🚚'],
            'tiered_discount' => ['label' => 'خصم متدرج', 'bg' => 'bg-amber-50 text-amber-700 border-amber-200', 'icon' => '📊'],
            'second_item_discount' => ['label' => 'القطعة الثانية', 'bg' => 'bg-pink-50 text-pink-700 border-pink-200', 'icon' => '2️⃣'],
            'volume_discount' => ['label' => 'خصم الكمية', 'bg' => 'bg-teal-50 text-teal-700 border-teal-200', 'icon' => '📈'],
            'cheapest_free' => ['label' => 'أرخص مجاناً', 'bg' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => '💎'],
            default => ['label' => $promotion->type, 'bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => '?'],
          };
          $scopeConfig = match($promotion->scope_type) {
            'platform' => ['label' => '🌐 كل المنصة', 'bg' => 'bg-slate-100 text-slate-700'],
            'branch' => ['label' => '🏪 كل منتجاتي', 'bg' => 'bg-indigo-50 text-indigo-700'],
            'category' => ['label' => '📂 تصنيفات', 'bg' => 'bg-amber-50 text-amber-700'],
            'brand' => ['label' => '🏷️ ماركات', 'bg' => 'bg-emerald-50 text-emerald-700'],
            'products' => ['label' => '📦 منتجات محددة', 'bg' => 'bg-purple-50 text-purple-700'],
            'rules' => ['label' => '⚙️ قواعد متقدمة', 'bg' => 'bg-slate-100 text-slate-700'],
            default => ['label' => $promotion->scope_type, 'bg' => 'bg-slate-100 text-slate-700'],
          };
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-md transition overflow-hidden">
          <div class="p-4 sm:p-5">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
              <div class="flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $typeConfig['bg'] }}"><span>{{ $typeConfig['icon'] }}</span> {{ $typeConfig['label'] }}</span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $scopeConfig['bg'] }}">{{ $scopeConfig['label'] }} @if($promotion->uses_explicit_scope && count($promotion->scope_ids ?? []) > 0)<span class="opacity-75">({{ count($promotion->scope_ids) }})</span>@endif</span>
                @if($promotion->is_auto_apply)<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-sky-50 text-sky-700 border border-sky-200">⚡ تلقائي</span>@endif
                @if($promotion->stackable)<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-100 text-slate-700 border border-slate-200">🔗 قابل للدمج</span>@endif
              </div>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $promotion->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}"><span class="w-1.5 h-1.5 rounded-full {{ $promotion->is_active ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span> {{ $promotion->is_active ? 'نشط' : 'معطل' }}</span>
            </div>

            <h3 class="font-bold text-slate-900 text-sm sm:text-base">{{ $promotion->name }}</h3>
            @if($promotion->description)<p class="text-[11px] sm:text-xs text-slate-500 mt-1">{{ $promotion->description }}</p>@endif
            @if($promotion->code)<div class="mt-2 flex items-center gap-2"><span class="text-[10px] text-slate-500 font-bold">الكود:</span><code class="px-2 py-0.5 bg-slate-900 text-white rounded font-mono text-[10px] font-bold tracking-wider" dir="ltr">{{ $promotion->code }}</code></div>@endif

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 pt-4 border-t border-slate-100">
              <div><p class="text-[10px] text-slate-500 mb-0.5 font-bold">الخصم</p><p class="font-bold text-slate-900 text-sm tabular-nums">@if($promotion->type === 'buy_x_get_y'){{ $promotion->buy_quantity }} + {{ $promotion->get_quantity }}@elseif($promotion->type === 'second_item_discount'){{ $promotion->discount_value }}%@elseif($promotion->type === 'cheapest_free'){{ $promotion->buy_quantity }}+@elseif($promotion->type === 'volume_discount'){{ $promotion->discount_value }}%@else{{ number_format($promotion->discount_value, 2) }}{{ $promotion->discount_type === 'percentage' ? '%' : ' ر.س' }}@endif</p></div>
              <div><p class="text-[10px] text-slate-500 mb-0.5 font-bold">الاستخدام</p><p class="font-bold text-slate-900 text-sm tabular-nums">{{ number_format($promotion->used_count) }} @if($promotion->usage_limit_total)<span class="text-[10px] text-slate-400 font-normal">/ {{ number_format($promotion->usage_limit_total) }}</span>@else<span class="text-[10px] text-slate-400 font-normal">/ ∞</span>@endif</p>@if($promotion->usage_limit_total)<div class="w-full h-1.5 bg-slate-100 rounded-full mt-1.5 overflow-hidden"><div class="h-full bg-indigo-500 rounded-full" style="width: {{ min(100, $promotion->usage_percentage) }}%"></div></div>@endif</div>
              <div><p class="text-[10px] text-slate-500 mb-0.5 font-bold">الحد الأدنى</p><p class="font-bold text-slate-900 text-sm tabular-nums">@if($promotion->min_order_amount){{ number_format($promotion->min_order_amount, 2) }} ر.س @else<span class="text-slate-400">—</span>@endif</p></div>
              <div><p class="text-[10px] text-slate-500 mb-0.5 font-bold">الفترة</p>@if($promotion->expires_at)<p class="font-bold text-[11px] {{ $promotion->expires_at->isPast() ? 'text-rose-600' : 'text-slate-900' }}">{{ $promotion->expires_at->isPast() ? 'منتهي' : $promotion->expires_at->locale('ar')->diffForHumans() }}</p>@else<p class="text-[11px] text-slate-400">مفتوح</p>@endif</div>
            </div>

            <div class="flex items-center justify-end gap-1.5 mt-4 pt-4 border-t border-slate-100 flex-wrap">
              <a href="{{ route('branch.promotions.edit', $promotion) }}" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 hover:border-sky-200 font-bold text-xs rounded-lg active:scale-95 transition"><i class="fas fa-edit text-[10px]"></i> تعديل</a>
              <form action="{{ route('branch.promotions.toggle', $promotion) }}" method="POST" class="inline-flex">@csrf<button type="submit" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-lg font-bold text-xs active:scale-95 transition {{ $promotion->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-100' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-100' }}"><i class="fas fa-exchange-alt text-[10px]"></i> {{ $promotion->is_active ? 'تعطيل' : 'تفعيل' }}</button></form>
              <form action="{{ route('branch.promotions.destroy', $promotion) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف العرض؟')">@csrf @method('DELETE')<button type="submit" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg font-bold text-xs active:scale-95 transition"><i class="fas fa-trash text-[10px]"></i> حذف</button></form>
            </div>
          </div>
        </div>
      @empty
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-12 text-center">
          <div class="w-20 h-20 mx-auto bg-gradient-to-br from-indigo-100 to-purple-100 rounded-3xl flex items-center justify-center mb-4"><i class="fas fa-tags text-indigo-400 text-3xl"></i></div>
          @if(request()->hasAny(['search', 'type', 'is_active']))
            <h3 class="text-lg font-bold text-slate-800 mb-2">لا توجد نتائج مطابقة</h3>
            <p class="text-sm text-slate-500 mb-6">جرب تعديل الفلاتر</p>
            <a href="{{ route('branch.promotions.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-slate-100 text-slate-700 font-bold text-sm rounded-xl hover:bg-slate-200 transition"><i class="fas fa-times text-xs"></i> مسح الفلاتر</a>
          @else
            <h3 class="text-lg font-bold text-slate-800 mb-2">لا توجد عروض بعد</h3>
            <p class="text-sm text-slate-500 mb-6">ابدأ بإنشاء أول عرض لجذب العملاء</p>
            <a href="{{ route('branch.promotions.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition"><i class="fas fa-plus text-xs"></i> إنشاء أول عرض</a>
          @endif
        </div>
      @endforelse
    </div>

    @if($promotions->hasPages())
    <div class="mt-4">{{ $promotions->withQueryString()->links() }}</div>
    @endif
  </div>
</div>
@endsection