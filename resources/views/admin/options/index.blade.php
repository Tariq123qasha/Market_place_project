@extends('layouts.app')
@section('title', 'مكتبة الخيارات')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الخيارات', 'value' => $stats['total'],    'icon' => 'fa-list',  'color' => 'indigo'],
        ['id' => 'stat-color',    'title' => 'خيارات الألوان',  'value' => $stats['color'],    'icon' => 'fa-palette','color' => 'rose'],
        ['id' => 'stat-dropdown', 'title' => 'قوائم منسدلة',    'value' => $stats['dropdown'], 'icon' => 'fa-caret-down','color' => 'amber'],
        ['id' => 'stat-radio',    'title' => 'أزرار اختيار',    'value' => $stats['radio'],    'icon' => 'fa-dot-circle','color' => 'cyan'],
    ];
    $chartItems = [['id' => 'typeChart', 'title' => 'توزيع طرق العرض', 'height' => 'h-[280px]']];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="optionsPage()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="مكتبة الخيارات"
            subtitle="إدارة الألوان، المقاسات، وغيرها لاستخدامها في المنتجات"
            icon="fa-swatchbook"
            color="indigo"
            :count="$stats['total']"
            count-label="خيار"
        >
            <x-slot:actions>
                <button type="button" @click="openModal()" class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md hover:shadow-lg active:scale-95 transition-all">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                    <span>إضافة خيار جديد</span>
                </button>
            </x-slot:actions>
        </x-hero>

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="اسم الخيار..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">طريقة العرض</label>
                <x-smart-select name="display_type" :items="[['id'=>'color','name'=>'ألوان'],['id'=>'dropdown','name'=>'قائمة'],['id'=>'radio','name'=>'أزرار'],['id'=>'image','name'=>'صور']]" :selected-id="request('display_type')" placeholder="الكل" empty-label="الكل" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" />
            <div id="table-container">
                @include('admin.options._table', ['options' => $options])
            </div>
        </div>
    </div>

    {{-- Modal (إضافة / تعديل) --}}
    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.away="isModalOpen = false" class="bg-white rounded-2xl w-full max-w-lg shadow-2xl flex flex-col max-h-[90vh]">
            <div class="p-4 border-b flex justify-between bg-slate-50">
                <h3 class="font-bold text-slate-800" x-text="currentOption.id ? 'تعديل الخيار' : 'إضافة خيار جديد'"></h3>
                <button type="button" @click="isModalOpen = false" class="w-8 h-8 rounded-lg hover:bg-slate-200 flex items-center justify-center text-slate-500"><i class="fas fa-times"></i></button>
            </div>
            
            <form action="{{ route('admin.options.save') }}" method="POST" @submit.prevent="submitModal" class="flex flex-col overflow-hidden">
                @csrf 
                <input type="hidden" name="id" x-model="currentOption.id">
                
                <div class="p-5 overflow-y-auto space-y-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">اسم الخيار</label>
                        <input type="text" name="name" x-model="currentOption.name" required class="w-full px-4 py-2 border rounded-xl focus:border-indigo-500 outline-none" placeholder="مثال: اللون، المقاس">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">طريقة العرض</label>
                        <select name="display_type" x-model="currentOption.display_type" class="w-full px-4 py-2 border rounded-xl focus:border-indigo-500 outline-none">
                            <option value="dropdown">قائمة منسدلة</option>
                            <option value="radio">أزرار</option>
                            <option value="color">ألوان (مع كود اللون)</option>
                            <option value="image">صور</option>
                        </select>
                    </div>
                    
                    <div class="border-t pt-4">
                        <label class="block text-xs font-bold mb-2">القيم المتاحة</label>
                        <template x-for="(val, idx) in currentOption.values" :key="idx">
                            <div class="flex items-center gap-2 mb-2">
                                <input type="text" :name="'values['+idx+'][value]'" x-model="val.value" required class="flex-1 px-3 py-1.5 border rounded-lg focus:border-indigo-500 outline-none" placeholder="مثال: أحمر">
                                <input type="color" x-show="currentOption.display_type === 'color'" :name="'values['+idx+'][color_hex]'" x-model="val.color_hex" class="w-10 h-9 p-0 border-0 rounded cursor-pointer shrink-0">
                                <button type="button" @click="currentOption.values.splice(idx, 1)" class="w-8 h-8 flex items-center justify-center text-rose-500 hover:bg-rose-50 rounded-lg"><i class="fas fa-times"></i></button>
                            </div>
                        </template>
                        <button type="button" @click="currentOption.values.push({value: '', color_hex: '#000000'})" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 mt-2"><i class="fas fa-plus me-1"></i> إضافة قيمة</button>
                    </div>
                </div>
                
                <div class="p-4 border-t bg-slate-50 flex justify-end gap-2">
                    <button type="button" @click="isModalOpen = false" class="px-5 py-2.5 text-slate-600 font-bold text-sm bg-white border border-slate-200 rounded-xl hover:bg-slate-50">إلغاء</button>
                    <button type="submit" :disabled="isSaving" class="px-5 py-2.5 text-white font-bold text-sm bg-indigo-600 rounded-xl hover:bg-indigo-700 shadow-md disabled:opacity-50">
                        <span x-text="isSaving ? 'جارٍ الحفظ...' : 'حفظ الخيار'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.OptionActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        async destroy(id, url) {
            if (!confirm('حذف هذا الخيار؟')) return;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-options'));
            } catch (err) {
                this.notify('error', err.message);
            }
        }
    };
