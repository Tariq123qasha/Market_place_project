@extends('layouts.app')

@section('title', 'إدارة المنتجات')

@php
/*
|--------------------------------------------------------------------------

بطاقات الإحصائيات

*/

$statItems = [
    [
        'id' => 'stat-total',
        'title' => 'إجمالي المنتجات',
        'value' => $stats['total'] ?? 0,
        'icon' => 'fa-box',
        'color' => 'indigo',
    ],
    [
        'id' => 'stat-active',
        'title' => 'المنتجات النشطة',
        'value' => $stats['active'] ?? 0,
        'icon' => 'fa-check-circle',
        'color' => 'emerald',
    ],
    [
        'id' => 'stat-pending',
        'title' => 'قيد المراجعة',
        'value' => $stats['pending'] ?? 0,
        'icon' => 'fa-clock',
        'color' => 'amber',
    ],
    [
        'id' => 'stat-draft',
        'title' => 'المسودات',
        'value' => $stats['draft'] ?? 0,
        'icon' => 'fa-pen',
        'color' => 'slate',
    ],
    [
        'id' => 'stat-views',
        'title' => 'إجمالي المشاهدات',
        'value' => $stats['views'] ?? 0,
        'icon' => 'fa-eye',
        'color' => 'sky',
    ],
    [
        'id' => 'stat-orders',
        'title' => 'الطلبات',
        'value' => $stats['orders'] ?? 0,
        'icon' => 'fa-shopping-cart',
        'color' => 'violet',
    ],
    [
        'id' => 'stat-delivered-orders',
        'title' => 'طلبات التسليم',
        'value' => $stats['delivered_orders'] ?? 0,
        'icon' => 'fa-truck',
        'color' => 'teal',
    ],
    [
        'id' => 'stat-sold-quantity',
        'title' => 'الكمية المباعة',
        'value' => $stats['sold_quantity'] ?? 0,
        'icon' => 'fa-cubes',
        'color' => 'rose',
    ],
];

/*
|--------------------------------------------------------------------------
| المخططات
|--------------------------------------------------------------------------
*/

$chartItems = [
    [
        'id' => 'statusChart',
        'title' => 'توزيع حالات المنتجات',
        'height' => 'h-[280px]',
    ],
    [
        'id' => 'categoryChart',
        'title' => 'أعلى 5 تصنيفات حسب المنتجات',
        'height' => 'h-[280px]',
    ],
    [
        'id' => 'viewsChart',
        'title' => 'أعلى 5 منتجات مشاهدة',
        'height' => 'h-[280px]',
    ],
    [
        'id' => 'ordersChart',
        'title' => 'أعلى 5 منتجات حسب الطلبات',
        'height' => 'h-[280px]',
    ],
    [
        'id' => 'soldQuantityChart',
        'title' => 'أعلى 5 منتجات حسب الكمية المباعة',
        'height' => 'h-[280px]',
    ],
];

@endphp

@section('content')

<div
    class="bg-slate-50/70 min-h-screen relative"
    x-data="productsIndex()"
    x-init="init()"
><div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

    {{-- =========================================================
         HEADER
    ========================================================== --}}

    <x-hero
        title="إدارة المنتجات"
        subtitle="جميع منتجات المتاجر"
        icon="fa-box"
        color="indigo"
        :count="$stats['total'] ?? 0"
        count-label="منتج"
    />

    {{-- =========================================================
         STATISTICS
    ========================================================== --}}

    <x-stats-grid :items="$statItems" />

    {{-- =========================================================
         CHARTS
    ========================================================== --}}

    <x-charts-grid :items="$chartItems" />

    {{-- =========================================================
         FILTERS
    ========================================================== --}}

    <x-filters
        id="filterForm"
        @submit.prevent="fetchData(1)"
        reset-event="reset-filters"
    >

        {{-- البحث باستخدام Livewire SmartSelect --}}

 <livewire:smart-select
    wire:key="admin-products-search"
    model="App\Models\ProductVariant"
    name="variant_id"
    search-columns="sku,label,product.name"
    label-column="label"
    value-column="id"
    with-relations="product"
    placeholder="ابحث باسم المنتج أو المتغير..."
    empty-label="كل المنتجات"
    :limit="50"
