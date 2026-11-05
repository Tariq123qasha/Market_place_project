@extends('layouts.app')
@section('title', 'المنتجات المميزة')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-indigo-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-star text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">المنتجات المميزة</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة المنتجات المميزة في المتجر</span>
                            @if($featured->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($featured->total()) }} منتج مميز</span>
                            @endif
                        </p>
                    </div>
                </div>

                <button type="button" onclick="openCreateModal()"
                        class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                               bg-white hover:bg-amber-50 text-amber-700 font-bold text-xs sm:text-sm rounded-xl
                               shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة منتج مميز</span>
                </button>
            </div>
        </div>

        {{-- ═══ Alerts ═══ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        @if ($errors->any())
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء التالية:</p>
                    <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══ Data List ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            
            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full min-w-max">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتج</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الشارة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">البداية</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النهاية</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الترتيب</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">المشاهدات</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الطلبات</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($featured as $item)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-white border border-slate-200/70 p-1 shadow-sm shrink-0">
                                        <img src="{{ $item->product->primary_image_url }}" 
                                             class="w-full h-full object-cover rounded-lg" 
                                             decoding="async" 
                                             fetchpriority="high"
                                             onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg\'><i class=\'fas fa-image text-slate-400\'></i></div>';">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-sm truncate">{{ $item->product->name }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono mt-0.5">SKU: {{ $item->product->sku }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-sm font-bold text-slate-800">{{ $item->branch->user->full_name ?? '—' }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $item->branch->store->name ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($item->type === 'admin_featured')
                                    <span class="inline-flex items-center px-2.5 py-1 bg-sky-100 text-sky-700 rounded-full text-[11px] font-bold">إداري</span>
                                @elseif($item->type === 'branch_paid')
                                    <span class="inline-flex items-center px-2.5 py-1 bg-violet-100 text-violet-700 rounded-full text-[11px] font-bold">مدفوع</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold">حملة</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="text-sm font-medium text-slate-700">{{ $item->featured_label ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">
                                {{ $item->starts_at ? $item->starts_at->format('Y-m-d H:i') : 'فوري' }}
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">
                                {{ $item->expires_at ? $item->expires_at->format('Y-m-d H:i') : 'بدون' }}
                            </td>
                            <td class="px-4 py-3.5 text-center text-sm text-slate-700 tabular-nums font-bold">{{ $item->position }}</td>
                            <td class="px-4 py-3.5 text-center">
                                @if($item->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> معطل
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center text-sm text-slate-700 tabular-nums">{{ $item->views_count }}</td>
                            <td class="px-4 py-3.5 text-center text-sm text-slate-700 tabular-nums">{{ $item->orders_count }}</td>
                            <td class="px-4 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick="openEditModal({{ $item->id }})" title="تعديل"
                                            class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all duration-200">
                                        <i class="fas fa-edit text-[10px]"></i>
                                    </button>
                                    <form action="{{ route('admin.featured-products.destroy', $item) }}" method="POST" class="inline-flex" onsubmit="return confirm('إلغاء التمييز؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="حذف"
                                                class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all duration-200">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="p-16 text-center">
                                <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center">
                                    <i class="fas fa-star text-slate-300 text-3xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد منتجات مميزة</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($featured as $item)
                <div class="p-4 space-y-3">
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-12 h-12 rounded-xl bg-white border border-slate-200/70 p-1 shadow-sm shrink-0">
                                <img src="{{ $item->product->primary_image_url }}" 
                                     class="w-full h-full object-cover rounded-lg" 
                                     decoding="async" 
                                     onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg\'><i class=\'fas fa-image text-slate-400 text-xs\'></i></div>';">
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $item->product->name }}</p>
                                <p class="text-[10px] text-slate-500 font-mono mt-0.5 truncate">SKU: {{ $item->product->sku }}</p>
                                <p class="text-[11px] text-slate-600 truncate mt-1"><i class="fas fa-store text-[9px] me-1"></i>{{ $item->branch->user->full_name ?? '—' }}</p>
                            </div>
                        </div>
                        @if($item->is_active)
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> نشط</span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-rose-500"></span> معطل</span>
                        @endif
                    </div>

                    {{-- Grid Info --}}
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center">
                            <span class="text-[10px] text-slate-500">النوع</span>
                            @if($item->type === 'admin_featured')
                                <span class="text-[10px] font-bold text-sky-700">إداري</span>
                            @elseif($item->type === 'branch_paid')
                                <span class="text-[10px] font-bold text-violet-700">مدفوع</span>
                            @else
                                <span class="text-[10px] font-bold text-amber-700">حملة</span>
                            @endif
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center">
                            <span class="text-[10px] text-slate-500">الشارة</span>
                            <span class="text-[10px] font-bold text-slate-800">{{ $item->featured_label ?? '—' }}</span>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center">
                            <span class="text-[10px] text-slate-500">المشاهدات</span>
                            <span class="text-[10px] font-bold text-slate-800 tabular-nums">{{ $item->views_count }}</span>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center">
                            <span class="text-[10px] text-slate-500">الطلبات</span>
                            <span class="text-[10px] font-bold text-slate-800 tabular-nums">{{ $item->orders_count }}</span>
                        </div>
                    </div>

                    {{-- Dates --}}
                    <div class="flex items-center justify-between text-[10px] bg-indigo-50/50 rounded-lg p-2 border border-indigo-100 text-indigo-700">
                        <span>البداية: {{ $item->starts_at ? $item->starts_at->format('Y-m-d') : 'فوري' }}</span>
                        <span>النهاية: {{ $item->expires_at ? $item->expires_at->format('Y-m-d') : 'بدون' }}</span>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-1.5 pt-1">
                        <button type="button" onclick="openEditModal({{ $item->id }})"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px]"></i> تعديل
                        </button>
                        <form action="{{ route('admin.featured-products.destroy', $item) }}" method="POST" class="inline-flex" onsubmit="return confirm('إلغاء التمييز؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-star text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد منتجات مميزة</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($featured->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $featured->links() }}
            </div>
            @endif
        </div>
    </div>
</div>

{{-- ═══ Modal ═══ --}}
<div id="featuredModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>
        
        <div class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-200/50">
            <div class="p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-star text-white text-sm"></i>
                </div>
                <h3 id="modalTitle" class="text-lg font-bold text-slate-900">إضافة منتج مميز</h3>
            </div>

            <form id="featuredForm" method="POST" action="{{ route('admin.featured-products.store') }}" class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">المنتج <span class="text-rose-500">*</span></label>
                    <input type="text" id="productSearch" oninput="filterProducts(this.value)" placeholder="ابحث عن منتج بالاسم أو SKU..." 
                           class="w-full min-h-[44px] px-4 py-2 mb-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <select name="product_id" id="productSelect" class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all" required size="5">
                        @foreach($products as $product)
                        <option value="{{ $product->id }}" class="py-1.5 border-b border-slate-100 last:border-0">#{{ $product->id }} - {{ $product->name }} (SKU: {{ $product->sku }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الشارة</label>
                        <input type="text" name="featured_label" id="featured_label" placeholder="مثال: مميز" 
                               class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الترتيب</label>
                        <input type="number" name="position" id="position" value="0" min="0" 
                               class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تاريخ البداية</label>
                        <input type="datetime-local" name="starts_at" id="starts_at" dir="ltr" 
                               class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تاريخ النهاية</label>
                        <input type="datetime-local" name="expires_at" id="expires_at" dir="ltr" 
                               class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>

                <div class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="is_active" value="1" class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" checked>
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer select-none">نشط</label>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-100">
                    <button type="submit" class="flex-1 min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">حفظ</button>
                    <button type="button" onclick="closeModal()" class="min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // فلترة القائمة المنسدلة
    function filterProducts(value) {
        const filter = value.toLowerCase();
        const select = document.getElementById('productSelect');
        const options = select.options;
        for (let i = 0; i < options.length; i++) {
            const text = options[i].textContent.toLowerCase();
            options[i].style.display = text.includes(filter) ? '' : 'none';
        }
    }

    function openCreateModal() {
        document.getElementById('modalTitle').textContent = 'إضافة منتج مميز';
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('featuredForm').action = '{{ route('admin.featured-products.store') }}';
        document.getElementById('featured_label').value = '';
        document.getElementById('position').value = 0;
        document.getElementById('starts_at').value = '';
        document.getElementById('expires_at').value = '';
        document.getElementById('is_active').checked = true;
        document.getElementById('productSearch').value = '';
        filterProducts('');
        document.getElementById('featuredModal').classList.remove('hidden');
    }

    function openEditModal(id) {
        fetch(`/admin/featured-products/${id}/edit`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('modalTitle').textContent = 'تعديل منتج مميز';
                document.getElementById('formMethod').value = 'PUT';
                document.getElementById('featuredForm').action = `/admin/featured-products/${id}`;
                document.getElementById('featured_label').value = data.featured_label || '';
                document.getElementById('position').value = data.position || 0;
                document.getElementById('starts_at').value = data.starts_at || '';
                document.getElementById('expires_at').value = data.expires_at || '';
                document.getElementById('is_active').checked = data.is_active ? true : false;
                document.getElementById('productSearch').value = '';
                filterProducts('');
                document.getElementById('productSelect').value = data.product_id;
                document.getElementById('featuredModal').classList.remove('hidden');
            })
            .catch(error => {
                alert('حدث خطأ أثناء تحميل البيانات');
                console.error(error);
            });
    }

    function closeModal() {
        document.getElementById('featuredModal').classList.add('hidden');
    }
</script>
@endpush