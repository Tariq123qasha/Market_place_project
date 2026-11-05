@extends('layouts.auth')

@section('title', 'نسيت كلمة المرور')

@section('content')
<div class="min-h-screen flex bg-slate-50/70"
     x-data="{ submitting: false }">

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

                {{-- Icon --}}
                <div class="relative inline-block mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 xl:w-24 xl:h-24
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                ring-1 ring-white/20
                                shadow-2xl shadow-indigo-950/50
                                flex items-center justify-center">
                        <i class="fas fa-key text-3xl xl:text-4xl"></i>
                    </div>
                </div>

                <h2 class="text-2xl xl:text-3xl font-bold tracking-tight mb-3 leading-tight">
                    استعادة كلمة المرور
                </h2>

                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    لا تقلق، سنساعدك على استعادة حسابك في ثوانٍ — أدخل بريدك وسنرسل لك رابطاً آمناً لإعادة التعيين.
                </p>

                {{-- Steps --}}
                <div class="space-y-3 text-start mb-8">
                    @php
                        $steps = [
                            ['num' => '1', 'label' => 'أدخل بريدك الإلكتروني', 'color' => 'indigo'],
                            ['num' => '2', 'label' => 'افتح الرابط المُرسل', 'color' => 'amber'],
                            ['num' => '3', 'label' => 'أنشئ كلمة مرور جديدة', 'color' => 'emerald'],
                        ];
                    @endphp
                    @foreach($steps as $step)
                    <div class="flex items-center gap-3
                                bg-white/5 backdrop-blur-sm
                                border border-white/10
                                rounded-xl px-3.5 py-2.5">
                        <div class="w-7 h-7 rounded-lg
                                    bg-gradient-to-br from-{{ $step['color'] }}-400 to-{{ $step['color'] }}-600
                                    shadow-md shadow-{{ $step['color'] }}-500/30
                                    flex items-center justify-center shrink-0">
                            <span class="text-white text-[11px] font-bold tabular-nums">{{ $step['num'] }}</span>
                        </div>
                        <span class="text-slate-200 text-xs xl:text-sm font-medium">{{ $step['label'] }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Help Note --}}
                <div class="pt-6 border-t border-white/10">
                    <p class="text-slate-400 text-[11px] xl:text-xs leading-relaxed">
                        <i class="fas fa-info-circle text-indigo-400 text-[10px]"></i>
                        الرابط صالح لمدة 60 دقيقة فقط لحماية حسابك
                    </p>
                </div>

            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         RIGHT — Form
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="flex-1 flex items-start lg:items-center justify-center
                px-3 sm:px-5 md:px-6 lg:px-8
                py-6 sm:py-8 lg:py-12
                overflow-y-auto">
        <div class="w-full max-w-md">

            {{-- Logo --}}
            <div class="text-center mb-6 sm:mb-7">
                <a href="{{ route('home') }}" class="inline-block group">
                    <div class="w-14 h-14 rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                flex items-center justify-center mx-auto
                                shadow-lg shadow-indigo-500/25
                                group-hover:shadow-xl group-hover:scale-105
                                transition-all duration-300">
                        <i class="fas fa-store text-white text-xl"></i>
                    </div>
                </a>
                <h2 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 mt-4 tracking-tight">
                    نسيت كلمة المرور؟
                </h2>
                <p class="text-slate-500 mt-1 text-[11px] sm:text-xs">
                    أدخل بريدك الإلكتروني وسنرسل لك رابط الاستعادة
                </p>
            </div>

            {{-- Status Message --}}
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

            {{-- Card --}}
            <div class="bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70
                        shadow-xl shadow-slate-200/40
                        p-5 sm:p-6 md:p-7">

                <form method="POST" action="{{ route('password.email') }}"
                      @submit="submitting = true"
                      class="space-y-5">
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
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   required autofocus
                                   autocomplete="email"
                                   dir="ltr"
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

                    {{-- Submit --}}
                    <button type="submit"
                            :disabled="submitting"
                            class="group relative w-full
                                   py-3.5 sm:py-4
                                   min-h-[52px]
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   disabled:opacity-50 disabled:cursor-not-allowed
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-lg shadow-indigo-500/30
                                   hover:shadow-xl hover:shadow-indigo-500/40
                                   hover:-translate-y-0.5
                                   active:scale-[0.98]
                                   flex items-center justify-center gap-2
                                   transition-all duration-300">
                        <i class="fas text-xs"
                           :class="submitting ? 'fa-spinner fa-spin' : 'fa-paper-plane group-hover:scale-110 transition-transform duration-300'"></i>
                        <span x-text="submitting ? 'جارٍ الإرسال...' : 'إرسال رابط الاستعادة'"></span>
                    </button>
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

                {{-- Back to Login --}}
                <p class="text-center text-[11px] sm:text-xs text-slate-600">
                    تذكرت كلمة المرور؟
                    <a href="{{ route('login') }}"
                       class="font-bold text-indigo-600 hover:text-indigo-700 transition-colors inline-flex items-center gap-1">
                        <span>سجّل الدخول</span>
                        <i class="fas fa-arrow-left text-[10px]"></i>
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

                <p class="text-[10px] sm:text-[11px] text-slate-400">
                    © {{ date('Y') }} {{ $siteName ?? config('app.name') }} — جميع الحقوق محفوظة
                </p>
            </div>

        </div>
    </div>
</div>
@endsection