window.editOption = function (option) {
    const root = document.querySelector('[x-data="optionsPage()"]');

    if (!root) {
        console.error('لم يتم العثور على مكون optionsPage');
        return;
    }

    if (!window.Alpine) {
        console.error('مكتبة Alpine غير محملة');
        return;
    }

    const component = Alpine.$data(root);

    if (typeof component.editOption !== 'function') {
        console.error('الدالة editOption غير موجودة داخل optionsPage');
        return;
    }

    component.editOption(option);
};
    function optionsPage() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            typeChart: null,
            searchTimer: null,

            // Modal State
            isModalOpen: false,
            isSaving: false,
            currentOption: { id: null, name: '', display_type: 'dropdown', values: [] },

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindPagination();
                window.addEventListener('refresh-options', () => this.fetchData(1));

                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                document.getElementById('filterForm').addEventListener('input', (e) => {
                    if (e.target.name === 'search') {
                        clearTimeout(this.searchTimer);
                        this.searchTimer = setTimeout(() => this.fetchData(1), 400);
                    }
                });
            },

            openModal() {
                this.currentOption = { id: null, name: '', display_type: 'dropdown', values: [{ value: '', color_hex: '#000000' }] };
                this.isModalOpen = true;
            },

            editOption(opt) {
                this.currentOption = JSON.parse(JSON.stringify(opt));
                this.isModalOpen = true;
            },
async submitModal(e) {
    this.isSaving = true;

    try {
        const form = e.target;
        const formData = new FormData(form);

        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        });

        const data = await response.json();

        if (!response.ok) {

            if (response.status === 422 && data.errors) {
                const firstError = Object.values(data.errors)[0][0];
                throw new Error(firstError);
            }

            throw new Error(data.message || 'تعذر حفظ الخيار');
        }

        if (!data.success) {
            throw new Error(data.message || 'حدث خطأ أثناء الحفظ');
        }

        this.isModalOpen = false;

        OptionActions.notify('success', data.message);

        await this.fetchData(1);

    } catch (error) {

        OptionActions.notify('error', error.message || 'حدث خطأ في الاتصال');

    } finally {
        this.isSaving = false;
    }
},

            updateStats(stats) {
                const fields = { total: 'stat-total', color: 'stat-color', dropdown: 'stat-dropdown', radio: 'stat-radio' };
                Object.entries(fields).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[key] ?? 0).toLocaleString();
                });
            },

            initCharts() {
                const el = document.getElementById('typeChart');
                if (el) {
                    this.typeChart = echarts.init(el);
                    this.renderCharts();
                    window.addEventListener('resize', () => this.typeChart.resize());
                }
            },

            renderCharts() {
                if (!this.typeChart) return;
                const total = this.chartData.types.reduce((s, d) => s + d.value, 0);
                this.typeChart.setOption({
                    animation: false,
                    tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle' },
                    series: [{
                        type: 'pie', radius: ['55%', '75%'], data: this.chartData.types,
                        label: { show: false }
                    }],
                    graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold' } }
                }, true);
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.options.index') }}?${params.toString()}`, {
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
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#table-container .pagination-container a').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const page = new URL(link.href).searchParams.get('page');
                        this.fetchData(page);
                    });
                });
            }
        }
    }
</script>
@endpush