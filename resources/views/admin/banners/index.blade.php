{{-- resources/views/admin/banners/index.blade.php --}}
@extends('layouts.app')

@section('title', 'إدارة البنرات')

@php
    $placementLabels = [
        'home_hero'      => 'البنر الرئيسي',
        'home_secondary' => 'بنر ثانوي',
        'sidebar'        => 'الشريط الجانبي',
        'footer'         => 'أسفل الصفحة',
    ];

    $stats = array_merge([  
        'total'       => 0,  
        'active'      => 0,  
        'inactive'    => 0,  
        'impressions' => 0,  
        'clicks'      => 0,  
    ], $stats ?? []);  

    $placementStats = $placementStats ?? [];  
    $performanceStats = $performanceStats ?? [];  

    // 1. تعريف مصفوفة الإحصائيات
    $statItems = [
        ['id' => 'banner-stat-total',       'title' => 'إجمالي البنرات',   'value' => $stats['total'],       'icon' => 'fa-images',        'color' => 'indigo'],
        ['id' => 'banner-stat-active',      'title' => 'البنرات النشطة',   'value' => $stats['active'],      'icon' => 'fa-check-circle',  'color' => 'emerald'],
        ['id' => 'banner-stat-inactive',    'title' => 'البنرات المتوقفة', 'value' => $stats['inactive'],    'icon' => 'fa-pause-circle',  'color' => 'amber'],
        ['id' => 'banner-stat-impressions', 'title' => 'مرات الظهور',      'value' => $stats['impressions'], 'icon' => 'fa-eye',           'color' => 'blue'],
        ['id' => 'banner-stat-clicks',      'title' => 'مرات النقر',       'value' => $stats['clicks'],      'icon' => 'fa-mouse-pointer', 'color' => 'violet'],
    ];

    // 2. تعريف مصفوفة المخططات
    $chartItems = [
        ['id' => 'bannerPlacementChart',   'title' => 'توزيع البنرات حسب الموقع', 'height' => 'h-[320px]'],
        ['id' => 'bannerPerformanceChart', 'title' => 'أداء البنرات',             'height' => 'h-[320px]'],
    ];
@endphp

@section('content')

<div class="bg-slate-50/70 min-h-screen relative" 
     x-data="bannerIndex()"  
     x-init="init()"  
     @reset-banner-filters.window="resetFilters()">  

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. Hero (المكون العام) --}}
        <x-hero 
            title="إدارة البنرات"
            subtitle="إدارة البنرات الإعلانية ومتابعة الأداء والإحصائيات"
            icon="fa-images"
            color="indigo"
            :action-url="route('admin.banners.create')"
            action-label="إضافة بنر جديد"
            action-icon="fa-plus"
            :count="$stats['total']"
            count-label="بنر"
        />

        {{-- 2. Stats (تمرير المصفوفة) --}}
        <section>
            <x-stats-grid :items="$statItems" />
        </section>

        {{-- 3. Charts (تمرير المصفوفة) --}}
        <section>
            <x-charts-grid :items="$chartItems" />
        </section>

        {{-- 4. الفلاتر --}}
        <section>
            <x-filters  
                id="bannerFilterForm"  
                resetEvent="reset-banner-filters"  
                @submit.prevent="fetchData()">  
                
                <div class="relative z-50">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">موقع البنر</label>
                    <x-smart-select  
                        name="placement"  
                        :items="collect($placementLabels)->map(fn($label, $value) => ['id' => $value, 'name' => $label])->values()->all()"  
                        placeholder="كل المواقع"  
                        emptyLabel="كل المواقع"  
                    />  
                </div>  

                <div class="relative z-40">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">حالة البنر</label>
                    <x-smart-select  
                        name="is_active"  
                        :items="[['id' => '1', 'name' => 'نشط'], ['id' => '0', 'name' => 'متوقف']]"  
                        placeholder="كل الحالات"  
                        emptyLabel="كل الحالات"  
                    />  
                </div>  

                <div class="relative z-30">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                    <input  
                        type="search"  
                        name="search"  
                        placeholder="ابحث باسم البنر..."  
                        class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition"  
                    >  
                </div>  
            </x-filters>
        </section>

        {{-- 5. Table Container --}}
        <section id="bannerTableContainer" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            
            {{-- Loading Overlay --}}
            <div x-show="loading" x-cloak class="absolute inset-0 bg-white/70 backdrop-blur-sm z-30 flex items-center justify-center rounded-2xl md:rounded-3xl">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-indigo-600">جارٍ التحديث...</span>
                </div>
            </div>

            <div id="bannerTableContent">  
                @include('admin.banners.partials._table', [  
                    'banners' => $banners,  
                    'placementLabels' => $placementLabels,  
                ])  
            </div>  
        </section>  

    </div>

    {{-- 6. مكون الإشعارات العام --}}
    <x-toast />
