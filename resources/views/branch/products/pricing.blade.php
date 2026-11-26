{{-- resources/views/branch/products/pricing.blade.php --}}
@extends('layouts.app')
@section('title', 'إدارة الأسعار')

@php
    $selectedCategoryId = $filters['category_id'] ?? null;
    $selectedCategoryName = $selectedCategoryId
        ? optional($categories->firstWhere('id', $selectedCategoryId))->name
        : '';
@endphp

@section('content')
<div class="min-h-screen bg-slate-50/50">
    <div class="max-w-[95rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-5 lg:py-8 pb-44 md:pb-32 space-y-4">

        {{-- ═══════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════ --}}
        <header class="space-y-4">
            <nav class="flex items-center gap-2 text-xs">
                <a href="{{ route('branch.dashboard') }}" class="inline-flex items-center gap-1 text-slate-500 hover:text-slate-900 transition">
                    <i class="fas fa-home text-[10px]"></i>
                    <span>لوحة التحكم</span>
                </a>
                <i class="fas fa-chevron-left text-[8px] text-slate-300"></i>
                <span class="font-semibold text-slate-900">إدارة الأسعار</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 blur-md opacity-40"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-br from-emerald-500 via-teal-500 to-cyan-600 shadow-lg shadow-emerald-500/30 flex items-center justify-center">
                            <i class="fas fa-tags text-white text-lg sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">إدارة الأسعار</h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">عدّل الأسعار مباشرة — حفظ واحد لكل التغييرات</p>
                    </div>
                </div>

                {{-- Stats --}}
                <div class="grid grid-cols-3 gap-2 shrink-0">
                    <div class="bg-white rounded-xl border border-slate-200/70 shadow-sm px-3 py-2.5 min-w-[90px]">
                        <div class="flex items-center gap-1.5 mb-1">
                            <i class="fas fa-cubes text-slate-400 text-[10px]"></i>
                            <span class="text-[10px] font-semibold text-slate-500">الإجمالي</span>
                        </div>
                        <p class="text-lg sm:text-xl font-bold text-slate-900 tabular-nums leading-none" id="statsTotal">{{ $products->total() }}</p>
                    </div>
                    <div class="bg-white rounded-xl border border-indigo-200/70 shadow-sm px-3 py-2.5">
                        <div class="flex items-center gap-1.5 mb-1">
                            <i class="fas fa-check-square text-indigo-500 text-[10px]"></i>
                            <span class="text-[10px] font-semibold text-indigo-600">محدد</span>
                        </div>
                        <p class="text-lg sm:text-xl font-bold text-indigo-700 tabular-nums leading-none" id="statsSelected">0</p>
                    </div>
                    <div class="bg-white rounded-xl border border-amber-200/70 shadow-sm px-3 py-2.5">
                        <div class="flex items-center gap-1.5 mb-1">
                            <i class="fas fa-pen-to-square text-amber-500 text-[10px]"></i>
                            <span class="text-[10px] font-semibold text-amber-600">تعديلات</span>
                        </div>
                        <p class="text-lg sm:text-xl font-bold text-amber-700 tabular-nums leading-none" id="statsPending">0</p>
                    </div>
                </div>
            </div>
        </header>

        {{-- ═══════════════════════════════════════════════════════════
             FILTERS
        ═══════════════════════════════════════════════════════════ --}}
        <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-3 space-y-2.5">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2">

                {{-- Search --}}
                <div class="md:col-span-6 relative">
                    <i class="fas fa-search absolute end-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input type="text" id="searchInput" value="{{ $filters['search'] ?? '' }}"
                           placeholder="ابحث بالاسم أو SKU..."
                           class="w-full px-3 py-2.5 pe-14 min-h-[44px] text-sm bg-slate-50 border-2 border-slate-200 rounded-lg focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all">
                    <kbd class="hidden sm:inline-flex absolute end-2 top-1/2 -translate-y-1/2 items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 bg-white border border-slate-200 rounded shadow-sm pointer-events-none">
                        <span>⌘</span><span>K</span>
                    </kbd>
                </div>

                {{-- ✅ Custom Category Combobox --}}
                <div class="md:col-span-3 relative" id="categoryWrapper">
                    <input type="text" id="categorySearch" value="{{ $selectedCategoryName }}"
                           placeholder="كل التصنيفات"
                           autocomplete="off" spellcheck="false"
                           class="w-full px-3 py-2.5 pe-9 min-h-[44px] text-sm bg-slate-50 border-2 border-slate-200 rounded-lg focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all">
                    
                    <button type="button" id="categoryClear"
                            class="hidden absolute end-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full hover:bg-slate-200 flex items-center justify-center text-slate-400 hover:text-slate-700 transition z-10"
                            title="مسح التصنيف">
                        <i class="fas fa-times text-[10px]"></i>
                    </button>

                    <input type="hidden" id="categoryId" value="{{ $filters['category_id'] ?? '' }}">

                    {{-- Custom Dropdown List --}}
                    <div id="categoryDropdown" class="hidden absolute z-[100] top-full start-0 end-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                        <div id="categoryList" class="py-1"></div>
                    </div>
                </div>

                {{-- Status --}}
                <select id="statusSelect" class="md:col-span-3 w-full px-3 py-2.5 min-h-[44px] text-sm bg-slate-50 border-2 border-slate-200 rounded-lg focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(($filters['status'] ?? null) === 'active')>نشط</option>
                    <option value="draft" @selected(($filters['status'] ?? null) === 'draft')>مسودة</option>
                    <option value="pending" @selected(($filters['status'] ?? null) === 'pending')>قيد المراجعة</option>
                    <option value="rejected" @selected(($filters['status'] ?? null) === 'rejected')>مرفوض</option>
                </select>
            </div>

            {{-- Active filter chips --}}
            <div id="activeFilters" class="hidden items-center gap-2 flex-wrap"></div>
        </section>

        {{-- ═══════════════════════════════════════════════════════════
             TABLE
        ═══════════════════════════════════════════════════════════ --}}
        <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex items-center gap-3 flex-wrap">
                    <label class="flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-700 cursor-pointer select-none">
                        <input type="checkbox" id="selectAll" class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>تحديد الكل</span>
                    </label>
                    <span id="selectedCount" class="text-xs text-slate-500 tabular-nums">0 محدد</span>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-[10px] font-bold text-slate-500 shrink-0">السبب:</label>
                    <input type="text" id="batchReason" maxlength="500" placeholder="اختياري..."
                           class="px-2 py-1.5 min-h-[32px] text-xs bg-white border border-slate-200 rounded-md focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400/20 outline-none transition-all w-40 sm:w-52">
                </div>
            </div>

            <div class="px-4 py-2 border-b border-slate-100 bg-gradient-to-l from-indigo-50/60 to-transparent flex items-start gap-2">
                <i class="fas fa-lightbulb text-indigo-600 text-xs mt-0.5 shrink-0"></i>
                <p class="text-[11px] text-indigo-800 leading-relaxed">
                    <span class="hidden sm:inline">انقر على أي <strong>خلية سعر</strong> لتعديلها. اضغط <kbd class="px-1 py-0.5 bg-white border border-indigo-200 rounded text-[9px] font-bold">Enter</kbd> للانتقال للخلية التالية، <kbd class="px-1 py-0.5 bg-white border border-indigo-200 rounded text-[9px] font-bold">Esc</kbd> للإلغاء. للحفظ السريع: <kbd class="px-1 py-0.5 bg-white border border-indigo-200 rounded text-[9px] font-bold">⌘S</kbd></span>
                    <span class="sm:hidden">عدّل الأسعار مباشرة في البطاقات. عند الانتهاء اضغط <strong>حفظ الكل</strong>.</span>
                </p>
            </div>

            <div class="overflow-x-auto relative" id="tableWrap">
                <table class="w-full text-xs sm:text-sm block md:table md:min-w-[980px]">
                    <thead class="hidden md:table-header-group bg-slate-50 border-b border-slate-200 text-[10px] sm:text-xs text-slate-600 uppercase sticky top-0 z-10">
                        <tr>
                            <th class="px-2 py-3 w-10 sticky start-0 bg-slate-50 z-10"></th>
                            <th class="px-3 py-3 text-right">المنتج</th>
                            <th class="px-3 py-3 text-right hidden md:table-cell">SKU</th>
                            <th class="px-3 py-3 text-right">المتغير</th>
                            <th class="px-3 py-3 text-right">
                                <span class="inline-flex items-center gap-1"><i class="fas fa-money-bill-wave text-amber-500 text-[10px]"></i>التكلفة</span>
                            </th>
                            <th class="px-3 py-3 text-right">
                                <span class="inline-flex items-center gap-1"><i class="fas fa-tag text-emerald-600 text-[10px]"></i>البيع</span>
                            </th>
                            <th class="px-3 py-3 text-right hidden lg:table-cell">
                                <span class="inline-flex items-center gap-1"><i class="fas fa-percent text-slate-500 text-[10px]"></i>قبل الخصم</span>
                            </th>
                            <th class="px-3 py-3 text-right hidden lg:table-cell">
                                <span class="inline-flex items-center gap-1"><i class="fas fa-boxes-stacked text-indigo-600 text-[10px]"></i>الجملة</span>
                            </th>
                            <th class="px-3 py-3 text-right hidden sm:table-cell">
                                <span class="inline-flex items-center gap-1"><i class="fas fa-cubes text-slate-500 text-[10px]"></i>المخزون</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="tableBody" class="block md:table-row-group md:divide-y md:divide-slate-100">
                        @include('branch.products._pricing-table-body', ['products' => $products])
                    </tbody>
                </table>

                <div id="tableLoading" class="hidden absolute inset-0 bg-white/70 backdrop-blur-sm flex items-center justify-center z-20">
                    <div class="flex flex-col items-center gap-2">
                        <div class="w-10 h-10 border-[3px] border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                        <span class="text-xs text-slate-500 font-semibold">جارٍ التحميل...</span>
                    </div>
                </div>
            </div>

            <div id="pager" class="px-4 py-3 border-t border-slate-100">
                @include('branch.products._pricing-pager', ['products' => $products])
            </div>
        </section>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     BOTTOM STACK (Bulk & Save)
