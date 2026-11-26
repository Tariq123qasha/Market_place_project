@extends('layouts.app')

@section('title', 'إدارة العملاء')

@php
    $stats = array_merge([
        'total'     => 0,
        'active'    => 0,
        'suspended' => 0,
        'new'       => 0,
    ], $stats ?? []);

    $statusStats = $statusStats ?? [];
    $registrationStats = $registrationStats ?? [];

    $statItems = [
        [
            'id' => 'customer-stat-total',
            'title' => 'إجمالي العملاء',
            'value' => $stats['total'],
            'icon' => 'fa-users',
            'color' => 'indigo',
        ],
        [
            'id' => 'customer-stat-active',
            'title' => 'العملاء النشطون',
            'value' => $stats['active'],
            'icon' => 'fa-user-check',
            'color' => 'emerald',
        ],
        [
            'id' => 'customer-stat-suspended',
            'title' => 'العملاء المعلقون',
            'value' => $stats['suspended'],
            'icon' => 'fa-user-slash',
            'color' => 'amber',
        ],
        [
            'id' => 'customer-stat-new',
            'title' => 'العملاء الجدد',
            'value' => $stats['new'],
            'icon' => 'fa-user-plus',
            'color' => 'blue',
        ],
    ];

    $chartItems = [
        [
            'id' => 'customerStatusChart',
            'title' => 'توزيع العملاء حسب الحالة',
            'height' => 'h-[320px]',
        ],
        [
            'id' => 'customerRegistrationChart',
            'title' => 'تسجيل العملاء',
            'height' => 'h-[320px]',
        ],
    ];
@endphp


@section('content')

<div
    class="bg-slate-50/70 min-h-screen relative"
    x-data="customerIndex()"
    x-init="init()"
    @reset-customer-filters.window="resetFilters()"
    @smart-select-changed.window="handleSmartSelectChange($event)"
