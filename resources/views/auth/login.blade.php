@extends('layouts.auth')

@section('title', 'تسجيل الدخول')
@section('meta_description', 'سجّل دخولك إلى ' . $siteName)

@section('content')
<div class="min-h-screen flex">

    {{-- ═══════════════════════════════════════════════════════════════
         LEFT — Login Form
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="flex-1 flex items-start lg:items-center justify-center
                px-3 sm:px-5 md:px-6 lg:px-8
                py-6 sm:py-8 lg:py-12
                bg-slate-50/70
                overflow-y-auto">
        <div class="w-full max-w-md">

            {{-- Logo --}}
            <div class="text-center mb-6 sm:mb-7">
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
                <p class="text-slate-500 mt-1 text-[11px] sm:text-xs">سجّل دخولك للمتابعة</p>
            </div>

            {{-- Alerts --}}
            @if(session('status'))
            <div class="relative overflow-hidden rounded-2xl
                        bg-gradient-to-l from-emerald-50 to-teal-50
                        border border-emerald-200/60 p-3.5 mb-4">
                <div class="absolute -top-6 -end-6 w-24 h-24 bg-emerald-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-check text-white text-xs"></i>
                    </div>
                    <p class="flex-1 text-[11px] sm:text-xs text-emerald-900 font-medium leading-relaxed">
                        {{ session('status') }}
                    </p>
                </div>
            </div>
            @endif

            @if(session('error'))
            <div class="relative overflow-hidden rounded-2xl
                        bg-gradient-to-l from-rose-50 to-red-50
                        border border-rose-200/60 p-3.5 mb-4">
                <div class="absolute -top-6 -end-6 w-24 h-24 bg-rose-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                                shadow-md shadow-rose-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-exclamation-triangle text-white text-xs"></i>
                    </div>
                    <p class="flex-1 text-[11px] sm:text-xs text-rose-900 font-medium leading-relaxed">
                        {{ session('error') }}
                    </p>
                </div>
            </div>
            @endif

            @if(session('success'))
            <div class="relative overflow-hidden rounded-2xl
                        bg-gradient-to-l from-emerald-50 to-teal-50
                        border border-emerald-200/60 p-3.5 mb-4">
                <div class="absolute -top-6 -end-6 w-24 h-24 bg-emerald-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-check text-white text-xs"></i>
                    </div>
                    <p class="flex-1 text-[11px] sm:text-xs text-emerald-900 font-medium leading-relaxed">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
            @endif

            {{-- Card --}}
            <div class="bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70
                        shadow-xl shadow-slate-200/40
                        p-5 sm:p-6 md:p-7">

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-4 sm:space-y-5">
                    @csrf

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
                                   id="email" name="email"
                                   value="{{ old('email') }}"
                                   required autofocus
                                   autocomplete="email" dir="ltr"
                                   placeholder="example@email.com"
                                   class="w-full pe-10 ps-3 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('email') border-rose-300 bg-rose-50 focus:border-rose-500 focus:ring-rose-500/20 @enderror">
                        </div>
                        @error('email')
                        <p class="mt-1.5 text-[10px] text-rose-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-circle text-[9px]"></i>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div x-data="{ showPassword: false }">
                        <label for="password" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-lock text-indigo-500 text-[10px] me-1"></i>
                            كلمة المرور
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showPassword ? 'text' : 'password'"
                                   id="password" name="password"
                                   required autocomplete="current-password" dir="ltr"
                                   placeholder="••••••••"
                                   class="w-full pe-10 ps-11 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm font-mono
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400 text-end
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('password') border-rose-300 bg-rose-50 focus:border-rose-500 focus:ring-rose-500/20 @enderror">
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
                        @error('password')
                        <p class="mt-1.5 text-[10px] text-rose-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-circle text-[9px]"></i>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- Remember & Forgot --}}
                    <div class="flex items-center justify-between">
                        <label for="remember" class="flex items-center cursor-pointer group min-h-[36px]">
                            <input type="checkbox" name="remember" id="remember"
                                   class="peer sr-only">
                            <div class="w-5 h-5 rounded-md
                                        border-2 border-slate-300 bg-white
                                        flex items-center justify-center
                                        peer-checked:bg-gradient-to-br peer-checked:from-indigo-500 peer-checked:to-purple-600
                                        peer-checked:border-indigo-500
                                        group-hover:border-indigo-400
                                        transition-all duration-200 shrink-0">
                                <i class="fas fa-check text-white text-[10px]
                                          opacity-0 peer-checked:opacity-100 transition-opacity"></i>
                            </div>
                            <span class="ms-2.5 text-[11px] sm:text-xs font-bold text-slate-700
                                         group-hover:text-slate-900 transition-colors">
                                تذكّرني
                            </span>
                        </label>
                        <a href="{{ route('password.request') }}"
                           class="text-[11px] sm:text-xs font-bold text-indigo-600 hover:text-indigo-700
                                  transition-colors">
                            نسيت كلمة المرور؟
                        </a>
                    </div>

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
                        <i class="fas fa-sign-in-alt text-xs
                                  group-hover:scale-110 transition-transform duration-300"></i>
                        <span>تسجيل الدخول</span>
                    </button>
                </form>

                {{-- Divider --}}
                <div class="relative my-5">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-slate-200"></div>
                    </div>
                    <div class="relative flex justify-center text-[10px] sm:text-xs">
                        <span class="px-3 bg-white text-slate-400 font-bold">جديد هنا؟</span>
                    </div>
                </div>

                {{-- Register Link --}}
                <p class="text-center text-[11px] sm:text-xs text-slate-600">
                    ليس لديك حساب؟
                    <a href="{{ route('register') }}"
                       class="font-bold text-indigo-600 hover:text-indigo-700 transition-colors">
                        أنشئ حساباً جديداً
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

    {{-- ═══════════════════════════════════════════════════════════════
         RIGHT — Hero (Desktop)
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

                {{-- Welcome --}}
                <h2 class="text-2xl xl:text-3xl font-bold tracking-tight mb-3 leading-tight">
                    مرحباً بك في
                    <br>
                    <span class="bg-gradient-to-r from-amber-300 to-amber-400 bg-clip-text text-transparent">
                        {{ $siteName }}
                    </span>
                </h2>

                {{-- Description --}}
                @if($siteDescription)
                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    {{ $siteDescription }}
                </p>
                @else
                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    منصة التجارة الإلكترونية الرائدة. تسوق من آلاف المنتجات أو ابدأ في بيع منتجاتك اليوم.
                </p>
                @endif

                {{-- Features --}}
                <div class="flex flex-wrap justify-center gap-2 mb-8">
                    @php
                        $features = [
                            ['icon' => 'fa-shield-alt', 'color' => 'emerald', 'label' => 'دفع آمن 100%'],
                            ['icon' => 'fa-truck', 'color' => 'cyan', 'label' => 'توصيل سريع'],
                            ['icon' => 'fa-headset', 'color' => 'amber', 'label' => 'دعم 24/7'],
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
</div>
@endsection