</div>  

@endsection

@push('styles')
<style>  
    [x-cloak] { display: none !important; }  
    #bannerTableContainer { min-width: 0; }  
    .banner-action { cursor: pointer; }  
    .banner-action:disabled { cursor: wait; opacity: .55; }  
    .banner-chart-empty { display: flex; height: 100%; align-items: center; justify-content: center; color: #94a3b8; font-size: 13px; }  
</style>  
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>  
<script>  
document.addEventListener('alpine:init', () => {  
    Alpine.data('bannerIndex', () => ({  
        loading: false,  
        charts: { placement: null, performance: null },  
        chartObserver: null,  
        urls: {  
            index: @json(route('admin.banners.index')),  
            toggle: @json(url('/admin/banners')),  
            csrf: @json(csrf_token()),  
        },  
        stats: @json($stats),  
        placementStats: @json($placementStats),  
        performanceStats: @json($performanceStats),  
        initialized: false,  
        searchTimer: null,

        init() {  
            if (this.initialized) return;  
            this.initialized = true;  

            // تشغيل حركة الأرقام الأولية
            this.$nextTick(() => {
                this.animateStats();
                this.initCharts();  
                this.renderCharts();  
                if (window.initSmartSelects) window.initSmartSelects();  
            });

            this.bindFilterEvents();  
            this.bindTableEvents();  

            window.addEventListener('resize', () => this.resizeCharts());  
        },  

        /* ------------------------------------------  
         * Statistics (تحديث وحركة الأرقام)
         * ------------------------------------------ */  
        animateStats() {
            document.querySelectorAll('[data-value]').forEach(el => {
                let target = parseInt(el.dataset.value) || 0;
                let start = 0;
                let duration = 200;
                let startTime = null;
                const step = (timestamp) => {
                    if (!startTime) startTime = timestamp;
                    const progress = Math.min((timestamp - startTime) / duration, 1);
                    el.innerHTML = Math.floor(progress * target).toLocaleString();
                    if (progress < 1) requestAnimationFrame(step);
                    else el.innerHTML = target.toLocaleString();
                };
                requestAnimationFrame(step);
            });
        },

        updateStats(stats = {}) {  
            this.stats = stats;
            const fields = {  
                total: 'banner-stat-total',  
                active: 'banner-stat-active',  
                inactive: 'banner-stat-inactive',  
                impressions: 'banner-stat-impressions',  
                clicks: 'banner-stat-clicks',  
            };  

            Object.entries(fields).forEach(([key, id]) => {  
                const element = document.getElementById(id);  
                if (element) {
                    element.dataset.value = Number(stats[key] ?? 0);
                }
            });  
            
            this.animateStats();
        },  

        /* ------------------------------------------  
         * Charts  
         * ------------------------------------------ */  
        initCharts() {  
            if (typeof echarts === 'undefined') {  
                console.error('ECharts لم يتم تحميلها.');  
                return;  
            }  

            const placementElement = document.getElementById('bannerPlacementChart');  
            const performanceElement = document.getElementById('bannerPerformanceChart');  

            if (placementElement) this.charts.placement = echarts.init(placementElement);  
            if (performanceElement) this.charts.performance = echarts.init(performanceElement);  

            this.chartObserver = new ResizeObserver(() => this.resizeCharts());  
            if (placementElement) this.chartObserver.observe(placementElement);  
            if (performanceElement) this.chartObserver.observe(performanceElement);  
        },  

        renderCharts() {  
            if (!this.charts.placement || !this.charts.performance) return;  
            this.renderPlacementChart();  
            this.renderPerformanceChart();  
        },  

        renderPlacementChart() {  
            const rows = this.normalizeChartData(this.placementStats);  
            this.charts.placement.setOption({  
                tooltip: { trigger: 'item', formatter: '{b}: {c}' },  
                grid: { left: 20, right: 20, bottom: 25, top: 25, containLabel: true },  
                series: [{  
                    type: 'pie', radius: ['42%', '72%'], center: ['50%', '50%'], avoidLabelOverlap: true,  
                    itemStyle: { borderRadius: 8, borderColor: '#fff', borderWidth: 3 },  
                    label: { show: true, formatter: '{b}\n{c}', fontSize: 11 },  
                    data: rows.map(item => ({ name: item.name, value: item.value })),  
                }],  
                graphic: rows.length ? [] : [{ type: 'text', left: 'center', top: 'middle', style: { text: 'لا توجد بيانات لعرضها', fill: '#94a3b8', fontSize: 13 } }],  
            }, true);  
        },  

        renderPerformanceChart() {
    const data = this.performanceStats;
    if (!Array.isArray(data) || data.length === 0) {
        this.charts.performance.clear();
        return;
    }

    // 1. استخراج التواريخ والقيم
    const categories = data.map(item => {
        // تنسيق التاريخ ليكون قصيراً (مثل 10-25 بدلاً من 2023-10-25)
        const dateParts = item.date.split('-');
        return dateParts.length === 3 ? `${dateParts[1]}-${dateParts[2]}` : item.date;
    });
    
    const impressionsData = data.map(item => item.impressions || 0);
    const clicksData = data.map(item => item.clicks || 0);

    // 2. إعداد المخطط الاحترافي (مخطط خطي مزدوج)
    this.charts.performance.setOption({
        tooltip: { 
            trigger: 'axis',
            backgroundColor: 'rgba(15, 23, 42, 0.9)', 
            borderWidth: 0, 
            textStyle: { color: '#fff', fontFamily: 'Tahoma', fontSize: 12 },
            // تخصيص التلميح ليظهر الظهور والنقرات معاً
            formatter: function (params) {
                let res = `<div dir="rtl" class="font-bold mb-1">${params[0].axisValue}</div>`;
                params.forEach(item => {
                    res += `<div class="flex items-center justify-between gap-4">
                                <span>${item.marker} ${item.seriesName}</span>
                                <b>${item.value.toLocaleString()}</b>
                            </div>`;
                });
                return res;
            }
        },
        legend: { 
            bottom: 0, 
            icon: 'circle', 
            itemWidth: 8, 
            itemHeight: 8, 
            textStyle: { fontFamily: 'Tahoma', fontSize: 11, color: '#64748b' },
            data: ['مرات الظهور', 'النقرات']
        },
        grid: { 
            left: 15, 
            right: 15, 
            bottom: 35, // مساحة للـ Legend والأرقام
            top: 20, 
            containLabel: true 
        },
        xAxis: { 
            type: 'category', 
            data: categories, 
            axisLabel: { 
                fontFamily: 'Tahoma', 
                fontSize: 10,
                color: '#64748b',
                interval: 'auto' // يترك ECharts يختار الفواصل المناسبة لتجنب الزحام
            },
            axisLine: { lineStyle: { color: '#e2e8f0' } },
            axisTick: { show: false }
        },
        yAxis: { 
            type: 'value', 
            splitLine: { lineStyle: { color: '#f1f5f9' } },
            axisLabel: { 
                fontFamily: 'Tahoma', 
                fontSize: 10,
                color: '#64748b',
                formatter: (value) => value >= 1000 ? (value / 1000) + 'k' : value // اختصار الآلاف (مثل 1k)
            }
        },
        series: [
            {
                name: 'مرات الظهور',
                type: 'line',
                smooth: true, // خط ناعم وانسيابي
                symbol: 'circle',
                symbolSize: 6,
                showSymbol: false, // إخفاء النقاط إلا عند التمرير لتقليل الزحام
                data: impressionsData,
                itemStyle: { color: '#6366f1' }, // أزرق/نيلي
                lineStyle: { width: 3 },
                areaStyle: {
                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                        { offset: 0, color: 'rgba(99, 102, 241, 0.25)' },
                        { offset: 1, color: 'rgba(99, 102, 241, 0)' }
                    ])
                }
            },
            {
                name: 'النقرات',
                type: 'line',
                smooth: true,
                symbol: 'circle',
                symbolSize: 6,
                showSymbol: false,
                data: clicksData,
                itemStyle: { color: '#10b981' }, // أخضر
                lineStyle: { width: 3 },
                areaStyle: {
                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                        { offset: 0, color: 'rgba(16, 185, 129, 0.2)' },
                        { offset: 1, color: 'rgba(16, 185, 129, 0)' }
                    ])
                }
            }
        ]
    }, true);
},  

        normalizeChartData(data) {  
            if (!Array.isArray(data)) data = Object.entries(data || {}).map(([name, value]) => ({ name, value }));  
            return data.map((item, index) => {  
                if (Array.isArray(item)) return { name: String(item[0] ?? `عنصر ${index + 1}`), value: Number(item[1] ?? 0) };  
                return {  
                    name: String(item.name ?? item.label ?? item.placement ?? item.title ?? `عنصر ${index + 1}`),  
                    value: Number(item.value ?? item.count ?? item.clicks ?? item.total ?? 0)  
                };  
            }).filter(item => Number.isFinite(item.value));  
        },  

        resizeCharts() {  
            Object.values(this.charts).forEach(chart => { if (chart) chart.resize(); });  
        },  

        /* ------------------------------------------  
         * Filters  
         * ------------------------------------------ */  
        bindFilterEvents() {  
            const form = document.getElementById('bannerFilterForm');  
            if (!form) return;  

            form.addEventListener('submit', event => {  
                event.preventDefault();  
                this.fetchData();  
            });  

            form.addEventListener('smartselect:change', () => this.fetchData());  

            form.addEventListener('input', event => {  
                if (event.target.name === 'search') {  
                    clearTimeout(this.searchTimer);  
                    this.searchTimer = setTimeout(() => this.fetchData(), 450);  
                }  
            });  
        },  

        getFilterParams() {  
            const form = document.getElementById('bannerFilterForm');  
            if (!form) return {};  
            const params = new URLSearchParams();  
            const search = form.querySelector('[name="search"]');  
            if (search && search.value.trim()) params.set('search', search.value.trim());  
            ['placement', 'is_active'].forEach(name => {  
                const input = form.querySelector(`[name="${name}"]`);  
                if (input && input.value !== '') params.set(name, input.value);  
            });  
            return params;  
        },  

        resetFilters() {  
            const form = document.getElementById('bannerFilterForm');  
            if (!form) return;  
            form.reset();  
            form.querySelectorAll('input[type="hidden"]').forEach(input => {  
                input.value = '';  
                input.dispatchEvent(new Event('change', { bubbles: true }));  
            });  
            form.querySelectorAll('[data-smart-select]').forEach(root => {  
                const clearButton = root.querySelector('[data-ss-clear], button');  
                if (clearButton) clearButton.click();  
            });  
            this.fetchData();  
        },  

        /* ------------------------------------------  
         * AJAX Data  
         * ------------------------------------------ */  
        async fetchData(url = null) {  
            if (this.loading) return;  
            this.loading = true;  
            try {  
                const params = this.getFilterParams();  
                const requestUrl = new URL(url || this.urls.index, window.location.origin);  
                if (!url) params.forEach((value, key) => requestUrl.searchParams.set(key, value));  
                requestUrl.searchParams.set('ajax', '1');  

                const response = await fetch(requestUrl, {  
                    method: 'GET',  
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },  
                    credentials: 'same-origin',  
                });  

                if (!response.ok) throw new Error(`HTTP ${response.status}`);  
                const data = await response.json();  

                if (data.html !== undefined) {  
                    document.getElementById('bannerTableContent').innerHTML = data.html;  
                }  
                if (data.stats) this.updateStats(data.stats);  
                if (data.placementStats !== undefined) this.placementStats = data.placementStats;  
                if (data.performanceStats !== undefined) this.performanceStats = data.performanceStats;  

                if (data.placementStats !== undefined || data.performanceStats !== undefined) {  
                    this.$nextTick(() => {  
                        this.renderCharts();  
                        this.resizeCharts();  
                    });  
                }  

                const cleanUrl = new URL(requestUrl);  
                cleanUrl.searchParams.delete('ajax');  
                window.history.replaceState({}, '', cleanUrl.pathname + cleanUrl.search);  

            } catch (error) {  
                console.error('Banner fetch error:', error);  
                this.notify('تعذر تحميل البيانات. تحقق من الاتصال.', 'error');  
            } finally {  
                this.loading = false;  
            }  
        },  

        /* ------------------------------------------  
         * Table Events (Delegation)  
         * ------------------------------------------ */  
        bindTableEvents() {  
            const container = document.getElementById('bannerTableContainer');  
            if (!container) return;  

            container.addEventListener('click', event => {  
                const toggleButton = event.target.closest('[data-banner-toggle]');  
                if (toggleButton) {  
                    event.preventDefault();  
                    this.toggleBanner(toggleButton);  
                    return;  
                }  

                const deleteButton = event.target.closest('[data-banner-delete]');  
                if (deleteButton) {  
                    event.preventDefault();  
                    this.deleteBanner(deleteButton);  
                    return;  
                }  

                const paginationLink = event.target.closest('.pagination-container a');  
                if (paginationLink) {  
                    event.preventDefault();  
                    this.fetchData(paginationLink.href);  
                }  
            });  
        },  

        /* ------------------------------------------  
         * Toggle  
         * ------------------------------------------ */  
        async toggleBanner(button) {  
            const id = button.dataset.bannerToggle;  
            if (!id || button.disabled) return;  

            button.disabled = true;  
            try {  
                const response = await fetch(`${this.urls.toggle}/${id}/toggle`, {  
                    method: 'POST',  
                    headers: {  
                        'Accept': 'application/json',  
                        'Content-Type': 'application/json',  
                        'X-CSRF-TOKEN': this.urls.csrf,  
                        'X-Requested-With': 'XMLHttpRequest',  
                    },  
                    credentials: 'same-origin',  
                    body: JSON.stringify({}),  
                });  
                const data = await response.json();  
                if (!response.ok || data.success === false) throw new Error(data.message || 'تعذر تغيير حالة البنر');  

                this.notify(data.message || 'تم تحديث حالة البنر بنجاح', 'success');  
                await this.fetchData();  
            } catch (error) {  
                console.error('Banner toggle error:', error);  
                this.notify(error.message || 'حدث خطأ أثناء تغيير الحالة', 'error');  
            } finally {  
                button.disabled = false;  
            }  
        },  

        /* ------------------------------------------  
         * Delete  
         * ------------------------------------------ */  
        async deleteBanner(button) {  
            const id = button.dataset.bannerDelete;  
            if (!id || button.disabled) return;  
            if (!confirm('هل أنت متأكد من حذف هذا البنر؟ لا يمكن التراجع عن هذه العملية.')) return;  

            button.disabled = true;  
            try {  
                const response = await fetch(`${this.urls.toggle}/${id}`, {  
                    method: 'DELETE',  
                    headers: {  
                        'Accept': 'application/json',  
                        'X-CSRF-TOKEN': this.urls.csrf,  
                        'X-Requested-With': 'XMLHttpRequest',  
                    },  
                    credentials: 'same-origin',  
                });  
                const data = await response.json();  
                if (!response.ok || data.success === false) throw new Error(data.message || 'تعذر حذف البنر');  

                this.notify(data.message || 'تم حذف البنر بنجاح', 'success');  
                await this.fetchData();  
            } catch (error) {  
                console.error('Banner delete error:', error);  
                this.notify(error.message || 'حدث خطأ أثناء حذف البنر', 'error');  
            } finally {  
                button.disabled = false;  
            }  
        },  

        /* ------------------------------------------  
         * Notifications  
         * ------------------------------------------ */  
        notify(message, type = 'success') {  
            window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));  
        },  
    }));  
});  
</script>  
@endpush