/>

        {{-- الحالة --}}

        <div class="relative z-40">

            <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                الحالة
            </label>

            <x-smart-select
                name="status"
                :items="[
                    ['id' => 'active', 'name' => 'نشط'],
                    ['id' => 'pending_review', 'name' => 'قيد المراجعة'],
                    ['id' => 'draft', 'name' => 'مسودة'],
                ]"
                :selected-id="request('status')"
                placeholder="كل الحالات"
                empty-label="كل الحالات"
            />

        </div>

        {{-- الفرع --}}

        <div class="relative z-30">

            <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                الفرع
            </label>

            <x-smart-select
                name="branch_id"
                :items="$searchableBranches"
                :selected-id="request('branch_id')"
                placeholder="كل الفروع"
                empty-label="كل الفروع"
            />

        </div>

    </x-filters>

    {{-- =========================================================
         TABLE CONTAINER
    ========================================================== --}}

    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">

        <x-loading-overlay
            show="loadingTable"
            message="جارٍ تحديث المنتجات..."
        />

        <div id="table-container">

            @include('admin.products._table', [
                'products' => $products
            ])

        </div>

    </div>

</div>

<x-toast />

</div>@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script><script>
/*
|--------------------------------------------------------------------------
| Product Actions
|--------------------------------------------------------------------------
*/

window.ProductActions = {

    notify(type, message) {

        window.dispatchEvent(
            new CustomEvent('toast', {
                detail: {
                    type,
                    message
                }
            })
        );

    },

    async approve(id, url) {

        if (!confirm('هل تريد الموافقة على هذا المنتج ونشره؟')) {
            return;
        }

        try {

            const res = await fetch(url, {

                method: 'POST',

                headers: {

                    'X-CSRF-TOKEN': document.querySelector(
                        'meta[name="csrf-token"]'
                    ).content,

                    'X-Requested-With': 'XMLHttpRequest',

                    'Accept': 'application/json'

                }

            });

            const data = await res.json();

            if (!res.ok) {
                throw new Error(data.message || 'حدث خطأ');
            }

            this.notify(
                'success',
                data.message || 'تمت الموافقة بنجاح'
            );

            window.dispatchEvent(
                new CustomEvent('refresh-products')
            );

        } catch (err) {

            this.notify('error', err.message);

        }

    }

};


/*
|--------------------------------------------------------------------------
| Products Index
|--------------------------------------------------------------------------
*/