═══════════════════════════════════════════════════════════════ --}}
<div class="fixed bottom-20 md:bottom-4 inset-x-3 sm:inset-x-auto sm:end-4 sm:start-auto z-40 space-y-2 max-w-full sm:max-w-2xl">

    {{-- Bulk Toolbar --}}
    <div id="bulkToolbar" class="hidden bg-slate-900 text-white rounded-2xl shadow-2xl shadow-slate-900/40 p-3 animate-slide-up">
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <div class="flex items-center gap-2 shrink-0">
                <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center">
                    <i class="fas fa-check text-white text-xs"></i>
                </div>
                <span class="text-sm font-bold"><span id="bulkCount">0</span> محدد</span>
            </div>

            <div class="flex-1 flex flex-wrap items-center gap-2 w-full">
                <select id="bulkField" class="px-2 py-1.5 text-xs bg-white/10 border border-white/20 rounded text-white outline-none">
                    <option value="price">سعر البيع</option>
                    <option value="cost_price">سعر التكلفة</option>
                    <option value="compare_at_price">قبل الخصم</option>
                    <option value="wholesale_price">سعر الجملة</option>
                </select>

                <div class="flex items-center gap-1">
                    <input type="number" id="bulkSetValue" step="0.01" min="0" placeholder="0.00"
                           class="w-20 px-2 py-1.5 text-xs bg-white/10 border border-white/20 rounded text-white tabular-nums focus:bg-white/20 outline-none">
                    <button data-bulk-action="set" class="px-2.5 py-1.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 rounded transition" title="تعيين إلى">
                        <i class="fas fa-equals text-[10px]"></i>
                    </button>
                </div>

                <div class="flex items-center gap-1">
                    <input type="number" id="bulkPercent" step="0.1" min="0" placeholder="10"
                           class="w-14 px-2 py-1.5 text-xs bg-white/10 border border-white/20 rounded text-white tabular-nums focus:bg-white/20 outline-none">
                    <button data-bulk-action="increase" class="w-8 h-8 text-xs bg-emerald-600 hover:bg-emerald-700 rounded transition" title="زيادة %">
                        <i class="fas fa-arrow-up"></i>
                    </button>
                    <button data-bulk-action="decrease" class="w-8 h-8 text-xs bg-rose-600 hover:bg-rose-700 rounded transition" title="تخفيض %">
                        <i class="fas fa-arrow-down"></i>
                    </button>
                </div>
            </div>

            <button id="bulkClear" class="text-xs text-slate-400 hover:text-white transition self-end sm:self-auto w-8 h-8 flex items-center justify-center rounded hover:bg-white/10">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    {{-- Save Bar --}}
    <div id="saveBar" class="hidden bg-white rounded-2xl border-2 border-emerald-300 shadow-2xl shadow-emerald-500/20 p-3 animate-slide-up">
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <div class="flex items-center gap-2.5 flex-1 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-pen-to-square text-white text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900"><span id="pendingCount">0</span> تعديل غير محفوظ</p>
                    <p class="text-[10px] text-slate-500">على <span id="pendingProducts">0</span> عنصر</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0 w-full sm:w-auto">
                <button id="previewBtn" class="flex-1 sm:flex-none px-3 py-2 text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                    <i class="fas fa-eye me-1"></i><span>معاينة</span>
                </button>
                <button id="discardBtn" class="flex-1 sm:flex-none px-3 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                    تراجع
                </button>
                <button id="saveAllBtn" class="flex-1 sm:flex-none px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-lg shadow-lg shadow-emerald-500/30 hover:-translate-y-0.5 active:scale-[0.98] transition-all">
                    <i class="fas fa-save me-1"></i><span class="save-label">حفظ الكل</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     PREVIEW DRAWER
