@extends('layouts.auth')

@section('title', 'إنشاء حساب جديد')
@section('meta_description', 'سجّل حسابك الجديد في ' . $siteName . ' وابدأ التسوق الآن')

@section('content')
<div class="min-h-screen flex" x-data="registerForm()" x-init="init()">

    {{-- ═══════════════════════════════════════════════════════════════
         LEFT — Hero (Desktop)
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="hidden lg:flex lg:w-[45%] xl:w-1/2
                bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                relative overflow-hidden">

        {{-- Orbs --}}
        <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-500/15 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 start-1/2 w-96 h-96 bg-cyan-500/5 rounded-full blur-3xl"></div>

        {{-- Dotted pattern --}}
        <div class="absolute inset-0 opacity-[0.03]"
             style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative w-full flex items-center justify-center p-10 xl:p-14">
            <div class="text-center text-white max-w-md xl:max-w-lg">

                {{-- Logo --}}
                @if($siteLogo)
                <div class="relative inline-block mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <img src="{{ $siteLogo }}"
                         alt="{{ $siteName }}"
                         class="relative w-20 h-20 xl:w-24 xl:h-24
                                rounded-3xl object-cover
                                ring-2 ring-white/20
                                shadow-2xl shadow-indigo-950/50">
                </div>
                @else
                <div class="relative inline-block mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 xl:w-24 xl:h-24
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                ring-1 ring-white/20
                                shadow-2xl shadow-indigo-950/50
                                flex items-center justify-center">
                        <i class="fas fa-store text-3xl xl:text-4xl"></i>
                    </div>
                </div>
                @endif

                {{-- Site Name --}}
                <h2 class="text-2xl xl:text-3xl font-bold tracking-tight mb-2">
                    {{ $siteName }}
                </h2>

                <p class="text-[11px] xl:text-xs font-bold text-amber-300 uppercase tracking-[0.2em] mb-5">
                    <i class="fas fa-sparkles text-[10px]"></i>
                    انضم إلينا اليوم
                </p>

                {{-- Description --}}
                @if($siteDescription)
                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    {{ $siteDescription }}
                </p>
                @else
                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    أنشئ حسابك في ثوانٍ وابدأ رحلتك مع آلاف المنتجات من أفضل الفروع.
                </p>
                @endif

                {{-- Feature Pills --}}
                <div class="flex flex-wrap justify-center gap-2 mb-8">
                    @php
                        $features = [
                            ['icon' => 'fa-bolt', 'color' => 'amber', 'label' => 'تفعيل فوري'],
                            ['icon' => 'fa-shield-alt', 'color' => 'emerald', 'label' => 'حماية مشددة'],
                            ['icon' => 'fa-tags', 'color' => 'cyan', 'label' => 'عروض حصرية'],
                        ];
                    @endphp
                    @foreach($features as $f)
                    <span class="inline-flex items-center gap-2
                                 bg-white/10 backdrop-blur-sm
                                 border border-white/10
                                 rounded-full px-3 py-1.5">
                        <i class="fas {{ $f['icon'] }} text-{{ $f['color'] }}-300 text-[10px]"></i>
                        <span class="text-[11px] font-bold">{{ $f['label'] }}</span>
                    </span>
                    @endforeach
                </div>

                {{-- Stats --}}
                <div class="grid grid-cols-3 gap-3 pt-6 border-t border-white/10">
                    @php
                        $stats = [
                            ['value' => '+10K', 'label' => 'عميل سعيد'],
                            ['value' => '+50K', 'label' => 'منتج متنوع'],
                            ['value' => '+500', 'label' => 'فرع معتمد'],
                        ];
                    @endphp
                    @foreach($stats as $index => $stat)
                    <div class="{{ $index === 1 ? 'border-x border-white/10' : '' }}">
                        <p class="text-xl xl:text-2xl font-bold tabular-nums">{{ $stat['value'] }}</p>
                        <p class="text-slate-400 text-[10px] xl:text-xs mt-1">{{ $stat['label'] }}</p>
                    </div>
                    @endforeach
                </div>

                {{-- Social --}}
                @if($facebookUrl || $twitterUrl || $instagramUrl || $whatsappNumber)
                <div class="flex justify-center gap-2 mt-8">
                    @if($facebookUrl)
                    <a href="{{ $facebookUrl }}" target="_blank" rel="noopener" aria-label="Facebook"
                       class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20
                              border border-white/10
                              flex items-center justify-center
                              hover:scale-110 active:scale-95
                              transition-all duration-200">
                        <i class="fab fa-facebook-f text-xs"></i>
                    </a>
                    @endif
                    @if($twitterUrl)
                    <a href="{{ $twitterUrl }}" target="_blank" rel="noopener" aria-label="Twitter"
                       class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20
                              border border-white/10
                              flex items-center justify-center
                              hover:scale-110 active:scale-95
                              transition-all duration-200">
                        <i class="fab fa-twitter text-xs"></i>
                    </a>
                    @endif
                    @if($instagramUrl)
                    <a href="{{ $instagramUrl }}" target="_blank" rel="noopener" aria-label="Instagram"
                       class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20
                              border border-white/10
                              flex items-center justify-center
                              hover:scale-110 active:scale-95
                              transition-all duration-200">
                        <i class="fab fa-instagram text-xs"></i>
                    </a>
                    @endif
                    @if($whatsappNumber)
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $whatsappNumber) }}"
                       target="_blank" rel="noopener" aria-label="WhatsApp"
                       class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20
                              border border-white/10
                              flex items-center justify-center
                              hover:scale-110 active:scale-95
                              transition-all duration-200">
                        <i class="fab fa-whatsapp text-xs"></i>
                    </a>
                    @endif
                </div>
                @endif

            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         RIGHT — Registration Form
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="flex-1 flex items-start lg:items-center justify-center
                px-3 sm:px-5 md:px-6 lg:px-8
                py-6 sm:py-8 lg:py-12
                bg-slate-50/70
                overflow-y-auto">
        <div class="w-full max-w-md">

            {{-- Logo (Mobile) --}}
            <div class="text-center mb-6 lg:mb-7">
                <a href="{{ route('home') }}" class="inline-block group">
                    @if($siteLogo)
                    <img src="{{ $siteLogo }}"
                         alt="{{ $siteName }}"
                         class="w-14 h-14 rounded-2xl object-cover mx-auto
                                shadow-lg shadow-indigo-500/25
                                group-hover:shadow-xl group-hover:scale-105
                                transition-all duration-300">
                    @else
                    <div class="w-14 h-14 rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                flex items-center justify-center mx-auto
                                shadow-lg shadow-indigo-500/25
                                group-hover:shadow-xl group-hover:scale-105
                                transition-all duration-300">
                        <i class="fas fa-store text-white text-xl"></i>
                    </div>
                    @endif
                </a>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-4 tracking-tight">{{ $siteName }}</h1>
                <p class="text-slate-500 mt-1 text-[11px] sm:text-xs">إنشاء حساب جديد</p>
            </div>

            {{-- Progress Indicator --}}
            <div class="flex items-center justify-center mb-5 gap-2">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                text-white font-bold text-sm
                                flex items-center justify-center
                                shadow-md shadow-indigo-500/30">
                        1
                    </div>
                    <span class="text-[11px] sm:text-xs font-bold text-slate-800">بياناتك</span>
                </div>
                <div class="w-10 h-0.5 bg-gradient-to-r from-indigo-500 to-slate-200 rounded-full"></div>
                <div class="flex items-center gap-2 opacity-40">
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-500 font-bold text-sm
                                flex items-center justify-center">
                        2
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500">التحقق</span>
                </div>
            </div>

            {{-- Card --}}
            <div class="bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70
                        shadow-xl shadow-slate-200/40
                        p-5 sm:p-6 md:p-7">

                <form method="POST" action="{{ route('register.submit') }}"
                      enctype="multipart/form-data"
                      class="space-y-4 sm:space-y-5">
                    @csrf

                    {{-- Avatar --}}
                    <div class="flex items-center gap-4">
                        <div class="relative shrink-0">
                            <img id="avatar-preview"
                                 src="{{ old('avatar_url', 'https://ui-avatars.com/api/?name=' . urlencode(old('first_name', 'User') . ' ' . old('last_name', '')) . '&background=6366f1&color=fff&size=100&font-size=0.4') }}"
                                 alt="Avatar"
                                 class="w-16 h-16 rounded-2xl object-cover
                                        ring-2 ring-slate-200
                                        shadow-md">
                            <label for="avatar-upload"
                                   title="تغيير الصورة"
                                   aria-label="تغيير الصورة"
                                   class="absolute -bottom-1 -end-1
                                          w-7 h-7
                                          bg-gradient-to-br from-indigo-500 to-purple-600
                                          text-white rounded-full
                                          flex items-center justify-center
                                          cursor-pointer
                                          shadow-md shadow-indigo-500/40
                                          hover:scale-110 active:scale-95
                                          transition-all duration-200">
                                <i class="fas fa-camera text-[10px]"></i>
                            </label>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-slate-800">الصورة الشخصية</p>
                            <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">
                                <i class="fas fa-info-circle text-[9px]"></i>
                                اختياري — JPG، PNG بحد أقصى 2MB
                            </p>
                            <input type="file" id="avatar-upload" name="avatar" accept="image/*"
                                   class="hidden" onchange="previewAvatar(event)">
                        </div>
                    </div>
                    @error('avatar')
                    <p class="text-rose-500 text-[11px] -mt-3">{{ $message }}</p>
                    @enderror

                    {{-- Names --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="first_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                                الاسم الأول <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative group">
                                <i class="fas fa-user absolute end-3 top-1/2 -translate-y-1/2
                                          text-slate-300 group-focus-within:text-indigo-500
                                          text-[11px] transition-colors pointer-events-none"></i>
                                <input type="text" id="first_name" name="first_name"
                                       value="{{ old('first_name') }}"
                                       placeholder="محمد"
                                       required autocomplete="given-name"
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
                            <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="last_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                                الاسم الأخير <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative group">
                                <i class="fas fa-user absolute end-3 top-1/2 -translate-y-1/2
                                          text-slate-300 group-focus-within:text-indigo-500
                                          text-[11px] transition-colors pointer-events-none"></i>
                                <input type="text" id="last_name" name="last_name"
                                       value="{{ old('last_name') }}"
                                       placeholder="أحمد"
                                       required autocomplete="family-name"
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
                            <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            البريد الإلكتروني <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative group">
                            <i class="fas fa-envelope absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input type="email" id="email" name="email"
                                   value="{{ old('email') }}"
                                   placeholder="example@email.com"
                                   required autocomplete="email" dir="ltr"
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
                        <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            سنرسل رابط التحقق إلى هذا البريد
                        </p>
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label for="phone" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            رقم الهاتف
                            <span class="text-slate-400 font-normal">(اختياري)</span>
                        </label>
                        <div class="flex gap-2">
                            <div class="relative shrink-0">
                                <select name="phone_country_code"
                                        class="pe-8 ps-3 py-3
                                               min-h-[48px]
                                               appearance-none
                                               text-xs sm:text-sm
                                               bg-slate-50 hover:bg-slate-100
                                               border-2 border-slate-200
                                               rounded-xl
                                               text-slate-800
                                               focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                               outline-none transition-all duration-200
                                               cursor-pointer">
                                    @foreach([
                                        '+967' => '🇾🇪 +967',
                                        '+966' => '🇸🇦 +966',
                                        '+971' => '🇦🇪 +971',
                                        '+965' => '🇰🇼 +965',
                                        '+974' => '🇶🇦 +974',
                                        '+973' => '🇧🇭 +973',
                                        '+968' => '🇴🇲 +968',
                                        '+962' => '🇯🇴 +962',
                                        '+20'  => '🇪🇬 +20',
                                        '+964' => '🇮🇶 +964',
                                        '+963' => '🇸🇾 +963',
                                        '+961' => '🇱🇧 +961',
                                        '+212' => '🇲🇦 +212',
                                        '+213' => '🇩🇿 +213',
                                        '+216' => '🇹🇳 +216',
                                        '+218' => '🇱🇾 +218',
                                        '+249' => '🇸🇩 +249',
                                        '+1'   => '🇺🇸 +1',
                                        '+44'  => '🇬🇧 +44',
                                        '+90'  => '🇹🇷 +90',
                                        '+49'  => '🇩🇪 +49',
                                        '+33'  => '🇫🇷 +33',
                                    ] as $code => $label)
                                    <option value="{{ $code }}" @selected(old('phone_country_code', '+967') === $code)>
                                        {{ $label }}
                                    </option>
                                    @endforeach
                                </select>
                                <i class="fas fa-chevron-down absolute end-2.5 top-1/2 -translate-y-1/2
                                          text-slate-400 text-[10px] pointer-events-none"></i>
                            </div>

                            <div class="flex-1 relative group">
                                <input type="tel" id="phone" name="phone"
                                       value="{{ old('phone') }}"
                                       placeholder="7xxxxxxxx"
                                       dir="ltr"
                                       class="w-full pe-3 ps-3 py-3
                                              min-h-[48px]
                                              text-xs sm:text-sm tabular-nums
                                              bg-slate-50 hover:bg-slate-100
                                              border-2 border-slate-200
                                              rounded-xl
                                              text-slate-900 placeholder:text-slate-400 text-end
                                              focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                              outline-none transition-all duration-200
                                              @error('phone') border-rose-300 bg-rose-50 @enderror">
                            </div>
                        </div>
                        @error('phone')
                        <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            كلمة المرور <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showPassword ? 'text' : 'password'"
                                   id="password" name="password"
                                   x-model="password" @input="checkStrength()"
                                   placeholder="••••••••"
                                   required autocomplete="new-password" dir="ltr"
                                   class="w-full pe-10 ps-11 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('password') border-rose-300 bg-rose-50 @enderror">
                            <button type="button" @click="showPassword = !showPassword"
                                    aria-label="إظهار/إخفاء كلمة المرور"
                                    class="absolute start-3 top-1/2 -translate-y-1/2
                                           w-7 h-7 rounded-lg
                                           text-slate-400 hover:text-slate-700
                                           hover:bg-slate-200/50
                                           flex items-center justify-center
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas text-xs" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>

                        {{-- Strength Meter --}}
                        <div x-show="password.length > 0" x-transition.opacity x-cloak class="mt-2.5">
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
                        <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Confirm --}}
                    <div>
                        <label for="password_confirmation" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            تأكيد كلمة المرور <span class="text-rose-500">*</span>
                            {{-- Hidden user_type — التسجيل العام للعملاء فقط --}}
