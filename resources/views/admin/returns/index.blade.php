@extends('layouts.app')
@section('title', 'إدارة المرتجعات')

@php
    // ✅ تعريف الإحصائيات لتمريرها لمكون x-stats-grid
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الطلبات', 'value' => $stats['total'],    'icon' => 'fa-inbox',        'color' => 'indigo'],
        ['id' => 'stat-pending',  'title' => 'قيد المراجعة',   'value' => $stats['pending'],  'icon' => 'fa-clock',        'color' => 'amber'],
        ['id' => 'stat-approved', 'title' => 'بانتظار الإرجاع','value' => $stats['approved'], 'icon' => 'fa-check-circle', 'color' => 'sky'],
        ['id' => 'stat-refunded', 'title' => 'مستردة',         'value' => $stats['refunded'], 'icon' => 'fa-undo',         'color' => 'emerald'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="returnsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="إدارة المرتجعات"
            subtitle="مراجعة وإدارة جميع طلبات الإرجاع والاستبدال"
            icon="fa-box-open"
            color="indigo"
            :count="$stats['total']"
            count-label="طلب"
        >
            <x-slot:actions>
                <a href="{{ route('admin.returns.reports') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-chart-pie text-xs"></i> التقارير
                </a>
                <a href="{{ route('admin.returns.reasons') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-cog text-xs"></i> إدارة الأسباب
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- Stats Grid --}}
        <x-stats-grid :items="$statItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">حالة الطلب</label>
                <x-smart-select name="status" :items="[
                    ['id' => 'pending_review', 'name' => 'قيد المراجعة'], ['id' => 'awaiting_return', 'name' => 'بانتظار الإرجاع'],
                    ['id' => 'item_shipped_back', 'name' => 'تم الشحن'], ['id' => 'item_received', 'name' => 'تم الاستلام'],
                    ['id' => 'inspecting', 'name' => 'جاري الفحص'], ['id' => 'approved', 'name' => 'مقبول'],
                    ['id' => 'rejected', 'name' => 'مرفوض'], ['id' => 'refunded', 'name' => 'تم الاسترداد'],
                    ['id' => 'replaced', 'name' => 'تم الاستبدال'], ['id' => 'cancelled', 'name' => 'ملغي'],
                ]" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">نوع الطلب</label>
                <x-smart-select name="request_type" :items="[
                    ['id' => 'return', 'name' => 'إرجاع'],
                    ['id' => 'replacement', 'name' => 'استبدال'],
                    ['id' => 'refund_only', 'name' => 'استرداد فقط']
                ]" :selected-id="request('request_type')" placeholder="كل الأنواع" empty-label="كل الأنواع" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الفرع</label>
                <x-smart-select name="branch_id" :items="$branches" :selected-id="request('branch_id')" placeholder="كل الفروع" empty-label="كل الفروع" />
            </div>
            <div class="relative z-20">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="رقم الإرجاع، منتج، أو عميل..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition">
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث الطلبات..." />
            <div id="table-container">
                @include('admin.returns._table', ['returns' => $returns])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script>
    function returnsIndex() {
        return {
            loadingTable: false,
            searchTimer: null,

            init() {
                this.bindPagination();
                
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

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.returns.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    
                    // تحديث الإحصائيات
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-total').textContent = Number(data.stats.total).toLocaleString();
                    document.getElementById('stat-pending').dataset.value = data.stats.pending;
                    document.getElementById('stat-pending').textContent = Number(data.stats.pending).toLocaleString();
                    document.getElementById('stat-approved').dataset.value = data.stats.approved;
                    document.getElementById('stat-approved').textContent = Number(data.stats.approved).toLocaleString();
                    document.getElementById('stat-refunded').dataset.value = data.stats.refunded;
                    document.getElementById('stat-refunded').textContent = Number(data.stats.refunded).toLocaleString();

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
</script>
@endpush