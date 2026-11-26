{{-- resources/views/admin/settings/index.blade.php --}}
@extends('layouts.app')
@section('title', 'الإعدادات')

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="settingsPage()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- 1. Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-xl md:rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-cog text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight truncate">
                        إعدادات المنصة
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-indigo-500 text-[10px]"></i>
                        <span>تحكم كامل في جميع إعدادات المنصة من مكان واحد</span>
                    </p>
                </div>
            </div>

            <a href="{{ route('admin.settings.audit-log') }}"
               class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-slate-50 border border-slate-200/70 hover:border-slate-300 text-slate-700 font-bold text-xs sm:text-sm rounded-xl shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
                <i class="fas fa-history text-indigo-500 text-xs group-hover:rotate-[-90deg] transition-transform duration-300"></i>
                <span>سجل التغييرات</span>
            </a>
        </div>

        {{-- 2. التنبيهات (Toast) --}}
        <div x-show="toast.show" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-[-10px]"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed top-4 end-4 z-[100] text-white px-4 py-3 rounded-xl shadow-xl flex items-center gap-2 font-bold text-sm"
             :class="toast.type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'" 
             style="display: none;">
            <i class="fas" :class="toast.type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'"></i>
            <span x-text="toast.message"></span>
        </div>

        {{-- 3. التبويبات (Tabs) --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-2 overflow-x-auto">
            <div class="flex gap-1.5 min-w-max">
                @foreach($groups as $g)
                <a href="{{ route('admin.settings.index', $g['code']) }}"
                   @click.prevent="switchTab('{{ route('admin.settings.index', $g['code']) }}', '{{ $g['code'] }}')"
                   class="group inline-flex items-center gap-2 min-h-[44px] px-3 sm:px-5 rounded-xl text-[11px] sm:text-sm font-bold whitespace-nowrap transition-all duration-200"
                   :class="activeGroup === '{{ $g['code'] }}' 
                        ? 'bg-gradient-to-l from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/30' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
                    <i class="fas {{ $g['icon'] ?? 'fa-cog' }} text-xs" 
                       :class="activeGroup === '{{ $g['code'] }}' ? '' : 'group-hover:scale-110'"></i>
                    <span>{{ $g['name'] }}</span>
                </a>
                @endforeach
            </div>
        </div>

        {{-- 4. حاوية النموذج (Form Container) --}}
        <div id="settings-form-container" 
             class="relative transition-all duration-300"
             :class="loading ? 'opacity-50 pointer-events-none' : ''">
            
            {{-- Spinner يظهر فوق النموذج فقط أثناء التنقل --}}
            <div x-show="loading" class="absolute inset-0 flex items-start justify-center pt-32 z-10" style="display: none;">
                <div class="bg-white/90 backdrop-blur-md p-4 rounded-full shadow-xl border border-indigo-100 flex items-center justify-center">
                    <div class="w-8 h-8 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin"></div>
                </div>
            </div>

            @include('admin.settings.partials._form')
        </div>

        {{-- 5. حاوية سجل التغييرات (Audit Log Container) --}}
        <div id="audit-log-container">
            @include('admin.settings.partials._audit-log')
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function settingsPage() {
    return {
        loading: false,
        saving: false,
        activeGroup: '{{ $group }}', // المجموعة الحالية الافتراضية
        toast: { show: false, type: 'success', message: '' },

        init() {
            // دعم زر الرجوع في المتصفح
            window.addEventListener('popstate', () => {
                window.location.reload();
            });
        },

        showToast(type, message) {
            this.toast = { show: true, type, message };
            setTimeout(() => this.toast.show = false, 3000);
        },

        switchTab(url, groupCode) {
            if (this.loading || this.activeGroup === groupCode) return;
            
            // ⚡ 1. تحديث فوري للتبويب النشط (Optimistic UI) دون انتظار الخادم
            this.activeGroup = groupCode; 
            this.loading = true;

            // تحديث رابط المتصفح فوراً
            window.history.pushState({}, '', url);

            // 2. جلب بيانات النموذج في الخلفية
            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                // تحديث النموذج فقط
                document.getElementById('settings-form-container').innerHTML = data.html;
                
                // إعادة تهيئة مكونات Alpine داخل النموذج الجديد (مثل فتح/إغلاق الأقسام)
                Alpine.initTree(document.getElementById('settings-form-container'));
            })
            .catch(err => {
                this.showToast('error', 'تعذر تحميل الإعدادات، يرجى المحاولة مرة أخرى');
                // في حال فشل التحميل، نعيد التبويب السابق
                this.activeGroup = document.querySelector('meta[name="current-group"]')?.content || 'general';
            })
            .finally(() => this.loading = false);
        },

        submitForm(formElement) {
            this.saving = true;
            let formData = new FormData(formElement);

            fetch(formElement.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok) throw data;
                return data;
            })
            .then(data => {
                this.showToast('success', data.message);
                
                // ⚡ 3. تحديث سجل التغييرات في الخلفية بهدوء بعد نجاح الحفظ
                this.refreshAuditLog();
            })
            .catch(error => {
                if (error.errors) {
                    // عرض أول خطأ تحقق فقط لتجنب إغراق الشاشة
                    let firstError = Object.values(error.errors)[0][0];
                    this.showToast('error', firstError);
                } else {
                    this.showToast('error', error.message || 'حدث خطأ أثناء الحفظ');
                }
            })
            .finally(() => this.saving = false);
        },

        refreshAuditLog() {
            // جلب السجل الجديد بهدوء دون إزعاج المستخدم
            fetch('{{ route('admin.settings.audit-log') }}?ajax=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text()) 
            .then(html => {
                document.getElementById('audit-log-container').innerHTML = html;
            })
            .catch(() => {}); // نتجاهل الخطأ لأنه تحديث ثانوي
        },

        testEmail(formElement) {
            let formData = new FormData(formElement);
            fetch(formElement.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            })
            .then(res => res.json())
            .then(data => this.showToast('success', 'تم إرسال البريد بنجاح'))
            .catch(() => this.showToast('error', 'فشل إرسال البريد، تحقق من الإعدادات'));
        }
    }
}
</script>
@endpush