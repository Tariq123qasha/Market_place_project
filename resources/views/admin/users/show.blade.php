{{-- resources/views/admin/users/show.blade.php --}}
@extends('layouts.app')
@section('title', $user->full_name)

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="userShow('{{ $user->status }}')">
    
    {{-- Toast Notification --}}
    <div x-show="toast.show" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-10" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-200" class="fixed bottom-24 inset-x-0 z-[9999] flex justify-center pointer-events-none" style="display: none;">
        <div class="px-6 py-3 rounded-xl shadow-xl font-bold text-white flex items-center gap-2 pointer-events-auto" :class="toast.type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'">
            <i class="fas" :class="toast.type === 'success' ? 'fa-check-circle' : 'fa-times-circle'"></i>
            <span x-text="toast.message"></span>
        </div>
    </div>

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. Hero Header --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            
            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <a href="{{ route('admin.users.index') }}" class="relative shrink-0 group">
                        <div class="relative w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition-all">
                            <i class="fas fa-arrow-right text-white text-sm sm:text-base"></i>
                        </div>
                    </a>
                    <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                        <img src="{{ $user->avatar_url }}" class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover ring-2 ring-white/20 shadow-lg shrink-0" decoding="async" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff';">
                        <div class="min-w-0">
                            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight truncate">{{ $user->full_name }}</h1>
                            <p class="text-xs sm:text-sm text-indigo-200 mt-1 flex items-center gap-2 flex-wrap">
                                <span dir="ltr"><i class="fas fa-envelope me-1"></i> {{ $user->email ?? '—' }}</span>
                                <span class="text-indigo-400">|</span>
                                <span dir="ltr"><i class="fas fa-phone me-1"></i> {{ $user->phone ?? '—' }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    {{-- الشارة الديناميكية --}}
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border transition-colors duration-300"
                          :class="{
                              'bg-emerald-500/20 text-emerald-300 border-emerald-500/30': currentStatus === 'active',
                              'bg-rose-500/20 text-rose-300 border-rose-500/30': currentStatus === 'suspended',
                              'bg-amber-500/20 text-amber-300 border-amber-500/30': currentStatus === 'pending'
                          }">
                        <span class="w-1.5 h-1.5 rounded-full" :class="{
                            'bg-emerald-400': currentStatus === 'active',
                            'bg-rose-400': currentStatus === 'suspended',
                            'bg-amber-400': currentStatus === 'pending'
                        }"></span>
                        <span x-text="currentStatus === 'active' ? 'نشط' : (currentStatus === 'suspended' ? 'موقوف' : 'قيد المراجعة')"></span>
                    </span>
                    
                    <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-2 min-h-[40px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                        <i class="fas fa-edit text-xs"></i> تعديل
                    </a>
                </div>
            </div>
        </div>

        {{-- 2. Main Content Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- العمود الأيسر: البيانات المرتبطة --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                
                {{-- المحفظة (إن وجدت) --}}
                @if($user->wallet)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-wallet text-emerald-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">المحفظة</h3>
                    </div>
                    <div class="p-4 sm:p-5 grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-emerald-700 mb-1 font-bold">الرصيد المتاح</p>
                            <p class="text-lg font-black text-emerald-700 tabular-nums">{{ number_format($user->wallet->available_balance, 2) }}</p>
                        </div>
                        <div class="bg-amber-50 border border-amber-100 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-amber-700 mb-1 font-bold">قيد الانتظار</p>
                            <p class="text-lg font-black text-amber-700 tabular-nums">{{ number_format($user->wallet->pending_balance, 2) }}</p>
                        </div>
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-sky-700 mb-1 font-bold">إجمالي الإيداع</p>
                            <p class="text-lg font-black text-sky-700 tabular-nums">{{ number_format($user->wallet->total_deposited, 2) }}</p>
                        </div>
                        <div class="bg-violet-50 border border-violet-100 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-violet-700 mb-1 font-bold">إجمالي السحب</p>
                            <p class="text-lg font-black text-violet-700 tabular-nums">{{ number_format($user->wallet->total_withdrawn, 2) }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- بيانات الفرع والمتجر --}}
                @if($user->branch)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-store text-sky-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات الفرع والمتجر</h3>
                    </div>
                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                                <span class="text-slate-500 font-medium">حالة الفرع</span>
                                <span class="font-bold text-slate-900 px-2 py-0.5 bg-slate-100 rounded-md">{{ $user->branch->status }}</span>
                            </div>
                            <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                                <span class="text-slate-500 font-medium">الباقة</span>
                                <span class="font-bold text-indigo-600">{{ $user->branch->plan ?? 'الأساسية' }}</span>
                            </div>
                            <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                                <span class="text-slate-500 font-medium">نسبة العمولة</span>
                                <span class="font-bold text-slate-900 tabular-nums">{{ $user->branch->commission_rate ?? 0 }}%</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">تاريخ الموافقة</span>
                                <span class="font-bold text-slate-900 tabular-nums">{{ $user->branch->approved_at ? $user->branch->approved_at->format('Y-m-d') : '—' }}</span>
                            </div>
                        </div>

                        @if($user->branch->store)
                        <div class="bg-pink-50 border border-pink-100 rounded-xl p-4 flex flex-col justify-center">
                            <p class="text-[10px] text-pink-700 font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-shopping-bag"></i> المتجر المرتبط</p>
                            <p class="font-bold text-slate-900 text-sm">{{ $user->branch->store->name }}</p>
                            <p class="text-[11px] text-slate-500 mt-1 font-mono">{{ $user->branch->store->slug }}</p>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- بيانات المندوب --}}
                @if($user->deliveryAgent)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-motorcycle text-amber-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات المندوب</h3>
                    </div>
                    <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold">نوع التعاقد</p>
                            <p class="font-bold text-slate-900 text-sm">{{ $user->deliveryAgent->agent_type }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold">حالة KYC</p>
                            <p class="font-bold text-slate-900 text-sm">{{ $user->deliveryAgent->kyc_status }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3 text-center">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold">إجمالي التوصيلات</p>
                            <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $user->deliveryAgent->total_deliveries ?? 0 }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- سجل الدخول --}}
                @if($recentLogins->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-history text-slate-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">آخر عمليات الدخول</h3>
                    </div>
                    <div class="p-4 sm:p-5 space-y-3">
                        @foreach($recentLogins as $login)
                        <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200/60 rounded-xl">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0
                                {{ $login->login_successful ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                                <i class="fas {{ $login->login_successful ? 'fa-check' : 'fa-times' }} text-xs"></i>
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-slate-900" dir="ltr">{{ $login->ip_address }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $login->device_type ?? 'unknown' }} • {{ $login->created_at->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>

            {{-- العمود الأيمن: الأكشنات والمعلومات --}}
            <div class="lg:col-span-1 space-y-4 sm:space-y-6">
                
                {{-- معلومات الحساب --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-info-circle text-indigo-500 text-xs"></i>
                        <h3 class="font-bold text-slate-900 text-sm">معلومات الحساب</h3>
                    </div>
                    <dl class="p-4 space-y-3 text-sm">
                        <div class="flex justify-between items-center gap-2">
                            <dt class="text-slate-500 font-medium">نوع الحساب</dt>
                            <dd class="font-bold text-slate-900 text-xs">{{ $user->user_type_label }}</dd>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <dt class="text-slate-500 font-medium">البريد الإلكتروني</dt>
                            <dd class="font-bold text-slate-900 flex items-center gap-1 truncate text-xs" dir="ltr">
                                {{ $user->email ?? '—' }}
                                @if($user->email_verified_at)<i class="fas fa-check-circle text-emerald-500 text-[10px]" title="موثّق"></i>@endif
                            </dd>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <dt class="text-slate-500 font-medium">الهاتف</dt>
                            <dd class="font-bold text-slate-900 flex items-center gap-1 text-xs" dir="ltr">
                                {{ $user->phone ?? '—' }}
                                @if($user->phone_verified_at)<i class="fas fa-check-circle text-emerald-500 text-[10px]" title="موثّق"></i>@endif
                            </dd>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <dt class="text-slate-500 font-medium">تاريخ التسجيل</dt>
                            <dd class="font-bold text-slate-900 tabular-nums text-xs">{{ $user->created_at->format('Y-m-d') }}</dd>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <dt class="text-slate-500 font-medium">آخر دخول</dt>
                            <dd class="font-bold text-slate-900 text-xs">{{ $user->last_login_at?->diffForHumans() ?? 'لم يسجل بعد' }}</dd>
                        </div>
                        @if($user->roles->count() > 0)
                        <div class="pt-2 border-t border-slate-100">
                            <dt class="text-slate-500 font-medium mb-1.5">الصلاحيات (Roles)</dt>
                            <div class="flex flex-wrap gap-1">
                                @foreach($user->roles as $role)
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-600 border border-slate-200 rounded text-[10px] font-bold">{{ $role->name }}</span>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </dl>
                </div>

                {{-- إجراءات سريعة (AJAX) --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-bolt text-amber-500 text-xs"></i>
                        <h3 class="font-bold text-slate-900 text-sm">إجراءات سريعة</h3>
                    </div>
                    
                    <div class="p-3 grid grid-cols-2 gap-2 bg-slate-50 border-b border-slate-100">
                        {{-- زر الإيقاف/التنشيط --}}
                        <button x-show="currentStatus !== 'active'" @click="changeStatus('activate')" :disabled="loadingAction" class="w-full min-h-[44px] text-xs font-bold text-emerald-700 bg-white border border-emerald-200 rounded-xl hover:bg-emerald-50 transition-colors disabled:opacity-50">
                            <i class="fas fa-play me-1"></i> تنشيط
                        </button>
                        
                        <button x-show="currentStatus === 'active'" @click="showSuspend = !showSuspend" class="w-full min-h-[44px] text-xs font-bold text-amber-700 bg-white border border-amber-200 rounded-xl hover:bg-amber-50 transition-colors">
                            <i class="fas fa-pause me-1"></i> إيقاف
                        </button>

                        {{-- زر كلمة المرور --}}
                        <button @click="showPassword = !showPassword" class="w-full min-h-[44px] text-xs font-bold text-indigo-700 bg-white border border-indigo-200 rounded-xl hover:bg-indigo-50 transition-colors">
                            <i class="fas fa-key me-1"></i> كلمة السر
                        </button>
                    </div>

                    {{-- نموذج الإيقاف (AJAX) --}}
                    @if($user->status === 'active')
                    <form x-show="showSuspend" x-collapse @submit.prevent="submitSuspend" class="p-4 border-b border-slate-100 bg-white">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1.5">سبب الإيقاف (اختياري)</label>
                        <textarea x-model="suspendReason" placeholder="اذكر سبب الإيقاف..." rows="2" class="w-full px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 outline-none resize-none mb-2"></textarea>
                        <button type="submit" :disabled="loadingAction" class="w-full min-h-[44px] text-xs font-bold bg-amber-500 text-white rounded-xl hover:bg-amber-600 transition-colors disabled:opacity-50">
                            <span x-text="loadingAction ? 'جارٍ...' : 'تأكيد الإيقاف'"></span>
                        </button>
                    </form>
                    @endif

                    {{-- نموذج كلمة المرور (AJAX) --}}
                    <form x-show="showPassword" x-collapse @submit.prevent="submitPassword" class="p-4 bg-white space-y-2">
                        <input type="password" x-model="password" placeholder="كلمة المرور الجديدة" required dir="ltr" class="w-full px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 outline-none">
                        <input type="password" x-model="passwordConfirmation" placeholder="تأكيد كلمة المرور" required dir="ltr" class="w-full px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 outline-none">
                        <button type="submit" :disabled="loadingAction" class="w-full min-h-[44px] text-xs font-bold bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition-colors disabled:opacity-50 mt-1">
                            <span x-text="loadingAction ? 'جارٍ...' : 'تغيير كلمة السر'"></span>
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function userShow(initialStatus) {
    return {
        currentStatus: initialStatus,
        loadingAction: false,
        showSuspend: false,
        showPassword: false,
        suspendReason: '',
        password: '',
        passwordConfirmation: '',
        toast: { show: false, message: '', type: 'success' },

        showToast(type, message) {
            this.toast = { show: true, message, type };
            setTimeout(() => this.toast.show = false, 3000);
        },

        changeStatus(action) {
            this.loadingAction = true;
            fetch(`/admin/users/{{ $user->id }}/${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: JSON.stringify({})
            })
            .then(async res => {
                const data = await res.json();
                if(!res.ok) throw new Error(data.message || 'Error');
                return data;
            })
            .then(data => {
                this.loadingAction = false;
                this.currentStatus = 'active';
                this.showToast('success', data.message);
            })
            .catch(err => {
                this.loadingAction = false;
                this.showToast('error', err.message);
            });
        },

        submitSuspend() {
            this.loadingAction = true;
            fetch(`/admin/users/{{ $user->id }}/suspend`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: JSON.stringify({ reason: this.suspendReason })
            })
            .then(async res => {
                const data = await res.json();
                if(!res.ok) throw new Error(data.message || 'Error');
                return data;
            })
            .then(data => {
                this.loadingAction = false;
                this.currentStatus = 'suspended';
                this.showSuspend = false;
                this.showToast('success', data.message);
            })
            .catch(err => {
                this.loadingAction = false;
                this.showToast('error', err.message);
            });
        },

        submitPassword() {
            if (this.password !== this.passwordConfirmation) {
                return this.showToast('error', 'كلمتا المرور غير متطابقتين');
            }
            this.loadingAction = true;
            fetch(`/admin/users/{{ $user->id }}/reset-password`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: JSON.stringify({ password: this.password, password_confirmation: this.passwordConfirmation })
            })
            .then(async res => {
                const data = await res.json();
                if(!res.ok) throw new Error(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Error'));
                return data;
            })
            .then(data => {
                this.loadingAction = false;
                this.showToast('success', data.message);
                this.showPassword = false;
                this.password = '';
                this.passwordConfirmation = '';
            })
            .catch(err => {
                this.loadingAction = false;
                this.showToast('error', err.message);
            });
        }
    }
}
</script>
@endpush