>

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-5 sm:space-y-7">


        {{-- =====================================================
             HERO
        ====================================================== --}}

        <x-hero
            title="إدارة العملاء"
            subtitle="إدارة حسابات العملاء ومتابعة حالاتهم ونشاطهم"
            icon="fa-users"
            color="indigo"
            :action-url="route('admin.customers.index')"
            action-label="قائمة العملاء"
            action-icon="fa-users"
            :count="$stats['total']"
            count-label="عميل"
        />


        {{-- =====================================================
             STATISTICS
        ====================================================== --}}

        <section>
            <x-stats-grid :items="$statItems" />
        </section>


        {{-- =====================================================
             CHARTS
        ====================================================== --}}

        <section>
            <x-charts-grid :items="$chartItems" />
        </section>


        {{-- =====================================================
             FILTERS
        ====================================================== --}}

        <section>

            <x-filters
                id="customerFilterForm"
                resetEvent="reset-customer-filters"
                @submit.prevent="fetchData()"
            >

                {{-- حالة العميل --}}
                <div class="relative z-50">

                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                        حالة العميل
                    </label>

                    <x-smart-select
                        name="status"
                        :items="[
                            ['id' => 'active', 'name' => 'نشط'],
                            ['id' => 'suspended', 'name' => 'معلق'],
                        ]"
                        placeholder="كل الحالات"
                        emptyLabel="كل الحالات"
                    />

                </div>


                {{-- البحث عن العميل باستخدام Livewire --}}
                <div class="relative z-40">

                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
                        البحث عن عميل
                    </label>

                    <livewire:smart-select
                        model="App\Models\User"
                        name="customer_search"
                        searchColumns="first_name,last_name,email,phone"
                        labelColumn="full_name"
                        placeholder="ابحث بالاسم الكامل أو البريد أو الهاتف..."
                        emptyLabel="كل العملاء"
                        :filterColumn="'user_type'"
                        filterValue="customer"
                        :limit="30"
                        wire:key="customer-smart-select"
                    />

                </div>

            </x-filters>

        </section>


        {{-- =====================================================
             CUSTOMERS TABLE
        ====================================================== --}}

        <section
            id="customerTableContainer"
            class="bg-white rounded-2xl md:rounded-3xl
                   border border-slate-200/70 shadow-sm
                   relative overflow-hidden min-h-[400px]"
            :aria-busy="loading"
        >

            {{-- Loading Overlay --}}
            <div
                x-show="loading"
                x-cloak
                x-transition.opacity
                class="absolute inset-0 bg-white/70 backdrop-blur-sm
                       z-30 flex items-center justify-center"
            >

                <div class="flex flex-col items-center gap-3">

                    <div
                        class="w-10 h-10 border-4 border-indigo-200
                               border-t-indigo-600 rounded-full animate-spin"
                    ></div>

                    <span class="text-xs font-bold text-indigo-600">
                        جارٍ تحديث البيانات...
                    </span>

                </div>

            </div>


            {{-- Table Content --}}
            <div id="customerTableContent">

                @include('admin.customers._table', [
                    'customers' => $customers,
                ])

            </div>

        </section>

    </div>


    {{-- =====================================================
         SUSPEND CUSTOMER MODAL
    ====================================================== --}}

    <div
        x-show="suspendModal.open"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[100] flex items-center justify-center
               bg-slate-950/60 backdrop-blur-sm p-3"
        @keydown.escape.window="closeSuspendModal()"
    >

        <div
            x-show="suspendModal.open"
            x-transition
            @click.outside="closeSuspendModal()"
            class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden"
        >

            {{-- Modal Header --}}
            <div class="p-5 border-b border-slate-100 flex items-center gap-3">

                <div class="w-11 h-11 rounded-xl bg-orange-50
                            flex items-center justify-center shrink-0">

                    <i class="fas fa-user-slash text-orange-600 text-lg"></i>

                </div>

                <div>

                    <h3 class="font-bold text-slate-900">
                        تعليق حساب العميل
                    </h3>

                    <p class="text-xs text-slate-500 mt-1">
                        يرجى توضيح سبب تعليق الحساب.
                    </p>

                </div>

            </div>


            {{-- Modal Body --}}
            <div class="p-5 space-y-3">

                <label class="block text-xs font-bold text-slate-700">
                    سبب التعليق
                </label>

                <textarea
                    x-model="suspendModal.reason"
                    rows="4"
                    maxlength="500"
                    placeholder="اكتب سبب تعليق حساب العميل..."
                    class="w-full rounded-xl border border-slate-200
                           bg-slate-50 p-3 text-sm outline-none
                           focus:border-orange-400 focus:ring-4
                           focus:ring-orange-50 transition resize-none"
                ></textarea>


                <div class="flex justify-between items-center">

                    <span class="text-[10px] text-slate-400">
                        الحد الأقصى 500 حرف
                    </span>

                    <span
                        class="text-[10px] text-slate-400 tabular-nums"
                        x-text="suspendModal.reason.length + '/500'"
                    ></span>

                </div>


                <p
                    x-show="suspendModal.error"
                    x-cloak
                    x-text="suspendModal.error"
                    class="text-xs text-red-600"
                ></p>

            </div>


            {{-- Modal Actions --}}
            <div class="p-5 pt-0 flex items-center gap-2">

                <button
                    type="button"
                    @click="submitSuspend()"
                    :disabled="actionLoading || !suspendModal.reason.trim()"
                    class="flex-1 min-h-[44px] rounded-xl
                           bg-orange-600 hover:bg-orange-700
                           disabled:opacity-50 disabled:cursor-not-allowed
                           text-white text-xs font-bold transition"
                >

                    <span x-show="!actionLoading">
                        <i class="fas fa-ban ml-1"></i>
                        تأكيد التعليق
                    </span>

                    <span x-show="actionLoading" x-cloak>
                        <i class="fas fa-spinner fa-spin ml-1"></i>
                        جارٍ التنفيذ...
                    </span>

                </button>


                <button
                    type="button"
                    @click="closeSuspendModal()"
                    :disabled="actionLoading"
                    class="min-h-[44px] px-5 rounded-xl
                           bg-slate-100 hover:bg-slate-200
                           disabled:opacity-50
                           text-slate-700 text-xs font-bold transition"
                >
                    إلغاء
                </button>

            </div>

        </div>

    </div>


    {{-- Toast --}}
    <x-toast />