═══════════════════════════════════════════════════════════════ --}}
<div id="previewDrawer" class="hidden fixed inset-0 z-[60]">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" id="previewBackdrop"></div>
    <aside id="previewPanel" class="absolute top-0 end-0 h-full w-full sm:w-[480px] bg-white shadow-2xl flex flex-col">
        <header class="p-4 border-b border-slate-200 bg-gradient-to-l from-indigo-50 to-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center">
                    <i class="fas fa-eye text-indigo-600 text-sm"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">معاينة التغييرات</h2>
                    <p class="text-[10px] text-slate-500" id="previewSubtitle">0 تغيير</p>
                </div>
            </div>
            <button id="closePreview" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center transition">
                <i class="fas fa-times text-slate-500 text-sm"></i>
            </button>
        </header>
        <div id="previewList" class="flex-1 overflow-y-auto p-4 space-y-3"></div>
        <footer class="p-4 border-t border-slate-200 bg-slate-50 shrink-0 flex gap-2">
            <button id="previewDiscard" class="flex-1 px-3 py-2.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition">إلغاء الكل</button>
            <button id="previewSave" class="flex-1 px-3 py-2.5 text-xs font-bold text-white bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-lg shadow-lg shadow-emerald-500/30 transition">
                <i class="fas fa-save me-1"></i> حفظ الكل
            </button>
        </footer>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    /* ═══════════════════════════════════════════════════════════════
       References
    ═══════════════════════════════════════════════════════════════ */
    const searchInput     = document.getElementById('searchInput');
    const statusSelect    = document.getElementById('statusSelect');
    
    // Category Custom Combobox
    const categorySearch   = document.getElementById('categorySearch');
    const categoryIdInput  = document.getElementById('categoryId');
    const categoryClear    = document.getElementById('categoryClear');
    const categoryDropdown = document.getElementById('categoryDropdown');
    const categoryList     = document.getElementById('categoryList');
    const categoryWrapper  = document.getElementById('categoryWrapper');

    const activeFilters  = document.getElementById('activeFilters');
    const tableBody      = document.getElementById('tableBody');
    const pager          = document.getElementById('pager');
    const tableLoading   = document.getElementById('tableLoading');
    const tableWrap      = document.getElementById('tableWrap');
    const selectAll      = document.getElementById('selectAll');
    const selectedCount  = document.getElementById('selectedCount');
    const statsTotal     = document.getElementById('statsTotal');
    const statsSelected  = document.getElementById('statsSelected');
    const statsPending   = document.getElementById('statsPending');
    const bulkToolbar    = document.getElementById('bulkToolbar');
    const bulkCount      = document.getElementById('bulkCount');
    const bulkField      = document.getElementById('bulkField');
    const bulkSetValue   = document.getElementById('bulkSetValue');
    const bulkPercent    = document.getElementById('bulkPercent');
    const bulkClear      = document.getElementById('bulkClear');
    const saveBar        = document.getElementById('saveBar');
    const pendingCount   = document.getElementById('pendingCount');
    const pendingProducts= document.getElementById('pendingProducts');
    const saveAllBtn     = document.getElementById('saveAllBtn');
    const discardBtn     = document.getElementById('discardBtn');
    const previewBtn     = document.getElementById('previewBtn');
    const batchReason    = document.getElementById('batchReason');
    const previewDrawer  = document.getElementById('previewDrawer');
    const previewPanel   = document.getElementById('previewPanel');
    const previewBackdrop= document.getElementById('previewBackdrop');
    const previewList    = document.getElementById('previewList');
    const previewSubtitle= document.getElementById('previewSubtitle');
    const closePreview   = document.getElementById('closePreview');
    const previewDiscard = document.getElementById('previewDiscard');
    const previewSave    = document.getElementById('previewSave');

    const URLS = {
        rows:      @json(route('branch.pricing.rows')),
        batchSave: @json(route('branch.pricing.batch-save')),
    };

    const FIELD_LABELS = {
        cost_price:       'سعر التكلفة',
        price:            'سعر البيع',
        compare_at_price: 'قبل الخصم',
        wholesale_price:  'سعر الجملة',
    };

    // Get categories from Laravel
    const categoriesData = @json($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name]));

    let currentRowsRequest = null;
    let pendingChanges = new Map();
    let highlightedIndex = -1;

    /* ═══════════════════════════════════════════════════════════════
       Toast
    ═══════════════════════════════════════════════════════════════ */
    function toast(type, message, duration = 3500) {
        const map = {
            success: { bg: 'bg-emerald-600', icon: 'fa-circle-check' },
            error:   { bg: 'bg-rose-600',    icon: 'fa-circle-exclamation' },
            warning: { bg: 'bg-amber-600',   icon: 'fa-triangle-exclamation' },
            info:    { bg: 'bg-slate-800',   icon: 'fa-circle-info' },
        };
        const m = map[type] || map.info;
        const el = document.createElement('div');
        el.setAttribute('role', 'status');
        el.className = `fixed top-4 end-4 z-[9999] ${m.bg} text-white shadow-2xl rounded-xl px-4 py-3 
                        flex items-center gap-2 text-sm font-semibold max-w-sm
                        translate-y-[-20px] opacity-0 transition-all duration-300`;
        el.innerHTML = `<i class="fas ${m.icon}"></i><span>${message}</span>`;
        document.body.appendChild(el);
        requestAnimationFrame(() => el.classList.remove('translate-y-[-20px]', 'opacity-0'));
        setTimeout(() => {
            el.classList.add('translate-y-[-20px]', 'opacity-0');
            setTimeout(() => el.remove(), 320);
        }, duration);
    }

    function debounce(fn, ms = 300) {
        let t;
        return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); };
    }

    function escapeHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    }

    /* ═══════════════════════════════════════════════════════════════
       🎯 Category Custom Combobox Logic
    ═══════════════════════════════════════════════════════════════ */
    function renderCategoryList(searchTerm = '') {
        const term = searchTerm.trim().toLowerCase();
        const filtered = categoriesData.filter(c => c.name.toLowerCase().includes(term));

        if (filtered.length === 0) {
            categoryList.innerHTML = `
                <div class="px-4 py-3 text-center text-sm text-slate-500">
                    <i class="fas fa-search text-slate-300 mb-2 block text-lg"></i>
                    لا توجد نتائج مطابقة
                </div>`;
            return;
        }

        categoryList.innerHTML = filtered.map((c, index) => `
            <div data-id="${c.id}" data-name="${c.name}" data-index="${index}"
                 class="category-option px-4 py-2.5 text-sm text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 cursor-pointer transition-colors flex items-center justify-between group ${index === highlightedIndex ? 'bg-emerald-50 text-emerald-700' : ''}">
                <span>${escapeHtml(c.name)}</span>
                <i class="fas fa-check text-emerald-500 text-xs opacity-0 group-hover:opacity-100 ${index === highlightedIndex ? 'opacity-100' : ''}"></i>
            </div>
        `).join('');

        categoryList.querySelectorAll('.category-option').forEach(el => {
            el.addEventListener('mousedown', (e) => {
                e.preventDefault(); 
                selectCategory(el.dataset.id, el.dataset.name);
            });
        });
    }

    function selectCategory(id, name) {
        categorySearch.value = name;
        categoryIdInput.value = id;
        categoryClear.classList.remove('hidden');
        closeCategoryDropdown();
        updateFilterChips();
        reloadTable(1);
    }

    function closeCategoryDropdown() {
        categoryDropdown.classList.add('hidden');
        highlightedIndex = -1;
    }

    function openCategoryDropdown() {
        categoryDropdown.classList.remove('hidden');
        renderCategoryList(categorySearch.value === 'كل التصنيفات' ? '' : categorySearch.value);
    }

    categorySearch.addEventListener('input', (e) => {
        categoryClear.classList.toggle('hidden', !e.target.value.trim());
        highlightedIndex = -1;
        openCategoryDropdown();
    });

    categorySearch.addEventListener('focus', () => {
        if (categorySearch.value === 'كل التصنيفات' || categorySearch.value === '') {
            categorySearch.value = '';
        }
        openCategoryDropdown();
    });

    categorySearch.addEventListener('keydown', (e) => {
        const options = categoryList.querySelectorAll('.category-option');
        if (!options.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightedIndex = (highlightedIndex + 1) % options.length;
            renderCategoryList(categorySearch.value);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightedIndex = (highlightedIndex - 1 + options.length) % options.length;
            renderCategoryList(categorySearch.value);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlightedIndex >= 0 && options[highlightedIndex]) {
                selectCategory(options[highlightedIndex].dataset.id, options[highlightedIndex].dataset.name);
            } else {
                const val = categorySearch.value.trim();
                const match = categoriesData.find(c => c.name === val);
                if (match) {
                    selectCategory(match.id, match.name);
                } else if (!val) {
                    categorySearch.value = '';
                    categoryIdInput.value = '';
                    categoryClear.classList.add('hidden');
                    closeCategoryDropdown();
                    updateFilterChips();
                    reloadTable(1);
                } else {
                    toast('warning', 'اختر تصنيفًا من القائمة');
                }
            }
        } else if (e.key === 'Escape') {
            closeCategoryDropdown();
            categorySearch.blur();
        }
    });

    document.addEventListener('click', (e) => {
        if (!categoryWrapper.contains(e.target)) {
            closeCategoryDropdown();
            if (!categoryIdInput.value && categorySearch.value.trim() && categorySearch.value !== 'كل التصنيفات') {
                categorySearch.value = '';
                categoryClear.classList.add('hidden');
                updateFilterChips();
            }
        }
    });

    categoryClear.addEventListener('click', () => {
        categorySearch.value = '';
        categoryIdInput.value = '';
        categoryClear.classList.add('hidden');
        closeCategoryDropdown();
        updateFilterChips();
        reloadTable(1);
        categorySearch.focus();
    });


    /* ═══════════════════════════════════════════════════════════════
       Price Inputs
    ═══════════════════════════════════════════════════════════════ */
    function bindPriceInputs() {
        document.querySelectorAll('.price-input').forEach(input => {
            if (input.dataset.bound === '1') return;
            input.dataset.bound = '1';

            input.addEventListener('input', onInputChange);
            input.addEventListener('blur', onInputBlur);
            input.addEventListener('focus', (e) => e.target.select());
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const next = getNextInput(e.target);
                    if (next) next.focus();
                    else e.target.blur();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    const original = parseFloat(input.dataset.original || 0);
                    input.value = original.toFixed(2);
                    onInputChange({ target: input });
                    input.blur();
                }
            });
        });
    }

    function getNextInput(current) {
        const all = Array.from(document.querySelectorAll('.price-input'));
        const idx = all.indexOf(current);
        return idx >= 0 && idx < all.length - 1 ? all[idx + 1] : null;
    }

    function onInputChange(e) {
        const input = e.target;
        const wrap = input.closest('.price-input-wrap');
        const badge = wrap.querySelector('.price-badge');
        const origSpan = wrap.querySelector('.price-original');

        const original = parseFloat(input.dataset.original || 0);
        const current = parseFloat(input.value || 0);
        const key = `${input.dataset.productId}-${input.dataset.variantId || ''}-${input.dataset.field}`;

        const row = input.closest('tr');
        const productName = row?.querySelector('td:nth-child(2)')?.textContent.trim() || '';
        const variantLabel = row?.querySelector('td:nth-child(4) span')?.textContent.trim() || '';

        if (isNaN(current) || Math.abs(current - original) < 0.01) {
            pendingChanges.delete(key);
            input.classList.remove('bg-amber-50', 'border-amber-400', 'font-bold');
            badge?.classList.add('hidden');
            origSpan?.classList.add('hidden');
        } else {
            pendingChanges.set(key, {
                _key: key,
                product_id: input.dataset.productId,
                variant_id: input.dataset.variantId || null,
                field: input.dataset.field,
                new_value: current,
                original: original,
                input: input,
                productName,
                variantLabel,
            });
            input.classList.add('bg-amber-50', 'border-amber-400', 'font-bold');
            badge?.classList.remove('hidden');
            if (origSpan) {
                origSpan.textContent = original.toFixed(2);
                origSpan.classList.remove('hidden');
            }
        }

        updateSaveBar();
    }

    function onInputBlur(e) {
        const v = parseFloat(e.target.value || 0);
        if (!isNaN(v)) e.target.value = v.toFixed(2);
    }

    /* ═══════════════════════════════════════════════════════════════
       Save Bar
    ═══════════════════════════════════════════════════════════════ */
    function updateSaveBar() {
        const count = pendingChanges.size;
        const uniqueProducts = new Set(Array.from(pendingChanges.values()).map(c => c.product_id)).size;
        statsPending.textContent = count;

        if (count === 0) {
            saveBar.classList.add('hidden');
            if (!previewDrawer.classList.contains('hidden')) renderPreview();
        } else {
            saveBar.classList.remove('hidden');
            pendingCount.textContent = count;
            pendingProducts.textContent = uniqueProducts;
            if (!previewDrawer.classList.contains('hidden')) renderPreview();
        }
    }

    function clearAllPending() {
        pendingChanges.forEach(change => {
            const input = change.input;
            if (!input) return;
            input.value = change.original.toFixed(2);
            input.classList.remove('bg-amber-50', 'border-amber-400', 'font-bold');
            const wrap = input.closest('.price-input-wrap');
            wrap.querySelector('.price-badge')?.classList.add('hidden');
            wrap.querySelector('.price-original')?.classList.add('hidden');
        });
        pendingChanges.clear();
        updateSaveBar();
    }

    /* ═══════════════════════════════════════════════════════════════
       Bulk Toolbar
    ═══════════════════════════════════════════════════════════════ */
    function updateBulkToolbar() {
        const n = getSelectedIds().length;
        if (n > 0) {
            bulkToolbar.classList.remove('hidden');
            bulkCount.textContent = n;
        } else {
            bulkToolbar.classList.add('hidden');
        }
    }

    function applyBulkAction(action) {
        const field = bulkField.value;
        const selectedIds = getSelectedIds();
        if (!selectedIds.length) return;

        let changed = 0;
        selectedIds.forEach(pid => {
            document.querySelectorAll(`tr[data-product-id="${pid}"]`).forEach(tr => {
                const input = tr.querySelector(`.price-input[data-field="${field}"]`);
                if (!input) return;

                const current = parseFloat(input.value || 0);
                let newVal = current;

                if (action === 'set') {
                    newVal = parseFloat(bulkSetValue.value || 0);
                } else if (action === 'increase' || action === 'decrease') {
                    const pct = parseFloat(bulkPercent.value || 0);
                    if (pct <= 0) return;
                    const factor = action === 'increase' ? (1 + pct / 100) : (1 - pct / 100);
                    newVal = Math.round(Math.max(0, current * factor) * 100) / 100;
                }

                if (Math.abs(newVal - current) < 0.01) return;

                input.value = newVal.toFixed(2);
                onInputChange({ target: input });
                input.classList.add('bg-emerald-100', 'ring-2', 'ring-emerald-400');
                setTimeout(() => input.classList.remove('bg-emerald-100', 'ring-2', 'ring-emerald-400'), 500);
                changed++;
            });
        });

        if (changed > 0) toast('success', `تم تعديل ${changed} قيمة — لا تنسَ الحفظ`);
        else toast('info', 'لا توجد تغييرات');
    }

    /* ═══════════════════════════════════════════════════════════════
       Save All
    ═══════════════════════════════════════════════════════════════ */
    async function saveAll() {
        if (pendingChanges.size === 0) return;

        const items = Array.from(pendingChanges.values()).map(c => ({
            product_id: c.product_id,
            variant_id: c.variant_id,
            field: c.field,
            new_value: c.new_value,
        }));

        const label = saveAllBtn.querySelector('.save-label');
        const originalLabel = label.textContent;
        saveAllBtn.disabled = true;
        label.textContent = 'جارٍ الحفظ...';

        try {
            const res = await fetch(URLS.batchSave, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ items, reason: batchReason?.value.trim() || null }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                toast('error', data.message || 'فشل الحفظ');
                return;
            }

            pendingChanges.forEach((change) => {
                const input = change.input;
                if (!input) return;
                input.dataset.original = change.new_value.toFixed(2);
                input.value = change.new_value.toFixed(2);
                input.classList.remove('bg-amber-50', 'border-amber-400', 'font-bold');
                const wrap = input.closest('.price-input-wrap');
                wrap.querySelector('.price-badge')?.classList.add('hidden');
                wrap.querySelector('.price-original')?.classList.add('hidden');
                input.classList.add('bg-emerald-100', 'ring-2', 'ring-emerald-400');
                setTimeout(() => input.classList.remove('bg-emerald-100', 'ring-2', 'ring-emerald-400'), 1500);
            });

            pendingChanges.clear();
            updateSaveBar();
            if (batchReason) batchReason.value = '';
            closePreviewDrawer();
            toast('success', data.message);
        } catch (e) {
            console.error(e);
            toast('error', 'خطأ في الاتصال');
        } finally {
            saveAllBtn.disabled = false;
            label.textContent = originalLabel;
        }
    }

    /* ═══════════════════════════════════════════════════════════════
       Preview Drawer
    ═══════════════════════════════════════════════════════════════ */
    function openPreviewDrawer() {
        if (pendingChanges.size === 0) {
            toast('info', 'لا توجد تغييرات للمعاينة');
            return;
        }
        renderPreview();
        previewDrawer.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closePreviewDrawer() {
        previewDrawer.classList.add('hidden');
        if (saveBar.classList.contains('hidden') && bulkToolbar.classList.contains('hidden')) {
            document.body.style.overflow = '';
        }
    }

    function renderPreview() {
        const changes = Array.from(pendingChanges.values());
        if (changes.length === 0) {
            previewList.innerHTML = '<div class="text-center py-10 text-slate-400"><i class="fas fa-check-circle text-4xl mb-3 block text-emerald-400"></i><p class="text-sm">لا توجد تغييرات</p></div>';
            previewSubtitle.textContent = '0 تغيير';
            return;
        }

        const uniqueProducts = new Set(changes.map(c => c.product_id)).size;
        previewSubtitle.textContent = `${changes.length} تغيير على ${uniqueProducts} عنصر`;

        const grouped = {};
        changes.forEach(c => {
            if (!grouped[c.field]) grouped[c.field] = [];
            grouped[c.field].push(c);
        });

        const fieldIcons = {
            cost_price: 'fa-money-bill-wave text-amber-500',
            price: 'fa-tag text-emerald-600',
            compare_at_price: 'fa-percent text-slate-500',
            wholesale_price: 'fa-boxes-stacked text-indigo-600',
        };

        let html = '';
        Object.entries(grouped).forEach(([field, items]) => {
            html += `<div>
                <div class="flex items-center gap-2 mb-2 pb-1 border-b border-slate-100">
                    <i class="fas ${fieldIcons[field] || 'fa-tag'} text-[10px]"></i>
                    <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">${FIELD_LABELS[field] || field}</span>
                    <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded-full font-semibold">${items.length}</span>
                </div>
                <div class="space-y-1.5">`;

            items.forEach(c => {
                const diff = c.new_value - c.original;
                const pctChange = c.original > 0 ? Math.round((diff / c.original) * 100) : 100;
                const diffClass = diff > 0 ? 'text-emerald-600' : 'text-rose-600';
                const diffSign = diff > 0 ? '+' : '';

                html += `<div class="flex items-center gap-2 bg-white border border-slate-200 rounded-lg p-2 hover:border-slate-300 transition group">
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-800 truncate">${escapeHtml(c.productName || '—')}</p>
                        ${c.variantLabel ? `<p class="text-[10px] text-slate-500 truncate">${escapeHtml(c.variantLabel)}</p>` : ''}
                    </div>
                    <div class="text-right shrink-0">
                        <div class="flex items-center gap-1 justify-end">
                            <span class="text-[10px] text-slate-400 line-through tabular-nums">${c.original.toFixed(2)}</span>
                            <i class="fas fa-arrow-left text-[8px] text-slate-300"></i>
                            <span class="text-xs font-bold ${diffClass} tabular-nums">${c.new_value.toFixed(2)}</span>
                        </div>
                        <p class="text-[9px] ${diffClass} tabular-nums">${diffSign}${pctChange}%</p>
                    </div>
                    <button data-undo-key="${c._key}" class="undo-btn w-6 h-6 rounded hover:bg-rose-50 text-slate-400 hover:text-rose-500 flex items-center justify-center transition shrink-0 opacity-0 group-hover:opacity-100">
                        <i class="fas fa-undo text-[10px]"></i>
                    </button>
                </div>`;
            });
            html += '</div></div>';
        });

        previewList.innerHTML = html;

        previewList.querySelectorAll('.undo-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const change = pendingChanges.get(btn.dataset.undoKey);
                if (!change) return;
                const input = change.input;
                if (input) {
                    input.value = change.original.toFixed(2);
                    onInputChange({ target: input });
                }
            });
        });
    }

    /* ═══════════════════════════════════════════════════════════════
       Selection
    ═══════════════════════════════════════════════════════════════ */
    function getSelectedIds() {
        return Array.from(document.querySelectorAll('.product-checkbox:checked')).map(cb => cb.value);
    }

    function updateSelectionUI() {
        const all = document.querySelectorAll('.product-checkbox');
        const checked = document.querySelectorAll('.product-checkbox:checked');
        const n = checked.length;

        selectedCount.textContent = `${n} محدد`;
        statsSelected.textContent = n;

        if (all.length > 0 && n === all.length) {
            selectAll.checked = true;
            selectAll.indeterminate = false;
        } else if (n > 0) {
            selectAll.checked = false;
            selectAll.indeterminate = true;
        } else {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        }

        updateBulkToolbar();
    }

    /* ═══════════════════════════════════════════════════════════════
       Filter Chips
    ═══════════════════════════════════════════════════════════════ */
    function updateFilterChips() {
        const chips = [];
        if (searchInput.value.trim()) chips.push({ type: 'search', label: `بحث: ${searchInput.value.trim()}` });
        if (categorySearch.value.trim() && categorySearch.value !== 'كل التصنيفات') {
            chips.push({ type: 'category', label: categorySearch.value.trim() });
        }
        if (statusSelect.value) chips.push({ type: 'status', label: statusSelect.options[statusSelect.selectedIndex]?.text });

        if (!chips.length) {
            activeFilters.classList.add('hidden');
            activeFilters.classList.remove('flex');
            return;
        }

        activeFilters.classList.remove('hidden');
        activeFilters.classList.add('flex');
        activeFilters.innerHTML = chips.map(c => `
            <span class="inline-flex items-center gap-1 px-2 py-1 bg-slate-100 text-slate-700 text-[11px] font-semibold rounded-full">
                ${escapeHtml(c.label)}
                <button data-filter-type="${c.type}" class="w-4 h-4 rounded-full hover:bg-slate-300 flex items-center justify-center transition">
                    <i class="fas fa-times text-[8px]"></i>
                </button>
            </span>
        `).join('');

        activeFilters.querySelectorAll('button[data-filter-type]').forEach(btn => {
            btn.addEventListener('click', () => {
                const type = btn.dataset.filterType;
                if (type === 'search') searchInput.value = '';
                if (type === 'category') {
                    categorySearch.value = '';
                    categoryIdInput.value = '';
                    categoryClear.classList.add('hidden');
                }
                if (type === 'status') statusSelect.value = '';
                reloadTable(1);
            });
        });
    }

    /* ═══════════════════════════════════════════════════════════════
       Reload Table
    ═══════════════════════════════════════════════════════════════ */
    async function reloadTable(page = 1) {
        if (pendingChanges.size > 0) {
            if (!confirm('لديك تعديلات غير محفوظة. تحميل جدول جديد سيفقدها. متابعة؟')) return;
            clearAllPending();
        }

        if (currentRowsRequest) currentRowsRequest.abort();
        currentRowsRequest = new AbortController();
        tableLoading.classList.remove('hidden');

        const params = new URLSearchParams({
            search:      searchInput.value.trim(),
            category_id: categoryIdInput.value,
            status:      statusSelect.value,
            page,
        });

        try {
            const res = await fetch(`${URLS.rows}?${params}`, {
                signal: currentRowsRequest.signal,
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) throw new Error('فشل');
            const data = await res.json();
            tableBody.innerHTML = data.html;
            pager.innerHTML = data.pager;
            selectAll.checked = false;
            selectAll.indeterminate = false;
            updateSelectionUI();
            if (data.count !== undefined) statsTotal.textContent = data.count;
            bindPaginationLinks();
            bindPriceInputs();
            updateSaveBar();
            updateFilterChips();
        } catch (e) {
            if (e.name !== 'AbortError') {
                console.error(e);
                toast('error', 'تعذّر تحديث الجدول');
            }
        } finally {
            tableLoading.classList.add('hidden');
        }
    }

    function bindPaginationLinks() {
        pager.querySelectorAll('a[href]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(new URL(link.href).searchParams.get('page') || '1', 10);
                reloadTable(page);
                tableWrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    /* ═══════════════════════════════════════════════════════════════
       Bind Events
    ═══════════════════════════════════════════════════════════════ */
    searchInput.addEventListener('input', debounce(() => reloadTable(1), 350));
    statusSelect.addEventListener('change', () => reloadTable(1));

    selectAll.addEventListener('change', () => {
        document.querySelectorAll('.product-checkbox').forEach(cb => cb.checked = selectAll.checked);
        updateSelectionUI();
    });

    document.addEventListener('change', (e) => {
        if (e.target.matches('.product-checkbox')) updateSelectionUI();
    });

    bulkClear.addEventListener('click', () => {
        document.querySelectorAll('.product-checkbox').forEach(cb => cb.checked = false);
        selectAll.checked = false;
        updateSelectionUI();
    });

    document.querySelectorAll('[data-bulk-action]').forEach(btn => {
        btn.addEventListener('click', () => applyBulkAction(btn.dataset.bulkAction));
    });

    saveAllBtn.addEventListener('click', saveAll);
    discardBtn.addEventListener('click', () => {
        if (pendingChanges.size === 0) return;
        if (!confirm('إلغاء كل التعديلات غير المحفوظة؟')) return;
        clearAllPending();
        toast('info', 'تم التراجع عن كل التعديلات');
    });

    previewBtn.addEventListener('click', openPreviewDrawer);
    closePreview.addEventListener('click', closePreviewDrawer);
    previewBackdrop.addEventListener('click', closePreviewDrawer);
    previewDiscard.addEventListener('click', () => {
        if (!confirm('إلغاء كل التعديلات؟')) return;
        clearAllPending();
        closePreviewDrawer();
    });
    previewSave.addEventListener('click', saveAll);

    /* ═══════════════════════════════════════════════════════════════
       Keyboard Shortcuts
    ═══════════════════════════════════════════════════════════════ */
    document.addEventListener('keydown', (e) => {
        const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
        const cmdOrCtrl = isMac ? e.metaKey : e.ctrlKey;

        if (cmdOrCtrl && e.key.toLowerCase() === 's') {
            e.preventDefault();
            if (pendingChanges.size > 0) saveAll();
            return;
        }

        if (cmdOrCtrl && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
            return;
        }

        if (e.key === 'Escape') {
            if (!previewDrawer.classList.contains('hidden')) {
                closePreviewDrawer();
                return;
            }
            if (getSelectedIds().length > 0) {
                document.querySelectorAll('.product-checkbox').forEach(cb => cb.checked = false);
                selectAll.checked = false;
                updateSelectionUI();
            }
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (pendingChanges.size > 0) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    /* ═══════════════════════════════════════════════════════════════
       Init
    ═══════════════════════════════════════════════════════════════ */
    bindPaginationLinks();
    bindPriceInputs();
    updateSelectionUI();
    updateSaveBar();
    updateFilterChips();

    // Show clear button if category already selected on load
    if (categoryIdInput.value) categoryClear.classList.remove('hidden');
})();
</script>
@endpush

@push('styles')
<style>
    #tableWrap::-webkit-scrollbar { height: 8px; }
    #tableWrap::-webkit-scrollbar-track { background: #f1f5f9; }
    #tableWrap::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    #tableWrap::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    .price-input::-webkit-outer-spin-button,
    .price-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .price-input[type=number] { -moz-appearance: textfield; }

    @keyframes slideUp {
        from { transform: translateY(30px); opacity: 0; }
        to   { transform: translateY(0);    opacity: 1; }
    }
    .animate-slide-up { animation: slideUp 0.25s cubic-bezier(0.16, 1, 0.3, 1); }

    /* Custom Dropdown styles */
    #categoryDropdown {
        z-index: 9999;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    }
    #categoryDropdown::-webkit-scrollbar { width: 6px; }
    #categoryDropdown::-webkit-scrollbar-track { background: #f8fafc; }
    #categoryDropdown::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    #categoryDropdown::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
@endpush