@extends('layouts.app')
@section('title', 'إضافة مخزون')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- Header --}}
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ route('branch.inventory.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للمخزون</span>
            </a>

            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-blue-500 to-cyan-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-blue-500 to-cyan-600
                                shadow-lg shadow-blue-500/30
                                flex items-center justify-center">
                        <i class="fas fa-boxes-stacked text-white text-base sm:text-lg"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight truncate">
                        إضافة مخزون جديد
                    </h1>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                        <i class="fas fa-plus-circle text-slate-400 text-[10px]"></i>
                        إدخال كمية جديدة لمنتج أو متغير
                    </p>
                </div>
            </div>
        </div>

        {{-- Form Card --}}
        <form action="{{ route('branch.inventory.store') }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6 space-y-5">

                {{-- تنبيه --}}
                <div class="flex items-start gap-3 p-3 rounded-xl bg-amber-50 border border-amber-200/60">
                    <i class="fas fa-info-circle text-amber-600 text-sm mt-0.5"></i>
                    <p class="text-[11px] sm:text-xs text-amber-800 leading-relaxed">
                        سيتم إضافة الكمية المُدخلة إلى المخزون الحالي. إذا كان المنتج/المتغير غير موجود مسبقاً في هذا المستودع، سيتم إنشاء سجل مخزون جديد.
                    </p>
                </div>

                {{-- المستودع --}}
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                        <i class="fas fa-warehouse text-blue-500 text-[10px] me-1"></i>
                        المستودع <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="warehouse_id" required class="w-full px-3 sm:px-4 py-3 min-h-[48px] appearance-none text-xs sm:text-sm bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:bg-white outline-none transition-all duration-200 @error('warehouse_id') border-rose-300 @enderror">
                            <option value="">اختر مستودعاً...</option>
                            @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                            @endforeach
                        </select>
                        <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                        </div>
                    </div>
                    @error('warehouse_id')<p class="text-rose-500 text-[11px] mt-1.5">{{ $message }}</p>@enderror
                </div>

                {{-- المتغير --}}
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                        <i class="fas fa-layer-group text-emerald-500 text-[10px] me-1"></i>
                        المتغير (المنتج) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="variant_id" required class="w-full px-3 sm:px-4 py-3 min-h-[48px] appearance-none text-xs sm:text-sm bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all duration-200 @error('variant_id') border-rose-300 @enderror">
                            <option value="">ابحث عن منتج أو متغير...</option>
                            @foreach($variants as $variant)
                            <option value="{{ $variant->id }}" {{ old('variant_id') == $variant->id ? 'selected' : '' }}>
                                {{ $variant->product->name }} — {{ $variant->optionSummary ?? 'افتراضي' }} ({{ $variant->sku ?? '---' }})
                            </option>
                            @endforeach
                        </select>
                        <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                        </div>
                    </div>
                    @error('variant_id')<p class="text-rose-500 text-[11px] mt-1.5">{{ $message }}</p>@enderror
                </div>

                {{-- الكمية وسعر التكلفة --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    
                    <div>
                        <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-cubes text-indigo-500 text-[10px] me-1"></i>
                            الكمية <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="quantity" value="{{ old('quantity') }}" min="1" required placeholder="0"
                               class="w-full px-3 sm:px-4 py-3 min-h-[48px] text-xs sm:text-sm tabular-nums bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white outline-none transition-all duration-200 @error('quantity') border-rose-300 @enderror">
                        @error('quantity')<p class="text-rose-500 text-[11px] mt-1.5">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-money-bill-wave text-amber-500 text-[10px] me-1"></i>
                            سعر التكلفة (اختياري)
                        </label>
                        <input type="number" name="cost_price" value="{{ old('cost_price') }}" step="0.01" min="0" placeholder="0.00"
                               class="w-full px-3 sm:px-4 py-3 min-h-[48px] text-xs sm:text-sm tabular-nums bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl text-slate-800 placeholder:text-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:bg-white outline-none transition-all duration-200 @error('cost_price') border-rose-300 @enderror">
                        <p class="text-[10px] text-slate-400 mt-1.5">
                            سيتم تحديث سعر التكلفة للمتغير.
                        </p>
                        @error('cost_price')<p class="text-rose-500 text-[11px] mt-1.5">{{ $message }}</p>@enderror
                    </div>

                </div>

                {{-- ملاحظات --}}
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                        <i class="fas fa-sticky-note text-slate-400 text-[10px] me-1"></i>
                        ملاحظات
                    </label>
                    <textarea name="notes" rows="3" placeholder="أضف ملاحظات حول هذه الدفعة (اختياري)..."
                              class="w-full px-3 sm:px-4 py-3 text-xs sm:text-sm bg-slate-50 hover:bg-slate-100 border-2 border-slate-200 rounded-xl text-slate-800 placeholder:text-slate-400 focus:border-slate-500 focus:ring-2 focus:ring-slate-500/20 focus:bg-white outline-none resize-none transition-all duration-200">{{ old('notes') }}</textarea>
                </div>

            </div>

            {{-- Submit --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5
                        flex flex-col sm:flex-row gap-2 sm:gap-3">
                <button type="submit"
                        class="group flex-1 inline-flex items-center justify-center gap-2
                               min-h-[52px] px-6
                               bg-gradient-to-l from-blue-600 to-cyan-600
                               hover:from-blue-700 hover:to-cyan-700
                               text-white font-bold text-xs sm:text-sm rounded-xl
                               shadow-lg shadow-blue-500/30 hover:shadow-xl
                               hover:-translate-y-0.5 active:scale-[0.98]
                               transition-all duration-300">
                    <i class="fas fa-save text-xs group-hover:scale-110 transition-transform duration-300"></i>
                    <span>حفظ المخزون</span>
                </button>
                <a href="{{ route('branch.inventory.index') }}"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[52px] px-6
                          bg-white hover:bg-slate-50
                          border-2 border-slate-200 hover:border-slate-300
                          text-slate-700 font-bold text-xs sm:text-sm rounded-xl
                          active:scale-[0.98] transition-all duration-200">
                    <i class="fas fa-times text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إلغاء</span>
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

{{-- ========================================== --}}
{{-- Styles & Scripts (Tom Select) --}}
{{-- ========================================== --}}
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<style>
    /* إخفاء عنصر select الأصلي */
    select.tomselected {
        display: none !important;
    }

    .ts-wrapper.single {
        width: 100%;
    }

    /* مربع الإدخال */
    .ts-wrapper.single .ts-control {
        background-color: #f8fafc !important;
        border: 2px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        padding: 0.65rem 1rem !important;
        padding-left: 3rem !important;
        min-height: 48px !important;
        font-size: 0.875rem !important;
        color: #1e293b !important;
        box-shadow: none !important;
        transition: all 0.2s !important;
        display: flex;
        align-items: center;
        direction: rtl !important; 
        text-align: right !important;
    }

    /* عند التركيز */
    .ts-wrapper.single.focus .ts-control,
    .ts-wrapper.single.input-active .ts-control {
        background-color: #ffffff !important;
        border-color: #6366f1 !important; 
        box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2) !important; 
    }

    /* حقل الكتابة */
    .ts-control > input {
        direction: rtl !important;
        text-align: right !important;
        font-size: 0.875rem !important;
        color: #1e293b !important;
        font-family: inherit !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
        background: transparent !important;
        outline: none !important;
    }
    
    .ts-control > input::placeholder {
        color: #94a3b8 !important; 
    }

    /* القائمة المنسدلة */
    .ts-dropdown {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
        margin-top: 6px !important;
        overflow: hidden;
        z-index: 9999 !important;
        direction: rtl !important;
        text-align: right !important;
    }

    /* الخيارات */
    .ts-dropdown .option {
        padding: 0.6rem 1rem !important;
        font-size: 0.875rem !important;
        color: #334155 !important;
        cursor: pointer;
        transition: background-color 0.15s;
    }

    .ts-dropdown .option.active {
        background-color: #eef2ff !important; 
        color: #4f46e5 !important; 
    }

    .ts-dropdown .option.selected {
        background-color: #e0e7ff !important; 
        font-weight: bold;
    }

    /* سهم القائمة */
    .ts-wrapper.single::after {
        content: "" !important;
        display: block !important;
        position: absolute !important;
        top: 50% !important;
        left: 15px !important; 
        right: auto !important;
        margin-top: -2px !important;
        border-width: 6px 5px 0 5px !important;
        border-style: solid !important;
        border-color: #64748b transparent transparent transparent !important; 
        pointer-events: none !important;
        z-index: 10 !important;
    }

    .ts-wrapper.single .ts-control::after {
        display: none !important;
    }

    /* زر المسح */
    .ts-wrapper.single .clear-button {
        position: absolute;
        left: 35px !important; 
        right: auto !important;
        color: #94a3b8 !important;
        font-size: 1.2rem;
        cursor: pointer;
        background: transparent !important;
        z-index: 10;
        line-height: 1;
    }
    
    .ts-wrapper.single .clear-button:hover {
        color: #ef4444 !important; 
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    function initSmartSelects() {
        document.querySelectorAll('select:not(.tomselected)').forEach((el) => {
            // تخطي القوائم الفارغة
            if (el.options.length <= 1 && el.options[0]?.value === '') return;

            // إفراغ نص الخيار الفارغ
            if (el.options[0] && el.options[0].value === '') {
                el.options[0].text = '';
            }

            new TomSelect(el, {
                create: false,             
                allowEmptyOption: true,    
                sortField: { field: "text", direction: "asc" }, 
                placeholder: 'ابحث أو اختر...', 
                maxOptions: 100,
                plugins: ['clear_button'], 
                
                onFocus: function() {
                    const input = this.control_input;
                    if (input) {
                        input.value = ''; 
                        setTimeout(() => {
                            input.setSelectionRange(0, 0);
                        }, 10);
                    }
                },

                onChange: function(value) {
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSmartSelects();

        let observerTimeout;
        const observer = new MutationObserver(() => {
            clearTimeout(observerTimeout);
            observerTimeout = setTimeout(() => {
                initSmartSelects();
            }, 50); 
        });
        
        observer.observe(document.body, { childList: true, subtree: true });
    });
</script>
@endpush