@extends('layouts.app')
@section('title', 'أسباب الإرجاع')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الأسباب', 'value' => $stats['total'],    'icon' => 'fa-list',           'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'أسباب نشطة',    'value' => $stats['active'],   'icon' => 'fa-check-circle',   'color' => 'emerald'],
        ['id' => 'stat-images',   'title' => 'تتطلب صور',     'value' => $stats['requires_images'], 'icon' => 'fa-image',    'color' => 'amber'],
        ['id' => 'stat-inspect',  'title' => 'تتطلب فحص',     'value' => $stats['requires_inspection'], 'icon' => 'fa-search', 'color' => 'sky'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="reasonsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="أسباب الإرجاع"
            subtitle="إدارة الأسباب المتاحة للعملاء عند طلب الإرجاع"
            icon="fa-clipboard-list"
            color="indigo"
            :count="$stats['total']"
            count-label="سبب"
        >
            <x-slot:actions>
                <a href="{{ route('admin.returns.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-arrow-right text-xs"></i> العودة للمرتجعات
                </a>
                <button type="button" onclick="openCreateModal()" class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                    <span>سبب جديد</span>
                </button>
            </x-slot:actions>
        </x-hero>

        <x-stats-grid :items="$statItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-reasons-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="اسم السبب (عربي/إنجليزي)..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الفئة</label>
                <x-smart-select name="category" :items="[
                    ['id' => 'defective', 'name' => 'معيب'],
                    ['id' => 'wrong_item', 'name' => 'منتج خاطئ'],
                    ['id' => 'not_as_described', 'name' => 'لا يطابق الوصف'],
                    ['id' => 'changed_mind', 'name' => 'تغيير رأي'],
                    ['id' => 'late_delivery', 'name' => 'تأخر التسليم'],
                    ['id' => 'other', 'name' => 'أخرى']
                ]" :selected-id="request('category')" placeholder="كل الفئات" empty-label="كل الفئات" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="is_active" :items="[['id'=>'1','name'=>'نشط'],['id'=>'0','name'=>'معطل']]" :selected-id="request('is_active')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث الأسباب..." />
            <div id="table-container">
                @include('admin.returns.reasons._table', ['reasons' => $reasons])
            </div>
        </div>
    </div>

    {{-- Modal (Create/Edit) --}}
    <div id="reasonModal" class="fixed inset-0 z-[100] hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModal()"></div>
            <div class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-200/50">
                
                <div class="p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-clipboard-list text-white text-sm"></i>
                    </div>
                    <h3 id="modalTitle" class="text-lg font-bold text-slate-900">إضافة سبب جديد</h3>
                </div>

                <form id="reasonForm" method="POST" action="{{ route('admin.returns.reasons.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="formMethod" value="POST">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Arabic Reason --}}
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-2">السبب بالعربية <span class="text-rose-500">*</span></label>
                            <input type="text" name="reason_ar" id="reason_ar" required class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>

                        {{-- English Reason --}}
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-2">السبب بالإنجليزية</label>
                            <input type="text" name="reason_en" id="reason_en" dir="ltr" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 outline-none transition">
                        </div>

                        {{-- Category --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">الفئة</label>
                            <select name="category" id="category" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                                @foreach(['defective' => 'معيب', 'wrong_item' => 'منتج خاطئ', 'not_as_described' => 'لا يطابق الوصف', 'changed_mind' => 'تغيير رأي', 'late_delivery' => 'تأخر التسليم', 'other' => 'أخرى'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Shipping paid by --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">طرف تحمل الشحن</label>
                            <select name="return_shipping_paid_by" id="return_shipping_paid_by" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                                <option value="branch">الفرع</option>
                                <option value="customer">العميل</option>
                                <option value="platform">المنصة</option>
                            </select>
                        </div>

                        {{-- Max Days --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">أقصى أيام للإرجاع</label>
                            <input type="number" name="max_days_from_delivery" id="max_days_from_delivery" min="1" max="30" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>

                        {{-- Position --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">الترتيب</label>
                            <input type="number" name="position" id="position" value="0" min="0" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>
                    </div>

                    {{-- Checkboxes --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="requires_images" id="requires_images" value="1" class="w-4 h-4 rounded text-indigo-600">
                            <span class="font-bold text-slate-700 text-xs">يتطلب صور</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="requires_inspection" id="requires_inspection" value="1" class="w-4 h-4 rounded text-indigo-600">
                            <span class="font-bold text-slate-700 text-xs">يتطلب فحص</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="refund_shipping" id="refund_shipping" value="1" class="w-4 h-4 rounded text-indigo-600">
                            <span class="font-bold text-slate-700 text-xs">استرداد الشحن</span>
                        </label>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-slate-100">
                        {{-- ✅ استخدام GlobalLoader في زر الحفظ --}}
                        <button type="submit" data-loading="true" data-loading-color="success" class="flex-1 min-h-[48px] px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg active:scale-[0.98] transition-all">حفظ</button>
                        <button type="button" onclick="closeModal()" class="min-h-[48px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script>
    window.ReasonActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        
        async toggle(id, url, btn) {
            // ✅ استخدام GlobalLoader لتأكيد الطلب
            if (window.GlobalLoader) window.GlobalLoader.start(btn);
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-reasons'));
            } catch (err) {
                this.notify('error', err.message);
            } finally {
                if (window.GlobalLoader) window.GlobalLoader.stop(btn);
            }
        }
    };

    function reasonsIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            searchTimer: null,

            init() {
                this.bindPagination();
                
                window.addEventListener('reset-reasons-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                window.addEventListener('refresh-reasons', () => this.fetchData(1));

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                document.getElementById('filterForm').addEventListener('input', (e) => {
                    if (e.target.name === 'search') {
                        clearTimeout(this.searchTimer);
                        this.searchTimer = setTimeout(() => this.fetchData(1), 400);
                    }
                });

                // ✅ اعتراض إرسال النموذج داخل المودال (للتأكد من استخدام GlobalLoader)
                document.getElementById('reasonForm').addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const btn = this.querySelector('button[type="submit"]');
                    if (window.GlobalLoader) window.GlobalLoader.start(btn);
                    
                    try {
                        const formData = new FormData(this);
                        const res = await fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                        
                        ReasonActions.notify('success', data.message);
                        closeModal();
                        window.dispatchEvent(new CustomEvent('refresh-reasons'));
                    } catch (err) {
                        ReasonActions.notify('error', err.message);
                    } finally {
                        if (window.GlobalLoader) window.GlobalLoader.stop(btn);
                    }
                });
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.returns.reasons') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    this.stats = data.stats;
                    
                    // تحديث العدادات
                    document.getElementById('stat-total').textContent = Number(data.stats.total).toLocaleString();
                    document.getElementById('stat-active').textContent = Number(data.stats.active).toLocaleString();
                    document.getElementById('stat-images').textContent = Number(data.stats.requires_images).toLocaleString();
                    document.getElementById('stat-inspect').textContent = Number(data.stats.requires_inspection).toLocaleString();

                    this.bindPagination();
                })
                .catch(err => console.error(err))
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#table-container .pagination-container a, #table-container a[href*="page="]').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const page = new URL(link.href).searchParams.get('page');
                        this.fetchData(page);
                        window.scrollTo({ top: document.getElementById('table-container').offsetTop - 100, behavior: 'smooth' });
                    });
                });
            }
        }
    }

    // ═══ Modal Functions ═══
    function openCreateModal() {
        document.getElementById('modalTitle').textContent = 'إضافة سبب جديد';
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('reasonForm').action = '{{ route('admin.returns.reasons.store') }}';
        document.getElementById('reasonForm').reset();
        document.getElementById('reasonModal').classList.remove('hidden');
    }

    function openEditModal(reason) {
        document.getElementById('modalTitle').textContent = 'تعديل سبب الإرجاع';
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('reasonForm').action = `/admin/returns/reasons/${reason.id}`;
        
        document.getElementById('reason_ar').value = reason.reason_ar || '';
        document.getElementById('reason_en').value = reason.reason_en || '';
        document.getElementById('category').value = reason.category || 'other';
        document.getElementById('return_shipping_paid_by').value = reason.return_shipping_paid_by || 'customer';
        document.getElementById('max_days_from_delivery').value = reason.max_days_from_delivery || '';
        document.getElementById('position').value = reason.position || 0;

        document.getElementById('requires_images').checked = !!reason.requires_images;
        document.getElementById('requires_inspection').checked = !!reason.requires_inspection;
        document.getElementById('refund_shipping').checked = !!reason.refund_shipping;

        document.getElementById('reasonModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('reasonModal').classList.add('hidden');
    }
</script>
@endpush