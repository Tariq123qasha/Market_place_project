@extends('layouts.app')

@section('title', 'الملف الشخصي')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                            rounded-xl md:rounded-2xl
                            bg-gradient-to-br from-indigo-500 to-purple-600
                            shadow-lg shadow-indigo-500/30
                            flex items-center justify-center">
                    <i class="fas fa-user-circle text-white text-base sm:text-lg md:text-xl"></i>
                </div>
            </div>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                    الملف الشخصي
                </h1>
                <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                    <i class="fas fa-info-circle text-indigo-500 text-[10px]"></i>
                    <span>إدارة بياناتك الشخصية وإعدادات الأمان</span>
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             AVATAR + QUICK INFO
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6 md:p-8">

            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row items-center sm:items-start gap-4 sm:gap-6">

                {{-- Avatar --}}
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-full bg-gradient-to-tr from-indigo-400 to-purple-400 blur-md opacity-60"></div>
                    <img id="profile-avatar-preview"
                         src="{{ auth()->user()->avatar_url }}"
                         alt="{{ auth()->user()->full_name }}"
                         class="relative w-24 h-24 sm:w-28 sm:h-28 md:w-32 md:h-32
                                rounded-full object-cover
                                ring-4 ring-white/20
                                shadow-2xl shadow-indigo-950/50"
                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->full_name) }}&background=6366f1&color=fff&size=200'">

                    <label for="profile-avatar-upload"
                           title="تغيير الصورة"
                           aria-label="تغيير الصورة"
                           class="absolute bottom-1 end-1
                                  w-9 h-9 sm:w-10 sm:h-10
                                  bg-gradient-to-br from-indigo-500 to-purple-600
                                  text-white
                                  rounded-full
                                  flex items-center justify-center
                                  cursor-pointer
                                  ring-2 ring-slate-900
                                  shadow-lg shadow-indigo-500/40
                                  hover:scale-110 active:scale-95
                                  transition-all duration-200">
                        <i class="fas fa-camera text-xs sm:text-sm"></i>
                    </label>
                </div>

                {{-- Info --}}
                <div class="flex-1 min-w-0 text-center sm:text-start">
                    <h2 class="text-lg sm:text-xl md:text-2xl font-bold text-white tracking-tight truncate">
                        {{ auth()->user()->full_name }}
                    </h2>
                    <p class="text-[11px] sm:text-sm text-slate-300 mt-1 truncate" dir="ltr">
                        <i class="fas fa-envelope text-slate-400 text-[10px] me-1"></i>
                        {{ auth()->user()->email }}
                    </p>

                    @if(auth()->user()->phone)
                    <p class="text-[11px] sm:text-sm text-slate-300 mt-0.5 truncate" dir="ltr">
                        <i class="fas fa-phone text-slate-400 text-[10px] me-1"></i>
                        {{ auth()->user()->phone }}
                    </p>
                    @endif

                    {{-- Badge --}}
                    <div class="mt-3 inline-flex items-center gap-1.5
                                px-2.5 py-1
                                bg-white/10 backdrop-blur-sm
                                border border-white/20
                                rounded-full">
                        <span class="relative flex w-1.5 h-1.5">
                            <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                            <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-400"></span>
                        </span>
                        <span class="text-[10px] sm:text-[11px] font-bold text-white">
                            حساب نشط
                        </span>
                    </div>

                    <p class="text-[10px] sm:text-xs text-slate-400 mt-3">
                        <i class="fas fa-info-circle text-[10px]"></i>
                        JPG، PNG — حتى 2 ميجابايت
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             PROFILE INFORMATION
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                            shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-user-edit text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                        المعلومات الشخصية
                    </h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                        الاسم والبريد ومعلومات التواصل
                    </p>
                </div>
            </div>

            {{-- Body --}}
            <div class="p-4 sm:p-5 md:p-6">

                {{-- Success Alert --}}
                @if(session('success'))
                <div class="relative overflow-hidden rounded-2xl
                            bg-gradient-to-l from-emerald-50 to-teal-50
                            border border-emerald-200/60 p-3.5 sm:p-4 mb-5">
                    <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                    shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-check text-white text-sm"></i>
                        </div>
                        <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">
                            {{ session('success') }}
                        </p>
                    </div>
                </div>
                @endif

                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 sm:space-y-5">
                    @csrf
                    @method('PUT')

                    <input type="file" id="profile-avatar-upload" name="avatar" accept="image/*" class="hidden"
                           onchange="previewAvatar(event)">

                    {{-- Names --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label for="first_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                                <i class="fas fa-user text-indigo-500 text-[10px] me-1"></i>
                                الاسم الأول
                            </label>
                            <div class="relative group">
                                <i class="fas fa-user absolute end-3 top-1/2 -translate-y-1/2
                                          text-slate-300 group-focus-within:text-indigo-500
                                          text-[11px] transition-colors pointer-events-none"></i>
                                <input type="text"
                                       id="first_name"
                                       name="first_name"
                                       value="{{ old('first_name', auth()->user()->first_name) }}"
                                       class="w-full pe-10 ps-3 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400
                                              focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                              outline-none transition-all duration-200
                                              @error('first_name') border-rose-300 bg-rose-50 @enderror">
                            </div>
                            @error('first_name')
                            <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                                <i class="fas fa-info-circle text-[9px]"></i>
                                <span>{{ $message }}</span>
                            </p>
                            @enderror
                        </div>

                        <div>
                            <label for="last_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                                <i class="fas fa-user text-indigo-500 text-[10px] me-1"></i>
                                الاسم الأخير
                            </label>
                            <div class="relative group">
                                <i class="fas fa-user absolute end-3 top-1/2 -translate-y-1/2
                                          text-slate-300 group-focus-within:text-indigo-500
                                          text-[11px] transition-colors pointer-events-none"></i>
                                <input type="text"
                                       id="last_name"
                                       name="last_name"
                                       value="{{ old('last_name', auth()->user()->last_name) }}"
                                       class="w-full pe-10 ps-3 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400
                                              focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                              outline-none transition-all duration-200
                                              @error('last_name') border-rose-300 bg-rose-50 @enderror">
                            </div>
                            @error('last_name')
                            <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                                <i class="fas fa-info-circle text-[9px]"></i>
                                <span>{{ $message }}</span>
                            </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-envelope text-indigo-500 text-[10px] me-1"></i>
                            البريد الإلكتروني
                        </label>
                        <div class="relative group">
                            <i class="fas fa-envelope absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email', auth()->user()->email) }}"
                                   dir="ltr"
                                   class="w-full pe-10 ps-3 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('email') border-rose-300 bg-rose-50 @enderror">
                        </div>
                        @error('email')
                        <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label for="phone" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-phone text-indigo-500 text-[10px] me-1"></i>
                            رقم الهاتف
                        </label>
                        <div class="relative group">
                            <i class="fas fa-phone absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input type="tel"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone', auth()->user()->phone) }}"
                                   placeholder="5xxxxxxxx"
                                   dir="ltr"
                                   class="w-full pe-10 ps-3 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                        </div>
                    </div>

                    {{-- Submit --}}
                    <div class="pt-2">
                        <button type="submit"
                                class="group relative w-full sm:w-auto
                                       inline-flex items-center justify-center gap-2
                                       min-h-[48px] px-6 sm:px-8
                                       bg-gradient-to-l from-indigo-600 to-purple-600
                                       hover:from-indigo-700 hover:to-purple-700
                                       text-white
                                       font-bold text-xs sm:text-sm
                                       rounded-xl
                                       shadow-lg shadow-indigo-500/30
                                       hover:shadow-xl hover:shadow-indigo-500/40
                                       hover:-translate-y-0.5
                                       active:scale-[0.98]
                                       transition-all duration-300">
                            <i class="fas fa-save text-xs
                                      group-hover:scale-110 transition-transform duration-300"></i>
                            <span>حفظ التغييرات</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             CHANGE PASSWORD
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-lock text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                        تغيير كلمة المرور
                    </h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                        لحماية حسابك، اختر كلمة مرور قوية
                    </p>
                </div>
            </div>

            {{-- Body --}}
            <div class="p-4 sm:p-5 md:p-6">
                <form action="{{ route('profile.password.update') }}" method="POST" class="space-y-4 sm:space-y-5"
                      x-data="passwordForm()">
                    @csrf
                    @method('PUT')

                    {{-- Current Password --}}
                    <div>
                        <label for="current_password" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-lock text-emerald-500 text-[10px] me-1"></i>
                            كلمة المرور الحالية
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-emerald-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showCurrent ? 'text' : 'password'"
                                   id="current_password"
                                   name="current_password"
                                   placeholder="••••••••"
                                   dir="ltr"
                                   class="w-full pe-10 ps-11 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('current_password') border-rose-300 bg-rose-50 @enderror">
                            <button type="button" @click="showCurrent = !showCurrent"
                                    aria-label="إظهار/إخفاء"
                                    class="absolute start-3 top-1/2 -translate-y-1/2
                                           w-7 h-7 rounded-lg
                                           text-slate-400 hover:text-slate-700
                                           hover:bg-slate-200/50
                                           flex items-center justify-center
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas text-xs" :class="showCurrent ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('current_password')
                        <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    {{-- New Password --}}
                    <div>
                        <label for="password" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-key text-emerald-500 text-[10px] me-1"></i>
                            كلمة المرور الجديدة
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-emerald-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showNew ? 'text' : 'password'"
                                   id="password"
                                   name="password"
                                   x-model="newPassword"
                                   @input="checkStrength()"
                                   placeholder="••••••••"
                                   dir="ltr"
                                   class="w-full pe-10 ps-11 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('password') border-rose-300 bg-rose-50 @enderror">
                            <button type="button" @click="showNew = !showNew"
                                    aria-label="إظهار/إخفاء"
                                    class="absolute start-3 top-1/2 -translate-y-1/2
                                           w-7 h-7 rounded-lg
                                           text-slate-400 hover:text-slate-700
                                           hover:bg-slate-200/50
                                           flex items-center justify-center
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas text-xs" :class="showNew ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>

                        {{-- Strength Meter --}}
                        <div x-show="newPassword.length > 0" x-transition.opacity x-cloak class="mt-2.5">
                            <div class="flex gap-1 mb-1.5">
                                <template x-for="i in 5" :key="i">
                                    <div class="h-1 flex-1 rounded-full transition-all duration-300"
                                         :class="{
                                             'bg-rose-500': passwordStrength > 0 && passwordStrength < 3 && i <= passwordStrength,
                                             'bg-amber-500': passwordStrength === 3 && i <= passwordStrength,
                                             'bg-emerald-500': passwordStrength >= 4 && i <= passwordStrength,
                                             'bg-slate-200': i > passwordStrength,
                                         }"></div>
                                </template>
                            </div>
                            <p class="text-[10px] sm:text-[11px] font-bold" :class="{
                                'text-rose-600': passwordStrength < 3,
                                'text-amber-600': passwordStrength === 3,
                                'text-emerald-600': passwordStrength >= 4,
                            }">
                                <span x-show="passwordStrength < 3">
                                    <i class="fas fa-circle text-[6px]"></i>
                                    ضعيفة — أضف أحرفاً كبيرة وأرقاماً
                                </span>
                                <span x-show="passwordStrength === 3">
                                    <i class="fas fa-circle text-[6px]"></i>
                                    متوسطة — يمكنك تحسينها
                                </span>
                                <span x-show="passwordStrength === 4">
                                    <i class="fas fa-circle text-[6px]"></i>
                                    قوية
                                </span>
                                <span x-show="passwordStrength >= 5">
                                    <i class="fas fa-circle text-[6px]"></i>
                                    قوية جداً — ممتازة!
                                </span>
                            </p>
                        </div>

                        @error('password')
                        <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    {{-- Confirm Password --}}
                    <div>
                        <label for="password_confirmation" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-lock text-emerald-500 text-[10px] me-1"></i>
                            تأكيد كلمة المرور
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-emerald-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showConfirm ? 'text' : 'password'"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   placeholder="••••••••"
                                   dir="ltr"
                                   class="w-full pe-10 ps-11 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                            <button type="button" @click="showConfirm = !showConfirm"
                                    aria-label="إظهار/إخفاء"
                                    class="absolute start-3 top-1/2 -translate-y-1/2
                                           w-7 h-7 rounded-lg
                                           text-slate-400 hover:text-slate-700
                                           hover:bg-slate-200/50
                                           flex items-center justify-center
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas text-xs" :class="showConfirm ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Submit --}}
                    <div class="pt-2">
                        <button type="submit"
                                class="group relative w-full sm:w-auto
                                       inline-flex items-center justify-center gap-2
                                       min-h-[48px] px-6 sm:px-8
                                       bg-gradient-to-l from-emerald-600 to-teal-600
                                       hover:from-emerald-700 hover:to-teal-700
                                       text-white
                                       font-bold text-xs sm:text-sm
                                       rounded-xl
                                       shadow-lg shadow-emerald-500/30
                                       hover:shadow-xl hover:shadow-emerald-500/40
                                       hover:-translate-y-0.5
                                       active:scale-[0.98]
                                       transition-all duration-300">
                            <i class="fas fa-key text-xs
                                      group-hover:scale-110 transition-transform duration-300"></i>
                            <span>تغيير كلمة المرور</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             DANGER ZONE — DELETE ACCOUNT
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-l from-rose-50 via-red-50 to-rose-50
                    border-2 border-rose-200/70
                    shadow-sm">

            <div class="absolute -top-12 -end-12 w-32 h-32 bg-rose-200/40 rounded-full blur-2xl"></div>

            <div class="relative p-4 sm:p-5 border-b border-rose-200/70 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-rose-900 text-sm sm:text-base tracking-tight">
                        منطقة الخطر — حذف الحساب
                    </h2>
                    <p class="text-[10px] sm:text-[11px] text-rose-700 mt-0.5">
                        هذا الإجراء لا يمكن التراجع عنه
                    </p>
                </div>
            </div>

            <div class="relative p-4 sm:p-5 md:p-6 space-y-4">

                {{-- Warning --}}
                <div class="rounded-xl bg-white/70 backdrop-blur-sm border border-rose-200 p-3.5 sm:p-4">
                    <p class="text-[11px] sm:text-xs text-rose-800 leading-relaxed flex items-start gap-2">
                        <i class="fas fa-info-circle text-rose-500 text-xs mt-0.5 shrink-0"></i>
                        <span>
                            بمجرد حذف حسابك، سيتم حذف جميع بياناتك بشكل دائم
                            (الطلبات، المراجعات، الإشعارات، إلخ).
                            <strong>لا يمكن التراجع عن هذا الإجراء.</strong>
                        </span>
                    </p>
                </div>

                <form action="{{ route('profile.destroy') }}" method="POST" class="space-y-4"
                      onsubmit="return confirm('هل أنت متأكد تماماً من حذف حسابك؟ لا يمكن التراجع!')">
                    @csrf
                    @method('DELETE')

                    <div>
                        <label for="delete_password" class="block text-[11px] sm:text-xs font-bold text-rose-900 mb-1.5">
                            <i class="fas fa-lock text-rose-500 text-[10px] me-1"></i>
                            أدخل كلمة المرور لتأكيد الحذف
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-rose-300 group-focus-within:text-rose-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input type="password"
                                   id="delete_password"
                                   name="password"
                                   placeholder="••••••••"
                                   dir="ltr"
                                   required
                                   class="w-full pe-10 ps-3 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-white hover:bg-rose-50/50
                                          border-2 border-rose-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                        </div>
                    </div>

                    <button type="submit"
                            class="group relative w-full sm:w-auto
                                   inline-flex items-center justify-center gap-2
                                   min-h-[48px] px-6 sm:px-8
                                   bg-gradient-to-l from-rose-600 to-red-600
                                   hover:from-rose-700 hover:to-red-700
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-lg shadow-rose-500/30
                                   hover:shadow-xl hover:shadow-rose-500/40
                                   hover:-translate-y-0.5
                                   active:scale-[0.98]
                                   transition-all duration-300">
                        <i class="fas fa-trash text-xs
                                  group-hover/btn:scale-110 transition-transform duration-300"></i>
                        <span>حذف الحساب نهائياً</span>
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    function previewAvatar(event) {
        const file = event.target.files[0];
        if (!file) return;

        if (file.size > 2 * 1024 * 1024) {
            alert('حجم الصورة يجب أن يكون أقل من 2MB');
            event.target.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function () {
            document.getElementById('profile-avatar-preview').src = reader.result;
        }
        reader.readAsDataURL(file);
    }

    function passwordForm() {
        return {
            showCurrent: false,
            showNew: false,
            showConfirm: false,
            newPassword: '',
            passwordStrength: 0,

            checkStrength() {
                let score = 0;
                if (this.newPassword.length >= 8) score++;
                if (/[A-Z]/.test(this.newPassword)) score++;
                if (/[a-z]/.test(this.newPassword)) score++;
                if (/[0-9]/.test(this.newPassword)) score++;
                if (/[^A-Za-z0-9]/.test(this.newPassword)) score++;
                this.passwordStrength = score;
            },
        }
    }
</script>
@endpush