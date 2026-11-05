@extends('layouts.app')

@section('title', 'إدارة المندوبين')
@section('page-title', 'إدارة مندوبي التوصيل')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="agentsIndex()" x-init="init()">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-motorcycle text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">مندوبو التوصيل</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة كاملة للمندوبين، الورديات، والتوصيلات</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('admin.delivery.reports.dashboard') }}"
                       class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                        <i class="fas fa-chart-line text-xs"></i>
                        <span>التقارير</span>
                    </a>
                    <a href="{{ route('admin.delivery.agents.create') }}"
                       class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                        <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                        <span>إضافة مندوب</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- الإحصائيات --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- إجمالي المندوبين --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-users text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">إجمالي المندوبين</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['total']) }}</p>
            </div>

            {{-- النشطون --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                        <i class="fas fa-user-check text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">نشط</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['active']) }}</p>
            </div>

            {{-- المتصلون الآن --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="relative w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center">
                        <i class="fas fa-wifi text-white text-[10px]"></i>
                        @if($stats['online'] > 0)
                        <span class="absolute -top-1 -end-1 w-2.5 h-2.5 bg-emerald-400 rounded-full animate-pulse ring-2 ring-white"></span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">متصل الآن</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-sky-600 tabular-nums">{{ number_format($stats['online']) }}</p>
            </div>

            {{-- KYC معلق --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                        <i class="fas fa-id-card text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">KYC معلق</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ number_format($stats['pending_kyc']) }}</p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- الفلاتر --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.delivery.agents.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 sm:gap-4">

                {{-- Search --}}
                <div class="md:col-span-2">
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث بالاسم، الرقم، الجوال، أو الهوية..."
                               class="w-full min-h-[44px] ps-10 pe-10 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                        <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        @if(request('search'))
                        <a href="{{ route('admin.delivery.agents.index', request()->except('search')) }}"
                           class="absolute end-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition-colors">
                            <i class="fas fa-times-circle text-sm"></i>
                        </a>
                        @endif
                    </div>
                </div>

                {{-- Branch --}}
                <div>
                    <select name="branch_id" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                        <option value="">كل الفروع</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>
                            {{ $branch->store?->name ?? 'متجر #' . $branch->id }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- Status --}}
                <div>
                    <select name="status" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                        <option value="">كل الحالات</option>
                        @foreach(\App\Enums\Delivery\AgentStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected(request('status') === $s->value)>
                            {{ $s->label() }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- KYC --}}
                <div>
                    <select name="kyc" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                        <option value="">KYC — الكل</option>
                        <option value="verified" @selected(request('kyc') === 'verified')>موثّق</option>
                        <option value="pending"  @selected(request('kyc') === 'pending')>معلق</option>
                        <option value="rejected" @selected(request('kyc') === 'rejected')>مرفوض</option>
                        <option value="expired"  @selected(request('kyc') === 'expired')>منتهي</option>
                    </select>
                </div>

                {{-- Actions --}}
                <div class="md:col-span-5 flex items-center gap-2 flex-wrap pt-2 border-t border-slate-100">
                    <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter text-xs"></i> تصفية
                    </button>

                    @if(request()->hasAny(['search', 'branch_id', 'status', 'kyc', 'agent_type']))
                    <a href="{{ route('admin.delivery.agents.index') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 text-sm font-bold rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-redo text-xs"></i> إعادة
                    </a>
                    <span class="text-[11px] text-slate-500 font-bold">
                        <i class="fas fa-info-circle"></i> {{ $agents->total() }} نتيجة
                    </span>
                    @endif

                    {{-- Per Page --}}
                    <div class="ms-auto flex items-center gap-2">
                        <label class="text-[11px] text-slate-500 font-bold">عرض:</label>
                        <select @change="changePerPage($event.target.value)" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:border-indigo-400 outline-none">
                            @foreach([10, 20, 50, 100] as $n)
                            <option value="{{ $n }}" @selected(request('per_page', 20) == $n)>{{ $n }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- الجدول --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            @if($agents->isEmpty())
                {{-- Empty State --}}
                <div class="p-12 sm:p-20 text-center">
                    <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-motorcycle text-4xl text-slate-300"></i>
                    </div>

                    @if(request()->hasAny(['search', 'branch_id', 'status', 'kyc']))
                        <p class="text-slate-800 text-lg font-bold mb-1">لا توجد نتائج مطابقة</p>
                        <p class="text-slate-500 text-sm mb-4">جرّب تغيير الفلاتر أو البحث بكلمة أخرى</p>
                        <a href="{{ route('admin.delivery.agents.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 active:scale-95 transition-all">
                            <i class="fas fa-redo text-xs"></i> إعادة الفلاتر
                        </a>
                    @else
                        <p class="text-slate-800 text-lg font-bold mb-1">لا يوجد مندوبون بعد</p>
                        <p class="text-slate-500 text-sm mb-4">ابدأ بإضافة أول مندوب توصيل</p>
                        <a href="{{ route('admin.delivery.agents.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-bold hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                            <i class="fas fa-plus"></i> إضافة أول مندوب
                        </a>
                    @endif
                </div>
            @else

                {{-- ═══ Desktop Table ═══ --}}
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider w-64">المندوب</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">KYC</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحمل</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التقييم</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التوصيلات</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider w-32">إجراءات</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach($agents as $agent)
                            <tr class="hover:bg-slate-50/70 transition-colors group">

                                {{-- ═══ المندوب ═══ --}}
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="relative flex-shrink-0">
                                            <img src="{{ $agent->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=6366f1&color=fff' }}"
                                                 alt="{{ $agent->full_name }}"
                                                 class="w-11 h-11 rounded-xl object-cover ring-2 ring-white shadow-sm"
                                                 decoding="async"
                                                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($agent->full_name) }}&background=6366f1&color=fff';">

                                            @if($agent->presence?->value === 'online' && $agent->in_shift)
                                            <span class="absolute -bottom-0.5 -end-0.5 w-3.5 h-3.5 bg-emerald-500 rounded-full ring-2 ring-white animate-pulse"></span>
                                            @elseif($agent->presence?->value === 'offline')
                                            <span class="absolute -bottom-0.5 -end-0.5 w-3.5 h-3.5 bg-slate-400 rounded-full ring-2 ring-white"></span>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-900 truncate text-sm">{{ $agent->full_name }}</p>
                                            <p class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                                <span class="font-mono">{{ $agent->employee_number }}</span>
                                                <span class="text-slate-300">·</span>
                                                <span dir="ltr" class="font-mono">{{ $agent->phone }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- ═══ الفرع ═══ --}}
                                <td class="px-4 py-3">
                                    @if($agent->branch?->store)
                                        <p class="text-slate-900 font-bold truncate max-w-[150px] text-sm">{{ $agent->branch->store->name }}</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">فرع #{{ $agent->branch_id }}</p>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>

                                {{-- ═══ الحالة ═══ --}}
                                <td class="px-4 py-3 text-center">
                                    @php
                                        $status = $agent->status;
                                        $statusClasses = match($status?->value) {
                                            'active'      => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
                                            'pending'     => 'bg-amber-100 text-amber-700 ring-amber-200/50',
                                            'suspended'   => 'bg-rose-100 text-rose-700 ring-rose-200/50',
                                            'on_leave'    => 'bg-sky-100 text-sky-700 ring-sky-200/50',
                                            'blacklisted' => 'bg-slate-800 text-white ring-slate-700/50',
                                            'terminated'  => 'bg-slate-200 text-slate-600 ring-slate-300/50',
                                            default       => 'bg-slate-100 text-slate-600 ring-slate-200/50',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold ring-1 {{ $statusClasses }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                        {{ $status?->label() ?? '—' }}
                                    </span>
                                </td>

                                {{-- ═══ KYC ═══ --}}
                                <td class="px-4 py-3 text-center">
                                    @php
                                        $kyc = match($agent->kyc_status) {
                                            'verified' => ['bg-emerald-100 text-emerald-700 ring-emerald-200/50', 'fa-check-circle', 'موثّق'],
                                            'pending'  => ['bg-amber-100 text-amber-700 ring-amber-200/50', 'fa-clock', 'معلق'],
                                            'rejected' => ['bg-rose-100 text-rose-700 ring-rose-200/50', 'fa-times-circle', 'مرفوض'],
                                            'expired'  => ['bg-orange-100 text-orange-700 ring-orange-200/50', 'fa-exclamation-circle', 'منتهي'],
                                            default    => ['bg-slate-100 text-slate-600 ring-slate-200/50', 'fa-circle', '—'],
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-[11px] font-bold ring-1 {{ $kyc[0] }}">
                                        <i class="fas {{ $kyc[1] }} text-[9px]"></i>
                                        {{ $kyc[2] }}
                                    </span>
                                </td>

                                {{-- ═══ الحمل ═══ --}}
                                <td class="px-4 py-3">
                                    @php
                                        $load = (int) $agent->current_load;
                                        $limit = max(1, (int) ($agent->daily_limit ?? 5));
                                        $loadPercent = min(100, ($load / $limit) * 100);
                                        $loadColor = $loadPercent > 80
                                            ? 'bg-rose-500'
                                            : ($loadPercent > 50 ? 'bg-amber-500' : 'bg-emerald-500');
                                    @endphp
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="font-bold text-slate-900 tabular-nums text-sm">{{ $load }}</span>
                                        <div class="w-14 bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                            <div class="h-1.5 rounded-full transition-all {{ $loadColor }}" style="width: {{ $loadPercent }}%"></div>
                                        </div>
                                    </div>
                                </td>

                                {{-- ═══ التقييم ═══ --}}
                                <td class="px-4 py-3 text-center">
                                    @if($agent->rating_count > 0)
                                        <div class="flex items-center justify-center gap-1">
                                            <i class="fas fa-star text-amber-400 text-xs"></i>
                                            <span class="font-bold text-slate-900 tabular-nums text-sm">{{ number_format((float) $agent->rating_avg, 1) }}</span>
                                            <span class="text-[10px] text-slate-400">({{ $agent->rating_count }})</span>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">لا تقييمات</span>
                                    @endif
                                </td>

                                {{-- ═══ التوصيلات ═══ --}}
                                <td class="px-4 py-3 text-center">
                                    <div class="text-center">
                                        <p class="font-bold text-slate-900 tabular-nums text-sm">{{ number_format($agent->total_deliveries) }}</p>
                                        @if($agent->total_failures > 0)
                                        <p class="text-[10px] text-rose-500 font-bold">
                                            <i class="fas fa-times-circle text-[9px]"></i> {{ $agent->total_failures }} فشل
                                        </p>
                                        @endif
                                    </div>
                                </td>

                                {{-- ═══ الإجراءات ═══ --}}
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        {{-- عرض --}}
                                        <a href="{{ route('admin.delivery.agents.show', $agent) }}" title="عرض"
                                           class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 active:scale-95 transition-all">
                                            <i class="fas fa-eye text-[10px]"></i>
                                        </a>

                                        {{-- تعديل --}}
                                        <a href="{{ route('admin.delivery.agents.edit', $agent) }}" title="تعديل"
                                           class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 active:scale-95 transition-all">
                                            <i class="fas fa-edit text-[10px]"></i>
                                        </a>

                                        {{-- KYC --}}
                                        @if($agent->kyc_status === 'pending')
                                        <form method="POST" action="{{ route('admin.delivery.agents.verify-kyc', $agent) }}" class="inline">
                                            @csrf
                                            <button type="submit" title="توثيق KYC" onclick="return confirm('توثيق KYC لهذا المندوب؟')"
                                                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-100 hover:border-emerald-200 active:scale-95 transition-all">
                                                <i class="fas fa-check text-[10px]"></i>
                                            </button>
                                        </form>
                                        @endif

                                        {{-- Dropdown --}}
                                        <div class="relative" x-data="{ open: false }">
                                            <button @click="open = !open" @click.outside="open = false" title="المزيد"
                                                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 active:scale-95 transition-all">
                                                <i class="fas fa-ellipsis-v text-[10px]"></i>
                                            </button>

                                            <div x-show="open" x-cloak x-transition
                                                 class="absolute end-0 top-11 z-20 w-44 bg-white rounded-xl border border-slate-200 shadow-xl py-1">
                                                @if($agent->status?->value === 'active')
                                                <button type="button" @click="suspend('{{ route('admin.delivery.agents.suspend', $agent) }}')"
                                                        class="w-full px-4 py-2 text-sm text-start hover:bg-amber-50 text-amber-700 flex items-center gap-2 transition-colors">
                                                    <i class="fas fa-pause-circle text-xs"></i> إيقاف مؤقت
                                                </button>
                                                @else
                                                <form method="POST" action="{{ route('admin.delivery.agents.reactivate', $agent) }}" class="inline w-full">
                                                    @csrf
                                                    <button type="submit" class="w-full px-4 py-2 text-sm text-start hover:bg-emerald-50 text-emerald-700 flex items-center gap-2 transition-colors">
                                                        <i class="fas fa-play-circle text-xs"></i> تفعيل
                                                    </button>
                                                </form>
                                                @endif

                                                <hr class="my-1 border-slate-100">

                                                <form method="POST" action="{{ route('admin.delivery.agents.destroy', $agent) }}"
                                                      onsubmit="return confirm('هل أنت متأكد من حذف {{ $agent->full_name }}؟')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="w-full px-4 py-2 text-sm text-start hover:bg-rose-50 text-rose-700 flex items-center gap-2 transition-colors">
                                                        <i class="fas fa-trash text-xs"></i> حذف
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- ═══ Mobile Cards ═══ --}}
                <div class="lg:hidden divide-y divide-slate-100">
                    @foreach($agents as $agent)
                    @php
                        $status = $agent->status;
                        $statusClasses = match($status?->value) {
                            'active'      => 'bg-emerald-100 text-emerald-700',
                            'pending'     => 'bg-amber-100 text-amber-700',
                            'suspended'   => 'bg-rose-100 text-rose-700',
                            'on_leave'    => 'bg-sky-100 text-sky-700',
                            'blacklisted' => 'bg-slate-800 text-white',
                            'terminated'  => 'bg-slate-200 text-slate-600',
                            default       => 'bg-slate-100 text-slate-600',
                        };
                        $kyc = match($agent->kyc_status) {
                            'verified' => ['bg-emerald-100 text-emerald-700', 'fa-check-circle', 'موثّق'],
                            'pending'  => ['bg-amber-100 text-amber-700', 'fa-clock', 'معلق'],
                            'rejected' => ['bg-rose-100 text-rose-700', 'fa-times-circle', 'مرفوض'],
                            'expired'  => ['bg-orange-100 text-orange-700', 'fa-exclamation-circle', 'منتهي'],
                            default    => ['bg-slate-100 text-slate-600', 'fa-circle', '—'],
                        };
                        $load = (int) $agent->current_load;
                        $limit = max(1, (int) ($agent->daily_limit ?? 5));
                        $loadPercent = min(100, ($load / $limit) * 100);
                        $loadColor = $loadPercent > 80 ? 'bg-rose-500' : ($loadPercent > 50 ? 'bg-amber-500' : 'bg-emerald-500');
                    @endphp
                    <div class="p-4 space-y-3">
                        {{-- Header --}}
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <div class="relative shrink-0">
                                    <img src="{{ $agent->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=6366f1&color=fff' }}"
                                         alt="{{ $agent->full_name }}"
                                         class="w-11 h-11 rounded-xl object-cover ring-2 ring-white shadow-sm"
                                         decoding="async"
                                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($agent->full_name) }}&background=6366f1&color=fff';">
                                    @if($agent->presence?->value === 'online' && $agent->in_shift)
                                    <span class="absolute -bottom-0.5 -end-0.5 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-white"></span>
                                    @elseif($agent->presence?->value === 'offline')
                                    <span class="absolute -bottom-0.5 -end-0.5 w-3 h-3 bg-slate-400 rounded-full ring-2 ring-white"></span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-slate-900 text-sm truncate">{{ $agent->full_name }}</p>
                                    <p class="text-[10px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                        <span class="font-mono">{{ $agent->employee_number }}</span>
                                        <span class="text-slate-300">·</span>
                                        <span dir="ltr" class="font-mono">{{ $agent->phone }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Branch --}}
                        @if($agent->branch?->store)
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex items-center justify-between">
                            <span class="text-[10px] text-slate-500"><i class="fas fa-store text-[9px] me-1"></i> الفرع</span>
                            <span class="font-bold text-slate-800 text-xs truncate">{{ $agent->branch->store->name }}</span>
                        </div>
                        @endif

                        {{-- Status + KYC --}}
                        <div class="grid grid-cols-2 gap-2">
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                                <p class="text-[10px] text-slate-500 mb-1">الحالة</p>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusClasses }}">
                                    {{ $status?->label() ?? '—' }}
                                </span>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                                <p class="text-[10px] text-slate-500 mb-1">KYC</p>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $kyc[0] }}">
                                    <i class="fas {{ $kyc[1] }} text-[8px]"></i> {{ $kyc[2] }}
                                </span>
                            </div>
                        </div>

                        {{-- Load + Rating + Deliveries --}}
                        <div class="grid grid-cols-3 gap-2">
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                                <p class="text-[10px] text-slate-500 mb-1">الحمل</p>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-900 text-xs tabular-nums">{{ $load }}</span>
                                    <div class="w-full bg-slate-200 rounded-full h-1 overflow-hidden">
                                        <div class="h-1 rounded-full {{ $loadColor }}" style="width: {{ $loadPercent }}%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 text-center">
                                <p class="text-[10px] text-slate-500 mb-1">التقييم</p>
                                @if($agent->rating_count > 0)
                                    <p class="font-bold text-xs text-slate-900 tabular-nums"><i class="fas fa-star text-amber-400 text-[9px]"></i> {{ number_format((float) $agent->rating_avg, 1) }}</p>
                                @else
                                    <p class="text-[10px] text-slate-400">—</p>
                                @endif
                            </div>
                            <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 text-center">
                                <p class="text-[10px] text-slate-500 mb-1">التوصيلات</p>
                                <p class="font-bold text-slate-900 text-xs tabular-nums">{{ number_format($agent->total_deliveries) }}</p>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex items-center gap-1.5 pt-1">
                            <a href="{{ route('admin.delivery.agents.show', $agent) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-eye text-[10px]"></i> عرض
                            </a>
                            <a href="{{ route('admin.delivery.agents.edit', $agent) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-slate-50 text-slate-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-edit text-[10px]"></i> تعديل
                            </a>
                            @if($agent->kyc_status === 'pending')
                            <form method="POST" action="{{ route('admin.delivery.agents.verify-kyc', $agent) }}" class="inline-flex">
                                @csrf
                                <button type="submit" onclick="return confirm('توثيق KYC لهذا المندوب؟')"
                                        class="inline-flex items-center justify-center w-11 h-11 bg-emerald-50 text-emerald-700 rounded-xl active:scale-95 transition-all">
                                    <i class="fas fa-check text-xs"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Mobile Dropdown --}}
                            <div class="relative" x-data="{ open: false }">
                                <button @click="open = !open" @click.outside="open = false"
                                        class="inline-flex items-center justify-center w-11 h-11 bg-slate-50 text-slate-700 rounded-xl active:scale-95 transition-all">
                                    <i class="fas fa-ellipsis-v text-xs"></i>
                                </button>
                                <div x-show="open" x-cloak x-transition class="absolute end-0 bottom-14 z-20 w-44 bg-white rounded-xl border border-slate-200 shadow-xl py-1">
                                    @if($agent->status?->value === 'active')
                                    <button type="button" @click="suspend('{{ route('admin.delivery.agents.suspend', $agent) }}'); open = false"
                                            class="w-full px-4 py-2 text-sm text-start hover:bg-amber-50 text-amber-700 flex items-center gap-2">
                                        <i class="fas fa-pause-circle text-xs"></i> إيقاف مؤقت
                                    </button>
                                    @else
                                    <form method="POST" action="{{ route('admin.delivery.agents.reactivate', $agent) }}">
                                        @csrf
                                        <button type="submit" class="w-full px-4 py-2 text-sm text-start hover:bg-emerald-50 text-emerald-700 flex items-center gap-2">
                                            <i class="fas fa-play-circle text-xs"></i> تفعيل
                                        </button>
                                    </form>
                                    @endif
                                    <hr class="my-1 border-slate-100">
                                    <form method="POST" action="{{ route('admin.delivery.agents.destroy', $agent) }}" onsubmit="return confirm('هل أنت متأكد من حذف {{ $agent->full_name }}؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-full px-4 py-2 text-sm text-start hover:bg-rose-50 text-rose-700 flex items-center gap-2">
                                            <i class="fas fa-trash text-xs"></i> حذف
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- ═══ Pagination ═══ --}}
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between gap-3 flex-wrap">
                    <p class="text-[11px] text-slate-600">
                        يُعرض <span class="font-bold text-slate-900">{{ $agents->firstItem() ?? 0 }}</span>
                        - <span class="font-bold text-slate-900">{{ $agents->lastItem() ?? 0 }}</span>
                        من <span class="font-bold text-slate-900">{{ number_format($agents->total()) }}</span>
                    </p>
                    <div>{{ $agents->withQueryString()->links() }}</div>
                </div>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Modal: إيقاف المندوب --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div x-show="suspendModal.open" x-cloak x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="suspendModal.open = false">

            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="suspendModal.open = false"></div>

            <div x-transition @click.outside="suspendModal.open = false"
                 class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-200/50">
                <div class="p-5 border-b border-slate-100 flex items-center gap-3 bg-amber-50/30">
                    <div class="w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center shrink-0">
                        <i class="fas fa-pause-circle text-amber-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">إيقاف المندوب</h3>
                        <p class="text-[11px] text-slate-500">سيتم إنهاء ورديته وإلغاء الإسنادات النشطة</p>
                    </div>
                </div>

                <form :action="suspendModal.url" method="POST" @submit="suspendModal.saving = true" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الإيقاف <span class="text-rose-500">*</span></label>
                        <textarea name="reason" rows="3" required placeholder="اذكر سبب إيقاف المندوب..."
                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white focus:ring-4 focus:ring-amber-50 outline-none transition-all resize-none"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                        <button type="button" @click="suspendModal.open = false"
                                class="min-h-[44px] px-4 py-2 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">
                            إلغاء
                        </button>
                        <button type="submit" :disabled="suspendModal.saving"
                                class="min-h-[44px] px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-sm font-bold disabled:opacity-50 active:scale-95 transition-all inline-flex items-center gap-2">
                            <i class="fas" :class="suspendModal.saving ? 'fa-spinner fa-spin' : 'fa-pause-circle'"></i>
                            <span x-text="suspendModal.saving ? 'جاري الإيقاف...' : 'تأكيد الإيقاف'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function agentsIndex() {
    return {
        suspendModal: { open: false, url: '', saving: false },

        init() {
            // Auto-submit on filter change (optional)
        },

        suspend(url) {
            this.suspendModal.url = url;
            this.suspendModal.open = true;
        },

        changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.delete('page');
            window.location.href = url.toString();
        },

        autoSubmitFilters() {
            const selects = document.querySelectorAll('form select[name="status"], form select[name="kyc"], form select[name="branch_id"]');
            selects.forEach(select => {
                select.addEventListener('change', () => select.closest('form').submit());
            });
        }
    };
}
</script>
@endpush