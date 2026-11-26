{{-- resources/views/admin/settings/audit-log.blade.php --}}
@extends('layouts.app')
@section('title', 'سجل تغييرات الإعدادات')

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="auditLogPage()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-xl md:rounded-2xl bg-indigo-600 shadow-lg flex items-center justify-center">
                    <i class="fas fa-history text-white text-base sm:text-lg md:text-xl"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight truncate">سجل تغييرات الإعدادات</h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5">تتبع جميع التعديلات التي تمت</p>
                </div>
            </div>
            <a href="{{ route('admin.settings.index') }}" class="shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs sm:text-sm rounded-xl shadow-sm transition-all">
                <i class="fas fa-arrow-right text-xs"></i> رجوع للإعدادات
            </a>
        </div>

        {{-- Filters & SmartSelect --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 relative z-20">
            <form id="filterForm" @submit.prevent="fetchLogs(1)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                
                {{-- البحث الذكي (SmartSelect) --}}
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث عن إعداد</label>
                    <x-smart-select 
                        name="key" 
                        :items="$settingItems" 
                        :selected-id="request('key')" 
                        placeholder="ابحث عن مفتاح الإعداد..." 
                        empty-label="كل الإعدادات" 
                    />
                </div>

                {{-- عدد الأيام --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">عدد الأيام</label>
                    <input type="number" name="days" value="{{ request('days', 30) }}" placeholder="30" class="w-full px-3 py-2.5 min-h-[44px] text-xs sm:text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-500 outline-none transition-all">
                </div>

                {{-- أزرار --}}
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center min-h-[44px] px-4 bg-indigo-600 text-white font-bold text-sm rounded-xl shadow-md transition-all hover:bg-indigo-700">
                        <i class="fas fa-filter text-xs me-2"></i> تصفية
                    </button>
                    <button type="button" @click="resetFilters" class="inline-flex items-center justify-center w-11 h-11 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all" title="مسح">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            </form>
        </div>

        {{-- جدول التغييرات --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden relative min-h-[400px]">
            
            {{-- Loading Overlay --}}
            <div x-show="loading" class="absolute inset-0 bg-white/70 backdrop-blur-sm z-10 flex items-center justify-center" style="display: none;">
                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-indigo-600">جارٍ التحديث...</span>
                </div>
            </div>

            {{-- حاوية الجدول --}}
            <div id="table-container">
                @include('admin.settings.partials._audit-log-table')
            </div>

            {{-- حاوية الترقيم --}}
            <div id="pager-container">
                @include('admin.settings.partials._audit-log-pager')
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function auditLogPage() {
    return {
        loading: false,
        
        fetchLogs(page = 1) {
            if (this.loading) return;
            this.loading = true;

            // جمع البيانات من النموذج
            const form = document.getElementById('filterForm');
            const formData = new FormData(form);
            
            // إضافة رقم الصفحة
            const params = new URLSearchParams(formData);
            params.append('page', page);

            fetch(`{{ route('admin.settings.audit-log') }}?${params.toString()}`, {
                headers: { 
                    'X-Requested-With': 'XMLHttpRequest', 
                    'Accept': 'application/json' 
                }
            })
            .then(res => res.json())
            .then(data => {
                // تحديث الجدول
                document.getElementById('table-container').innerHTML = data.html;
                // تحديث الترقيم
                document.getElementById('pager-container').innerHTML = data.pager || '';
                
                // إعادة ربط أزرار الترقيم (Pagination)
                this.bindPagination();
            })
            .catch(err => console.error(err))
            .finally(() => this.loading = false);
        },

        resetFilters() {
            // تفريغ مكون SmartSelect
            const smartSelect = document.querySelector('[data-smart-select][data-ss-name="key"]');
            if (smartSelect && smartSelect._smartSelect) {
                smartSelect._smartSelect.clear();
            }
            // تفريغ الأيام
            document.querySelector('input[name="days"]').value = '';
            
            this.fetchLogs(1);
        },

        bindPagination() {
            // ربط أزرار الترقيم لكي تعمل عبر AJAX
            document.querySelectorAll('#pager-container a[href*="page="]').forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const url = new URL(link.href);
                    const page = url.searchParams.get('page');
                    this.fetchLogs(page);
                });
            });
        },

        init() {
            this.bindPagination();
            
            // جلب البيانات فور اختيار إعداد من SmartSelect
            document.querySelector('[data-smart-select][data-ss-name="key"]').addEventListener('smartselect:change', () => {
                this.fetchLogs(1);
            });
        }
    }
}
</script>
@endpush