<input type="hidden" name="user_type" value="customer">
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showConfirm ? 'text' : 'password'"
                                   id="password_confirmation" name="password_confirmation"
                                   placeholder="••••••••"
                                   required autocomplete="new-password" dir="ltr"
                                   class="w-full pe-10 ps-11 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                            <button type="button" @click="showConfirm = !showConfirm"
                                    aria-label="إظهار/إخفاء كلمة المرور"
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

  {{-- Terms --}}
<label for="terms"
       class="group flex items-start gap-3
              p-3.5
              bg-gradient-to-l from-indigo-50/50 via-purple-50/30 to-indigo-50/50
              border-2 border-slate-200/70 hover:border-indigo-300
              rounded-xl
              cursor-pointer
              transition-all duration-200">
    <input type="checkbox" name="terms" id="terms" required
           @checked(old('terms'))
           class="peer sr-only">

    {{-- ✅ صار هذا الـ div شقيقاً مباشراً للـ input.peer --}}
    <div class="relative shrink-0 mt-0.5
                w-5 h-5 rounded-md
                border-2 border-slate-300 bg-white
                flex items-center justify-center
                peer-checked:bg-gradient-to-br peer-checked:from-indigo-500 peer-checked:to-purple-600
                peer-checked:border-indigo-500
                peer-checked:[&>i]:opacity-100
                group-hover:border-indigo-400
                transition-all duration-200">
        {{-- العلامة ✓ — تُكشف بواسطة الـ arbitrary variant على الأب --}}
        <i class="fas fa-check text-white text-[10px] opacity-0 transition-opacity"></i>
    </div>

    <span class="text-[11px] sm:text-xs text-slate-700 leading-relaxed">
        أوافق على
        <a href="{{ route('terms') }}" target="_blank"
           class="text-indigo-600 hover:text-indigo-700 font-bold underline underline-offset-2">
            الشروط والأحكام
        </a>
        و
        <a href="{{ route('privacy') }}" target="_blank"
           class="text-indigo-600 hover:text-indigo-700 font-bold underline underline-offset-2">
            سياسة الخصوصية
        </a>
        <span class="text-rose-500">*</span>
    </span>
