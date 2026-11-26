{{-- resources/views/branch/inventory/create.blade.php --}}
@extends('layouts.app')
@section('title', 'إضافة مخزون')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Header --}}
        <div class="space-y-3">
            <a href="{{ route('branch.inventory.index') }}"
               class="group inline-flex items-center gap-1.5 min-h-[44px] px-2 -mx-2 text-xs font-semibold text-slate-500 hover:text-indigo-600">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للمخزون</span>
            </a>
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-blue-500 to-cyan-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-blue-500 to-cyan-600 shadow-lg shadow-blue-500/30 flex items-center justify-center">
                        <i class="fas fa-boxes-stacked text-white text-base sm:text-lg"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 truncate">إضافة مخزون جديد</h1>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                        <i class="fas fa-plus-circle text-slate-400 text-[10px]"></i>
                        أضف عنصرًا أو عدة عناصر — متوسط مرجح تلقائي
                    </p>
                </div>
            </div>
        </div>

        <form id="inventoryForm" class="space-y-4 sm:space-y-6" novalidate>
            @csrf

            {{-- تنبيه --}}
            <div class="flex items-start gap-3 p-3 rounded-xl bg-amber-50 border border-amber-200/60">
                <i class="fas fa-info-circle text-amber-600 text-sm mt-0.5"></i>
                <p class="text-[11px] sm:text-xs text-amber-800 leading-relaxed">
                    عند إدخال سعر تكلفة جديد، سيُحسب <strong>المتوسط المرجح المتحرك</strong> تلقائيًا:
                    <code class="text-[10px] bg-amber-100 px-1 rounded">new = (qty_old × cost_old + qty_in × cost_in) / (qty_old + qty_in)</code>
                </p>
            </div>

            {{-- المستودع والملاحظات --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="warehouseSelect" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-warehouse text-blue-500 text-[10px] me-1"></i>
                            المستودع <span class="text-rose-500">*</span>
                        </label>
                        <select id="warehouseSelect" name="warehouse_id" required
                                class="w-full px-3 sm:px-4 py-3 min-h-[48px] text-xs sm:text-sm bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:bg-white outline-none transition-all">
                            <option value="">اختر مستودعًا...</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="notesInput" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-sticky-note text-slate-400 text-[10px] me-1"></i>
                            ملاحظات عامة (اختياري)
                        </label>
                        <input type="text" id="notesInput" name="notes" value="{{ old('notes') }}" maxlength="500"
                               placeholder="مثال: فاتورة #1234"
                               class="w-full px-3 sm:px-4 py-3 min-h-[48px] text-xs sm:text-sm bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl focus:border-slate-500 focus:ring-2 focus:ring-slate-500/20 focus:bg-white outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- العناصر --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm">
                <div class="px-4 sm:px-5 md:px-6 py-3 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between rounded-t-2xl">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-list text-indigo-500"></i>
                        العناصر (<span id="itemsCount" class="tabular-nums">1</span>)
                    </h3>
                    <button type="button" id="addRowBtn"
                            class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[40px] text-xs font-bold text-white
                                   bg-gradient-to-l from-emerald-600 to-teal-600 rounded-lg shadow hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all">
                        <i class="fas fa-plus text-[10px]"></i><span>إضافة صف</span>
                    </button>
                </div>
                <div id="itemsContainer" class="p-3 sm:p-4 space-y-3"></div>
            </div>

            {{-- أزرار --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col sm:flex-row gap-2 sm:gap-3">
                <button type="submit" id="submitBtn"
                        class="group flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-6
                               bg-gradient-to-l from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700
                               text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-blue-500/30
                               hover:shadow-xl hover:-translate-y-0.5 active:scale-[0.98] transition-all duration-300
                               disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fas fa-save text-xs group-hover:scale-110 transition-transform"></i>
                    <span class="btn-label">حفظ المخزون</span>
                </button>
                <a href="{{ route('branch.inventory.index') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[52px] px-6 bg-white hover:bg-slate-50
                          border-2 border-slate-200 hover:border-slate-300 text-slate-700 font-bold text-xs sm:text-sm rounded-xl
                          active:scale-[0.98] transition-all">
                    <i class="fas fa-times"></i><span>إلغاء</span>
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .item-row { animation: rowIn .22s ease; }
    @keyframes rowIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }

    .weighted-preview { animation: rowIn .2s ease; }

    select { direction: rtl; }

    /* أيقونة بحث داخل حقل variant-search */
    .variant-search {
        background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'><circle cx='11' cy='11' r='8'/><path d='m21 21-4.35-4.35'/></svg>");
        background-repeat: no-repeat;
        background-position: left 12px center;
        padding-left: 36px;
    }
</style>
@endpush

@push('scripts')
<script>
// ═══════════════════════════════════════════════════════════════
// 1. SmartSelect Class (مدمج)
// ═══════════════════════════════════════════════════════════════
(function () {
    'use strict';
    if (window.__smartSelectLoaded) return;
    window.__smartSelectLoaded = true;

    class SmartSelect {
        constructor(root) {
            this.root        = root;
            this.input       = root.querySelector('[data-ss-input]');
            this.hidden      = root.querySelector('[data-ss-hidden]');
            this.clearBtn    = root.querySelector('[data-ss-clear]');
            this.dropdown    = root.querySelector('[data-ss-dropdown]');
            this.list        = root.querySelector('[data-ss-list]');
            this.highlightedIndex = -1;

            try {
                const raw = root.dataset.ssItems;
                this.items = raw ? JSON.parse(raw) : [];
            } catch (e) {
                console.error('SmartSelect: failed to parse items', e);
                this.items = [];
            }

            this.bind();
            this.updateClearBtn();
        }

        bind() {
            this.input.addEventListener('input', () => {
                this.highlightedIndex = -1;
                this.updateClearBtn();
                this.open();
            });
            this.input.addEventListener('focus', () => this.open());
            this.input.addEventListener('keydown', (e) => this.onKeydown(e));
            this.clearBtn?.addEventListener('click', () => this.clear());

            document.addEventListener('click', (e) => {
                if (!this.root.contains(e.target)) {
                    this.close();
                    const currentName = this.getSelectedName();
                    if (!this.hidden.value && this.input.value.trim()) {
                        this.input.value = '';
                        this.updateClearBtn();
                    } else if (this.hidden.value && this.input.value !== currentName) {
                        this.input.value = currentName;
                    }
                }
            });
        }

        onKeydown(e) {
            const options = this.list.querySelectorAll('[data-ss-option]');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!options.length) return;
                this.highlightedIndex = (this.highlightedIndex + 1) % options.length;
                this.renderList();
                this.scrollToHighlighted();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!options.length) return;
                this.highlightedIndex = (this.highlightedIndex - 1 + options.length) % options.length;
                this.renderList();
                this.scrollToHighlighted();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (this.highlightedIndex >= 0 && options[this.highlightedIndex]) {
                    const el = options[this.highlightedIndex];
                    this.select(el.dataset.ssId, el.dataset.ssName);
                } else {
                    this.validateOnEnter();
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                this.close();
                this.input.blur();
            }
        }

        validateOnEnter() {
            const val = this.input.value.trim();
            if (!val) { this.clear(); return; }
            const match = this.items.find(i => i.name === val);
            if (match) {
                this.select(match.id, match.name);
            } else {
                this.fireWarning('اختر من القائمة');
                this.input.value = this.getSelectedName() || '';
                this.updateClearBtn();
            }
        }

        scrollToHighlighted() {
            const options = this.list.querySelectorAll('[data-ss-option]');
            options[this.highlightedIndex]?.scrollIntoView({ block: 'nearest' });
        }

        open() {
            this.dropdown.classList.remove('hidden');
            this.renderList();
        }

        close() {
            this.dropdown.classList.add('hidden');
            this.highlightedIndex = -1;
        }

        renderList() {
            const term = this.input.value.trim().toLowerCase();
            let filtered = this.items.filter(i => i.name.toLowerCase().includes(term));

            if (!filtered.length) {
                this.list.innerHTML = `
                    <div class="px-4 py-3 text-center text-sm text-slate-500">
                        <i class="fas fa-search text-slate-300 mb-2 block text-lg"></i>
                        لا توجد نتائج
                    </div>`;
                return;
            }

            this.list.innerHTML = filtered.map((item, idx) => {
                const isHighlighted = idx === this.highlightedIndex;
                const isCurrent = String(item.id) === String(this.hidden.value);
                const itemClass = isHighlighted ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-700';
                
                const checkIcon = isCurrent
                    ? '<i class="fas fa-check text-emerald-500 text-xs"></i>'
                    : `<i class="fas fa-check text-emerald-500 text-xs opacity-0 ${isHighlighted ? 'opacity-100' : ''}"></i>`;

                return `
                    <div data-ss-option
                         data-ss-id="${this.escapeAttr(item.id)}"
                         data-ss-name="${this.escapeAttr(item.name)}"
                         class="px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between transition-colors ${itemClass}">
                        <span>${this.escapeHtml(item.name)}</span>
                        ${checkIcon}
                    </div>
                `;
            }).join('');

            this.list.querySelectorAll('[data-ss-option]').forEach(el => {
                el.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    this.select(el.dataset.ssId, el.dataset.ssName);
                });
            });
        }

        select(id, name) {
            const prevId = this.hidden.value;
            this.input.value = name;
            this.hidden.value = id;
            this.updateClearBtn();
            this.close();

            if (String(prevId) !== String(id)) {
                this.emit(id, name);
            }
        }

        clear() {
            const prevId = this.hidden.value;
            this.input.value = '';
            this.hidden.value = '';
            this.updateClearBtn();
            this.close();
            if (prevId) this.emit('', '');
        }

        getSelectedName() {
            const found = this.items.find(i => String(i.id) === String(this.hidden.value));
            return found ? found.name : '';
        }

        updateClearBtn() {
            if (!this.clearBtn) return;
            this.clearBtn.classList.toggle('hidden', !this.input.value.trim());
        }

        emit(id, name) {
            this.hidden.dispatchEvent(new Event('change', { bubbles: true }));
            this.root.dispatchEvent(new CustomEvent('smartselect:change', {
                bubbles: true,
                detail: { id, name, instance: this },
            }));
        }

        fireWarning(message) {
            this.root.dispatchEvent(new CustomEvent('smartselect:warning', {
                bubbles: true,
                detail: { message },
            }));
        }

        escapeHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        escapeAttr(s) {
            return String(s ?? '').replace(/"/g, '&quot;').replace(/</g, '&lt;');
        }
    }

    window.initSmartSelects = function() {
        document.querySelectorAll('[data-smart-select]:not([data-ss-init])').forEach(root => {
            root.setAttribute('data-ss-init', '1');
            root._smartSelect = new SmartSelect(root);
        });
    };
})();