</div>

@endsection



{{-- =========================================================
     STYLES
========================================================= --}}

@push('styles')

<style>

    [x-cloak] {
        display: none !important;
    }

    #customerTableContainer {
        min-width: 0;
    }

    .customer-action {
        cursor: pointer;
    }

    .customer-action:disabled {
        cursor: wait;
        opacity: .55;
    }

    .customer-chart-empty {
        display: flex;
        height: 100%;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        font-size: 13px;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

</style>

@endpush



{{-- =========================================================
     SCRIPTS
========================================================= --}}

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>

<script>

document.addEventListener('alpine:init', () => {

    Alpine.data('customerIndex', () => ({

        /*
        |--------------------------------------------------------------------------
        | State
        |--------------------------------------------------------------------------
        */

        loading: false,

        actionLoading: false,

        customerSearch: '',

        charts: {
            status: null,
            registration: null,
        },

        chartObserver: null,

        abortController: null,

        initialized: false,

        suspendModal: {
            open: false,
            url: '',
            reason: '',
            error: '',
        },

        urls: {
            index: @json(route('admin.customers.index')),
        },

        stats: @json($stats),

        statusStats: @json($statusStats),

        registrationStats: @json($registrationStats),

        csrfToken:
            document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value
            || '',


        /*
        |--------------------------------------------------------------------------
        | Initialization
        |--------------------------------------------------------------------------
        */

        init() {

            if (this.initialized) return;

            this.initialized = true;

            this.$nextTick(() => {

                this.animateStats();

                this.initCharts();

                this.renderCharts();

            });

            this.bindFilterEvents();

            this.bindTableEvents();

            window.addEventListener('resize', () => {
                this.resizeCharts();
            });

        },


        /*
        |--------------------------------------------------------------------------
        | Livewire SmartSelect Events
        |--------------------------------------------------------------------------
        */

        handleSmartSelectChange(event) {

            const detail = event.detail || {};

            /*
             * البحث عن العميل
             *
             * القيمة المرسلة من Livewire هي الاسم الكامل.
             */

            if (detail.name === 'customer_search') {

                this.customerSearch = detail.value || '';

                this.fetchData();

                return;
            }


            /*
             * فلتر حالة العميل
             */

            if (detail.name === 'status') {

                this.fetchData();

            }

        },


        /*
        |--------------------------------------------------------------------------
        | Statistics Animation
        |--------------------------------------------------------------------------
        */

        animateStats() {

            const elements = document.querySelectorAll(
                '[data-value]'
            );

            elements.forEach(element => {

                const target = Number(element.dataset.value) || 0;

                const duration = 350;

                let startTime = null;

                const step = timestamp => {

                    if (!startTime) {
                        startTime = timestamp;
                    }

                    const progress = Math.min(
                        (timestamp - startTime) / duration,
                        1
                    );

                    const currentValue = Math.floor(
                        progress * target
                    );

                    element.textContent = currentValue.toLocaleString('en-US');

                    if (progress < 1) {

                        requestAnimationFrame(step);

                    } else {

                        element.textContent = target.toLocaleString('en-US');

                    }

                };

                requestAnimationFrame(step);

            });

        },


        /*
        |--------------------------------------------------------------------------
        | Update Statistics
        |--------------------------------------------------------------------------
        */

        updateStats(stats = {}) {

            this.stats = stats;

            const fields = {

                total: 'customer-stat-total',

                active: 'customer-stat-active',

                suspended: 'customer-stat-suspended',

                new: 'customer-stat-new',

            };

            Object.entries(fields).forEach(([key, id]) => {

                const element = document.getElementById(id);

                if (!element) return;

                element.dataset.value = Number(stats[key] ?? 0);

            });

            this.$nextTick(() => {
                this.animateStats();
            });

        },


        /*
        |--------------------------------------------------------------------------
        | Initialize Charts
        |--------------------------------------------------------------------------
        */

        initCharts() {

            if (typeof echarts === 'undefined') {

                console.error('ECharts لم يتم تحميلها.');

                return;

            }

            const statusElement = document.getElementById(
                'customerStatusChart'
            );

            const registrationElement = document.getElementById(
                'customerRegistrationChart'
            );


            if (statusElement) {

                this.charts.status =
                    echarts.getInstanceByDom(statusElement)
                    || echarts.init(statusElement);

            }


            if (registrationElement) {

                this.charts.registration =
                    echarts.getInstanceByDom(registrationElement)
                    || echarts.init(registrationElement);

            }


            if (typeof ResizeObserver !== 'undefined') {

                this.chartObserver = new ResizeObserver(() => {

                    this.resizeCharts();

                });

                if (statusElement) {
                    this.chartObserver.observe(statusElement);
                }

                if (registrationElement) {
                    this.chartObserver.observe(registrationElement);
                }

            }

        },


        /*
        |--------------------------------------------------------------------------
        | Render All Charts
        |--------------------------------------------------------------------------
        */

        renderCharts() {

            this.renderStatusChart();

            this.renderRegistrationChart();

        },


        /*
        |--------------------------------------------------------------------------
        | Customer Status Chart
        |--------------------------------------------------------------------------
        */

        renderStatusChart() {

            const chart = this.charts.status;

            if (!chart) return;

            const rows = this.normalizeChartData(
                this.statusStats
            );

            chart.setOption({

                tooltip: {
                    trigger: 'item',
                    formatter: '{b}: {c} ({d}%)',
                },

                legend: {

                    bottom: 0,

                    icon: 'circle',

                    textStyle: {
                        fontFamily: 'Tahoma',
                        fontSize: 12,
                        color: '#64748b',
                    },

                },

                series: [{

                    type: 'pie',

                    radius: ['48%', '72%'],

                    center: ['50%', '43%'],

                    avoidLabelOverlap: true,

                    itemStyle: {

                        borderRadius: 8,

                        borderColor: '#fff',

                        borderWidth: 3,

                    },

                    label: {

                        show: true,

                        formatter: '{b}\n{c}',

                        fontSize: 12,

                    },

                    data: rows,

                }],

                graphic: rows.length ? [] : [{

                    type: 'text',

                    left: 'center',

                    top: 'middle',

                    style: {

                        text: 'لا توجد بيانات لعرضها',

                        fill: '#94a3b8',

                        fontSize: 13,

                    },

                }],

            }, true);

        },


        /*
        |--------------------------------------------------------------------------
        | Customer Registration Chart
        |--------------------------------------------------------------------------
        */

        renderRegistrationChart() {

            const chart = this.charts.registration;

            if (!chart) return;

            const data = Array.isArray(this.registrationStats)
                ? this.registrationStats
                : [];

            const categories = data.map(item =>
                item.label ?? item.date ?? ''
            );

            const values = data.map(item =>
                Number(item.total ?? item.value ?? 0)
            );

            chart.setOption({

                tooltip: {

                    trigger: 'axis',

                    backgroundColor: 'rgba(15, 23, 42, 0.9)',

                    borderWidth: 0,

                    textStyle: {

                        color: '#fff',

                        fontFamily: 'Tahoma',

                    },

                },

                grid: {

                    left: 35,

                    right: 20,

                    bottom: 45,

                    top: 35,

                    containLabel: true,

                },

                xAxis: {

                    type: 'category',

                    boundaryGap: true,

                    data: categories,

                    axisLabel: {

                        fontFamily: 'Tahoma',

                        fontSize: 11,

                        color: '#64748b',

                        interval: 0,

                        rotate: categories.length > 7 ? 30 : 0,

                    },

                    axisLine: {

                        lineStyle: {
                            color: '#e2e8f0',
                        },

                    },

                    axisTick: {
                        show: false,
                    },

                },

                yAxis: {

                    type: 'value',

                    minInterval: 1,

                    min: 0,

                    splitLine: {

                        lineStyle: {
                            color: '#f1f5f9',
                            type: 'dashed',
                        },

                    },

                    axisLabel: {

                        fontFamily: 'Tahoma',

                        fontSize: 11,

                        color: '#64748b',

                    },

                },

                series: [{

                    name: 'العملاء الجدد',

                    type: 'bar',

                    barMaxWidth: 30,

                    data: values,

                    showBackground: true,

                    backgroundStyle: {

                        color: '#f1f5f9',

                        borderRadius: [6, 6, 0, 0],

                    },

                    itemStyle: {

                        color: '#6366f1',

                        borderRadius: [6, 6, 0, 0],

                    },

                    label: {

                        show: true,

                        position: 'top',

                        color: '#64748b',

                        fontSize: 11,

                    },

                }],

                graphic: data.length ? [] : [{

                    type: 'text',

                    left: 'center',

                    top: 'middle',

                    style: {

                        text: 'لا توجد بيانات لعرضها',

                        fill: '#94a3b8',

                        fontSize: 13,

                    },

                }],

            }, true);

        },


        /*
        |--------------------------------------------------------------------------
        | Normalize Chart Data
        |--------------------------------------------------------------------------
        */

        normalizeChartData(data) {

            if (!Array.isArray(data)) {

                data = Object.entries(data || {}).map(
                    ([name, value]) => ({
                        name,
                        value,
                    })
                );

            }

            return data.map((item, index) => {

                if (Array.isArray(item)) {

                    return {

                        name: String(
                            item[0] ?? `عنصر ${index + 1}`
                        ),

                        value: Number(item[1] ?? 0),

                    };

                }

                return {

                    name: String(
                        item.name ??
                        item.label ??
                        item.status ??
                        `عنصر ${index + 1}`
                    ),

                    value: Number(
                        item.value ??
                        item.count ??
                        item.total ??
                        0
                    ),

                };

            }).filter(item => Number.isFinite(item.value));

        },


        /*
        |--------------------------------------------------------------------------
        | Resize Charts
        |--------------------------------------------------------------------------
        */

        resizeCharts() {

            Object.values(this.charts).forEach(chart => {

                if (chart) {
                    chart.resize();
                }

            });

        },


        /*
        |--------------------------------------------------------------------------
        | Filter Events
        |--------------------------------------------------------------------------
        */
bindFilterEvents() {

    const form = document.getElementById('customerFilterForm');

    if (!form) return;

    // استقبال تغيير الحالة من x-smart-select
    form.addEventListener('smartselect:change', (event) => {

        if (event.target.closest('[data-ss-name="status"]')) {
            this.fetchData();
        }

    });

    form.addEventListener('submit', event => {

        event.preventDefault();

        this.fetchData();

    });

},


        /*
        |--------------------------------------------------------------------------
        | Get Filters
        |--------------------------------------------------------------------------
        */

        getFilterParams() {

            const form = document.getElementById(
                'customerFilterForm'
            );

            const params = new URLSearchParams();


            /*
             * البحث بالاسم الكامل أو البريد أو الهاتف
             */

            if (this.customerSearch.trim()) {

                params.set(
                    'search',
                    this.customerSearch.trim()
                );

            }


            /*
             * حالة العميل
             */

            const status = form?.querySelector(
                '[name="status"]'
            );

            if (status && status.value !== '') {

                params.set(
                    'status',
                    status.value
                );

            }

            return params;

        },


        /*
        |--------------------------------------------------------------------------
        | Reset Filters
        |--------------------------------------------------------------------------
        */

        resetFilters() {

            const form = document.getElementById(
                'customerFilterForm'
            );

            if (form) {
                form.reset();
            }

            this.customerSearch = '';

            /*
             * إرسال حدث مسح البحث إلى مكوّن Livewire.
             * يحتاج المكوّن إلى مستمع لهذا الحدث إذا أردت
             * مسح الاختيار داخله أيضاً.
             */

            if (window.Livewire) {

                window.Livewire.dispatch(
                    'reset-customer-smart-select'
                );

            }

            this.fetchData();

        },


        /*
        |--------------------------------------------------------------------------
        | AJAX Fetch
        |--------------------------------------------------------------------------
        */

        async fetchData(url = null) {

            /*
             * إلغاء الطلب السابق لمنع تداخل النتائج
             */

            if (this.abortController) {

                this.abortController.abort();

            }

            const controller = new AbortController();

            this.abortController = controller;

            this.loading = true;


            try {

                const requestUrl = new URL(
                    url || this.urls.index,
                    window.location.origin
                );


                /*
                 * عند التصفية نرسل جميع الفلاتر.
                 * أما عند الانتقال بين الصفحات فنحافظ على
                 * معاملات رابط الترقيم.
                 */

                if (!url) {

                    const params = this.getFilterParams();

                    params.forEach((value, key) => {

                        requestUrl.searchParams.set(key, value);

                    });

                }


                requestUrl.searchParams.set('ajax', '1');


                const response = await fetch(requestUrl, {

                    method: 'GET',

                    headers: {

                        'Accept': 'application/json',

                        'X-Requested-With': 'XMLHttpRequest',

                    },

                    credentials: 'same-origin',

                    signal: controller.signal,

                });


                if (!response.ok) {

                    throw new Error(
                        `HTTP ${response.status}`
                    );

                }


                const data = await response.json();


                /*
                 * تجاهل نتيجة طلب قديم
                 */

                if (controller !== this.abortController) {
                    return;
                }


                /*
                 * تحديث الجدول
                 */

                if (data.html !== undefined) {

                    const tableContent = document.getElementById(
                        'customerTableContent'
                    );

                    if (tableContent) {

                        tableContent.innerHTML = data.html;

                    }

                }


                /*
                 * تحديث الإحصائيات
                 */

                if (data.stats) {

                    this.updateStats(data.stats);

                }


                /*
                 * تحديث بيانات مخطط الحالات
                 */

                if (data.statusStats !== undefined) {

                    this.statusStats = data.statusStats;

                }


                /*
                 * تحديث بيانات مخطط التسجيل
                 */

                if (data.registrationStats !== undefined) {

                    this.registrationStats = data.registrationStats;

                }


                /*
                 * إعادة رسم المخططات
                 */

                this.$nextTick(() => {

                    this.renderCharts();

                    this.resizeCharts();

                });


                /*
                 * تحديث عنوان الصفحة دون إعادة تحميلها
                 */

                const cleanUrl = new URL(requestUrl);

                cleanUrl.searchParams.delete('ajax');

                window.history.replaceState(
                    {},
                    '',
                    cleanUrl.pathname + cleanUrl.search
                );


            } catch (error) {

                if (error.name === 'AbortError') {
                    return;
                }

                console.error(
                    'Customer fetch error:',
                    error
                );

                this.notify(
                    'تعذر تحميل بيانات العملاء. حاول مرة أخرى.',
                    'error'
                );


            } finally {

                if (controller === this.abortController) {

                    this.loading = false;

                }

            }

        },


        /*
        |--------------------------------------------------------------------------
        | Table Event Delegation
        |--------------------------------------------------------------------------
        */

        bindTableEvents() {

            const container = document.getElementById(
                'customerTableContainer'
            );

            if (!container) return;


            /*
             * استخدام Event Delegation حتى تستمر الأزرار
             * في العمل بعد استبدال الجدول عبر AJAX.
             */

            container.addEventListener('click', event => {


                /*
                 * أزرار تعليق العميل وإعادة تفعيله
                 */

                const statusButton = event.target.closest(
                    '[data-customer-toggle]'
                );

                if (statusButton) {

                    event.preventDefault();

                    if (statusButton.disabled) {
                        return;
                    }

                    const action = statusButton.dataset.action;

                    const url = statusButton.dataset.url;


                    if (
                        !url ||
                        !['suspend', 'reactivate'].includes(action)
                    ) {

                        this.notify(
                            'بيانات الإجراء غير صحيحة.',
                            'error'
                        );

                        return;

                    }


                    if (action === 'suspend') {

                        this.openSuspendModal(url);

                    } else {

                        this.reactivateCustomer(url);

                    }

                    return;

                }


                /*
                 * Pagination
                 */

                const paginationLink = event.target.closest(
                    '.pagination-container a'
                );

                if (paginationLink) {

                    event.preventDefault();

                    this.fetchData(
                        paginationLink.href
                    );

                }

            });

        },


        /*
        |--------------------------------------------------------------------------
        | Open Suspend Modal
        |--------------------------------------------------------------------------
        */

        openSuspendModal(url) {

            this.suspendModal = {

                open: true,

                url: url,

                reason: '',

                error: '',

            };

        },


        /*
        |--------------------------------------------------------------------------
        | Close Suspend Modal
        |--------------------------------------------------------------------------
        */

        closeSuspendModal() {

            if (this.actionLoading) {
                return;
            }

            this.suspendModal.open = false;

            this.suspendModal.reason = '';

            this.suspendModal.error = '';

        },


        /*
        |--------------------------------------------------------------------------
        | Submit Suspend
        |--------------------------------------------------------------------------
        */

        async submitSuspend() {

            const reason = this.suspendModal.reason.trim();


            if (!reason) {

                this.suspendModal.error =
                    'يرجى كتابة سبب تعليق الحساب.';

                return;

            }


            if (reason.length > 500) {

                this.suspendModal.error =
                    'سبب التعليق يجب ألا يتجاوز 500 حرف.';

                return;

            }


            const url = this.suspendModal.url;


            const success = await this.sendStatusRequest(
                url,
                'suspend',
                { reason }
            );


            if (success) {

                this.suspendModal.open = false;

                this.suspendModal.reason = '';

                this.suspendModal.error = '';

            }

        },


        /*
        |--------------------------------------------------------------------------
        | Reactivate Customer
        |--------------------------------------------------------------------------
        */

        async reactivateCustomer(url) {

            if (!confirm('هل تريد إعادة تنشيط حساب هذا العميل؟')) {
                return;
            }

            await this.sendStatusRequest(
                url,
                'reactivate'
            );

        },


        /*
        |--------------------------------------------------------------------------
        | Send Status Request
        |--------------------------------------------------------------------------
        */

        async sendStatusRequest(url, action, payload = {}) {

            if (this.actionLoading) {
                return false;
            }

            this.actionLoading = true;


            try {

                const response = await fetch(url, {

                    method: 'POST',

                    headers: {

                        'Accept': 'application/json',

                        'Content-Type': 'application/json',

                        'X-Requested-With': 'XMLHttpRequest',

                        'X-CSRF-TOKEN': this.csrfToken,

                    },

                    credentials: 'same-origin',

                    body: JSON.stringify(payload),

                });


                const data = await response.json().catch(
                    () => ({})
                );


                /*
                 * معالجة أخطاء التحقق
                 */

                if (!response.ok) {

                    if (response.status === 422) {

                        const firstError = Object.values(
                            data.errors || {}
                        ).flat()[0];


                        if (action === 'suspend') {

                            this.suspendModal.error =
                                firstError ||
                                data.message ||
                                'يرجى مراجعة البيانات.';

                        } else {

                            this.notify(
                                firstError ||
                                data.message ||
                                'تعذر تنفيذ العملية.',
                                'error'
                            );

                        }

                        return false;

                    }


                    if (response.status === 419) {

                        throw new Error(
                            'انتهت جلسة العمل. حدّث الصفحة ثم حاول مرة أخرى.'
                        );

                    }


                    throw new Error(
                        data.message || `HTTP ${response.status}`
                    );

                }


                /*
                 * إشعار النجاح
                 */

                this.notify(

                    data.message || (

                        action === 'suspend'
                            ? 'تم تعليق حساب العميل بنجاح.'
                            : 'تمت إعادة تنشيط حساب العميل بنجاح.'

                    ),

                    'success'

                );


                /*
                 * تحديث الجدول والإحصائيات والمخططات
                 */

                await this.fetchData();

                return true;


            } catch (error) {

                console.error(
                    'Customer status error:',
                    error
                );

                this.notify(
                    error.message ||
                    'حدث خطأ أثناء تحديث حالة العميل.',
                    'error'
                );

                return false;


            } finally {

                this.actionLoading = false;

            }

        },


        /*
        |--------------------------------------------------------------------------
        | Notifications
        |--------------------------------------------------------------------------
        */

        notify(message, type = 'success') {

            window.dispatchEvent(

                new CustomEvent('toast', {

                    detail: {

                        message,

                        type,

                    },

                })

            );

        },


    }));

});

</script>

@endpush