</label>
@error('terms')
<p class="text-rose-500 text-[10px] -mt-2">{{ $message }}</p>
@enderror

                    {{-- Submit --}}
                    <button type="submit"
                            class="group relative w-full
                                   py-3.5 sm:py-4
                                   min-h-[52px]
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-lg shadow-indigo-500/30
                                   hover:shadow-xl hover:shadow-indigo-500/40
                                   hover:-translate-y-0.5
                                   active:scale-[0.98]
                                   flex items-center justify-center gap-2
                                   transition-all duration-300">
                        <i class="fas fa-user-plus text-xs
                                  group-hover:scale-110 transition-transform duration-300"></i>
                        <span>إنشاء حساب  </span>
                    </button>

                    {{-- Security Note --}}
                    <div class="flex items-center justify-center gap-1.5 text-[10px] sm:text-[11px] text-slate-500">
                        <i class="fas fa-shield-alt text-emerald-500 text-[10px]"></i>
                        <span>بياناتك مشفرة ومحمية بأحدث المعايير</span>
                    </div>
                </form>

                {{-- Divider --}}
                <div class="relative my-5">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-slate-200"></div>
                    </div>
                    <div class="relative flex justify-center text-[10px] sm:text-xs">
                        <span class="px-3 bg-white text-slate-400 font-bold">أو</span>
                    </div>
                </div>

                {{-- Login Link --}}
                <p class="text-center text-[11px] sm:text-xs text-slate-600">
                    لديك حساب بالفعل؟
                    <a href="{{ route('login') }}"
                       class="font-bold text-indigo-600 hover:text-indigo-700 transition-colors">
                        سجّل الدخول
                    </a>
                </p>
            </div>

            {{-- Footer --}}
            <div class="mt-5 sm:mt-6 text-center space-y-2.5">

                <a href="{{ route('home') }}"
                   class="group inline-flex items-center gap-2
                          text-[11px] sm:text-xs text-slate-500 hover:text-indigo-600
                          transition-colors">
                    <i class="fas fa-arrow-right text-[10px]
                              group-hover:translate-x-1 transition-transform duration-300"></i>
                    <span>العودة للصفحة الرئيسية</span>
                </a>

                @if($contactEmail || $contactPhone)
                <div class="flex items-center justify-center gap-3 sm:gap-4
                            text-[10px] sm:text-[11px] text-slate-500 flex-wrap">
                    @if($contactEmail)
                    <a href="mailto:{{ $contactEmail }}"
                       class="inline-flex items-center gap-1.5 hover:text-indigo-600 transition-colors">
                        <i class="fas fa-envelope text-[10px]"></i>
                        <span dir="ltr" class="tabular-nums">{{ $contactEmail }}</span>
                    </a>
                    @endif
                    @if($contactPhone)
                    <a href="tel:{{ $contactPhone }}"
                       class="inline-flex items-center gap-1.5 hover:text-indigo-600 transition-colors">
                        <i class="fas fa-phone text-[10px]"></i>
                        <span dir="ltr" class="tabular-nums">{{ $contactPhone }}</span>
                    </a>
                    @endif
                </div>
                @endif

                <p class="text-[10px] sm:text-[11px] text-slate-400">
                    © {{ date('Y') }} {{ $siteName }} — جميع الحقوق محفوظة
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function registerForm() {
        return {
            password: '',
            showPassword: false,
            showConfirm: false,
            passwordStrength: 0,

            init() {
                // تهيئة أولية
            },

            checkStrength() {
                let score = 0;
                if (this.password.length >= 8) score++;
                if (/[A-Z]/.test(this.password)) score++;
                if (/[a-z]/.test(this.password)) score++;
                if (/[0-9]/.test(this.password)) score++;
                if (/[^A-Za-z0-9]/.test(this.password)) score++;
                this.passwordStrength = score;
            },
        }
    }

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
            document.getElementById('avatar-preview').src = reader.result;
        }
        reader.readAsDataURL(file);
    }
</script>
@endpush