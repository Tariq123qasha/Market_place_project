@extends('layouts.app')

@section('title', 'المنتجات المميزة')

@php
    /*
    |--------------------------------------------------------------------------
    | بطاقات الإحصائيات
    |--------------------------------------------------------------------------
    */

    $statItems = [
        [
            'id' => 'stat-total',
            'title' => 'إجمالي المميزة',
            'value' => $stats['total'] ?? 0,
            'icon' => 'fa-star',
            'color' => 'amber',
        ],
        [
            'id' => 'stat-active',
            'title' => 'نشطة',
            'value' => $stats['active'] ?? 0,
            'icon' => 'fa-check',
            'color' => 'emerald',
        ],
        [
            'id' => 'stat-inactive',
            'title' => 'معطلة',
            'value' => $stats['inactive'] ?? 0,
            'icon' => 'fa-pause',
            'color' => 'rose',
        ],
        [
            'id' => 'stat-views',
            'title' => 'المشاهدات',
            'value' => $stats['views'] ?? 0,
            'icon' => 'fa-eye',
            'color' => 'sky',
        ],
        [
            'id' => 'stat-orders',
            'title' => 'عدد الطلبات',
            'value' => $stats['orders'] ?? 0,
            'icon' => 'fa-shopping-bag',
            'color' => 'indigo',
        ],
        [
            'id' => 'stat-delivered-orders',
            'title' => 'الطلبات المسلّمة',
            'value' => $stats['delivered_orders'] ?? 0,
            'icon' => 'fa-box-open',
            'color' => 'teal',
        ],
        [
            'id' => 'stat-sold-quantity',
            'title' => 'الكميات المباعة',
            'value' => $stats['sold_quantity'] ?? 0,
            'icon' => 'fa-cubes',
            'color' => 'violet',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | المخططات
    |--------------------------------------------------------------------------
    */

    $chartItems = [
        [
            'id' => 'typeChart',
            'title' => 'توزيع أنواع التمييز',
            'height' => 'h-[280px]',
        ],
        [
            'id' => 'viewsChart',
            'title' => 'أعلى 5 منتجات من حيث المشاهدات',
            'height' => 'h-[280px]',
        ],
        [
            'id' => 'ordersChart',
            'title' => 'أعلى 5 منتجات من حيث عدد الطلبات',
            'height' => 'h-[300px]',
        ],
        [
            'id' => 'soldQuantityChart',
            'title' => 'أعلى 5 منتجات من حيث الكميات المباعة',
            'height' => 'h-[300px]',
        ],
    ];
@endphp


@section('content')

<div
    class="bg-slate-50/70 min-h-screen relative"
    x-data="featuredProductsPage()"
    x-init="init()"
>

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- =========================================================
             HEADER
        ========================================================== --}}

        <x-hero
            title="المنتجات المميزة"
            subtitle="إدارة المنتجات المميزة ومتابعة أدائها ومبيعاتها"
            icon="fa-star"
            color="amber"
            :count="$stats['total']"
            count-label="منتج مميز"
        >

            <x-slot:actions>

                <button
                    type="button"
                    onclick="openCreateModal()"
                    class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-amber-50 text-amber-700 font-bold text-xs sm:text-sm rounded-xl shadow-md hover:shadow-lg active:scale-95 transition-all"
                >

                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>

                    <span>إضافة منتج مميز</span>

                </button>

            </x-slot:actions>

        </x-hero>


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

            {{-- فلتر المنتج --}}

            <div class="relative z-50">

                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                    اسم المنتج
                </label>

                <livewire:smart-select
                    wire:key="featured-product-filter"
                    model="App\Models\FeaturedProduct"
                    name="search"
                    search-columns="product.name,product.sku"
                    label-column="product.name"
                    value-column="product_id"
                    with-relations="product"
                    placeholder="ابحث باسم المنتج أو الرمز..."
                    empty-label="كل المنتجات المميزة"
                    :limit="50"
                />

            </div>


            {{-- فلتر النوع --}}

            <div class="relative z-40">

                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                    النوع
                </label>

                <x-smart-select
                    name="type"
                    :items="[
                        ['id' => 'admin_featured', 'name' => 'إداري'],
                        ['id' => 'branch_paid', 'name' => 'مدفوع'],
                        ['id' => 'campaign', 'name' => 'حملة']
                    ]"
                    :selected-id="request('type')"
                    placeholder="كل الأنواع"
                    empty-label="كل الأنواع"
                />

            </div>


            {{-- فلتر الحالة --}}

            <div class="relative z-30">

                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                    الحالة
                </label>

                <x-smart-select
                    name="is_active"
                    :items="[
                        ['id' => '1', 'name' => 'نشط'],
                        ['id' => '0', 'name' => 'معطل']
                    ]"
                    :selected-id="request('is_active')"
                    placeholder="كل الحالات"
                    empty-label="كل الحالات"
                />

            </div>

        </x-filters>


        {{-- =========================================================
             TABLE
        ========================================================== --}}

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">

            <x-loading-overlay
                show="loadingTable"
                color="amber"
                message="جارٍ التحديث..."
            />

            <div id="table-container">

                @include('admin.featured-products._table', [
                    'featured' => $featured
                ])

            </div>

        </div>

    </div>


    {{-- =========================================================
         CREATE / EDIT MODAL
    ========================================================== --}}

    <div id="featuredModal" class="fixed inset-0 z-[100] hidden overflow-y-auto">

        <div class="flex items-center justify-center min-h-screen px-4 py-8">

            {{-- Overlay --}}

            <div
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
                onclick="closeModal()"
            ></div>


            {{-- Modal Content --}}

            <div class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-200/50">

                {{-- Modal Header --}}

                <div class="p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-3">

                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">

                        <i class="fas fa-star text-white text-sm"></i>

                    </div>

                    <h3 id="modalTitle" class="text-lg font-bold text-slate-900">
                        إضافة منتج مميز
                    </h3>

                </div>


                {{-- Form --}}

                <form
                    id="featuredForm"
                    method="POST"
                    action="{{ route('admin.featured-products.store') }}"
                    class="p-5 space-y-4"
                >

                    @csrf

                    <input
                        type="hidden"
                        name="_method"
                        id="formMethod"
                        value="POST"
                    >


                    {{-- المنتج --}}

                    <div class="relative z-[110]">

                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">

                            المنتج

                            <span class="text-rose-500">*</span>

                        </label>

                        <livewire:smart-select
                            wire:key="featured-product-modal"
                            model="App\Models\Product"
                            name="product_id"
                            search-columns="name,sku"
                            label-column="name"
                            placeholder="ابحث عن منتج بالاسم أو الرمز..."
                            empty-label="لم يتم اختيار منتج"
                        />

                    </div>


                    {{-- الشارة والترتيب --}}

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        <div>

                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                الشارة
                            </label>

                            <input
                                type="text"
                                name="featured_label"
                                id="featured_label"
                                placeholder="مثال: مميز"
                                class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 outline-none transition"
                            >

                        </div>


                        <div>

                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                الترتيب
                            </label>

                            <input
                                type="number"
                                name="position"
                                id="position"
                                value="0"
                                min="0"
                                class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 outline-none transition"
                            >

                        </div>

                    </div>


                    {{-- التواريخ --}}

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        <div>

                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                تاريخ البداية
                            </label>

                            <input
                                type="datetime-local"
                                name="starts_at"
                                id="starts_at"
                                dir="ltr"
                                class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 outline-none transition"
                            >

                        </div>


                        <div>

                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                تاريخ النهاية
                            </label>

                            <input
                                type="datetime-local"
                                name="expires_at"
                                id="expires_at"
                                dir="ltr"
                                class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 outline-none transition"
                            >

                        </div>

                    </div>


                    {{-- الحالة --}}

                    <div class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl">

                        <input
                            type="hidden"
                            name="is_active"
                            value="0"
                        >

                        <input
                            type="checkbox"
                            name="is_active"
                            id="is_active"
                            value="1"
                            class="w-5 h-5 rounded border-slate-300 text-amber-600 cursor-pointer"
                            checked
                        >

                        <label
                            for="is_active"
                            class="text-sm font-bold text-slate-700 cursor-pointer select-none"
                        >
                            نشط
                        </label>

                    </div>


                    {{-- الأزرار --}}

                    <div class="flex gap-3 pt-4 border-t border-slate-100">

                        <button
                            type="submit"
                            class="flex-1 min-h-[52px] px-6 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all"
                        >
                            حفظ
                        </button>

                        <button
                            type="button"
                            onclick="closeModal()"
                            class="min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all"
                        >
                            إلغاء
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

    // =========================================================
    // FEATURED PRODUCT ACTIONS
    // =========================================================

    window.FeaturedProductActions = {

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


        async destroy(id, url) {

            if (!confirm('إلغاء تمييز هذا المنتج؟')) {
                return;
            }

            try {

                const res = await fetch(url, {

                    method: 'DELETE',

                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }

                });

                const data = await res.json();

                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'حدث خطأ');
                }

                this.notify('success', data.message);

                window.dispatchEvent(
                    new CustomEvent('refresh-featured-products')
                );

            } catch (err) {

                this.notify('error', err.message);

            }

        }

    };


    // =========================================================
    // FEATURED PRODUCTS PAGE
    // =========================================================

    function featuredProductsPage() {

        return {

            loadingTable: false,

            stats: @json($stats),

            chartData: @json($chartData),

            typeChart: null,

            viewsChart: null,

            ordersChart: null,

            soldQuantityChart: null,

            resizeHandler: null,

            requestController: null,

            resettingFilters: false,


            // =================================================
            // INIT
            // =================================================

            init() {

                this.updateStats(this.stats);

                this.initCharts();

                this.bindPagination();


                // تحديث الجدول بعد الحذف

                window.addEventListener('refresh-featured-products', () => {
                    this.fetchData(1);
                });


                // استقبال تغيير Livewire SmartSelect

                window.addEventListener('smart-select-changed', (event) => {

                    if (event.detail.name === 'search') {

                        if (this.resettingFilters) {
                            return;
                        }

                        this.fetchData(1);

                    }

                });
// =================================================
// استقبال تغييرات SmartSelect
// =================================================

window.addEventListener('smartselect:change', (event) => {

    if (this.resettingFilters) {
        return;
    }

    const field = event.detail?.field;

    if (['type', 'is_active'].includes(field)) {
        this.fetchData(1);
    }

});

                // إعادة ضبط الفلاتر

                window.addEventListener('reset-filters', () => {

                    const filterForm = document.getElementById('filterForm');

                    if (!filterForm) {
                        return;
                    }

                    this.resettingFilters = true;

                    filterForm.reset();

                    if (window.Livewire) {

                        Livewire.dispatch('smart-select-reset', {
                            name: 'search'
                        });

                    }

                    filterForm.querySelectorAll('input[type="hidden"]').forEach(input => {

                        if (
                            input.name !== '_token' &&
                            input.name !== '_method'
                        ) {
                            input.value = '';
                        }

                    });

                    setTimeout(() => {

                        this.resettingFilters = false;

                        this.fetchData(1);

                    }, 150);

                });

            },


            // =================================================
            // UPDATE STATISTICS
            // =================================================

            updateStats(stats) {

                const fields = {

                    total: 'stat-total',

                    active: 'stat-active',

                    inactive: 'stat-inactive',

                    views: 'stat-views',

                    orders: 'stat-orders',

                    delivered_orders: 'stat-delivered-orders',

                    sold_quantity: 'stat-sold-quantity'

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


            // =================================================
            // INIT CHARTS
            // =================================================

            initCharts() {

                const chartConfigs = [

                    ['typeChart', 'typeChart'],

                    ['viewsChart', 'viewsChart'],

                    ['ordersChart', 'ordersChart'],

                    ['soldQuantityChart', 'soldQuantityChart']

                ];

                chartConfigs.forEach(([elementId, property]) => {

                    const element = document.getElementById(elementId);

                    if (element) {

                        this[property] = echarts.init(element);

                    }

                });


                this.renderCharts();


                // إعادة تحجيم المخططات عند تغيير حجم الشاشة

                this.resizeHandler = () => {

                    [
                        this.typeChart,
                        this.viewsChart,
                        this.ordersChart,
                        this.soldQuantityChart
                    ].forEach(chart => {

                        if (chart) {
                            chart.resize();
                        }

                    });

                };

                window.addEventListener('resize', this.resizeHandler);

            },


            // =================================================
            // RENDER TYPE CHART
            // =================================================

            renderTypeChart() {

                if (!this.typeChart) {
                    return;
                }

                const data = this.chartData.type || [];

                const total = data.reduce(
                    (sum, item) => sum + Number(item.value || 0),
                    0
                );

                this.typeChart.setOption({

                    animationDuration: 500,

                    tooltip: {
                        trigger: 'item',
                        formatter: '{b}: {c} ({d}%)'
                    },

                    legend: {
                        bottom: 0,
                        icon: 'circle',
                        textStyle: {
                            fontSize: 11
                        }
                    },

                    series: [{

                        type: 'pie',

                        radius: ['55%', '75%'],

                        center: ['50%', '43%'],

                        avoidLabelOverlap: true,

                        data: data,

                        label: {
                            show: false
                        },

                        emphasis: {
                            scale: true,
                            scaleSize: 8
                        }

                    }],

                    graphic: {

                        type: 'text',

                        left: 'center',

                        top: '38%',

                        style: {

                            text: total.toLocaleString('en-US'),

                            fontSize: 21,

                            fontWeight: 'bold',

                            fill: '#334155'

                        }

                    }

                }, true);

            },


            // =================================================
            // RENDER VIEWS CHART
            // =================================================

            renderViewsChart() {

                if (!this.viewsChart) {
                    return;
                }

                const data = this.chartData.views || [];

                this.renderHorizontalChart(
                    this.viewsChart,
                    data,
                    '#f59e0b',
                    'مشاهدة'
                );

            },


            // =================================================
            // RENDER ORDERS CHART
            // =================================================

            renderOrdersChart() {

                if (!this.ordersChart) {
                    return;
                }

                const data = this.chartData.orders || [];

                this.renderHorizontalChart(
                    this.ordersChart,
                    data,
                    '#6366f1',
                    'طلب'
                );

            },


            // =================================================
            // RENDER SOLD QUANTITY CHART
            // =================================================

            renderSoldQuantityChart() {

                if (!this.soldQuantityChart) {
                    return;
                }

                const data = this.chartData.sold_quantity || [];

                this.renderHorizontalChart(
                    this.soldQuantityChart,
                    data,
                    '#8b5cf6',
                    'قطعة'
                );

            },


            // =================================================
            // SHARED HORIZONTAL CHART
            // =================================================

            renderHorizontalChart(chart, data, color, unit) {

                if (!chart) {
                    return;
                }

                data = Array.isArray(data) ? data : [];

                if (data.length === 0) {

                    chart.setOption({

                        title: {

                            text: 'لا توجد بيانات لعرضها',

                            left: 'center',

                            top: 'middle',

                            textStyle: {

                                color: '#94a3b8',

                                fontSize: 13,

                                fontWeight: 'normal'

                            }

                        },

                        xAxis: {
                            show: false
                        },

                        yAxis: {
                            show: false
                        },

                        series: []

                    }, true);

                    return;
                }


                const names = data.map(item => item.name);

                const values = data.map(item => Number(item.value || 0));


                chart.setOption({

                    animationDuration: 500,

                    title: {
                        show: false
                    },

                    tooltip: {

                        trigger: 'axis',

                        axisPointer: {
                            type: 'shadow'
                        },

                        formatter: function (params) {

                            const item = params[0];

                            return `
                                <div style="font-weight:700;margin-bottom:5px">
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

                        left: 10,

                        right: 45,

                        bottom: 15,

                        top: 15,

                        containLabel: true

                    },

                    xAxis: {

                        type: 'value',

                        min: 0,

                        axisLabel: {
                            fontSize: 10,
                            color: '#94a3b8'
                        },

                        splitLine: {
                            lineStyle: {
                                color: '#f1f5f9'
                            }
                        }

                    },

                    yAxis: {

                        type: 'category',

                        inverse: true,

                        data: names,

                        axisLabel: {

                            fontSize: 10,

                            color: '#475569',

                            width: 110,

                            overflow: 'truncate'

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

                        showBackground: true,

                        backgroundStyle: {

                            color: '#f8fafc',

                            borderRadius: [0, 8, 8, 0]

                        },

                        itemStyle: {

                            color: color,

                            borderRadius: [0, 8, 8, 0]

                        },

                        label: {

                            show: true,

                            position: 'right',

                            formatter: function (params) {

                                return Number(params.value).toLocaleString('en-US');

                            },

                            color: '#334155',

                            fontWeight: 'bold',

                            fontSize: 11

                        }

                    }]

                }, true);

            },


            // =================================================
            // RENDER ALL CHARTS
            // =================================================

            renderCharts() {

                this.renderTypeChart();

                this.renderViewsChart();

                this.renderOrdersChart();

                this.renderSoldQuantityChart();

            },


            // =================================================
            // AJAX FETCH DATA
            // =================================================

            async fetchData(page = 1) {

                const form = document.getElementById('filterForm');

                if (!form) {
                    return;
                }

                // إلغاء الطلب السابق عند تغيير الفلاتر بسرعة

                if (this.requestController) {
                    this.requestController.abort();
                }

                this.requestController = new AbortController();

                this.loadingTable = true;

                const params = new URLSearchParams(
                    new FormData(form)
                );

                params.set('page', page);


                try {

                    const response = await fetch(
                        `{{ route('admin.featured-products.index') }}?${params.toString()}`,
                        {

                            headers: {

                                'X-Requested-With': 'XMLHttpRequest',

                                'Accept': 'application/json'

                            },

                            signal: this.requestController.signal

                        }
                    );


                    if (!response.ok) {
                        throw new Error('تعذر تحميل البيانات');
                    }


                    const data = await response.json();


                    // تحديث الجدول

                    const tableContainer = document.getElementById('table-container');

                    if (tableContainer) {
                        tableContainer.innerHTML = data.html;
                    }


                    // تحديث البطاقات

                    this.stats = data.stats || {};

                    this.updateStats(this.stats);


                    // تحديث جميع المخططات

                    this.chartData = data.chartData || {};

                    this.renderCharts();


                    // إعادة ربط الترقيم

                    this.bindPagination();


                } catch (error) {

                    if (error.name !== 'AbortError') {

                        console.error(error);

                        window.dispatchEvent(
                            new CustomEvent('toast', {
                                detail: {
                                    type: 'error',
                                    message: 'تعذر تحديث بيانات المنتجات المميزة'
                                }
                            })
                        );

                    }

                } finally {

                    this.loadingTable = false;

                }

            },


            // =================================================
            // PAGINATION
            // =================================================

            bindPagination() {

                document.querySelectorAll(
                    '#table-container .pagination-container a, #table-container a[href*="page="]'
                ).forEach(link => {

                    link.addEventListener('click', (event) => {

                        event.preventDefault();

                        const page = new URL(
                            link.href
                        ).searchParams.get('page') || 1;


                        this.fetchData(page);


                        window.scrollTo({

                            top: document.getElementById('table-container').offsetTop - 100,

                            behavior: 'smooth'

                        });

                    });

                });

            }

        };

    }


    // =========================================================
    // CREATE MODAL
    // =========================================================

    function openCreateModal() {

        document.getElementById('modalTitle').textContent =
            'إضافة منتج مميز';

        document.getElementById('formMethod').value = 'POST';

        document.getElementById('featuredForm').action =
            '{{ route('admin.featured-products.store') }}';

        document.getElementById('featured_label').value = '';

        document.getElementById('position').value = 0;

        document.getElementById('starts_at').value = '';

        document.getElementById('expires_at').value = '';

        document.getElementById('is_active').checked = true;


        if (window.Livewire) {

            Livewire.dispatch('smart-select-reset', {
                name: 'product_id'
            });

        }


        document.getElementById('featuredModal').classList.remove('hidden');

    }


    // =========================================================
    // EDIT MODAL
    // =========================================================

    function openEditModal(id) {

        fetch(`/admin/featured-products/${id}/edit`)

            .then(response => {

                if (!response.ok) {
                    throw new Error('تعذر تحميل البيانات');
                }

                return response.json();

            })

            .then(data => {

                document.getElementById('modalTitle').textContent =
                    'تعديل منتج مميز';

                document.getElementById('formMethod').value = 'PUT';

                document.getElementById('featuredForm').action =
                    `/admin/featured-products/${id}`;

                document.getElementById('featured_label').value =
                    data.featured_label || '';

                document.getElementById('position').value =
                    data.position ?? 0;

                document.getElementById('starts_at').value =
                    data.starts_at || '';

                document.getElementById('expires_at').value =
                    data.expires_at || '';

                document.getElementById('is_active').checked =
                    !!data.is_active;


                if (window.Livewire) {

                    Livewire.dispatch('smart-select-set', {

                        name: 'product_id',

                        selectedId: data.product_id

                    });

                }


                document.getElementById('featuredModal').classList.remove('hidden');

            })

            .catch(error => {

                console.error(error);

                alert('حدث خطأ أثناء تحميل البيانات');

            });

    }


    // =========================================================
    // CLOSE MODAL
    // =========================================================

    function closeModal() {

        document.getElementById('featuredModal').classList.add('hidden');

    }

</script>

@endpush