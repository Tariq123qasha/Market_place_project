@extends('layouts.app')
@section('title', 'إدارة الطلبات')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الطلبات', 'value' => $stats['total'],           'icon' => 'fa-shopping-cart', 'color' => 'indigo'],
        ['id' => 'stat-pending',  'title' => 'بانتظار الدفع',  'value' => $stats['pending_payment'], 'icon' => 'fa-clock',         'color' => 'amber'],
        ['id' => 'stat-processing','title' => 'قيد التجهيز',   'value' => $stats['processing'],      'icon' => 'fa-box-open',      'color' => 'sky'],
        ['id' => 'stat-delivered','title' => 'تم التسليم',     'value' => $stats['delivered'],       'icon' => 'fa-check-circle',  'color' => 'emerald'],
    ];

    $chartItems = [
        ['id' => 'statusChart',  'title' => 'توزيع حالات الطلبات',  'height' => 'h-[280px]'],
        ['id' => 'paymentChart', 'title' => 'حالات الدفع',           'height' => 'h-[280px]'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="ordersIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="إدارة الطلبات"
            subtitle="متابعة وإدارة كافة طلبات المنصة"
            icon="fa-shopping-cart"
            color="indigo"
            :count="$stats['total']"
            count-label="طلب"
        >
            <x-slot:actions>
                <a href="{{ route('admin.orders.export', request()->query()) }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-file-export text-xs"></i> تصدير CSV
                </a>
            </x-slot:actions>
        </x-hero>

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="رقم الطلب أو البريد..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="status" :items="[
                    ['id'=>'pending_payment','name'=>'بانتظار الدفع'], ['id'=>'confirmed','name'=>'مؤكد'],
                    ['id'=>'processing','name'=>'قيد التجهيز'], ['id'=>'shipped','name'=>'تم الشحن'],
                    ['id'=>'delivered','name'=>'تم التسليم'], ['id'=>'cancelled','name'=>'ملغي']
                ]" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">حالة الدفع</label>
                <x-smart-select name="payment_status" :items="[['id'=>'paid','name'=>'مدفوع'],['id'=>'pending','name'=>'معلق'],['id'=>'failed','name'=>'فاشل']]" :selected-id="request('payment_status')" placeholder="الكل" empty-label="الكل" />
            </div>
            <div class="relative z-20">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">من تاريخ</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-3 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition" dir="ltr">
            </div>
            <div class="relative z-10">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-3 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition" dir="ltr">
            </div>
        </x-filters>

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث الطلبات..." />
            <div id="table-container">
                @include('admin.orders._table', ['orders' => $orders])
            </div>
        </div>

        {{-- Modal: Cancel --}}
        <div x-show="cancelModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="cancelModal.open = false"></div>
            <div class="relative bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl" @click.outside="cancelModal.open = false">
                <div class="p-5 border-b border-slate-100 flex items-center gap-3 bg-rose-50/30">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 flex items-center justify-center shrink-0"><i class="fas fa-ban text-rose-600"></i></div>
                    <div>
                        <h3 class="font-bold text-slate-900">إلغاء الطلب</h3>
                        <p class="text-[11px] text-slate-500" x-text="cancelModal.orderNumber"></p>
                    </div>
                </div>
                <form @submit.prevent="submitCancel" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الإلغاء <span class="text-rose-500">*</span></label>
                        <textarea x-model="cancelModal.reason" rows="3" required placeholder="اذكر سبب الإلغاء..." class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 outline-none resize-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="cancelModal.open = false" class="min-h-[44px] px-4 py-2 text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl">إلغاء</button>
                        <button type="submit" :disabled="cancelModal.loading" class="min-h-[44px] px-6 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl shadow-lg font-bold text-sm disabled:opacity-50">
                            <span x-text="cancelModal.loading ? 'جارٍ...' : 'تأكيد الإلغاء'"></span>
                        </button>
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
    window.OrderActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        openCancel(id, url, orderNumber) {
            window.dispatchEvent(new CustomEvent('open-cancel-modal', { detail: { id, url, orderNumber } }));
        }
    };

    function ordersIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,
            paymentChart: null,
            searchTimer: null,
            cancelModal: { open: false, id: null, url: '', orderNumber: '', reason: '', loading: false },

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindPagination();

                window.addEventListener('refresh-orders', () => this.fetchData(1));
                window.addEventListener('open-cancel-modal', (e) => {
                    this.cancelModal = { open: true, id: e.detail.id, url: e.detail.url, orderNumber: e.detail.orderNumber, reason: '', loading: false };
                });

                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                // تحديث فوري للتواريخ
                document.querySelectorAll('input[type="date"]').forEach(input => {
                    input.addEventListener('change', () => this.fetchData(1));
                });

                document.getElementById('filterForm').addEventListener('input', (e) => {
                    if (e.target.name === 'search') {
                        clearTimeout(this.searchTimer);
                        this.searchTimer = setTimeout(() => this.fetchData(1), 400);
                    }
                });
            },

            updateStats(stats) {
                const fields = { total: 'stat-total', pending_payment: 'stat-pending', processing: 'stat-processing', delivered: 'stat-delivered' };
                Object.entries(fields).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[key] ?? 0).toLocaleString();
                });
            },

            initCharts() {
                const statusEl = document.getElementById('statusChart');
                const paymentEl = document.getElementById('paymentChart');
                if (statusEl) this.statusChart = echarts.init(statusEl);
                if (paymentEl) this.paymentChart = echarts.init(paymentEl);
                this.renderCharts();
                window.addEventListener('resize', () => {
                    if (this.statusChart) this.statusChart.resize();
                    if (this.paymentChart) this.paymentChart.resize();
                });
            },

            renderCharts() {
                // 1. مخطط الحالات - مع النسب المئوية
                if (this.statusChart) {
                    const total = this.chartData.status.reduce((s, d) => s + d.value, 0);
                    this.statusChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontSize: 11 } },
                        series: [{
                            type: 'pie', 
                            radius: ['45%', '70%'], 
                            avoidLabelOverlap: true,
                            label: { 
                                show: true, 
                                formatter: '{d}%',
                                position: 'outside',
                                fontWeight: 'bold',
                                fontSize: 11,
                                color: '#475569'
                            },
                            labelLine: { length: 8, length2: 8 },
                            data: this.chartData.status,
                        }],
                        graphic: { type: 'text', left: 'center', top: '40%', style: { text: total.toString(), fontSize: 22, fontWeight: 'bold', fill: '#1e293b' } }
                    }, true);
                }

                // 2. مخطط حالات الدفع - مع النسب المئوية
                if (this.paymentChart) {
                    const total = this.chartData.payment.reduce((s, d) => s + d.value, 0);
                    this.paymentChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontSize: 11 } },
                        series: [{
                            type: 'pie', 
                            radius: ['50%', '72%'], 
                            avoidLabelOverlap: true,
                            label: { 
                                show: true, 
                                formatter: '{d}%',
                                position: 'outside',
                                fontWeight: 'bold',
                                fontSize: 11,
                                color: '#475569'
                            },
                            labelLine: { length: 8, length2: 8 },
                            data: this.chartData.payment,
                        }],
                        graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 22, fontWeight: 'bold', fill: '#1e293b' } }
                    }, true);
                }
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.orders.index') }}?${params.toString()}`, {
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
            },

            async submitCancel() {
                if (!this.cancelModal.reason.trim()) return;
                this.cancelModal.loading = true;
                try {
                    const res = await fetch(this.cancelModal.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ reason: this.cancelModal.reason })
                    });
                    const data = await res.json();
                    if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                    OrderActions.notify('success', data.message);
                    this.cancelModal.open = false;
                    this.fetchData(1);
                } catch (err) {
                    OrderActions.notify('error', err.message);
                } finally {
                    this.cancelModal.loading = false;
                }
            }
        }
    }
</script>
@endpush