function productsIndex() {

    return {

        loadingTable: false,

        stats: @json($stats),

        chartData: @json($chartData),

        statusChart: null,

        categoryChart: null,

        viewsChart: null,

        ordersChart: null,

        soldQuantityChart: null,

        searchTimer: null,

        resizeHandler: null,

        requestController: null,

        requestSequence: 0,

        /*
        |--------------------------------------------------------------------------
        | INIT
        |--------------------------------------------------------------------------
        */

        init() {

            this.updateStats(this.stats);

            this.initCharts();

            this.bindPagination();

            /*
             * تحديث المنتجات بعد الموافقة.
             */
window.addEventListener('smart-select-changed', (event) => {

    if (event.detail.name === 'variant_id') {

        const hiddenInput = document.querySelector(
            'input[name="variant_id"]'
        );

        if (hiddenInput) {
            hiddenInput.value = event.detail.selectedId ?? '';
        }

        this.fetchData(1);
    }

});
            window.addEventListener(
                'refresh-products',
                () => this.fetchData(1)
            );

            /*
             * البحث النصي القادم من Livewire.
             */

            window.addEventListener(
                'smart-select-search-updated',
                (event) => {

                    if (event.detail.name !== 'search') {
                        return;
                    }

                    clearTimeout(this.searchTimer);

                    this.searchTimer = setTimeout(() => {
                        this.fetchData(1);
                    }, 400);

                }
            );

            /*
             * إعادة تعيين الفلاتر.
             */

            window.addEventListener(
                'reset-filters',
                () => {

                    document.getElementById('filterForm').reset();

                    if (window.Livewire) {

                        Livewire.dispatch(
                            'smart-select-reset',
                            { name: 'search' }
                        );

                        Livewire.dispatch(
                            'smart-select-reset',
                            { name: 'status' }
                        );

                        Livewire.dispatch(
                            'smart-select-reset',
                            { name: 'branch_id' }
                        );

                    }

                    this.fetchData(1);

                }
            );

            /*
             * تغييرات الفلاتر التقليدية.
             */

            document.querySelectorAll(
                '#filterForm [data-smart-select]'
            ).forEach(select => {

                select.addEventListener(
                    'smartselect:change',
                    () => this.fetchData(1)
                );

            });

        },


        /*
        |--------------------------------------------------------------------------
        | UPDATE STATISTICS
        |--------------------------------------------------------------------------
        */

        updateStats(stats) {

            const fields = {

                total: 'stat-total',

                active: 'stat-active',

                pending: 'stat-pending',

                draft: 'stat-draft',

                views: 'stat-views',

                orders: 'stat-orders',

                delivered_orders: 'stat-delivered-orders',

                sold_quantity: 'stat-sold-quantity',

            };

            Object.entries(fields).forEach(([key, id]) => {

                const el = document.getElementById(id);

                if (el) {

                    el.textContent = Number(
                        stats[key] ?? 0
                    ).toLocaleString('en-US');

                }

            });

        },


        /*
        |--------------------------------------------------------------------------
        | INITIALIZE CHARTS
        |--------------------------------------------------------------------------
        */

        initCharts() {

            const chartElements = {

                statusChart: 'statusChart',

                categoryChart: 'categoryChart',

                viewsChart: 'viewsChart',

                ordersChart: 'ordersChart',

                soldQuantityChart: 'soldQuantityChart',

            };

            Object.entries(chartElements).forEach(([key, id]) => {

                const element = document.getElementById(id);

                if (element) {

                    if (this[key]) {
                        this[key].dispose();
                    }

                    this[key] = echarts.init(element);

                }

            });

            this.renderCharts();

            this.resizeHandler = () => {

                [
                    this.statusChart,
                    this.categoryChart,
                    this.viewsChart,
                    this.ordersChart,
                    this.soldQuantityChart
                ].forEach(chart => {

                    if (chart) {
                        chart.resize();
                    }

                });

            };

            window.addEventListener(
                'resize',
                this.resizeHandler
            );

        },


        /*
        |--------------------------------------------------------------------------
        | EMPTY CHART
        |--------------------------------------------------------------------------
        */

        emptyChart(chart, message = 'لا توجد بيانات متاحة') {

            if (!chart) return;

            chart.clear();

            chart.setOption({

                animation: false,

                title: {

                    text: message,

                    left: 'center',

                    top: 'middle',

                    textStyle: {

                        color: '#94a3b8',

                        fontSize: 13,

                        fontWeight: 'normal'

                    }

                }

            });

        },


        /*
        |--------------------------------------------------------------------------
        | RENDER ALL CHARTS
        |--------------------------------------------------------------------------
        */

        renderCharts() {

            this.renderStatusChart();

            this.renderCategoryChart();

            this.renderViewsChart();

            this.renderOrdersChart();

            this.renderSoldQuantityChart();

        },


        /*
        |--------------------------------------------------------------------------
        | 1. STATUS PIE CHART
        |--------------------------------------------------------------------------
        */

        renderStatusChart() {

            if (!this.statusChart) return;

            const data = this.chartData.status || [];

            if (!data.length) {
                this.emptyChart(this.statusChart);
                return;
            }

            const total = data.reduce(
                (sum, item) => sum + Number(item.value || 0),
                0
            );

            this.statusChart.setOption({

                animation: false,

                tooltip: {

                    trigger: 'item',

                    formatter: '{b}: {c} ({d}%)'

                },

                legend: {

                    bottom: 0,

                    icon: 'circle',

                    itemWidth: 8,

                    itemHeight: 8,

                    textStyle: {

                        fontSize: 11,

                        color: '#64748b'

                    }

                },

                series: [{

                    type: 'pie',

                    radius: ['50%', '70%'],

                    avoidLabelOverlap: true,

                    label: {

                        show: true,

                        formatter: '{d}%',

                        position: 'outside',

                        fontWeight: 'bold',

                        color: '#475569'

                    },

                    data

                }],

                graphic: [{

                    type: 'text',

                    left: 'center',

                    top: '42%',

                    style: {

                        text: total.toLocaleString('en-US'),

                        fontSize: 20,

                        fontWeight: 'bold',

                        fill: '#334155'

                    }

                }]

            }, true);

        },


        /*
        |--------------------------------------------------------------------------
        | 2. CATEGORY BAR CHART
        |--------------------------------------------------------------------------
        */

        renderCategoryChart() {

            if (!this.categoryChart) return;

            const data = this.chartData.categories || [];

            if (!data.length) {
                this.emptyChart(this.categoryChart);
                return;
            }

            this.renderHorizontalChart(
                this.categoryChart,
                data,
                '#6366f1',
                'منتج'
            );

        },


        /*
        |--------------------------------------------------------------------------
        | 3. VIEWS CHART
        |--------------------------------------------------------------------------
        */

        renderViewsChart() {

            if (!this.viewsChart) return;

            const data = this.chartData.views || [];

            if (!data.length) {
                this.emptyChart(this.viewsChart);
                return;
            }

            this.renderHorizontalChart(
                this.viewsChart,
                data,
                '#0ea5e9',
                'مشاهدة'
            );

        },


        /*
        |--------------------------------------------------------------------------
        | 4. ORDERS CHART
        |--------------------------------------------------------------------------
        */

        renderOrdersChart() {

            if (!this.ordersChart) return;

            const data = this.chartData.orders || [];

            if (!data.length) {
                this.emptyChart(this.ordersChart);
                return;
            }

            this.renderHorizontalChart(
                this.ordersChart,
                data,
                '#8b5cf6',
                'طلب'
            );

        },


        /*
        |--------------------------------------------------------------------------
        | 5. SOLD QUANTITY CHART
        |--------------------------------------------------------------------------
        */

        renderSoldQuantityChart() {

            if (!this.soldQuantityChart) return;

            const data = this.chartData.sold_quantity || [];

            if (!data.length) {
                this.emptyChart(this.soldQuantityChart);
                return;
            }

            this.renderHorizontalChart(
                this.soldQuantityChart,
                data,
                '#e11d48',
                'قطعة'
            );

        },


        /*
        |--------------------------------------------------------------------------
        | REUSABLE HORIZONTAL BAR CHART
        |--------------------------------------------------------------------------
        */

        renderHorizontalChart(chart, data, color, unit) {

            if (!chart) return;

            if (!data || !data.length) {
                this.emptyChart(chart);
                return;
            }

            const names = data.map(item => item.name);

            const values = data.map(
                item => Number(item.value || 0)
            );

            chart.setOption({

                animation: false,

                tooltip: {

                    trigger: 'axis',

                    axisPointer: {
                        type: 'shadow'
                    },

                    formatter: (params) => {

                        const item = params[0];

                        return `
                            <div style="font-weight:bold;margin-bottom:5px">
                                ${item.name}
                            </div>
                            <div>
                                ${Number(item.value).toLocaleString('en-US')}
                                ${unit}
                            </div>
                        `;

                    }

                },

                grid: {

                    left: 15,

                    right: 45,

                    bottom: 15,

                    top: 15,

                    containLabel: true

                },

                xAxis: {

                    type: 'value',

                    show: false

                },

                yAxis: {

                    type: 'category',

                    data: names,

                    axisLabel: {

                        fontSize: 10,

                        color: '#475569'

                    },

                    axisLine: {
                        show: false
                    },

                    axisTick: {
                        show: false
                    }

                },

                series: [{

                    type: 'bar',

                    data: values,

                    barMaxWidth: 22,

                    itemStyle: {

                        borderRadius: [0, 7, 7, 0],

                        color

                    },

                    label: {

                        show: true,

                        position: 'right',

                        formatter: '{c}',

                        fontWeight: 'bold',

                        fontSize: 11,

                        color: '#475569'

                    }

                }]

            }, true);

        },


        /*
        |--------------------------------------------------------------------------
        | FETCH DATA WITH AJAX
        |--------------------------------------------------------------------------
        */

        async fetchData(page = 1) {

            if (this.requestController) {
                this.requestController.abort();
            }

            const controller = new AbortController();

            this.requestController = controller;

            const currentSequence = ++this.requestSequence;

            this.loadingTable = true;

            const form = document.getElementById('filterForm');

            const formData = new FormData(form);

            /*
             * البحث النصي يأتي من خاصية Livewire.
             *
             * لا نعتمد على selectedId لأن المطلوب هو
             * البحث الجزئي وليس اختيار منتج محدد.
             */

            const smartSearchComponent = document.querySelector(
                '[wire\\:key="admin-products-search"]'
            );

            const searchInput = smartSearchComponent?.querySelector(
                'input[wire\\:model\\.live\\.debounce\\.300ms="search"]'
            );

            formData.set(
                'search',
                searchInput?.value ?? ''
            );

            const params = new URLSearchParams(formData);

            params.set('page', page);

            try {

                const response = await fetch(
                    `{{ route('admin.products.index') }}?${params.toString()}`,
                    {

                        signal: controller.signal,

                        headers: {

                            'X-Requested-With': 'XMLHttpRequest',

                            'Accept': 'application/json'

                        }

                    }
                );

                if (!response.ok) {
                    throw new Error('تعذر تحميل المنتجات');
                }

                const data = await response.json();

                /*
                 * منع الطلب القديم من استبدال نتائج الطلب الأحدث.
                 */

                if (currentSequence !== this.requestSequence) {
                    return;
                }

                document.getElementById(
                    'table-container'
                ).innerHTML = data.html;

                this.updateStats(data.stats || {});

                this.chartData = data.chartData || {};

                this.renderCharts();

                this.bindPagination();

            } catch (err) {

                if (err.name !== 'AbortError') {

                    console.error(err);

                    window.dispatchEvent(
                        new CustomEvent('toast', {
                            detail: {

                                type: 'error',

                                message: 'حدث خطأ أثناء تحديث المنتجات'

                            }
                        })
                    );

                }

            } finally {

                if (currentSequence === this.requestSequence) {

                    this.loadingTable = false;

                }

            }

        },


        /*
        |--------------------------------------------------------------------------
        | PAGINATION
        |--------------------------------------------------------------------------
        */

        bindPagination() {

            document.querySelectorAll(
                '#table-container .pagination-container a, #table-container a[href*="page="]'
            ).forEach(link => {

                link.addEventListener('click', (e) => {

                    e.preventDefault();

                    const page = new URL(
                        link.href
                    ).searchParams.get('page');

                    if (!page) return;

                    this.fetchData(page);

                    window.scrollTo({

                        top: document.getElementById(
                            'table-container'
                        ).offsetTop - 100,

                        behavior: 'smooth'

                    });

                });

            });

        }

    };

}

</script>@endpush