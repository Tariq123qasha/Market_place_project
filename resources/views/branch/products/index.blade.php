{{-- resources/views/branch/products/index.blade.php --}}
@extends('layouts.app')
@section('title', 'منتجاتي')

@php
    $statusConfig = [
        'active'         => ['label' => 'نشط',          'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'draft'          => ['label' => 'مسودة',        'color' => 'slate',   'icon' => 'fa-pen'],
        'pending_review' => ['label' => 'قيد المراجعة', 'color' => 'amber',   'icon' => 'fa-clock'],
        'inactive'       => ['label' => 'مخفي',         'color' => 'rose',    'icon' => 'fa-eye-slash'],
    ];

    $hasActiveFilters = request()->hasAny(['search', 'status']);
    $totalCount = method_exists($products, 'total') ? $products->total() : $products->count();
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-box text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        منتجاتي
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-store text-slate-400 text-[10px]"></i>
                        <span>إدارة منتجات متجرك</span>
                        @if($totalCount > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ number_format($totalCount) }} منتج</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('branch.products.create') }}"
               class="group shrink-0 inline-flex items-center justify-center gap-2
                      px-4 sm:px-5
                      min-h-[44px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white
                      font-bold text-xs sm:text-sm
                      rounded-xl
                      shadow-md shadow-indigo-500/30
                      hover:shadow-lg hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-plus text-xs
                          group-hover:rotate-90 transition-transform duration-300"></i>
                <span>إضافة منتج جديد</span>
            </a>
        </div>

        {{-- MESSAGES --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-emerald-900">
                    {{ session('success') }}
                </p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-rose-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- FILTERS --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                    p-4 sm:p-5">

            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg
                            bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-sliders-h text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">تصفية المنتجات</h2>
                @if($hasActiveFilters)
                <span class="relative flex w-2 h-2">
                    <span class="absolute inline-flex w-full h-full rounded-full bg-indigo-400 opacity-75 animate-ping"></span>
                    <span class="relative inline-flex rounded-full w-2 h-2 bg-indigo-400"></span>
                </span>
                @endif
            </div>

            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">

                <div class="sm:col-span-2">
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-search text-slate-400 text-[10px] me-1"></i>
                        البحث
                    </label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="ابحث عن منتج..."
                           class="w-full px-3 sm:px-4 py-3
                                  min-h-[44px]
                                  text-xs sm:text-sm
                                  border border-slate-200 rounded-xl
                                  bg-slate-50
                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                  transition-all duration-200">
                </div>

                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-tag text-slate-400 text-[10px] me-1"></i>
                        الحالة
                    </label>
                    <select name="status"
                            class="w-full px-3 sm:px-4 py-3
                                   min-h-[44px]
                                   text-xs sm:text-sm
                                   border border-slate-200 rounded-xl
                                   bg-slate-50
                                   focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                   transition-all duration-200">
                        <option value="">كل الحالات</option>
                        <option value="draft"    {{ request('status') === 'draft'    ? 'selected' : '' }}>مسودة</option>
                        <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>نشط</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>مخفي</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="group flex-1 inline-flex items-center justify-center gap-2
                                   min-h-[44px]
                                   px-4
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-md shadow-indigo-500/30
                                   hover:shadow-lg
                                   active:scale-95
                                   transition-all duration-200">
                        <i class="fas fa-filter text-xs
                                  group-hover:rotate-12 transition-transform duration-300"></i>
                        <span>تصفية</span>
                    </button>

                    @if($hasActiveFilters)
                    <a href="{{ route('branch.products.index') }}"
                       title="مسح الفلاتر"
                       aria-label="مسح الفلاتر"
                       class="inline-flex items-center justify-center
                              w-11 h-11
                              bg-slate-100 hover:bg-rose-50
                              border border-slate-200 hover:border-rose-200
                              text-slate-600 hover:text-rose-600
                              rounded-xl
                              active:scale-95
                              transition-all duration-200">
                        <i class="fas fa-times text-xs"></i>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- PRODUCTS GRID --}}
        @if($products->count() > 0)
        <div id="products-grid" class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-5">
            @foreach($products as $product)
            @php
                $status = $statusConfig[$product->status] ?? [
                    'label' => $product->status,
                    'color' => 'slate',
                    'icon'  => 'fa-circle',
                ];
            @endphp

            <div class="product-card group flex flex-col
                        bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-slate-300 hover:shadow-xl hover:shadow-slate-500/5
                        sm:hover:-translate-y-1
                        overflow-hidden
                        transition-all duration-300">

                {{-- Image Block --}}
                <div class="relative overflow-hidden bg-slate-100
                            h-40 sm:h-48 md:h-56">
                    <img src="{{ $product->primary_image_url }}"
                         alt="{{ $product->name }}"
                         style="display:block; width:100%; height:100%; object-fit:cover;"
                         class="transition-transform duration-500 group-hover:scale-105">

                    {{-- Status Badge --}}
                    <div class="absolute top-2 sm:top-3 end-2 sm:end-3 z-10">
                        <span class="inline-flex items-center gap-1
                                     px-2 sm:px-2.5 py-0.5 sm:py-1
                                     bg-{{ $status['color'] }}-100
                                     text-{{ $status['color'] }}-700
                                     border border-{{ $status['color'] }}-200/70
                                     backdrop-blur-sm
                                     rounded-full
                                     text-[9px] sm:text-[10px] font-bold
                                     shadow-sm">
                            <i class="fas {{ $status['icon'] }} text-[8px] sm:text-[9px]"></i>
                            <span class="hidden xs:inline">{{ $status['label'] }}</span>
                        </span>
                    </div>

                    {{-- Variants Badge --}}
                    @if($product->has_variants && $product->variants->count() > 0)
                    <div class="absolute bottom-2 sm:bottom-3 end-2 sm:end-3 z-10">
                        <span class="inline-flex items-center gap-1
                                     px-2 sm:px-2.5 py-0.5 sm:py-1
                                     bg-slate-900/70 backdrop-blur-sm
                                     text-white
                                     rounded-lg
                                     text-[9px] sm:text-[10px] font-bold
                                     tabular-nums">
                            <i class="fas fa-layer-group text-[8px]"></i>
                            <span>{{ $product->variants->count() }} منتج</span>
                        </span>
                    </div>
                    @endif
                </div>

                {{-- Content --}}
                <div class="p-2.5 sm:p-3 md:p-4 flex flex-col flex-1 gap-1.5 sm:gap-2">

                    {{-- Category --}}
                    <div class="flex items-center gap-1 min-w-0">
                        <i class="fas fa-folder text-[8px] sm:text-[9px] text-slate-400 shrink-0"></i>
                        <p class="text-[9px] sm:text-[10px] md:text-xs text-slate-500 truncate">
                            {{ $product->category?->name ?? 'بدون تصنيف' }}
                        </p>
                    </div>

                    {{-- Product Name --}}
                    <h3 class="font-bold text-slate-900
                               text-[11px] sm:text-xs md:text-sm
                               leading-snug line-clamp-2
                               tracking-tight
                               min-h-[1.75rem] sm:min-h-[2rem] md:min-h-[2.5rem]
                               group-hover:text-indigo-600
                               transition-colors duration-200">
                        {{ $product->name }}
                    </h3>

                    {{-- Price --}}
                    <div class="flex items-baseline gap-1.5 flex-wrap mt-auto pt-2 border-t border-slate-100">
                        <span class="font-black text-slate-900 tabular-nums tracking-tight leading-none
                                     text-xs sm:text-sm md:text-base lg:text-lg">
                            {{ number_format($product->price, 2) }}
                            <span class="text-[9px] sm:text-[10px] md:text-[11px] font-bold text-slate-500">ر.س</span>
                        </span>

                        @if($product->compare_at_price && $product->compare_at_price > $product->price)
                        <span class="text-[9px] sm:text-[10px] md:text-xs text-slate-400 line-through tabular-nums">
                            {{ number_format($product->compare_at_price, 2) }}
                        </span>
                        @endif
                    </div>

                    {{-- ✅ الأزرار: شبكة 2x2 في الجوال، سطر واحد في الشاشات الكبيرة --}}
                    <div class="mt-2 grid grid-cols-2 gap-1.5 sm:flex sm:items-center sm:gap-2">
                        
                        <a href="{{ route('branch.products.show', $product) }}"
                           class="col-span-1 inline-flex items-center justify-center gap-1 sm:gap-1.5
                                  min-h-[36px] sm:min-h-[40px]
                                  px-1 sm:px-2 w-full
                                  bg-slate-100 hover:bg-slate-200
                                  text-slate-700
                                  border border-slate-200 hover:border-slate-300
                                  font-bold text-[10px] sm:text-xs
                                  rounded-lg sm:rounded-xl
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-eye text-[9px] sm:text-[10px]"></i>
                            <span>عرض</span>
                        </a>

                        <a href="{{ route('branch.products.edit', $product) }}"
                           class="col-span-1 inline-flex items-center justify-center gap-1 sm:gap-1.5
                                  min-h-[36px] sm:min-h-[40px]
                                  px-1 sm:px-2 w-full
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-[10px] sm:text-xs
                                  rounded-lg sm:rounded-xl
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-edit text-[9px] sm:text-[10px]"></i>
                            <span>تعديل</span>
                        </a>

                        <button type="button"
                                onclick="deleteProduct(this, '{{ route('branch.products.destroy', $product) }}')"
                                title="حذف المنتج"
                                aria-label="حذف المنتج"
                                class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1 sm:gap-1.5
                                       min-h-[36px] sm:min-h-[40px]
                                       px-1 sm:px-2 w-full
                                       bg-rose-50 hover:bg-rose-100
                                       text-rose-700
                                       border border-rose-100 hover:border-rose-200
                                       font-bold text-[10px] sm:text-xs
                                       rounded-lg sm:rounded-xl
                                       active:scale-95
                                       transition-all duration-200">
                            <i class="fas fa-trash text-[9px] sm:text-[10px]"></i>
                            <span>حذف</span>
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($products->hasPages())
        <div class="mt-6 sm:mt-8">
            {{ $products->links() }}
        </div>
        @endif

        @else
        {{-- EMPTY STATE --}}
        <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm
                    p-8 sm:p-12 md:p-16 text-center">
            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

            <div class="relative">
                <div class="relative inline-block mb-5 sm:mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-2xl shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-box-open text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>

                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    لا توجد منتجات بعد
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    ابدأ بإضافة منتجك الأول وابدأ البيع على متجرك
                </p>

                <a href="{{ route('branch.products.create') }}"
                   class="group inline-flex items-center gap-2
                          px-5 sm:px-6 py-3
                          min-h-[48px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          shadow-lg shadow-indigo-500/30
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-plus text-sm
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة منتج جديد</span>
                </a>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
@push('scripts')
<script>
    async function deleteProduct(button, url) {
        if (!confirm('هل أنت متأكد من حذف هذا المنتج؟')) return;

        const originalHtml = button.innerHTML;
        const card = button.closest('.product-card');

        // تعطيل الزر وإظهار مؤشر التحميل
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i>';
        button.classList.add('opacity-70', 'cursor-not-allowed');

        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json', // ✅ نطلب JSON من السيرفر
                    'Content-Type': 'application/json'
                }
            });

            const data = await response.json(); // ✅ قراءة الرد كـ JSON

            if (response.ok && data.success) {
                // نجاح الحذف
                if (card) {
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.9)';
                    
                    setTimeout(() => {
                        card.remove();
                        const grid = document.getElementById('products-grid');
                        if (grid && grid.children.length === 0) {
                            window.location.reload(); // إذا حُذف آخر منتج، حدث الصفحة
                        }
                    }, 300);
                }
                showToast(data.message || 'تم الحذف بنجاح', 'success');
            } else {
                // فشل الحذف (مثلاً: المنتج عليه حركات مخزنية)
                showToast(data.message || 'حدث خطأ أثناء الحذف', 'error');
                
                // إعادة الزر لحالته الطبيعية
                button.disabled = false;
                button.innerHTML = originalHtml;
                button.classList.remove('opacity-70', 'cursor-not-allowed');
            }
        } catch (error) {
            console.error('Delete Error:', error);
            showToast('حدث خطأ في الاتصال بالخادم', 'error');
            button.disabled = false;
            button.innerHTML = originalHtml;
            button.classList.remove('opacity-70', 'cursor-not-allowed');
        }
    }

    function showToast(message, type = 'success') {
        const existing = document.querySelector('.ajax-toast');
        if (existing) existing.remove();

        const isSuccess = type === 'success';
        const bgColor = isSuccess ? 'bg-slate-900' : 'bg-rose-900';
        const icon = isSuccess ? 'fa-check-circle text-emerald-400' : 'fa-exclamation-circle text-rose-400';

        const toast = document.createElement('div');
        toast.className = `ajax-toast fixed bottom-5 left-1/2 -translate-x-1/2 ${bgColor} text-white px-5 py-3 rounded-xl shadow-2xl z-[9999] text-sm font-bold flex items-center gap-3 transition-all duration-300 opacity-0 translate-y-4`;
        toast.innerHTML = `<i class="fas ${icon} text-lg"></i> <span>${message}</span>`;
        
        document.body.appendChild(toast);
        
        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-y-4');
        });
        
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-4');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
</script>
@endpush