// ═══════════════════════════════════════════════════════════════
// 2. Inventory Page Logic
// ═══════════════════════════════════════════════════════════════
(function () {
    'use strict';

    const container   = document.getElementById('itemsContainer');
    const countEl     = document.getElementById('itemsCount');
    const form        = document.getElementById('inventoryForm');
    const submitBtn   = document.getElementById('submitBtn');

    @php
        $mappedVariants = $variants->map(function($v) {
            return [
                'id'   => (string) $v->id,
                'name' => trim(($v->product->name ?? '') . ' — ' . ($v->optionSummary ?? 'افتراضي') . ' (' . ($v->sku ?? '---') . ')'),
                'qty'  => (int) $v->quantity,
                'cost' => (float) ($v->cost_price ?? $v->product->cost_price ?? 0),
            ];
        })->values();
    @endphp

    const VARIANTS_DATA = @json($mappedVariants);
    const VARIANTS_JSON_STR = JSON.stringify(VARIANTS_DATA).replace(/'/g, "&#39;");
    let rowIndex = 0;

    function toast(type, message, duration = 4500) {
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

    function getVariantData(id) {
        if (!id) return null;
        return VARIANTS_DATA.find(v => String(v.id) === String(id));
    }

    function createRow(data = {}) {
        const i = rowIndex++;
        const wrap = document.createElement('div');
        wrap.className = 'item-row bg-slate-50/60 rounded-xl p-3 border border-slate-200/60 relative';
        wrap.dataset.rowId = i;

        const smartSelectHtml = `
            <div class="relative" data-smart-select data-ss-name="items[${i}][variant_id]" data-ss-id="ss_row_${i}" data-ss-items='${VARIANTS_JSON_STR}'>
                <input type="text" data-ss-input placeholder="ابحث عن منتج أو متغير..." autocomplete="off" spellcheck="false"
                       class="variant-search w-full px-3 py-2.5 pe-9 min-h-[44px] text-sm bg-white border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-all">
                <button type="button" data-ss-clear class="hidden absolute end-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full hover:bg-slate-200 flex items-center justify-center text-slate-400 hover:text-slate-700 transition z-10" title="مسح">
                    <i class="fas fa-times text-[10px]"></i>
                </button>
                <input type="hidden" name="items[${i}][variant_id]" data-ss-hidden class="variant-id">
                <div data-ss-dropdown class="hidden absolute z-[100] top-full start-0 end-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                    <div data-ss-list class="py-1"></div>
                </div>
            </div>
        `;

        wrap.innerHTML = `
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-700">
                    <i class="fas fa-cube text-indigo-500 text-[10px] me-1"></i>
                    صف <span class="row-number tabular-nums">${container.children.length + 1}</span>
                </span>
                <button type="button" class="remove-row-btn text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg p-1.5 min-h-[36px] min-w-[36px] transition"
                        aria-label="حذف الصف">
                    <i class="fas fa-trash text-xs"></i>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-2">
                <div class="md:col-span-6">
                    <label class="block text-[10px] font-bold text-slate-600 mb-1">المنتج / المتغير <span class="text-rose-500">*</span></label>
                    ${smartSelectHtml}
                    <div class="current-info hidden mt-1 text-[10px] text-slate-500">
                        مخزون حالي: <strong class="cur-qty tabular-nums">0</strong>
                        <span class="mx-1">·</span>
                        تكلفة حالية: <strong class="cur-cost tabular-nums">0.00</strong>
                    </div>
                    <p class="field-error hidden text-rose-500 text-[10px] mt-1">اختر منتجًا صحيحًا</p>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-600 mb-1">الكمية <span class="text-rose-500">*</span></label>
                    <input type="number" name="items[${i}][quantity]" min="1" required placeholder="0"
                           class="qty-input w-full px-3 py-2.5 min-h-[44px] text-sm bg-white border-2 border-slate-200 rounded-lg focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none tabular-nums transition-all">
                    <p class="qty-error hidden text-rose-500 text-[10px] mt-1">الكمية مطلوبة</p>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[10px] font-bold text-slate-600 mb-1">سعر التكلفة (اختياري)</label>
                    <input type="number" name="items[${i}][cost_price]" step="0.01" min="0" placeholder="0.00"
                           class="cost-input w-full px-3 py-2.5 min-h-[44px] text-sm bg-white border-2 border-slate-200 rounded-lg focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none tabular-nums transition-all">
                    <div class="weighted-preview hidden mt-1 text-[10px]">
                        <span class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded">
                            <i class="fas fa-calculator text-[9px]"></i>
                            متوسط مرجح: <strong class="weighted-val tabular-nums">0.00</strong>
                        </span>
                    </div>
                </div>

                <div class="md:col-span-1">
                    <label class="block text-[10px] font-bold text-slate-600 mb-1">ملاحظة</label>
                    <input type="text" name="items[${i}][notes]" maxlength="255" placeholder="..."
                           class="w-full px-2 py-2.5 min-h-[44px] text-xs bg-white border-2 border-slate-200 rounded-lg focus:border-slate-500 focus:ring-2 focus:ring-slate-500/20 outline-none transition-all">
                </div>
            </div>
        `;

        container.appendChild(wrap);
        renumber();

        window.initSmartSelects();

        const qtyInput    = wrap.querySelector('.qty-input');
        const costInput   = wrap.querySelector('.cost-input');
        const smartSelectEl = wrap.querySelector('[data-smart-select]');

        smartSelectEl.addEventListener('smartselect:change', (e) => {
            const variantId = e.detail.id;
            if (variantId) {
                updateInfo(wrap);
                updateWeighted(wrap);
                wrap.querySelector('.variant-search').classList.remove('border-rose-300');
                wrap.querySelector('.field-error').classList.add('hidden');
            } else {
                wrap.querySelector('.current-info').classList.add('hidden');
                wrap.querySelector('.weighted-preview').classList.add('hidden');
            }
        });

        smartSelectEl.addEventListener('smartselect:warning', (e) => {
            toast('warning', e.detail.message);
        });

        qtyInput.addEventListener('input', () => {
            if (qtyInput.value && parseFloat(qtyInput.value) >= 1) {
                qtyInput.classList.remove('border-rose-300');
                wrap.querySelector('.qty-error').classList.add('hidden');
            }
            updateWeighted(wrap);
        });
        
        costInput.addEventListener('input', () => updateWeighted(wrap));

        wrap.querySelector('.remove-row-btn').addEventListener('click', () => {
            if (container.children.length === 1) {
                toast('warning', 'يجب ترك صف واحد على الأقل');
                return;
            }
            wrap.remove();
            renumber();
        });

        if (data.variant_id) {
            const variant = getVariantData(data.variant_id);
            if (variant) {
                const ssRoot = wrap.querySelector('[data-smart-select]');
                ssRoot.querySelector('[data-ss-input]').value = variant.name;
                ssRoot.querySelector('[data-ss-hidden]').value = variant.id;
                ssRoot.querySelector('[data-ss-clear]').classList.remove('hidden');
                
                if (ssRoot._smartSelect) {
                    ssRoot._smartSelect.hidden.value = variant.id;
                    ssRoot._smartSelect.input.value = variant.name;
                    ssRoot._smartSelect.updateClearBtn();
                }
            }
            updateInfo(wrap);
        }
        if (data.quantity)   qtyInput.value  = data.quantity;
        if (data.cost_price) costInput.value = data.cost_price;
        if (data.notes)      wrap.querySelector('input[type=text][name$="[notes]"]').value = data.notes;

        updateWeighted(wrap);
        return wrap;
    }

    function updateInfo(row) {
        const idInput = row.querySelector('.variant-id');
        const info    = row.querySelector('.current-info');

        if (!idInput.value) { info.classList.add('hidden'); return; }

        const variant = getVariantData(idInput.value);
        if (!variant) { info.classList.add('hidden'); return; }

        row.querySelector('.cur-qty').textContent  = variant.qty;
        row.querySelector('.cur-cost').textContent = variant.cost.toFixed(2);
        info.classList.remove('hidden');
    }

    function updateWeighted(row) {
        const idInput = row.querySelector('.variant-id');
        const preview = row.querySelector('.weighted-preview');
        const valEl   = row.querySelector('.weighted-val');

        if (!idInput.value) { preview.classList.add('hidden'); return; }

        const variant = getVariantData(idInput.value);
        if (!variant) { preview.classList.add('hidden'); return; }

        const oldQty  = variant.qty;
        const oldCost = variant.cost;
        const inQty   = parseFloat(row.querySelector('.qty-input').value || 0);
        const inCost  = parseFloat(row.querySelector('.cost-input').value || 0);

        if (inQty <= 0 || inCost <= 0) { preview.classList.add('hidden'); return; }

        const weighted = (oldQty <= 0 || oldCost <= 0)
            ? inCost
            : ((oldQty * oldCost) + (inQty * inCost)) / (oldQty + inQty);

        valEl.textContent = weighted.toFixed(2);
        preview.classList.remove('hidden');
    }

    function renumber() {
        Array.from(container.children).forEach((row, idx) => {
            row.querySelector('.row-number').textContent = idx + 1;
        });
        countEl.textContent = container.children.length;
    }

    document.getElementById('addRowBtn').addEventListener('click', () => createRow());

    @if(old('items'))
        @foreach(old('items') as $oldItem)
            createRow(@json($oldItem));
        @endforeach
    @else
        createRow();
    @endif

    // ═══════════════════════════════════════════════════════════════
    // ✅ AJAX Submit — مع تحقق صارم
    // ═══════════════════════════════════════════════════════════════
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        let hasError = false;
        
        // 1. التحقق من المنتجات
        container.querySelectorAll('.variant-id').forEach((inp) => {
            const row = inp.closest('.item-row');
            const err = row.querySelector('.field-error');
            if (!inp.value) {
                err.classList.remove('hidden');
                row.querySelector('.variant-search').classList.add('border-rose-300');
                hasError = true;
            } else {
                err.classList.add('hidden');
                row.querySelector('.variant-search').classList.remove('border-rose-300');
            }
        });

        // 2. التحقق من الكميات
        container.querySelectorAll('.qty-input').forEach((inp) => {
            const row = inp.closest('.item-row');
            const err = row.querySelector('.qty-error');
            if (!inp.value || parseFloat(inp.value) < 1) {
                err.classList.remove('hidden');
                inp.classList.add('border-rose-300');
                hasError = true;
            } else {
                err.classList.add('hidden');
                inp.classList.remove('border-rose-300');
            }
        });

        // 3. التحقق من المستودع
        if (!document.getElementById('warehouseSelect').value) {
            toast('error', 'اختر المستودع أولًا');
            hasError = true;
        }

        if (hasError) {
            toast('error', 'يرجى إكمال الحقول المطلوبة بشكل صحيح');
            return;
        }

        const originalHTML = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>جارٍ الحفظ...</span>';

        // دالة مساعدة لجلب الـ Token بأمان
        const getToken = () => {
            return document.querySelector('meta[name="csrf-token"]')?.content 
                || document.querySelector('input[name="_token"]')?.value 
                || '';
        };

        try {
            const fd = new FormData(form);
            const res = await fetch(@json(route('branch.inventory.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getToken()
                },
                body: fd,
            });
            
            // إذا كان الرد 422 (أخطاء تحقق)
            if (res.status === 422) {
                const data = await res.json();
                toast('error', Object.values(data.errors)[0]?.[0] || 'تحقق من البيانات المدخلة');
                return;
            }

            // إذا كان الرد غير ناجح (500 مثلاً)
            if (!res.ok) {
                const text = await res.text();
                console.error('Server responded with:', text);
                toast('error', 'حدث خطأ في الخادم (' + res.status + '). يرجى مراجعة وحدة التحكم.');
                return;
            }

            const data = await res.json();
            
            if (data.success) {
                toast('success', data.message);
                container.innerHTML = '';
                rowIndex = 0;
                createRow();
                document.getElementById('notesInput').value = '';
            } else {
                toast('error', data.message || 'حدث خطأ أثناء الحفظ');
            }
        } catch (err) {
            console.error(err);
            toast('error', 'تعذّر الاتصال بالخادم');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHTML;
        }
    });
})();
</script>
@endpush