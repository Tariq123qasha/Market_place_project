@extends('layouts.app')

@section('title', 'إضافة مندوب جديد')
@section('page-title', 'إضافة مندوب جديد')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="agentCreateForm()" x-init="init()">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-user-plus text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إضافة مندوب توصيل جديد</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>املأ البيانات الأساسية — يمكنك إكمال الباقي لاحقاً</span>
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.delivery.agents.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                          bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40
                          backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>القائمة</span>
                </a>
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
        <form action="{{ route('admin.delivery.agents.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 sm:space-y-6">
            @csrf

            {{-- 1. الفرع --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-store text-white text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">الفرع التابع له <span class="text-rose-500">*</span></h3>
                        <p class="text-[10px] text-slate-500 mt-0.5">اختر الفرع أولاً — سيتم تحميل مستودعاته ومناطق شحنه تلقائياً</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5 space-y-3">
                    <select name="branch_id" x-model="branchId" @change="onBranchChange()" required
                            class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-bold text-slate-800 focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all @error('branch_id') border-rose-300 @enderror">
                        <option value="">— اختر الفرع —</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $selectedBranchId) == $branch->id)>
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

            {{-- 2. الحساب --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-indigo-50 via-white to-indigo-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-user-circle text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">الحساب الأساسي</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">المستخدم <span class="text-rose-500">*</span></label>
                        <select name="user_id" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('user_id') border-rose-300 @enderror">
                            <option value="">— اختر المستخدم —</option>
                            @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                                {{ trim($user->first_name . ' ' . $user->last_name) }} ({{ $user->email ?? $user->phone }})
                            </option>
                            @endforeach
                        </select>
                        @error('user_id')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم الموظف <span class="text-rose-500">*</span></label>
                        <input type="text" name="employee_number" required value="{{ old('employee_number', 'AGT-' . date('Y') . '-' . rand(1000, 9999)) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('employee_number') border-rose-300 @enderror">
                        @error('employee_number')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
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
                        <input type="text" name="full_name" required value="{{ old('full_name') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-50 outline-none transition-all @error('full_name') border-rose-300 @enderror">
                        @error('full_name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم المختصر</label>
                        <input type="text" name="short_name" value="{{ old('short_name') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">النوع <span class="text-rose-500">*</span></label>
                        <select name="agent_type" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all @error('agent_type') border-rose-300 @enderror">
                            @foreach(\App\Enums\Delivery\AgentType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('agent_type', 'internal') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">المستوى</label>
                        <select name="role_level" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white outline-none transition-all">
                            <option value="junior"   @selected(old('role_level') === 'junior')>مبتدئ</option>
                            <option value="standard" @selected(old('role_level', 'standard') === 'standard')>قياسي</option>
                            <option value="senior"   @selected(old('role_level') === 'senior')>خبير</option>
                            <option value="lead"     @selected(old('role_level') === 'lead')>قائد</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجوال <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" required value="{{ old('phone') }}" dir="ltr" placeholder="05XXXXXXXX"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-violet-400 focus:bg-white outline-none transition-all @error('phone') border-rose-300 @enderror">
                        @error('phone')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">واتساب</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-violet-400 focus:bg-white outline-none transition-all">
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
                        <input type="text" name="phone_alternate" value="{{ old('phone_alternate') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                        <input type="email" name="email" value="{{ old('email') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجنس</label>
                        <select name="gender" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-sky-400 focus:bg-white outline-none transition-all">
                            <option value="">—</option>
                            <option value="male"   @selected(old('gender') === 'male')>ذكر</option>
                            <option value="female" @selected(old('gender') === 'female')>أنثى</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">تاريخ الميلاد</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-sky-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجنسية</label>
                        <input type="text" name="nationality" value="{{ old('nationality', 'سعودي') }}"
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
                                <template x-if="!avatarPreview">
                                    <i class="fas fa-user text-3xl text-slate-400"></i>
                                </template>
                                <template x-if="avatarPreview">
                                    <img :src="avatarPreview" class="w-full h-full object-cover">
                                </template>
                            </div>

                            <div class="flex-1 w-full sm:w-auto">
                                <input type="file" name="avatar" accept="image/*" @change="onAvatarChange($event)" id="avatar_input" class="hidden">
                                <div class="flex flex-wrap gap-2">
                                    <label for="avatar_input" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/60 rounded-xl text-sm font-bold cursor-pointer transition-all">
                                        <i class="fas fa-upload"></i> اختر صورة
                                    </label>

                                    <template x-if="avatarPreview">
                                        <button type="button" @click="clearAvatar()" class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/60 rounded-xl text-sm font-bold transition-all">
                                            <i class="fas fa-trash"></i> حذف
                                        </button>
                                    </template>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-2 font-medium"><i class="fas fa-info-circle text-sky-500"></i> JPG, PNG, WEBP — الحد الأقصى 2MB</p>
                            </div>
                        </div>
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
                            <div class="border-2 border-dashed border-slate-300 rounded-xl overflow-hidden hover:border-indigo-400 transition-colors cursor-pointer bg-slate-50 relative group">
                                <div class="relative w-full h-32 flex flex-col items-center justify-center">
                                    <template x-if="!filePreviews['{{ $field }}']">
                                        <div class="text-center text-slate-400 group-hover:text-indigo-500 transition-colors">
                                            <i class="fas {{ $info['icon'] }} text-2xl mb-1"></i>
                                            <p class="text-[11px] font-bold">اختر صورة</p>
                                        </div>
                                    </template>
                                    <template x-if="filePreviews['{{ $field }}']">
                                        <img :src="filePreviews['{{ $field }}']" class="absolute inset-0 w-full h-full object-cover">
                                    </template>
                                    <input type="file" name="{{ $field }}" accept="image/*" @change="onFileChange($event, '{{ $field }}')" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                                </div>
                            </div>
                            <template x-if="filePreviews['{{ $field }}']">
                                <button type="button" @click="clearFile('{{ $field }}')" class="mt-2 text-[11px] font-bold text-rose-600 hover:text-rose-800 flex items-center gap-1 transition-colors">
                                    <i class="fas fa-times-circle"></i> حذف الصورة
                                </button>
                            </template>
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
                            <input type="text" name="national_id" required value="{{ old('national_id') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-emerald-400 focus:bg-white outline-none transition-all @error('national_id') border-rose-300 @enderror">
                            @error('national_id')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء الهوية</label>
                            <input type="date" name="national_id_expiry" value="{{ old('national_id_expiry') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم رخصة القيادة</label>
                            <input type="text" name="driver_license_number" value="{{ old('driver_license_number') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-emerald-400 focus:bg-white outline-none transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء الرخصة</label>
                            <input type="date" name="driver_license_expiry" value="{{ old('driver_license_expiry') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none transition-all">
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
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع المركبة</label>
                        <select name="vehicle[type]" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                            <option value="">— اختر —</option>
                            <option value="motorcycle" @selected(old('vehicle.type') === 'motorcycle')>دراجة نارية</option>
                            <option value="car"        @selected(old('vehicle.type') === 'car')>سيارة</option>
                            <option value="van"        @selected(old('vehicle.type') === 'van')>شاحنة صغيرة</option>
                            <option value="truck"      @selected(old('vehicle.type') === 'truck')>شاحنة</option>
                            <option value="bicycle"    @selected(old('vehicle.type') === 'bicycle')>دراجة</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الماركة</label>
                        <input type="text" name="vehicle[make]" value="{{ old('vehicle.make') }}" placeholder="تويوتا، هوندا..."
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الموديل</label>
                        <input type="text" name="vehicle[model]" value="{{ old('vehicle.model') }}" placeholder="كامري، أكورد..."
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">السنة</label>
                        <input type="number" name="vehicle[year]" min="1990" max="2100" value="{{ old('vehicle.year') }}" placeholder="2020"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم اللوحة</label>
                        <input type="text" name="vehicle[plate_number]" value="{{ old('vehicle.plate_number') }}" dir="ltr" placeholder="ABC-1234"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اللون</label>
                        <input type="text" name="vehicle[color]" value="{{ old('vehicle.color') }}" placeholder="أبيض، أسود..."
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء التأمين</label>
                        <input type="date" name="vehicle[insurance_expiry]" value="{{ old('vehicle.insurance_expiry') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">انتهاء الرخصة</label>
                        <input type="date" name="vehicle[registration_expiry]" value="{{ old('vehicle.registration_expiry') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-cyan-400 focus:bg-white outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- 8. المستودع + مناطق الشحن --}}
            <div x-show="branchId" x-cloak class="bg-white rounded-2xl md:rounded-3xl border-2 border-emerald-200/80 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-emerald-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marked-alt text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-emerald-900 text-sm sm:text-base">المستودع ومناطق الشحن</h3>
                </div>
                <div class="p-4 sm:p-5 space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">المستودع الرئيسي (اختياري)</label>
                        <select name="primary_warehouse_id" x-model="warehouseId" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none transition-all">
                            <option value="">— بدون مستودع رئيسي —</option>
                            <template x-for="wh in warehouses" :key="wh.id">
                                <option :value="wh.id" x-text="wh.name + ' (' + (wh.city || '—') + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-3">مناطق الشحن المُغطّاة <span class="text-rose-500">*</span></label>

                        <div x-show="loadingZones" class="text-center py-6">
                            <div class="w-8 h-8 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin mx-auto"></div>
                            <p class="text-xs font-bold text-slate-500 mt-2">جاري التحميل...</p>
                        </div>

                        <div x-show="!loadingZones && shippingZones.length === 0" class="bg-amber-50 border border-amber-200/60 rounded-xl p-4 text-xs sm:text-sm text-amber-800">
                            <i class="fas fa-exclamation-triangle me-1"></i> لا توجد مناطق شحن مُعرَّفة لهذا الفرع.
                        </div>

                        {{-- Zones Container — يُملأ عبر JS --}}
                        <div id="zones-container" class="space-y-4"></div>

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
                            <option value="full_time" @selected(old('contract_type', 'full_time') === 'full_time')>دوام كامل</option>
                            <option value="part_time" @selected(old('contract_type') === 'part_time')>دوام جزئي</option>
                            <option value="freelance" @selected(old('contract_type') === 'freelance')>مستقل</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">بداية العقد</label>
                        <input type="date" name="contract_start_at" value="{{ old('contract_start_at', now()->format('Y-m-d')) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نهاية العقد</label>
                        <input type="date" name="contract_end_at" value="{{ old('contract_end_at') }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الراتب الأساسي</label>
                        <input type="number" name="salary_base" step="0.01" min="0" value="{{ old('salary_base', 0) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع العمولة <span class="text-rose-500">*</span></label>
                        <select name="commission_type" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                            <option value="per_task"   @selected(old('commission_type', 'per_task') === 'per_task')>ثابت لكل مهمة</option>
                            <option value="percentage" @selected(old('commission_type') === 'percentage')>نسبة من القيمة</option>
                            <option value="hybrid"     @selected(old('commission_type') === 'hybrid')>مختلط</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">قيمة العمولة <span class="text-rose-500">*</span></label>
                        <input type="number" name="commission_value" step="0.01" min="0" required value="{{ old('commission_value', 15) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- 10. البنك --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-blue-50 via-white to-blue-50/30 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 shadow-md shadow-blue-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-university text-white text-xs"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">البيانات البنكية (اختياري)</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم البنك</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">IBAN</label>
                        <input type="text" name="bank_iban" dir="ltr" value="{{ old('bank_iban') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم صاحب الحساب</label>
                        <input type="text" name="bank_account_name" value="{{ old('bank_account_name') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">SWIFT Code</label>
                        <input type="text" name="bank_swift" dir="ltr" value="{{ old('bank_swift') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-blue-400 focus:bg-white outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- 11. Sticky Save Bar --}}
            <div class="sticky bottom-4 z-30 bg-white rounded-2xl md:rounded-3xl border border-slate-200/80 p-4 shadow-xl shadow-slate-900/10 backdrop-blur-md bg-white/95">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.delivery.agents.index') }}"
                           class="inline-flex items-center justify-center min-h-[48px] px-5 py-2.5 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-xl text-sm font-bold transition-colors">
                            <i class="fas fa-times me-1.5"></i> إلغاء
                        </a>
                        <p class="text-[11px] text-slate-500 hidden md:flex items-center gap-1.5 font-medium">
                            <i class="fas fa-shield-alt text-emerald-500"></i> سيتم إنشاء الحساب وتحويله تلقائياً
                        </p>
                    </div>

                    <button type="submit"
                            :disabled="!branchId"
                            :class="!branchId ? 'opacity-50 cursor-not-allowed' : 'hover:shadow-2xl hover:-translate-y-0.5'"
                            class="inline-flex items-center justify-center gap-2 min-h-[52px] px-8 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold rounded-xl shadow-lg shadow-indigo-500/30 transition-all duration-300">
                        <i class="fas fa-save text-sm"></i>
                        <span class="text-sm">حفظ المندوب</span>
                    </button>
                </div>

                <template x-if="!branchId">
                    <p class="text-[11px] text-amber-600 font-bold mt-3 text-center bg-amber-50 py-1.5 rounded-lg border border-amber-200/60 flex items-center justify-center gap-1.5">
                        <i class="fas fa-info-circle"></i> اختر الفرع أولاً لتفعيل زر الحفظ
                    </p>
                </template>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// ═══════════════════════════════════════════════════════════════
// ✅ دوال JS الخالصة لبناء المناطق والمدن (لا Alpine)
// ═══════════════════════════════════════════════════════════════

window.onZoneCheckboxChange = function (checkbox) {
    const zoneId = checkbox.dataset.zoneId;

    // اعرض/اخفِ قسم المدن
    const citiesSection = document.querySelector(`.cities-section[data-zone-id="${zoneId}"]`);
    if (citiesSection) {
        citiesSection.style.display = checkbox.checked ? 'block' : 'none';
    }

    // عند الإلغاء → ألغِ كل المدن
    if (!checkbox.checked) {
        document.querySelectorAll(`.city-checkbox[data-zone-id="${zoneId}"]`).forEach(cb => {
            cb.checked = false;
            updateCityLabelStyle(cb);
        });
        updateCityCount(zoneId);

        // احذف الـ radio
        const radio = document.querySelector(`.primary-radio[data-zone-id="${zoneId}"]`);
        if (radio) radio.checked = false;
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
        label.classList.remove('bg-white', 'border-slate-200');
    } else {
        label.classList.remove('bg-emerald-50', 'border-emerald-300');
        label.classList.add('bg-white', 'border-slate-200');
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
        wrapper.classList.remove('border-slate-200');
    } else {
        wrapper.classList.remove('border-emerald-400', 'bg-emerald-50/30');
        wrapper.classList.add('border-slate-200');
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

/**
 * ✅ بناء HTML للمناطق — Pure JS
 */
window.renderZonesHtml = function (zones) {
    if (!Array.isArray(zones) || zones.length === 0) {
        return '<div class="text-center py-6 text-slate-500 font-bold">لا توجد مناطق متاحة</div>';
    }

    let html = '';

    zones.forEach(zone => {
        const cities = Array.isArray(zone.cities) ? zone.cities : [];
        const cityCount = cities.length;

        html += `
            <div class="border border-slate-200 rounded-xl overflow-hidden transition-colors duration-200"
                 id="zone-wrapper-${zone.id}"
                 data-zone-id="${zone.id}">

                {{-- Header --}}
                <label class="flex items-start gap-3 p-4 cursor-pointer hover:bg-slate-50/50 transition-colors">
                    <input type="checkbox"
                           name="shipping_zone_ids[]"
                           value="${zone.id}"
                           data-zone-id="${zone.id}"
                           onchange="onZoneCheckboxChange(this)"
                           class="zone-checkbox mt-1 w-5 h-5 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500">

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900">${zone.name}</p>
                                <p class="text-xs text-slate-500 mt-0.5">${zone.description || '—'}</p>
                            </div>
                            ${cityCount > 0 ? `
                                <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full whitespace-nowrap font-bold">
                                    <span class="selected-cities-count" data-zone-id="${zone.id}">0</span>
                                    / ${cityCount} مدينة
                                </span>
                            ` : ''}
                        </div>

                        ${cityCount > 0 ? `
                            <div class="flex items-center gap-2 mt-2 flex-wrap">
                                <span class="text-[10px] bg-sky-50 text-sky-700 px-2 py-0.5 rounded font-bold">
                                    <i class="fas fa-city"></i>
                                    ${cities.slice(0, 3).join('، ')}${cities.length > 3 ? ' +' + (cities.length - 3) : ''}
                                </span>
                            </div>
                        ` : ''}
                    </div>

                    <label @click.stop class="flex items-center gap-1 text-xs flex-shrink-0 cursor-pointer" style="display: none;">
                        <input type="radio"
                               name="primary_zone_id"
                               value="${zone.id}"
                               data-zone-id="${zone.id}"
                               class="primary-radio w-4 h-4 text-emerald-600">
                        <span class="text-emerald-600 font-medium">رئيسية</span>
                    </label>
                </label>

                ${cityCount > 0 ? `
                    <div class="border-t border-slate-200 bg-slate-50 p-4 cities-section"
                         data-zone-id="${zone.id}"
                         style="display: none;">

                        <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-city text-sky-500 text-xs"></i>
                                <span class="text-xs font-bold text-slate-700">اختر المدن المغطّاة</span>
                                <span class="text-[10px] text-slate-500">(فارغة = تغطية كاملة)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        onclick="selectAllCities(${zone.id})"
                                        class="text-[11px] text-sky-600 hover:text-sky-800 font-bold transition-colors">
                                    <i class="fas fa-check-double"></i> تحديد الكل
                                </button>
                                <span class="text-slate-300">|</span>
                                <button type="button"
                                        onclick="clearAllCities(${zone.id})"
                                        class="text-[11px] text-rose-600 hover:text-rose-800 font-bold transition-colors">
                                    <i class="fas fa-times"></i> إلغاء الكل
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2">
                            ${cities.map(city => `
                                <label class="city-label flex items-center gap-2 p-2 rounded-lg
                                              cursor-pointer transition-colors text-xs hover:bg-white
                                              bg-white border border-slate-200 shadow-sm"
                                       data-zone-id="${zone.id}"
                                       data-city="${city}">
                                    <input type="checkbox"
                                           name="zone_cities[${zone.id}][]"
                                           value="${city}"
                                           data-zone-id="${zone.id}"
                                           data-city="${city}"
                                           onchange="onCityCheckboxChange(this)"
                                           class="city-checkbox w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500">
                                    <span class="font-bold text-slate-700">${city}</span>
                                </label>
                            `).join('')}
                        </div>
                    </div>
                ` : `
                    <div class="border-t border-slate-200 bg-slate-50 p-3 text-xs text-slate-500 cities-section"
                         data-zone-id="${zone.id}"
                         style="display: none;">
                        <i class="fas fa-info-circle"></i>
                        المنطقة لا تحتوي على مدن مُعرَّفة — تغطية كاملة.
                    </div>
                `}
            </div>
        `;
    });

    return html;
};

/**
 * ✅ Alpine component
 */
function agentCreateForm() {
    return {
        saving: false,
        loadingZones: false,

        branchId:    '{{ old('branch_id', $selectedBranchId ?? '') }}',
        warehouseId: '{{ old('primary_warehouse_id', '') }}',

        warehouses:    @json($warehouses),
        shippingZones: @json($shippingZones),

        avatarPreview: null,
        filePreviews: {
            national_id_front:    null,
            national_id_back:     null,
            driver_license_image: null,
        },

        // ═══════════════════════════════════════════════════════════
        // Init
        // ═══════════════════════════════════════════════════════════
        init() {
            // ✅ إذا كان branchId موجوداً → حمّل المناطق
            if (this.branchId) {
                this.loadBranchData().then(() => {
                    // استعادة المدن المختارة من old()
                    this.restoreOldValues();
                });
            }
        },

        /**
         * استعادة القيم من old() عند فشل validation
         */
        restoreOldValues() {
            const oldZoneIds = @json(old('shipping_zone_ids', []));
            const oldCities  = @json(old('zone_cities', []));
            const oldPrimary = {{ old('primary_zone_id') ? (int) old('primary_zone_id') : 'null' }};

            // استعادة المناطق المختارة
            if (Array.isArray(oldZoneIds)) {
                oldZoneIds.forEach(zoneId => {
                    const cb = document.querySelector(`.zone-checkbox[data-zone-id="${zoneId}"]`);
                    if (cb && !cb.checked) {
                        cb.checked = true;
                        window.onZoneCheckboxChange(cb);
                    }
                });
            }

            // استعادة المدن
            if (oldCities && typeof oldCities === 'object') {
                Object.entries(oldCities).forEach(([zoneId, cities]) => {
                    if (Array.isArray(cities)) {
                        cities.forEach(city => {
                            const cb = document.querySelector(
                                `.city-checkbox[data-zone-id="${zoneId}"][data-city="${city}"]`
                            );
                            if (cb && !cb.checked) {
                                cb.checked = true;
                                window.onCityCheckboxChange(cb);
                            }
                        });
                    }
                });
            }

            // استعادة primary
            if (oldPrimary) {
                const radio = document.querySelector(`.primary-radio[data-zone-id="${oldPrimary}"]`);
                if (radio) radio.checked = true;
            }
        },

        // ═══════════════════════════════════════════════════════════
        // Branch Change
        // ═══════════════════════════════════════════════════════════
        onBranchChange() {
            // امسح المناطق الحالية
            const container = document.getElementById('zones-container');
            if (container) container.innerHTML = '';

            if (!this.branchId) {
                this.warehouses = [];
                this.shippingZones = [];
                return;
            }

            this.loadBranchData();
        },

        // ═══════════════════════════════════════════════════════════
        // Load Branch Data
        // ═══════════════════════════════════════════════════════════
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

                // ✅ رسم المناطق
                this.renderZones();

            } catch (e) {
                console.error('Load branch data failed:', e);
                this.notify('فشل تحميل بيانات الفرع', 'error');
            } finally {
                this.loadingZones = false;
            }
        },

        /**
         * ✅ رسم المناطق في DOM
         */
        renderZones() {
            const container = document.getElementById('zones-container');
            if (!container) return;

            container.innerHTML = window.renderZonesHtml(this.shippingZones);
        },

        // ═══════════════════════════════════════════════════════════
        // Files
        // ═══════════════════════════════════════════════════════════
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
            const input = document.getElementById('avatar_input');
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
</script>
@endpush