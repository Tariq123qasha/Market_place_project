@extends('layouts.app')
@section('title', $user->full_name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <a href="{{ route('admin.users.index') }}" class="relative shrink-0 group">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center group-hover:bg-white/25 transition-all">
                            <i class="fas fa-arrow-right text-white text-base sm:text-xl transition-transform group-hover:translate-x-1"></i>
                        </div>
                    </a>
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $user->avatar_url }}" class="w-12 h-12 rounded-xl object-cover ring-2 ring-white/20 shadow-lg shrink-0" decoding="async" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff';">
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $user->full_name }}</h1>
                            <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5" dir="ltr">{{ $user->email ?? $user->phone ?? '—' }}</p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    @include('admin.users.partials.status-badge', ['status' => $user->status])
                    <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                        <i class="fas fa-edit text-xs"></i> تعديل
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- العمود الأيمن (البيانات الشخصية) --}}
            <div class="lg:col-span-1 space-y-4 sm:space-y-6">
                
                {{-- User Card --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="h-24 bg-gradient-to-l from-indigo-500 to-purple-600"></div>
                    <div class="px-5 pb-5 -mt-12 text-center relative">
                        <img src="{{ $user->avatar_url }}" class="w-24 h-24 rounded-full mx-auto object-cover ring-4 ring-white shadow-lg" decoding="async" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff';">
                        <h2 class="text-lg font-bold text-slate-900 mt-3">{{ $user->full_name }}</h2>
                        <p class="text-sm text-slate-500 font-medium">{{ $user->user_type_label }}</p>
                        
                        <div class="flex items-center justify-center gap-2 mt-3">
                            @include('admin.users.partials.status-badge', ['status' => $user->status])
                        </div>
                    </div>

                    {{-- Quick Actions --}}
                    <div class="border-t border-slate-100 p-3 grid grid-cols-2 gap-2 bg-slate-50">
                        @if($user->status !== 'active')
                        <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                            @csrf
                            <button class="w-full min-h-[44px] text-xs font-bold text-emerald-700 bg-white border border-emerald-200 rounded-xl hover:bg-emerald-50 transition-colors">
                                <i class="fas fa-play me-1"></i> تنشيط
                            </button>
                        </form>
                        @else
                        <button onclick="document.getElementById('suspend-form').classList.toggle('hidden')"
                                class="w-full min-h-[44px] text-xs font-bold text-amber-700 bg-white border border-amber-200 rounded-xl hover:bg-amber-50 transition-colors">
                            <i class="fas fa-pause me-1"></i> إيقاف
                        </button>
                        @endif

                        <button onclick="document.getElementById('password-form').classList.toggle('hidden')"
                                class="w-full min-h-[44px] text-xs font-bold text-indigo-700 bg-white border border-indigo-200 rounded-xl hover:bg-indigo-50 transition-colors">
                            <i class="fas fa-key me-1"></i> كلمة السر
                        </button>
                    </div>

                    {{-- Suspend Form --}}
                    @if($user->status === 'active')
                    <form id="suspend-form" method="POST" action="{{ route('admin.users.suspend', $user) }}"
                          class="hidden p-4 border-t border-slate-100 bg-slate-50/50">
                        @csrf
                        <textarea name="reason" placeholder="سبب الإيقاف..." rows="2"
                                  class="w-full px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 outline-none resize-none"></textarea>
                        <button class="mt-2 w-full min-h-[44px] text-xs font-bold bg-amber-500 text-white rounded-xl hover:bg-amber-600 transition-colors">
                            تأكيد الإيقاف
                        </button>
                    </form>
                    @endif

                    {{-- Password Form --}}
                    <form id="password-form" method="POST" action="{{ route('admin.users.reset-password', $user) }}"
                          class="hidden p-4 border-t border-slate-100 bg-slate-50/50 space-y-2">
                        @csrf
                        <input type="password" name="password" placeholder="كلمة المرور الجديدة" required dir="ltr"
                               class="w-full px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 outline-none">
                        <input type="password" name="password_confirmation" placeholder="تأكيد كلمة المرور" required dir="ltr"
                               class="w-full px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 outline-none">
                        <button class="w-full min-h-[44px] text-xs font-bold bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition-colors">
                            تغيير كلمة السر
                        </button>
                    </form>
                </div>

                {{-- Info Card --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-info-circle text-indigo-500 text-xs"></i>
                        <h3 class="font-bold text-slate-900 text-sm">معلومات الحساب</h3>
                    </div>
                    <dl class="p-4 space-y-3 text-sm">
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
                    </dl>
                </div>
            </div>

            {{-- العمود الأيسر (الكيانات والأنشطة) --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                {{-- Wallet --}}
                @if($user->wallet)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-wallet text-emerald-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">المحفظة</h3>
                    </div>
                    <div class="p-4 sm:p-5 grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-3 sm:p-4">
                            <p class="text-[10px] text-emerald-700 mb-1 font-bold">الرصيد المتاح</p>
                            <p class="text-lg sm:text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($user->wallet->available_balance, 2) }}</p>
                        </div>
                        <div class="bg-amber-50 border border-amber-100 rounded-xl p-3 sm:p-4">
                            <p class="text-[10px] text-amber-700 mb-1 font-bold">قيد الانتظار</p>
                            <p class="text-lg sm:text-xl font-bold text-amber-700 tabular-nums">{{ number_format($user->wallet->pending_balance, 2) }}</p>
                        </div>
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3 sm:p-4">
                            <p class="text-[10px] text-sky-700 mb-1 font-bold">إجمالي الإيداع</p>
                            <p class="text-lg sm:text-xl font-bold text-sky-700 tabular-nums">{{ number_format($user->wallet->total_deposited, 2) }}</p>
                        </div>
                        <div class="bg-violet-50 border border-violet-100 rounded-xl p-3 sm:p-4">
                            <p class="text-[10px] text-violet-700 mb-1 font-bold">إجمالي السحب</p>
                            <p class="text-lg sm:text-xl font-bold text-violet-700 tabular-nums">{{ number_format($user->wallet->total_withdrawn, 2) }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Branch + Store --}}
                @if($user->branch)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-store text-sky-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات الفرع</h3>
                    </div>
                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">الحالة</span>
                                <span class="font-bold text-slate-900">{{ $user->branch->status }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">الخطة</span>
                                <span class="font-bold text-slate-900">{{ $user->branch->plan ?? '—' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">نسبة العمولة</span>
                                <span class="font-bold text-slate-900 tabular-nums">{{ $user->branch->commission_rate ?? 0 }}%</span>
                            </div>
                        </div>

                        @if($user->branch->store)
                        <div class="bg-pink-50 border border-pink-100 rounded-xl p-4">
                            <p class="text-[10px] text-pink-700 font-bold mb-1 flex items-center gap-1.5"><i class="fas fa-shopping-bag"></i> المتجر</p>
                            <p class="font-bold text-slate-900 text-sm">{{ $user->branch->store->name }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $user->branch->store->slug }}</p>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Delivery Agent --}}
                @if($user->deliveryAgent)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-motorcycle text-amber-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات المندوب</h3>
                    </div>
                    <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold">نوع التعاقد</p>
                            <p class="font-bold text-slate-900 text-sm">{{ $user->deliveryAgent->agent_type }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold">حالة KYC</p>
                            <p class="font-bold text-slate-900 text-sm">{{ $user->deliveryAgent->kyc_status }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold">إجمالي التوصيلات</p>
                            <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $user->deliveryAgent->total_deliveries ?? 0 }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Recent Logins --}}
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
        </div>
    </div>
</div>
@endsection