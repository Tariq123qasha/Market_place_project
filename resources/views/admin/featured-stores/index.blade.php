@extends('layouts.app')
@section('title', 'المتاجر المميزة')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي المميزة', 'value' => $stats['total'],    'icon' => 'fa-store',  'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'نشطة',          'value' => $stats['active'],   'icon' => 'fa-check',  'color' => 'emerald'],
        ['id' => 'stat-inactive', 'title' => 'معطلة',         'value' => $stats['inactive'], 'icon' => 'fa-pause',  'color' => 'rose'],
    ];

    $chartItems = [
        ['id' => 'statusChart', 'title' => 'حالة المتاجر المميزة', 'height' => 'h-[280px]'],
        ['id' => 'positionChart', 'title' => 'توزيع الترتيب (أعلى 5)', 'height' => 'h-[280px]'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="featuredStoresPage()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="المتاجر المميزة"
            subtitle="إدارة المتاجر المميزة في المنصة"
            icon="fa-store"
            color="indigo"
            :count="$stats['total']"
            count-label="متجر مميز"
        >
            <x-slot:actions>
                <button type="button" onclick="openCreateModal()" class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md hover:shadow-lg active:scale-95 transition-all">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                    <span>إضافة متجر مميز</span>
                </button>
            </x-slot:actions>
        </x-hero>

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">اسم المتجر</label>
                <x-smart-select name="search" :items="$searchableStores" :selected-id="request('search')" placeholder="ابحث بالاسم..." empty-label="كل المتاجر" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="is_active" :items="[['id'=>'1','name'=>'نشط'],['id'=>'0','name'=>'معطل']]" :selected-id="request('is_active')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ التحديث..." />
            <div id="table-container">
                @include('admin.featured-stores._table', ['featured' => $featured])
            </div>
        </div>
    </div>

    {{-- Modal --}}
    <div id="featuredStoreModal" class="fixed inset-0 z-[100] hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModal()"></div>
            <div class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-200/50">
                <div class="p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-store text-white text-sm"></i>
                    </div>
                    <h3 id="modalTitle" class="text-lg font-bold text-slate-900">إضافة متجر مميز</h3>
                </div>

                <form id="featuredStoreForm" method="POST" action="{{ route('admin.featured-stores.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="formMethod" value="POST">

                    {{-- ✅ تم استبدال مربع البحث والقائمة بـ x-smart-select --}}
                    <div class="relative z-[110]">
                        <label class="block text-xs font-bold text-slate-700 mb-2">المتجر <span class="text-rose-500">*</span></label>
                        <x-smart-select 
                            name="store_id" 
                            :items="$searchableStores" 
                            placeholder="ابحث عن متجر..." 
                            empty-label="لم يتم اختيار متجر" 
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">الشارة</label>
                            <input type="text" name="featured_label" id="featured_label" placeholder="مثال: مميز" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">الترتيب</label>
                            <input type="number" name="position" id="position" value="0" min="0" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ البداية</label>
                            <input type="datetime-local" name="starts_at" id="starts_at" dir="ltr" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ النهاية</label>
                            <input type="datetime-local" name="expires_at" id="expires_at" dir="ltr" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition">
                        </div>
                    </div>

                    <div class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="is_active" value="1" class="w-5 h-5 rounded border-slate-300 text-indigo-600 cursor-pointer" checked>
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

    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.FeaturedStoreActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        async destroy(id, url) {
            if (!confirm('إلغاء تمييز هذا المتجر؟')) return;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-featured-stores'));
            } catch (err) {
                this.notify('error', err.message);
            }
        }
    };

    function featuredStoresPage() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,
            positionChart: null,

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindPagination();
                window.addEventListener('refresh-featured-stores', () => this.fetchData(1));

                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });
            },

            updateStats(stats) {
                const fields = { total: 'stat-total', active: 'stat-active', inactive: 'stat-inactive' };
                Object.entries(fields).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[key] ?? 0).toLocaleString();
                });
            },

            initCharts() {
                const statusEl = document.getElementById('statusChart');
                const posEl = document.getElementById('positionChart');
                if (statusEl) this.statusChart = echarts.init(statusEl);
                if (posEl) this.positionChart = echarts.init(posEl);
                this.renderCharts();
                window.addEventListener('resize', () => {
                    if (this.statusChart) this.statusChart.resize();
                    if (this.positionChart) this.positionChart.resize();
                });
            },

            renderCharts() {
                if (this.statusChart) {
                    const total = this.chartData.status.reduce((s, d) => s + d.value, 0);
                    this.statusChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle' },
                        series: [{
                            type: 'pie', radius: ['55%', '75%'], data: this.chartData.status,
                            label: { show: false }
                        }],
                        graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold' } }
                    }, true);
                }

                if (this.positionChart) {
                    this.positionChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'axis' },
                        grid: { left: 15, right: 35, bottom: 15, top: 15, containLabel: true },
                        xAxis: { type: 'value', show: false },
                        yAxis: { type: 'category', data: this.chartData.positions.map(item => item.name), axisLabel: { fontSize: 10 }, axisLine: { show: false }, axisTick: { show: false } },
                        series: [{
                            type: 'bar', data: this.chartData.positions.map(item => item.value), barMaxWidth: 20,
                            itemStyle: { borderRadius: [0, 6, 6, 0], color: '#6366f1' },
                            label: { show: true, position: 'right', formatter: '{c}', fontWeight: 'bold', fontSize: 11 }
                        }]
                    }, true);
                }
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const form = document.getElementById('filterForm');
                const params = new URLSearchParams(new FormData(form));
                params.append('page', page);

                fetch(`{{ route('admin.featured-stores.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    this.updateStats(data.stats);
                    this.chartData = data.chartData;
                    this.renderCharts();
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

    function openCreateModal() {
        document.getElementById('modalTitle').textContent = 'إضافة متجر مميز';
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('featuredStoreForm').action = '{{ route('admin.featured-stores.store') }}';
        document.getElementById('featured_label').value = '';
        document.getElementById('position').value = 0;
        document.getElementById('starts_at').value = '';
        document.getElementById('expires_at').value = '';
        document.getElementById('is_active').checked = true;
        
        // تصفير مكون x-smart-select
        const smartSelect = document.querySelector('#featuredStoreForm [data-smart-select]');
        if (smartSelect && smartSelect._smartSelect) smartSelect._smartSelect.clear();
        
        document.getElementById('featuredStoreModal').classList.remove('hidden');
    }

    function openEditModal(id) {
        fetch(`/admin/featured-stores/${id}/edit`)
            .then(r => r.json())
            .then(data => {
                document.getElementById('modalTitle').textContent = 'تعديل متجر مميز';
                document.getElementById('formMethod').value = 'PUT';
                document.getElementById('featuredStoreForm').action = `/admin/featured-stores/${id}`;
                document.getElementById('featured_label').value = data.featured_label || '';
                document.getElementById('position').value = data.position || 0;
                document.getElementById('starts_at').value = data.starts_at || '';
                document.getElementById('expires_at').value = data.expires_at || '';
                document.getElementById('is_active').checked = !!data.is_active;
                
                // تمرير ID المتجر للمكون
                const storeInput = document.querySelector('#featuredStoreForm input[name="store_id"]');
                if (storeInput) {
                    storeInput.value = data.store_id;
                    window.dispatchEvent(new CustomEvent('smartselect:change', { detail: { name: 'store_id', value: data.store_id } }));
                }

                document.getElementById('featuredStoreModal').classList.remove('hidden');
            })
            .catch(() => alert('حدث خطأ أثناء تحميل البيانات'));
    }

    function closeModal() {
        document.getElementById('featuredStoreModal').classList.add('hidden');
    }
</script>
@endpush