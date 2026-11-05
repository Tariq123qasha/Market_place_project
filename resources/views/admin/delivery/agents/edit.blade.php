@extends('layouts.app')

@section('title', 'تعديل: ' . $agent->full_name)
@section('page-title', 'تعديل بيانات المندوب')

@php
    $headerAvatar = $agent->avatar_url
        ? asset($agent->avatar_url)
        : ($agent->user?->avatar_url
            ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=ffffff&color=6366f1&size=200');

    $formAvatar = $agent->avatar_url
        ? asset($agent->avatar_url)
        : ($agent->user?->avatar_url
            ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=6366f1&color=fff');
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="agentEditForm()" x-init="init()">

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
                        <img :src="avatarPreview || '{{ $headerAvatar }}'"
                             alt="{{ $agent->full_name }}"
                             class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-2 ring-white/30 shadow-lg"
                             decoding="async"
                             onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($agent->full_name) }}&background=6366f1&color=fff';">

                        <template x-if="avatarPreview">
                            <button type="button" @click="clearAvatar()"
                                    class="absolute -top-1.5 -start-1.5 w-7 h-7 bg-rose-500 rounded-full flex items-center justify-center text-white text-xs hover:bg-rose-600 shadow-lg ring-2 ring-white/30 active:scale-95 transition-all">
                                <i class="fas fa-times"></i>
                            </button>
                        </template>
                    </div>

                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $agent->full_name }}</h1>
                        <p class="text-[11px] sm:text-xs text-indigo-200 mt-1 flex items-center gap-2 flex-wrap">
                            <span class="font-mono bg-white/10 px-2 py-0.5 rounded">{{ $agent->employee_number }}</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span dir="ltr" class="font-mono">{{ $agent->phone }}</span>
                        </p>
                        <div class="flex items-center gap-2 mt-2 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-full text-[10px] font-bold text-white">
                                {{ $agent->status?->label() ?? '—' }}
                            </span>
                            @if($agent->kyc_status === 'verified')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/20 ring-1 ring-emerald-400/30 rounded-full text-[10px] font-bold text-emerald-300">
                                <i class="fas fa-shield-alt text-[9px]"></i> KYC موثّق
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    <a href="{{ route('admin.delivery.agents.show', $agent) }}"
                       class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                        <i class="fas fa-eye text-xs"></i>
                        <span>عرض</span>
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
        {{-- Validation Banner --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4 sm:p-5 shadow-sm">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">
                        يوجد {{ $errors->count() }} خطأ — يرجى تصحيحها:
                    </p>
                    <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Form --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ route('admin.delivery.agents.update', $agent) }}" method="POST" enctype="multipart/form-data" @submit="saving = true" class="space-y-4 sm:space-y-6">
            @csrf @method('PUT')

            {{-- 1. الفرع --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-store text-white text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">الفرع التابع له</h3>
                        <p class="text-[10px] text-slate-500 mt-0.5">عند تغيير الفرع، سيتم تحديث المستودعات ومناطق الشحن المتاحة</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5 space-y-3">
                    <select name="branch_id" x-model="branchId" @change="onBranchChange()" required
                            class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-bold text-slate-800 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all @error('branch_id') border-rose-300 @enderror">
                        <option value="">— اختر الفرع —</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $agent->branch_id) == $branch->id)>
                            @php
                                $storeName  = $branch->store?->name;
                                $ownerName  = $branch->user?->full_name;
                            @endphp
                            {{ $storeName ?? ($ownerName ? 'متجر ' . $ownerName : 'فرع #' . $branch->id) }}
                        </option>
                        @endforeach
                    </select>
                    @error('branch_id')
                    <p class="text-rose-500 text-xs mt-1 font-bold flex items-center gap-1.5"><i class="fas fa-exclamation-circle"></i> {{ $message }}</p>
                    @enderror

                    <template x-if="loadingZones">
                        <div class="flex items-center gap-2 text-xs font-bold text-emerald-600 mt-2">
                            <div class="w-4 h-4 border-2 border-emerald-300 border-t-emerald-600 rounded-full animate-spin"></div>
                            <span>جاري تحميل بيانات الفرع...</span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- 2. الحساب (قراءة فقط) --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-user-circle text-white text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">الحساب (ثابت)</h3>
                        <p class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1"><i class="fas fa-lock text-[9px]"></i> هذه الحقول لا يمكن تعديلها</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1.5">المستخدم</label>
                        <div class="px-4 py-3 bg-slate-100/60 border border-slate-200 rounded-xl text-sm font-bold text-slate-700">
                            {{ $agent->user?->full_name ?? '—' }}
                            <span class="text-[11px] text-slate-500 font-normal block mt-0.5" dir="ltr">
                                {{ $agent->user?->email ?? $agent->user?->phone }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1.5">رقم الموظف</label>
                        <div class="px-4 py-3 bg-slate-100/60 border border-slate-200 rounded-xl text-sm font-bold font-mono text-slate-700" dir="ltr">
                            {{ $agent->employee_number }}
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1.5">تاريخ التوظيف</label>
                        <div class="px-4 py-3 bg-slate-100/60 border border-slate-200 rounded-xl text-sm font-bold tabular-nums text-slate-700">
                            {{ $agent->hired_at?->format('Y-m-d') ?? '—' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. البيانات الأساسية --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-violet-50 via-white to-violet-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-id-card text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">البيانات الأساسية</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم الكامل <span class="text-rose-500">*</span></label>
                        <input type="text" name="full_name" required value="{{ old('full_name', $agent->full_name) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-50 outline-none transition-all @error('full_name') border-rose-300 @enderror">
                        @error('full_name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم المختصر</label>
                        <input type="text" name="short_name" value="{{ old('short_name', $agent->short_name) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">النوع <span class="text-rose-500">*</span></label>
                        <select name="agent_type" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all @error('agent_type') border-rose-300 @enderror">
                            @foreach(\App\Enums\Delivery\AgentType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('agent_type', $agent->agent_type?->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        @error('agent_type')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الحالة</label>
                        <select name="status" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all">
                            @foreach(\App\Enums\Delivery\AgentStatus::cases() as $s)
                            <option value="{{ $s->value }}" @selected(old('status', $agent->status?->value) === $s->value)>{{ $s->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">المستوى</label>
                        <select name="role_level" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all">
                            <option value="junior"   @selected(old('role_level', $agent->role_level) === 'junior')>مبتدئ</option>
                            <option value="standard" @selected(old('role_level', $agent->role_level) === 'standard')>قياسي</option>
                            <option value="senior"   @selected(old('role_level', $agent->role_level) === 'senior')>خبير</option>
                            <option value="lead"     @selected(old('role_level', $agent->role_level) === 'lead')>قائد</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجوال <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" required value="{{ old('phone', $agent->phone) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-50 outline-none transition-all @error('phone') border-rose-300 @enderror">
                        @error('phone')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- 4. بيانات إضافية --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-sky-50 via-white to-sky-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-user text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات إضافية</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">جوال بديل</label>
                        <input type="text" name="phone_alternate" value="{{ old('phone_alternate', $agent->phone_alternate) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">واتساب</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', $agent->whatsapp) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                        <input type="email" name="email" value="{{ old('email', $agent->email) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-sky-400 focus:bg-white outline-none transition-all @error('email') border-rose-300 @enderror">
                        @error('email')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجنس</label>
                        <select name="gender" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-sky-400 focus:bg-white outline-none transition-all">
                            <option value="">—</option>
                            <option value="male"   @selected(old('gender', $agent->gender) === 'male')>ذكر</option>
                            <option value="female" @selected(old('gender', $agent->gender) === 'female')>أنثى</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">تاريخ الميلاد</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date', $agent->birth_date?->format('Y-m-d')) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجنسية</label>
                        <input type="text" name="nationality" value="{{ old('nationality', $agent->nationality) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- 5. الصورة والوثائق --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-pink-50 via-white to-pink-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 shadow-md shadow-pink-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-camera text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">الصورة والوثائق</h3>
                </div>
                <div class="p-4 sm:p-5 space-y-6">

                    {{-- Avatar --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">الصورة الشخصية</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <div class="w-24 h-24 rounded-2xl overflow-hidden bg-slate-100 flex items-center justify-center flex-shrink-0 border-2 border-dashed border-slate-300 relative shadow-sm">
                                <img :src="avatarPreview || '{{ $formAvatar }}'" class="w-full h-full object-cover">
                            </div>

                            <div class="flex-1 w-full sm:w-auto">
                                <input type="file" name="avatar" accept="image/*" @change="onAvatarChange($event)" id="avatar_input_edit" class="hidden">
                                <div class="flex flex-wrap gap-2">
                                    <label for="avatar_input_edit" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/60 rounded-xl text-sm font-bold cursor-pointer transition-all">
                                        <i class="fas fa-sync-alt"></i> تغيير الصورة
                                    </label>

                                    <template x-if="avatarPreview">
                                        <button type="button" @click="clearAvatar()" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/60 rounded-xl text-sm font-bold transition-all">
                                            <i class="fas fa-undo"></i> إلغاء التغيير
                                        </button>
                                    </template>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-2 font-medium"><i class="fas fa-info-circle text-sky-500"></i> JPG, PNG, WEBP — الحد الأقصى 2MB</p>
                            </div>
                        </div>
                        @error('avatar')<p class="text-rose-500 text-xs mt-2 font-bold">{{ $message }}</p>@enderror
                    </div>

                    {{-- Documents --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5 pt-4 border-t border-slate-100">
                        @foreach([
                            'national_id_front'    => ['label' => 'الهوية (أمامي)', 'icon' => 'fa-id-card'],
                            'national_id_back'     => ['label' => 'الهوية (خلفي)',  'icon' => 'fa-id-card'],
                            'driver_license_image' => ['label' => 'رخصة القيادة',    'icon' => 'fa-car'],
                        ] as $field => $info)
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">{{ $info['label'] }}</label>

                            @php
                                $currentFile = $agent->{$field};
                                $currentUrl  = $currentFile ? asset($currentFile) : null;
                            @endphp

                            <div class="border-2 border-dashed border-slate-300 rounded-xl overflow-hidden hover:border-indigo-400 transition-colors cursor-pointer bg-slate-50 relative group">
                                <div class="relative w-full h-32 flex flex-col items-center justify-center">
                                    <template x-if="filePreviews['{{ $field }}']">
                                        <img :src="filePreviews['{{ $field }}']" class="absolute inset-0 w-full h-full object-cover">
                                    </template>

                                    <template x-if="!filePreviews['{{ $field }}'] && {{ $currentUrl ? 'true' : 'false' }}">
                                        <img src="{{ $currentUrl }}" class="absolute inset-0 w-full h-full object-cover" loading="lazy" onerror="this.style.display='none'">
                                    </template>

                                    <template x-if="!filePreviews['{{ $field }}'] && !{{ $currentUrl ? 'true' : 'false' }}">
                                        <div class="text-center text-slate-400 group-hover:text-indigo-500 transition-colors">
                                            <i class="fas {{ $info['icon'] }} text-2xl mb-1"></i>
                                            <p class="text-[11px] font-bold">اختر صورة</p>
                                        </div>
                                    </template>

                                    <input type="file" name="{{ $field }}" accept="image/*" @change="onFileChange($event, '{{ $field }}')" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                                </div>
                            </div>

                            <div class="flex items-center gap-2 mt-2">
                                <template x-if="filePreviews['{{ $field }}']">
                                    <button type="button" @click="clearFile('{{ $field }}')" class="text-[11px] font-bold text-rose-600 hover:text-rose-800 flex items-center gap-1 transition-colors">
                                        <i class="fas fa-undo"></i> إلغاء التغيير
                                    </button>
                                </template>

                                @if($currentFile)
                                <a href="{{ $currentUrl }}" target="_blank" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 flex items-center gap-1 transition-colors">
                                    <i class="fas fa-external-link-alt"></i> عرض الحالية
                                </a>
                                @endif
                            </div>

                            @error($field)<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 6. KYC --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-shield-alt text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات KYC</h3>
                </div>
                <div class="p-4 sm:p-5 space-y-4 sm:space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم الهوية <span class="text-rose-500">*</span></label>
                            <input type="text" name="national_id" required value="{{ old('national_id', $agent->national_id) }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-emerald-400 focus:bg-white outline-none transition-all @error('national_id') border-rose-300 @enderror">
                            @error('national_id')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء الهوية</label>
                            <input type="date" name="national_id_expiry" value="{{ old('national_id_expiry', $agent->national_id_expiry?->format('Y-m-d')) }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم رخصة القيادة</label>
                            <input type="text" name="driver_license_number" value="{{ old('driver_license_number', $agent->driver_license_number) }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-emerald-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء الرخصة</label>
                            <input type="date" name="driver_license_expiry" value="{{ old('driver_license_expiry', $agent->driver_license_expiry?->format('Y-m-d')) }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">حالة KYC</label>
                            @php
                                $kycInfo = match($agent->kyc_status) {
                                    'verified' => ['bg-emerald-100 text-emerald-700 border-emerald-200/60', 'fa-check-circle', 'موثّق'],
                                    'pending'  => ['bg-amber-100 text-amber-700 border-amber-200/60', 'fa-clock', 'معلق'],
                                    'rejected' => ['bg-rose-100 text-rose-700 border-rose-200/60', 'fa-times-circle', 'مرفوض'],
                                    'expired'  => ['bg-orange-100 text-orange-700 border-orange-200/60', 'fa-exclamation-circle', 'منتهي'],
                                    default    => ['bg-slate-100 text-slate-600 border-slate-200/60', 'fa-circle', '—'],
                                };
                            @endphp
                            <div class="min-h-[48px] px-4 py-3 rounded-xl text-sm font-bold border flex items-center gap-2 {{ $kycInfo[0] }}">
                                <i class="fas {{ $kycInfo[1] }}"></i>
                                {{ $kycInfo[2] }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 7. المركبة --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-cyan-50 via-white to-cyan-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-motorcycle text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات المركبة</h3>
                </div>
                <div class="p-4 sm:p-5">
                    @php $v = $agent->vehicle ?? []; @endphp
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع المركبة</label>
                            <select name="vehicle[type]" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                                <option value="">— اختر —</option>
                                <option value="motorcycle" @selected(old('vehicle.type', $v['type'] ?? '') === 'motorcycle')>دراجة نارية</option>
                                <option value="car"        @selected(old('vehicle.type', $v['type'] ?? '') === 'car')>سيارة</option>
                                <option value="van"        @selected(old('vehicle.type', $v['type'] ?? '') === 'van')>شاحنة صغيرة</option>
                                <option value="truck"      @selected(old('vehicle.type', $v['type'] ?? '') === 'truck')>شاحنة</option>
                                <option value="bicycle"    @selected(old('vehicle.type', $v['type'] ?? '') === 'bicycle')>دراجة</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">الماركة</label>
                            <input type="text" name="vehicle[make]" value="{{ old('vehicle.make', $v['make'] ?? '') }}" placeholder="تويوتا، هوندا..."
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">الموديل</label>
                            <input type="text" name="vehicle[model]" value="{{ old('vehicle.model', $v['model'] ?? '') }}" placeholder="كامري، أكورد..."
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">السنة</label>
                            <input type="number" name="vehicle[year]" min="1990" max="2100" value="{{ old('vehicle.year', $v['year'] ?? '') }}" placeholder="2020"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم اللوحة</label>
                            <input type="text" name="vehicle[plate_number]" value="{{ old('vehicle.plate_number', $v['plate_number'] ?? '') }}" dir="ltr" placeholder="ABC-1234"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">اللون</label>
                            <input type="text" name="vehicle[color]" value="{{ old('vehicle.color', $v['color'] ?? '') }}" placeholder="أبيض، أسود..."
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء التأمين</label>
                            <input type="date" name="vehicle[insurance_expiry]" value="{{ old('vehicle.insurance_expiry', $v['insurance_expiry'] ?? '') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء الرخصة</label>
                            <input type="date" name="vehicle[registration_expiry]" value="{{ old('vehicle.registration_expiry', $v['registration_expiry'] ?? '') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 8. المستودع + مناطق الشحن — SSR --}}
            <div x-show="branchId" x-cloak class="bg-white rounded-2xl md:rounded-3xl border-2 border-emerald-200/80 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-emerald-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marked-alt text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-emerald-900 text-sm sm:text-base">المستودع ومناطق الشحن</h3>
                </div>
                <div class="p-4 sm:p-5 space-y-5">
                    {{-- المستودع --}}<div>
    <label class="block text-xs font-bold text-slate-700 mb-1.5">المستودع الرئيسي (اختياري)</label>
    <select 
        name="primary_warehouse_id" 
        x-model="warehouseId" 
        x-init="$nextTick(() => { if (warehouseId) $el.value = String(warehouseId); })"
        class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none transition-all">
        
        <option value="">— بدون مستودع رئيسي —</option>
        
        <template x-for="wh in warehouses" :key="wh.id">
            <option 
                :value="String(wh.id)" 
                x-text="wh.name + ' (' + (wh.city || '—') + ')'" 
                :selected="String(wh.id) === String(warehouseId)">
            </option>
        </template>
    </select>
</div>

                    {{-- مناطق الشحن --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-3">مناطق الشحن المُغطّاة <span class="text-rose-500">*</span></label>

                        @if($shippingZones->isEmpty())
                            <div class="bg-amber-50 border border-amber-200/60 rounded-xl p-4 text-xs sm:text-sm text-amber-800">
                                <i class="fas fa-exclamation-triangle me-1"></i> لا توجد مناطق شحن مُعرَّفة لهذا الفرع.
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach($shippingZones as $zone)
                                    @php
                                        $zoneCities = $zone->cities ?? [];
                                        if (is_string($zoneCities)) {
                                            $zoneCities = json_decode($zoneCities, true) ?: [];
                                        }
                                        $zoneCities = is_array($zoneCities) ? $zoneCities : [];

                                        $preselected = $selectedCitiesByZone[$zone->id] ?? [];
                                        if (!is_array($preselected)) $preselected = [];

                                        $isZoneSelected = in_array($zone->id, $selectedZoneIds);
                                        $isPrimary      = ($zone->id == $primaryZoneId);
                                    @endphp

                                    {{-- ⚠️ تحذير: كلاسات border-gray-200 إلزامية لعمل JS --}}
                                    <div class="border rounded-xl overflow-hidden transition zone-wrapper {{ $isZoneSelected ? 'border-emerald-400 bg-emerald-50/30' : 'border-gray-200' }}"
                                         data-zone-id="{{ $zone->id }}"
                                         id="zone-wrapper-{{ $zone->id }}">

                                        {{-- Zone Header --}}
                                        <label class="flex items-start gap-3 p-4 cursor-pointer hover:bg-slate-50/50 transition-colors">
                                            <input type="checkbox"
                                                   name="shipping_zone_ids[]"
                                                   value="{{ $zone->id }}"
                                                   data-zone-id="{{ $zone->id }}"
                                                   @checked($isZoneSelected)
                                                   onchange="window.onZoneCheckboxChange(this)"
                                                   class="mt-1 w-5 h-5 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500 zone-checkbox">

                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <p class="font-bold text-slate-900 text-sm">{{ $zone->name }}</p>
                                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $zone->description ?: '—' }}</p>
                                                    </div>

                                                    @if(!empty($zoneCities))
                                                        <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full whitespace-nowrap font-bold">
                                                            <span class="selected-cities-count" data-zone-id="{{ $zone->id }}">{{ count($preselected) }}</span>
                                                            /
                                                            {{ count($zoneCities) }}
                                                            مدينة
                                                        </span>
                                                    @endif
                                                </div>

                                                @if(!empty($zoneCities))
                                                    <div class="flex items-center gap-2 mt-2 flex-wrap">
                                                        <span class="text-[10px] bg-sky-50 text-sky-700 px-2 py-0.5 rounded font-bold">
                                                            <i class="fas fa-city"></i>
                                                            {{ implode('، ', array_slice($zoneCities, 0, 3)) }}
                                                            @if(count($zoneCities) > 3)
                                                                +{{ count($zoneCities) - 3 }}
                                                            @endif
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>

                                            @if($isZoneSelected)
                                                <label @click.stop class="flex items-center gap-1 text-xs flex-shrink-0 cursor-pointer">
                                                    <input type="radio"
                                                           name="primary_zone_id"
                                                           value="{{ $zone->id }}"
                                                           @checked($isPrimary)
                                                           class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                                                    <span class="text-emerald-600 font-bold text-[10px]">رئيسية</span>
                                                </label>
                                            @endif
                                        </label>

                                        {{-- Cities Selection --}}
                                        @if(!empty($zoneCities))
                                            <div class="border-t border-slate-200 bg-slate-50 p-4 cities-section"
                                                 data-zone-id="{{ $zone->id }}"
                                                 @if(!$isZoneSelected) style="display: none;" @endif>

                                                <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                                                    <div class="flex items-center gap-2">
                                                        <i class="fas fa-city text-sky-500 text-xs"></i>
                                                        <span class="text-xs font-bold text-slate-700">اختر المدن المغطّاة</span>
                                                        <span class="text-[10px] text-slate-500">(فارغة = تغطية كاملة)</span>
                                                    </div>

                                                    <div class="flex items-center gap-2">
                                                        <button type="button"
                                                                onclick="window.selectAllCities({{ $zone->id }})"
                                                                class="text-[11px] text-sky-600 hover:text-sky-800 font-bold transition-colors">
                                                            <i class="fas fa-check-double"></i> تحديد الكل
                                                        </button>
                                                        <span class="text-slate-300">|</span>
                                                        <button type="button"
                                                                onclick="window.clearAllCities({{ $zone->id }})"
                                                                class="text-[11px] text-rose-600 hover:text-rose-800 font-bold transition-colors">
                                                            <i class="fas fa-times"></i> إلغاء الكل
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2">
                                                    @foreach($zoneCities as $city)
                                                        {{-- ⚠️ كلاسات bg-white border-gray-200 إلزامية لعمل JS --}}
                                                        <label class="city-label flex items-center gap-2 p-2 rounded-lg cursor-pointer transition text-xs hover:bg-white shadow-sm {{ in_array($city, $preselected, true) ? 'bg-emerald-50 border border-emerald-300' : 'bg-white border border-gray-200' }}"
                                                               data-zone-id="{{ $zone->id }}"
                                                               data-city="{{ $city }}">
                                                            <input type="checkbox"
                                                                   name="zone_cities[{{ $zone->id }}][]"
                                                                   value="{{ $city }}"
                                                                   data-zone-id="{{ $zone->id }}"
                                                                   data-city="{{ $city }}"
                                                                   @checked(in_array($city, $preselected, true))
                                                                   onchange="window.onCityCheckboxChange(this)"
                                                                   class="w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500 city-checkbox">
                                                            <span class="font-bold text-slate-700">{{ $city }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <div class="border-t border-slate-200 bg-slate-50 p-3 text-xs text-slate-500 cities-section"
                                                 data-zone-id="{{ $zone->id }}"
                                                 @if(!$isZoneSelected) style="display: none;" @endif>
                                                <i class="fas fa-info-circle"></i>
                                                المنطقة لا تحتوي على مدن مُعرَّفة — تغطية كاملة.
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @error('shipping_zone_ids')<p class="text-rose-500 text-xs mt-2 font-bold">{{ $message }}</p>@enderror
                        @error('zone_cities')<p class="text-rose-500 text-xs mt-2 font-bold">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- 9. العقد والعمولة --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-amber-50 via-white to-amber-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-coins text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">العقد والعمولة</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع العقد</label>
                        <select name="contract_type" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                            <option value="full_time" @selected(old('contract_type', $agent->contract_type) === 'full_time')>دوام كامل</option>
                            <option value="part_time" @selected(old('contract_type', $agent->contract_type) === 'part_time')>دوام جزئي</option>
                            <option value="freelance" @selected(old('contract_type', $agent->contract_type) === 'freelance')>مستقل</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">بداية العقد</label>
                        <input type="date" name="contract_start_at" value="{{ old('contract_start_at', $agent->contract_start_at?->format('Y-m-d')) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نهاية العقد</label>
                        <input type="date" name="contract_end_at" value="{{ old('contract_end_at', $agent->contract_end_at?->format('Y-m-d')) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الراتب الأساسي</label>
                        <input type="number" name="salary_base" step="0.01" min="0" value="{{ old('salary_base', $agent->salary_base) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع العمولة <span class="text-rose-500">*</span></label>
                        <select name="commission_type" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all @error('commission_type') border-rose-300 @enderror">
                            <option value="per_task"   @selected(old('commission_type', $agent->commission_type) === 'per_task')>ثابت لكل مهمة</option>
                            <option value="percentage" @selected(old('commission_type', $agent->commission_type) === 'percentage')>نسبة من القيمة</option>
                            <option value="hybrid"     @selected(old('commission_type', $agent->commission_type) === 'hybrid')>مختلط</option>
                        </select>
                        @error('commission_type')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">قيمة العمولة <span class="text-rose-500">*</span></label>
                        <input type="number" name="commission_value" step="0.01" min="0" required value="{{ old('commission_value', $agent->commission_value) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all @error('commission_value') border-rose-300 @enderror">
                        @error('commission_value')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- 10. البنك --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-blue-50 via-white to-blue-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 shadow-md shadow-blue-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-university text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">البيانات البنكية</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم البنك</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $agent->bank_name) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">IBAN</label>
                        <input type="text" name="bank_iban" dir="ltr" value="{{ old('bank_iban', $agent->bank_iban) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم صاحب الحساب</label>
                        <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $agent->bank_account_name) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">SWIFT Code</label>
                        <input type="text" name="bank_swift" dir="ltr" value="{{ old('bank_swift', $agent->bank_swift) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- 11. Sticky Save Bar --}}
            <div class="sticky bottom-4 z-30 bg-white rounded-2xl md:rounded-3xl border border-slate-200/80 p-4 shadow-xl shadow-slate-900/10 backdrop-blur-md bg-white/95">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.delivery.agents.show', $agent) }}"
                           class="inline-flex items-center justify-center min-h-[48px] px-5 py-2.5 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-xl text-sm font-bold transition-colors">
                            <i class="fas fa-times me-1.5"></i> إلغاء
                        </a>
                        <p class="text-[11px] text-slate-500 hidden md:flex items-center gap-1.5 font-medium">
                            <i class="fas fa-info-circle text-indigo-500"></i> التعديلات تُحفظ فوراً بعد النقر
                        </p>
                    </div>

                    <button type="submit"
                            :disabled="!branchId"
                            :class="!branchId ? 'opacity-50 cursor-not-allowed' : 'hover:shadow-2xl hover:-translate-y-0.5'"
                            class="inline-flex items-center justify-center gap-2 min-h-[52px] px-8 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold rounded-xl shadow-lg shadow-indigo-500/30 transition-all duration-300">
                        <i class="fas fa-save text-sm"></i>
                        <span class="text-sm">حفظ التعديلات</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function agentEditForm() {
    return {
        saving: false,
        loadingZones: false,
branchId:    String('{{ old('branch_id', $agent->branch_id) }}').trim(),
warehouseId: String('{{ old('primary_warehouse_id', $agent->primary_warehouse_id) }}').trim(),

        warehouses:    @json($warehouses),
        shippingZones: @json($shippingZones),

        selectedZoneIds: @json(old('shipping_zone_ids', $selectedZoneIds)),
        primaryZoneId:   {{ old('primary_zone_id', $primaryZoneId) ?? 'null' }},

        selectedCities: @json(old('zone_cities', $selectedCitiesByZone)),

        avatarPreview: null,
        filePreviews: {
            national_id_front:    null,
            national_id_back:     null,
            driver_license_image: null,
        },

        init() {
          
    this.$nextTick(() => {
        if (this.warehouseId) {
            this.warehouseId = String(this.warehouseId);
        }
    });
            const normalized = {};
            if (typeof this.selectedCities === 'object' && !Array.isArray(this.selectedCities)) {
                for (const [key, cities] of Object.entries(this.selectedCities)) {
                    normalized[String(key)] = Array.isArray(cities)
                        ? cities.map(String)
                        : [];
                }
            }
            this.selectedCities = normalized;

            this.selectedZoneIds = (Array.isArray(this.selectedZoneIds) ? this.selectedZoneIds : [])
                .map(Number)
                .filter(n => !isNaN(n));

            this.$watch('selectedZoneIds', (ids) => {
                if (ids.length === 0) {
                    this.primaryZoneId = null;
                } else if (!ids.includes(this.primaryZoneId)) {
                    this.primaryZoneId = ids[0];
                }
            });
        },

        citiesFor(zoneId) {
            const key = String(zoneId);
            if (!Array.isArray(this.selectedCities[key])) {
                this.selectedCities[key] = [];
            }
            return this.selectedCities[key];
        },

        getCityCount(zoneId) {
            return this.citiesFor(zoneId).length;
        },

        isCitySelected(zoneId, city) {
            return this.citiesFor(zoneId).includes(city);
        },

        toggleCity(zoneId, city, checked) {
            const key = String(zoneId);
            const current = [...this.citiesFor(key)];

            if (checked) {
                if (!current.includes(city)) {
                    current.push(city);
                }
            } else {
                const idx = current.indexOf(city);
                if (idx !== -1) {
                    current.splice(idx, 1);
                }
            }

            this.selectedCities = {
                ...this.selectedCities,
                [key]: current,
            };
        },

        ensureCityArray(zoneId) {
            const key = String(zoneId);
            if (!Array.isArray(this.selectedCities[key])) {
                this.selectedCities = {
                    ...this.selectedCities,
                    [key]: [],
                };
            }
        },

        selectAllCities(zoneId) {
            const key = String(zoneId);
            const zone = this.shippingZones.find(z => String(z.id) === key);

            if (zone && Array.isArray(zone.cities)) {
                this.selectedCities = {
                    ...this.selectedCities,
                    [key]: [...zone.cities],
                };
            }
        },

        clearAllCities(zoneId) {
            const key = String(zoneId);
            this.selectedCities = {
                ...this.selectedCities,
                [key]: [],
            };
        },

        onZoneToggle(zoneId) {
            const key = String(zoneId);

            if (!this.selectedZoneIds.includes(zoneId)) {
                const { [key]: _, ...rest } = this.selectedCities;
                this.selectedCities = rest;
            } else {
                this.ensureCityArray(key);
            }
        },

        totalSelectedCities() {
            let total = 0;
            for (const key in this.selectedCities) {
                if (Array.isArray(this.selectedCities[key])) {
                    total += this.selectedCities[key].length;
                }
            }
            return total;
        },
onBranchChange() {
    const originalBranch = '{{ $agent->branch_id }}';

    if (!this.branchId) {
        this.warehouses = [];
        this.shippingZones = [];
        this.selectedZoneIds = [];
        this.selectedCities = {};
        this.primaryZoneId = null;
        this.warehouseId = '';
        return;
    }

    if (this.branchId == originalBranch) {
        this.warehouses = @json($warehouses);
        this.shippingZones = @json($shippingZones);

        // ✅ التعديل هنا: استعادة المستودع الأصلي عند العودة لنفس الفرع
        this.warehouseId = '{{ old('primary_warehouse_id', $agent->primary_warehouse_id) }}';

        this.selectedZoneIds = (@json($selectedZoneIds) || []).map(Number);
        this.primaryZoneId = {{ $primaryZoneId ?? 'null' }};

        const normalized = {};
        const raw = @json($selectedCitiesByZone) || {};
        for (const [k, v] of Object.entries(raw)) {
            normalized[String(k)] = Array.isArray(v) ? v.map(String) : [];
        }
        this.selectedCities = normalized;
        return;
    }

    this.selectedZoneIds = [];
    this.selectedCities = {};
    this.primaryZoneId = null;
    this.warehouseId = ''; // تصفير عند اختيار فرع مختلف
    this.loadBranchData();
},

        async loadBranchData() {
            if (!this.branchId) return;

            this.loadingZones = true;

            try {
                const r = await fetch(
                    `{{ route('admin.delivery.agents.branch-data') }}?branch_id=${this.branchId}`,
                    { headers: { 'Accept': 'application/json' } }
                );

                if (!r.ok) throw new Error('HTTP ' + r.status);

                const data = await r.json();
                this.warehouses    = data.warehouses || [];
                this.shippingZones = data.shipping_zones || [];
            } catch (e) {
                console.error('Load branch data failed:', e);
                this.notify('فشل تحميل بيانات الفرع', 'error');
            } finally {
                this.loadingZones = false;
            }
        },

        onAvatarChange(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                this.notify('حجم الصورة يجب أن يكون أقل من 2MB', 'error');
                event.target.value = '';
                return;
            }
            this.avatarPreview = URL.createObjectURL(file);
        },

        clearAvatar() {
            this.avatarPreview = null;
            const input = document.getElementById('avatar_input_edit');
            if (input) input.value = '';
        },

        onFileChange(event, field) {
            const file = event.target.files[0];
            if (!file) return;

            if (file.size > 5 * 1024 * 1024) {
                this.notify('حجم الصورة يجب أن يكون أقل من 5MB', 'error');
                event.target.value = '';
                return;
            }
            this.filePreviews[field] = URL.createObjectURL(file);
        },

        clearFile(field) {
            this.filePreviews[field] = null;
            const input = document.querySelector(`input[name="${field}"]`);
            if (input) input.value = '';
        },

        notify(message, type = 'info') {
            if (typeof toastr !== 'undefined') {
                toastr[type](message);
            } else {
                console.log(`[${type}]`, message);
            }
        }
    };
}

// ═══════════════════════════════════════════════════════════════
// ✅ Zone & City Handlers — JS خالص، لا Alpine
// ⚠️ تحذير: هذه الدوال تعتمد على كلاسات bg-white و border-gray-200
// ═══════════════════════════════════════════════════════════════

window.onZoneCheckboxChange = function (checkbox) {
    const zoneId = checkbox.dataset.zoneId;

    const citiesSection = document.querySelector(`.cities-section[data-zone-id="${zoneId}"]`);
    if (citiesSection) {
        citiesSection.style.display = checkbox.checked ? 'block' : 'none';
    }

    if (!checkbox.checked) {
        document.querySelectorAll(`.city-checkbox[data-zone-id="${zoneId}"]`).forEach(cb => {
            cb.checked = false;
            updateCityLabelStyle(cb);
        });
        updateCityCount(zoneId);
    }

    updateZoneBorder(zoneId, checkbox.checked);
};

window.onCityCheckboxChange = function (checkbox) {
    const zoneId = checkbox.dataset.zoneId;
    updateCityLabelStyle(checkbox);
    updateCityCount(zoneId);
};

window.updateCityLabelStyle = function (checkbox) {
    const label = checkbox.closest('.city-label');
    if (!label) return;

    if (checkbox.checked) {
        label.classList.add('bg-emerald-50', 'border-emerald-300');
        label.classList.remove('bg-white', 'border-gray-200');
    } else {
        label.classList.remove('bg-emerald-50', 'border-emerald-300');
        label.classList.add('bg-white', 'border-gray-200');
    }
};

window.updateCityCount = function (zoneId) {
    const count = document.querySelectorAll(`.city-checkbox[data-zone-id="${zoneId}"]:checked`).length;
    const counter = document.querySelector(`.selected-cities-count[data-zone-id="${zoneId}"]`);
    if (counter) counter.textContent = count;
};

window.updateZoneBorder = function (zoneId, isSelected) {
    const wrapper = document.getElementById(`zone-wrapper-${zoneId}`);
    if (!wrapper) return;

    if (isSelected) {
        wrapper.classList.add('border-emerald-400', 'bg-emerald-50/30');
        wrapper.classList.remove('border-gray-200');
    } else {
        wrapper.classList.remove('border-emerald-400', 'bg-emerald-50/30');
        wrapper.classList.add('border-gray-200');
    }
};

window.selectAllCities = function (zoneId) {
    document.querySelectorAll(`.city-checkbox[data-zone-id="${zoneId}"]`).forEach(cb => {
        cb.checked = true;
        updateCityLabelStyle(cb);
    });
    updateCityCount(zoneId);
};

window.clearAllCities = function (zoneId) {
    document.querySelectorAll(`.city-checkbox[data-zone-id="${zoneId}"]`).forEach(cb => {
        cb.checked = false;
        updateCityLabelStyle(cb);
    });
    updateCityCount(zoneId);
};

// ✅ تهيئة أولية عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.zone-checkbox').forEach(cb => {
        const zoneId = cb.dataset.zoneId;

        const citiesSection = document.querySelector(`.cities-section[data-zone-id="${zoneId}"]`);
        if (citiesSection) {
            citiesSection.style.display = cb.checked ? 'block' : 'none';
        }

        if (cb.checked) {
            updateCityCount(zoneId);
        }
    });
});
</script>
@endpush