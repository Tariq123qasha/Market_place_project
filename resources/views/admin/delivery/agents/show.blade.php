@extends('layouts.app')

@section('title', $agent->full_name)
@section('page-title', 'ملف المندوب')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="agentShow()" x-init="init()">

        @php
            $statusLabels = [
                'active'      => 'نشط',
                'pending'     => 'معلق',
                'suspended'   => 'موقوف',
                'on_leave'    => 'في إجازة',
                'blacklisted' => 'محظور',
                'terminated'  => 'منتهي',
            ];

            $avatarUrl = $agent->avatar_url
                ? asset($agent->avatar_url)
                : ($agent->user?->avatar_url
                    ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=ffffff&color=6366f1&size=200');
        @endphp

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <img src="{{ $avatarUrl }}"
                             alt="{{ $agent->full_name }}"
                             class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-2 ring-white/30 shadow-lg"
                             decoding="async"
                             onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($agent->full_name) }}&background=6366f1&color=fff';">

                        @if($agent->presence?->value === 'online' && $agent->in_shift)
                        <span class="absolute -bottom-1 -end-1 w-5 h-5 bg-emerald-500 rounded-full ring-2 ring-white flex items-center justify-center">
                            <i class="fas fa-check text-white text-[8px]"></i>
                        </span>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $agent->full_name }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-1 flex items-center gap-2 flex-wrap">
                            <span class="font-mono bg-white/10 px-2 py-0.5 rounded">{{ $agent->employee_number }}</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span dir="ltr" class="font-mono">{{ $agent->phone }}</span>
                        </p>

                        <div class="flex items-center gap-2 mt-2 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-full text-[10px] font-bold text-white">
                                {{ $statusLabels[$agent->status?->value] ?? '—' }}
                            </span>

                            @if($agent->presence?->value === 'online' && $agent->in_shift)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/20 ring-1 ring-emerald-400/30 rounded-full text-[10px] font-bold text-emerald-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                متصل · في وردية
                            </span>
                            @endif

                            @if($agent->kyc_status === 'verified')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/20 ring-1 ring-emerald-400/30 rounded-full text-[10px] font-bold text-emerald-300">
                                <i class="fas fa-shield-alt text-[9px]"></i> KYC موثّق
                            </span>
                            @elseif($agent->kyc_status === 'pending')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-500/20 ring-1 ring-amber-400/30 rounded-full text-[10px] font-bold text-amber-300">
                                <i class="fas fa-clock text-[9px]"></i> KYC معلق
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    @if($agent->kyc_status === 'pending')
                    <form method="POST" action="{{ route('admin.delivery.agents.verify-kyc', $agent) }}" class="inline">
                        @csrf
                        <button type="submit" onclick="return confirm('توثيق KYC لهذا المندوب؟')"
                                class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all duration-300">
                            <i class="fas fa-check-circle text-xs"></i>
                            <span>توثيق KYC</span>
                        </button>
                    </form>
                    @endif

                    <a href="{{ route('admin.delivery.agents.edit', $agent) }}"
                       class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all duration-300">
                        <i class="fas fa-edit text-xs"></i>
                        <span>تعديل</span>
                    </a>

                    <a href="{{ route('admin.delivery.agents.index') }}"
                       class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                        <i class="fas fa-list text-xs"></i>
                        <span>القائمة</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Stats Cards --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-box text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] text-slate-500 font-bold">التوصيلات</p>
                </div>
                <p class="text-xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['total_deliveries']) }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                        <i class="fas fa-check-circle text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] text-slate-500 font-bold">نسبة النجاح</p>
                </div>
                <p class="text-xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['success_rate'], 1) }}%</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                        <i class="fas fa-star text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] text-slate-500 font-bold">التقييم</p>
                </div>
                <p class="text-xl font-bold text-amber-600 tabular-nums">{{ number_format($stats['rating_avg'], 1) }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center">
                        <i class="fas fa-tasks text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] text-slate-500 font-bold">الحمل الحالي</p>
                </div>
                <p class="text-xl font-bold text-sky-600 tabular-nums">{{ $stats['current_load'] }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 col-span-2 sm:col-span-1">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center">
                        <i class="fas fa-flag-checkered text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] text-slate-500 font-bold">اليوم</p>
                </div>
                <p class="text-xl font-bold text-violet-600 tabular-nums">{{ $stats['today_completed'] }}</p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Tabs Container --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Tab Navigation --}}
            <div class="flex border-b border-slate-200 overflow-x-auto bg-slate-50/50">
                @foreach([
                    'overview'  => ['label' => 'نظرة عامة',   'icon' => 'fa-info-circle'],
                    'tasks'     => ['label' => 'المهام',      'icon' => 'fa-tasks'],
                    'zones'     => ['label' => 'المناطق',     'icon' => 'fa-map-marked-alt'],
                    'shifts'    => ['label' => 'الورديات',    'icon' => 'fa-clock'],
                    'ratings'   => ['label' => 'التقييمات',   'icon' => 'fa-star'],
                    'documents' => ['label' => 'الوثائق',     'icon' => 'fa-file-alt'],
                ] as $key => $info)
                <button @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}'
                            ? 'border-b-2 border-indigo-600 text-indigo-700 bg-white'
                            : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100/50 border-b-2 border-transparent'"
                        class="px-4 sm:px-5 py-3 sm:py-4 text-xs sm:text-sm font-bold whitespace-nowrap transition-all flex items-center gap-2">
                    <i class="fas {{ $info['icon'] }} text-[10px] sm:text-xs"></i>
                    {{ $info['label'] }}
                </button>
                @endforeach
            </div>

            {{-- ═══════════════════════════════════════════════════════════════ --}}
            {{-- Tab: Overview --}}
            {{-- ═══════════════════════════════════════════════════════════════ --}}
            <div x-show="tab === 'overview'" x-cloak x-transition class="p-4 sm:p-5 md:p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">

                    {{-- البيانات الشخصية --}}
                    <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 sm:p-5">
                        <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2 text-sm">
                            <i class="fas fa-user text-indigo-500"></i>
                            البيانات الشخصية
                        </h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الاسم الكامل</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->full_name }}</dd>
                            </div>
                            @if($agent->short_name)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الاسم المختصر</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->short_name }}</dd>
                            </div>
                            @endif
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الجوال</dt>
                                <dd class="font-bold text-slate-900 font-mono text-xs" dir="ltr">{{ $agent->phone }}</dd>
                            </div>
                            @if($agent->phone_alternate)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">جوال بديل</dt>
                                <dd class="font-bold text-slate-900 font-mono text-xs" dir="ltr">{{ $agent->phone_alternate }}</dd>
                            </div>
                            @endif
                            @if($agent->whatsapp)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">واتساب</dt>
                                <dd class="font-bold text-emerald-600 font-mono text-xs" dir="ltr">
                                    <i class="fab fa-whatsapp"></i> {{ $agent->whatsapp }}
                                </dd>
                            </div>
                            @endif
                            @if($agent->email)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">البريد</dt>
                                <dd class="font-bold text-slate-900 truncate text-xs" dir="ltr">{{ $agent->email }}</dd>
                            </div>
                            @endif
                            @if($agent->gender)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الجنس</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->gender === 'male' ? 'ذكر' : 'أنثى' }}</dd>
                            </div>
                            @endif
                            @if($agent->nationality)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الجنسية</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->nationality }}</dd>
                            </div>
                            @endif
                        </dl>
                    </div>

                    {{-- بيانات العمل --}}
                    <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 sm:p-5">
                        <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2 text-sm">
                            <i class="fas fa-briefcase text-emerald-500"></i>
                            بيانات العمل
                        </h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الفرع</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->branch?->store?->name ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">نوع المندوب</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->agent_type?->label() ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">المستوى</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->role_level ?? '—' }}</dd>
                            </div>
                            @if($agent->hired_at)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">تاريخ التوظيف</dt>
                                <dd class="font-bold text-slate-900 tabular-nums text-end">{{ $agent->hired_at->format('Y-m-d') }}</dd>
                            </div>
                            @endif
                            @if($agent->contract_type)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">نوع العقد</dt>
                                <dd class="font-bold text-slate-900 text-end">
                                    {{ match($agent->contract_type) {
                                        'full_time' => 'دوام كامل',
                                        'part_time' => 'دوام جزئي',
                                        'freelance' => 'مستقل',
                                        default     => $agent->contract_type,
                                    } }}
                                </dd>
                            </div>
                            @endif
                            @if($agent->primaryWarehouse)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">المستودع</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->primaryWarehouse->name }}</dd>
                            </div>
                            @endif
                        </dl>
                    </div>

                    {{-- العمولة والبنك --}}
                    <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 sm:p-5 md:col-span-2 lg:col-span-1">
                        <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2 text-sm">
                            <i class="fas fa-coins text-amber-500"></i>
                            العمولة والبنك
                        </h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">نوع العمولة</dt>
                                <dd class="font-bold text-slate-900 text-end">
                                    @php
                                        $commLabels = ['per_task' => 'ثابت لكل مهمة', 'percentage' => 'نسبة', 'hybrid' => 'مختلط'];
                                    @endphp
                                    {{ $commLabels[$agent->commission_type] ?? $agent->commission_type ?? '—' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">قيمة العمولة</dt>
                                <dd class="font-bold text-amber-600 text-end">{{ number_format((float) $agent->commission_value, 2) }} ر.س</dd>
                            </div>
                            @if($agent->salary_base > 0)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">الراتب الأساسي</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ number_format((float) $agent->salary_base, 2) }} ر.س</dd>
                            </div>
                            @endif
                            @if($agent->bank_name)
                            <div class="flex justify-between gap-2 pt-2 border-t border-slate-200">
                                <dt class="text-slate-500 font-medium">البنك</dt>
                                <dd class="font-bold text-slate-900 text-end">{{ $agent->bank_name }}</dd>
                            </div>
                            @endif
                            @if($agent->bank_iban)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 font-medium">IBAN</dt>
                                <dd class="font-bold text-slate-900 font-mono text-[11px]" dir="ltr">{{ $agent->bank_iban }}</dd>
                            </div>
                            @endif
                        </dl>
                    </div>
                </div>

                {{-- المركبة --}}
                @if(!empty($agent->vehicle) && is_array($agent->vehicle))
                <div class="mt-4 sm:mt-5 bg-slate-50 border border-slate-200/60 rounded-2xl p-4 sm:p-5">
                    <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2 text-sm">
                        <i class="fas fa-motorcycle text-sky-500"></i>
                        بيانات المركبة
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 text-sm">
                        @php
                            $vehicle = $agent->vehicle ?? [];
                            $vehicleFields = [
                                'type'                => 'النوع',
                                'make'                => 'الماركة',
                                'model'               => 'الموديل',
                                'year'                => 'السنة',
                                'plate_number'        => 'رقم اللوحة',
                                'color'               => 'اللون',
                                'registration_expiry' => 'انتهاء الرخصة',
                                'insurance_expiry'    => 'انتهاء التأمين',
                            ];
                            $vehicleTypeLabels = [
                                'motorcycle' => 'دراجة نارية',
                                'car'        => 'سيارة',
                                'van'        => 'شاحنة صغيرة',
                                'truck'      => 'شاحنة',
                                'bicycle'    => 'دراجة',
                            ];
                        @endphp
                        @foreach($vehicleFields as $key => $label)
                            @if(!empty($vehicle[$key]))
                            <div>
                                <p class="text-[10px] text-slate-500 mb-1 font-bold">{{ $label }}</p>
                                <p class="font-bold text-slate-900 text-sm">
                                    @if($key === 'type')
                                        {{ $vehicleTypeLabels[$vehicle[$key]] ?? $vehicle[$key] }}
                                    @else
                                        {{ $vehicle[$key] }}
                                    @endif
                                </p>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- ═══════════════════════════════════════════════════════════════ --}}
            {{-- Tab: Tasks --}}
            {{-- ═══════════════════════════════════════════════════════════════ --}}
            <div x-show="tab === 'tasks'" x-cloak x-transition class="p-4 sm:p-5 md:p-6">
                @if($agent->tasks && $agent->tasks->isNotEmpty())
                <div class="overflow-x-auto rounded-xl border border-slate-200/60">
                    <table class="w-full text-sm min-w-[600px]">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">رقم المهمة</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">الحالة</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">الأولوية</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">التاريخ</th>
                                <th class="px-4 py-3 text-end"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($agent->tasks as $task)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 font-mono text-xs text-indigo-700 font-bold">{{ $task->task_number }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $taskStatus = $task->status;
                                        $taskColor  = $taskStatus?->color() ?? 'gray';
                                    @endphp
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-{{ $taskColor }}-100 text-{{ $taskColor }}-700">
                                        {{ $taskStatus?->label() ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $priority      = $task->priority;
                                        $priorityColor = $priority?->color() ?? 'gray';
                                    @endphp
                                    <span class="text-xs font-bold text-{{ $priorityColor }}-600">{{ $priority?->label() ?? '—' }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 tabular-nums">{{ $task->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-end">
                                    @if(Route::has('admin.delivery.tasks.show'))
                                    <a href="{{ route('admin.delivery.tasks.show', $task) }}" class="inline-flex items-center justify-center w-8 h-8 bg-sky-50 hover:bg-sky-100 text-sky-700 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-arrow-left text-[10px]"></i>
                                    </a>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                        <i class="fas fa-tasks text-2xl text-slate-400"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد مهام مسندة</p>
                </div>
                @endif
            </div>

            {{-- ═══════════════════════════════════════════════════════════════ --}}
            {{-- Tab: Zones --}}
            {{-- ═══════════════════════════════════════════════════════════════ --}}
            <div x-show="tab === 'zones'" x-cloak x-transition class="p-4 sm:p-5 md:p-6">
                @if($agent->shippingZones && $agent->shippingZones->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($agent->shippingZones as $zone)
                        @php
                            $coverage = $zone->pivot->coverage ?? [];
                            if (is_string($coverage)) {
                                $coverage = json_decode($coverage, true) ?? [];
                            }
                            $coveredCities = $coverage['cities'] ?? [];
                            $allZoneCities = $zone->cities ?? [];
                            if (is_string($allZoneCities)) {
                                $allZoneCities = json_decode($allZoneCities, true) ?? [];
                            }

                            $hasCustomCities = !empty($coveredCities);
                        @endphp

                        <div class="bg-slate-50 rounded-2xl p-4 border-2 transition-all hover:shadow-md {{ $hasCustomCities ? 'border-emerald-300/60' : 'border-slate-200/60' }}">

                            {{-- Header --}}
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900">{{ $zone->name }}</p>
                                    @if($zone->description)
                                    <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">{{ $zone->description }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-col gap-1 items-end shrink-0">
                                    @if($zone->pivot?->is_primary)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full">
                                        <i class="fas fa-star text-[8px]"></i> رئيسية
                                    </span>
                                    @endif

                                    @if($hasCustomCities)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full">
                                        <i class="fas fa-map-pin text-[8px]"></i> مخصّصة
                                    </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Cities --}}
                            @if($hasCustomCities)
                            <div class="mt-3 pt-3 border-t border-emerald-200/60">
                                <p class="text-[11px] text-emerald-800 font-bold mb-2 flex items-center gap-1">
                                    <i class="fas fa-map-pin"></i> المدن المغطّاة:
                                    <span class="text-emerald-600 font-normal">
                                        ({{ count($coveredCities) }}
                                        @if(count($allZoneCities) > 0) من {{ count($allZoneCities) }} @endif
                                        مدينة)
                                    </span>
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($coveredCities as $city)
                                    <span class="text-[10px] bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold border border-emerald-200">
                                        <i class="fas fa-map-marker-alt text-[8px]"></i> {{ $city }}
                                    </span>
                                    @endforeach
                                </div>

                                @php $nonCovered = array_diff($allZoneCities, $coveredCities); @endphp
                                @if(count($nonCovered) > 0)
                                <details class="mt-3">
                                    <summary class="text-[10px] text-slate-500 cursor-pointer hover:text-slate-700 font-bold">
                                        <i class="fas fa-info-circle"></i> {{ count($nonCovered) }} مدينة غير مغطّاة
                                    </summary>
                                    <div class="flex flex-wrap gap-1.5 mt-2">
                                        @foreach($nonCovered as $city)
                                        <span class="text-[10px] bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full line-through">{{ $city }}</span>
                                        @endforeach
                                    </div>
                                </details>
                                @endif
                            </div>
                            @else
                            <div class="mt-3 pt-3 border-t border-slate-200">
                                <p class="text-[11px] text-sky-700 flex items-center gap-1.5 font-bold">
                                    <i class="fas fa-globe text-sky-500"></i>
                                    <span>تغطية كاملة للمنطقة</span>
                                    @if(count($allZoneCities) > 0)
                                    <span class="text-slate-400 text-[10px] font-normal">({{ count($allZoneCities) }} مدينة)</span>
                                    @endif
                                </p>
                            </div>
                            @endif

                            {{-- Info badges --}}
                            <div class="flex items-center gap-2 flex-wrap mt-3">
                                @if($zone->regions && count($zone->regions))
                                <span class="text-[10px] bg-violet-50 text-violet-700 px-2 py-0.5 rounded-md font-bold border border-violet-200/50">
                                    <i class="fas fa-map"></i> {{ implode('، ', array_slice($zone->regions, 0, 2)) }}
                                </span>
                                @endif

                                @if($zone->countries && count($zone->countries))
                                <span class="text-[10px] bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-md font-bold border border-emerald-200/50">
                                    <i class="fas fa-flag"></i> {{ implode('، ', $zone->countries) }}
                                </span>
                                @endif

                                @if($zone->pivot?->priority)
                                <span class="text-[10px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md font-bold">
                                    أولوية: {{ $zone->pivot->priority }}
                                </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- ملخص --}}
                <div class="mt-4 sm:mt-5 bg-gradient-to-l from-emerald-50 to-teal-50 border-2 border-emerald-200/60 rounded-2xl p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center shrink-0">
                            <i class="fas fa-map-marked-alt text-emerald-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-bold text-emerald-900">{{ count($agent->shippingZones) }} منطقة تغطية</p>
                            <p class="text-[11px] text-emerald-700 mt-0.5">
                                @php
                                    $totalCustomCities = 0;
                                    $zonesWithCustom = 0;
                                    foreach ($agent->shippingZones as $z) {
                                        $cov = $z->pivot->coverage ?? [];
                                        if (is_string($cov)) $cov = json_decode($cov, true) ?? [];
                                        $c = $cov['cities'] ?? [];
                                        if (!empty($c)) {
                                            $totalCustomCities += count($c);
                                            $zonesWithCustom++;
                                        }
                                    }
                                @endphp

                                @if($totalCustomCities > 0)
                                    {{ $zonesWithCustom }} منطقة بتغطية مخصّصة ({{ $totalCustomCities }} مدينة)
                                    · {{ count($agent->shippingZones) - $zonesWithCustom }} منطقة بتغطية كاملة
                                @else
                                    جميع المناطق بتغطية كاملة
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                        <i class="fas fa-map-marked-alt text-2xl text-slate-400"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm mb-3">لا توجد مناطق تغطية مسندة</p>
                    <a href="{{ route('admin.delivery.agents.edit', $agent) }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-indigo-600 text-white rounded-xl text-sm font-bold hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-edit text-xs"></i> إضافة مناطق
                    </a>
                </div>
                @endif
            </div>

            {{-- ═══════════════════════════════════════════════════════════════ --}}
            {{-- Tab: Shifts --}}
            {{-- ═══════════════════════════════════════════════════════════════ --}}
            <div x-show="tab === 'shifts'" x-cloak x-transition class="p-4 sm:p-5 md:p-6">
                @if($agent->shifts && $agent->shifts->isNotEmpty())
                <div class="overflow-x-auto rounded-xl border border-slate-200/60">
                    <table class="w-full text-sm min-w-[700px]">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">التاريخ</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">مخطط</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">فعلي</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">الحالة</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">ساعات العمل</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($agent->shifts as $shift)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 font-bold text-slate-900 tabular-nums text-xs">{{ $shift->shift_date?->format('Y-m-d') ?? '—' }}</td>
                                <td class="px-4 py-3 text-[11px] text-slate-600 font-mono">{{ $shift->planned_start ?? '—' }} — {{ $shift->planned_end ?? '—' }}</td>
                                <td class="px-4 py-3 text-[11px] text-slate-600 font-mono">
                                    @if($shift->actual_start)
                                        {{ $shift->actual_start->format('H:i') }}
                                        @if($shift->actual_end)
                                            — {{ $shift->actual_end->format('H:i') }}
                                        @else
                                            <span class="text-emerald-600 font-bold">(جارية)</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $shiftStatusColors = [
                                            'scheduled' => 'bg-sky-100 text-sky-700',
                                            'active'    => 'bg-emerald-100 text-emerald-700',
                                            'completed' => 'bg-slate-100 text-slate-700',
                                            'cancelled' => 'bg-rose-100 text-rose-700',
                                            'missed'    => 'bg-rose-100 text-rose-700',
                                        ];
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $shiftStatusColors[$shift->status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ match($shift->status) {
                                            'scheduled' => 'مجدولة',
                                            'active'    => 'جارية',
                                            'completed' => 'مكتملة',
                                            'cancelled' => 'ملغاة',
                                            'missed'    => 'فائتة',
                                            default     => $shift->status,
                                        } }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm font-bold text-slate-900 tabular-nums">
                                    {{ $shift->worked_hours ?? '—' }}
                                    @if($shift->worked_hours)
                                    <span class="text-[10px] text-slate-500 font-normal">ساعة</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                        <i class="fas fa-clock text-2xl text-slate-400"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد ورديات مسجلة</p>
                </div>
                @endif
            </div>

            {{-- ═══════════════════════════════════════════════════════════════ --}}
            {{-- Tab: Ratings --}}
            {{-- ═══════════════════════════════════════════════════════════════ --}}
            <div x-show="tab === 'ratings'" x-cloak x-transition class="p-4 sm:p-5 md:p-6">
                @if($agent->ratings && $agent->ratings->isNotEmpty())
                <div class="space-y-4">
                    @foreach($agent->ratings as $rating)
                    <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/60">
                        <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                            <div class="flex items-center gap-3">
                                <div class="flex items-center gap-0.5">
                                    @for($i = 1; $i <= 5; $i++)
                                    <i class="fas fa-star text-sm {{ $i <= ($rating->overall_rating ?? 0) ? 'text-amber-400' : 'text-slate-300' }}"></i>
                                    @endfor
                                </div>
                                @if($rating->overall_rating)
                                <span class="text-sm font-bold text-slate-900 tabular-nums">{{ $rating->overall_rating }}/5</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if($rating->rater_type === 'customer')
                                <span class="text-[10px] bg-sky-100 text-sky-700 px-2 py-0.5 rounded-full font-bold">
                                    <i class="fas fa-user text-[8px]"></i> عميل
                                </span>
                                @elseif($rating->rater_type === 'admin')
                                <span class="text-[10px] bg-violet-100 text-violet-700 px-2 py-0.5 rounded-full font-bold">
                                    <i class="fas fa-user-shield text-[8px]"></i> إدارة
                                </span>
                                @endif
                                <span class="text-[10px] text-slate-400">{{ $rating->created_at?->diffForHumans() ?? '—' }}</span>
                            </div>
                        </div>

                        @if($rating->comment)
                        <p class="text-sm text-slate-700 leading-relaxed">{{ $rating->comment }}</p>
                        @endif

                        @if($rating->agent_reply)
                        <div class="mt-3 pt-3 border-t border-slate-200">
                            <p class="text-[10px] text-slate-500 mb-1 font-bold"><i class="fas fa-reply"></i> رد المندوب:</p>
                            <p class="text-sm text-slate-700">{{ $rating->agent_reply }}</p>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                        <i class="fas fa-star text-2xl text-slate-400"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد تقييمات بعد</p>
                </div>
                @endif
            </div>

            {{-- ═══════════════════════════════════════════════════════════════ --}}
            {{-- Tab: Documents --}}
            {{-- ═══════════════════════════════════════════════════════════════ --}}
            <div x-show="tab === 'documents'" x-cloak x-transition class="p-4 sm:p-5 md:p-6">
                @php
                    $docFields = [
                        'national_id_front'    => ['label' => 'الهوية (أمامي)',  'icon' => 'fa-id-card'],
                        'national_id_back'     => ['label' => 'الهوية (خلفي)',   'icon' => 'fa-id-card'],
                        'driver_license_image' => ['label' => 'رخصة القيادة',     'icon' => 'fa-car'],
                    ];
                    $hasDocuments = collect($docFields)->keys()->contains(fn ($f) => !empty($agent->{$f}));
                @endphp

                @if($hasDocuments)
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                    @foreach($docFields as $field => $info)
                        @if($agent->{$field})
                        @php $imageUrl = asset($agent->{$field}); @endphp
                        <div class="border border-slate-200/60 rounded-xl overflow-hidden hover:shadow-md transition-shadow bg-white group">
                            <a href="{{ $imageUrl }}" target="_blank" class="block relative">
                                <img src="{{ $imageUrl }}" alt="{{ $info['label'] }}"
                                     class="w-full h-40 object-cover group-hover:scale-105 transition-transform duration-300"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='https://placehold.co/300x200?text=No+Image';">
                                <div class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/30 transition flex items-center justify-center">
                                    <i class="fas fa-search-plus text-white text-2xl opacity-0 group-hover:opacity-100 transition"></i>
                                </div>
                            </a>
                            <div class="p-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <i class="fas {{ $info['icon'] }} text-slate-500 text-[10px]"></i>
                                    <p class="text-[11px] font-bold text-slate-700 truncate">{{ $info['label'] }}</p>
                                </div>
                                <a href="{{ $imageUrl }}" download class="text-slate-400 hover:text-indigo-600 transition-colors" title="تحميل">
                                    <i class="fas fa-download text-xs"></i>
                                </a>
                            </div>
                        </div>
                        @endif
                    @endforeach
                </div>

                {{-- KYC Info --}}
                <div class="mt-4 sm:mt-5 grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/60">
                        <p class="text-[10px] text-slate-500 mb-1.5 font-bold">حالة KYC</p>
                        @php
                            $kycInfo = match($agent->kyc_status) {
                                'verified' => ['bg-emerald-100 text-emerald-700 border-emerald-200/60', 'fa-check-circle', 'موثّق'],
                                'pending'  => ['bg-amber-100 text-amber-700 border-amber-200/60', 'fa-clock', 'معلق'],
                                'rejected' => ['bg-rose-100 text-rose-700 border-rose-200/60', 'fa-times-circle', 'مرفوض'],
                                'expired'  => ['bg-orange-100 text-orange-700 border-orange-200/60', 'fa-exclamation-circle', 'منتهي'],
                                default    => ['bg-slate-100 text-slate-600 border-slate-200/60', 'fa-circle', '—'],
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $kycInfo[0] }}">
                            <i class="fas {{ $kycInfo[1] }} text-[10px]"></i> {{ $kycInfo[2] }}
                        </span>
                    </div>

                    @if($agent->kyc_verified_at)
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/60">
                        <p class="text-[10px] text-slate-500 mb-1.5 font-bold">تاريخ التوثيق</p>
                        <p class="font-bold text-slate-900 tabular-nums text-sm">{{ $agent->kyc_verified_at->format('Y-m-d H:i') }}</p>
                    </div>
                    @endif

                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/60">
                        <p class="text-[10px] text-slate-500 mb-1.5 font-bold">رقم الهوية</p>
                        <p class="font-bold text-slate-900 font-mono text-sm" dir="ltr">{{ $agent->national_id }}</p>
                    </div>
                </div>
                @else
                <div class="text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                        <i class="fas fa-file-alt text-2xl text-slate-400"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm mb-3">لم تُرفع أي وثائق بعد</p>
                    <a href="{{ route('admin.delivery.agents.edit', $agent) }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-indigo-600 text-white rounded-xl text-sm font-bold hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-upload text-xs"></i> رفع الوثائق
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function agentShow() {
    return {
        tab: '{{ request('tab', 'overview') }}',

        init() {
            this.$watch('tab', (value) => {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url.toString());
            });
        }
    };
}
</script>
@endpush