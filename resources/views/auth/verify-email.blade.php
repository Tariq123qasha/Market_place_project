@extends('layouts.auth')

@section('title', 'تحقق من بريدك الإلكتروني')

@section('content')
<div class="min-h-screen flex bg-slate-50/70">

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

                {{-- Animated Mail Icon --}}
                <div class="relative inline-block mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 xl:w-24 xl:h-24
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                ring-1 ring-white/20
                                shadow-2xl shadow-indigo-950/50
                                flex items-center justify-center">
                        <i class="fas fa-envelope text-3xl xl:text-4xl"></i>
                        <span class="absolute -top-1 -end-1 w-5 h-5
                                     bg-gradient-to-br from-emerald-400 to-teal-500
                                     rounded-full
                                     ring-2 ring-slate-900
                                     flex items-center justify-center">
                            <i class="fas fa-check text-white text-[9px]"></i>
                        </span>
                    </div>
                </div>

                <h2 class="text-2xl xl:text-3xl font-bold tracking-tight mb-3 leading-tight">
                    تحقق من بريدك الإلكتروني
                </h2>

                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    خطوة واحدة تفصلك عن تفعيل حسابك. تحقق من بريدك واتبع التعليمات لإكمال التسجيل.
                </p>

                {{-- What to do --}}
                <div class="space-y-3 text-start">
                    @php
                        $steps = [
                            ['icon' => 'fa-inbox',    'color' => 'indigo',  'label' => 'افتح بريدك الإلكتروني'],
                            ['icon' => 'fa-search',   'color' => 'amber',   'label' => 'ابحث عن رسالة منا'],
                            ['icon' => 'fa-mouse-pointer', 'color' => 'emerald', 'label' => 'اضغط على رابط التحقق'],
                        ];
                    @endphp
                    @foreach($steps as $index => $step)
                    <div class="flex items-center gap-3
                                bg-white/5 backdrop-blur-sm
                                border border-white/10
                                rounded-xl px-3.5 py-2.5">
                        <div class="w-8 h-8 rounded-lg
                                    bg-gradient-to-br from-{{ $step['color'] }}-400 to-{{ $step['color'] }}-600
                                    shadow-md shadow-{{ $step['color'] }}-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas {{ $step['icon'] }} text-white text-[10px]"></i>
                        </div>
                        <span class="text-slate-200 text-xs xl:text-sm font-medium">{{ $step['label'] }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Tip --}}
                <div class="mt-6 pt-6 border-t border-white/10">
                    <p class="text-slate-400 text-[11px] xl:text-xs leading-relaxed">
                        <i class="fas fa-lightbulb text-amber-400 text-[10px]"></i>
                        لم تجد الرسالة؟ تحقق من مجلد <strong class="text-slate-300">الرسائل غير المرغوب فيها</strong> (Spam)
                    </p>
                </div>

            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         RIGHT — Content
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="flex-1 flex items-start lg:items-center justify-center
                px-3 sm:px-5 md:px-6 lg:px-8
                py-6 sm:py-8 lg:py-12
                overflow-y-auto">
        <div class="w-full max-w-md">

            {{-- Animated Mail Icon (Mobile) --}}
            <div class="text-center mb-6 sm:mb-7">
                <div class="relative inline-block">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-16 h-16 sm:w-20 sm:h-20
                                rounded-2xl sm:rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                ring-2 ring-white
                                shadow-xl shadow-indigo-500/30
                                flex items-center justify-center
                                mx-auto">
                        <i class="fas fa-envelope text-2xl sm:text-3xl text-white"></i>
                        <span class="absolute -top-1 -end-1 w-5 h-5
                                     bg-gradient-to-br from-emerald-400 to-teal-500
                                     rounded-full
                                     ring-2 ring-slate-50
                                     flex items-center justify-center">
                            <i class="fas fa-check text-white text-[9px]"></i>
                        </span>
                    </div>
                </div>
                <h2 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 mt-5 tracking-tight">
                    تحقق من بريدك الإلكتروني
                </h2>
                <p class="text-slate-500 mt-1 text-[11px] sm:text-xs">
                    خطوة واحدة لتفعيل حسابك
                </p>
            </div>

            {{-- Success Message --}}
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

                {{-- Info Box --}}
                <div class="rounded-xl
                            bg-gradient-to-l from-indigo-50 via-purple-50 to-indigo-50
                            border border-indigo-200/60
                            p-4 mb-5">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg
                                    bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-paper-plane text-white text-[11px]"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] sm:text-xs font-bold text-indigo-900 mb-1">
                                تم إرسال رابط التحقق
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-indigo-700/90 leading-relaxed">
                                إلى البريد:
                            </p>
                            <p class="text-[11px] sm:text-xs font-bold text-indigo-900 mt-1 truncate" dir="ltr">
                                {{ auth()->user()->email }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Instructions --}}
                <p class="text-[11px] sm:text-xs text-slate-600 leading-relaxed mb-5">
                    <i class="fas fa-info-circle text-indigo-500 text-[10px] me-1"></i>
                    يرجى الضغط على الرابط للتحقق من بريدك الإلكتروني. إذا لم تستلم البريد، تحقق من مجلد الرسائل غير المرغوب فيها.
                </p>

                {{-- Resend Form --}}
                <form method="POST" action="{{ route('verification.resend') }}">
                    @csrf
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
                        <i class="fas fa-redo text-xs
                                  group-hover:rotate-180 transition-transform duration-500"></i>
                        <span>إعادة إرسال رابط التحقق</span>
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

                {{-- Logout --}}
                <form method="POST" action="{{ route('logout') }}" class="text-center">
                    @csrf
                    <button type="submit"
                            class="group inline-flex items-center gap-2
                                   min-h-[40px] px-3
                                   text-[11px] sm:text-xs font-bold
                                   text-slate-500 hover:text-rose-600
                                   transition-colors duration-200">
                        <i class="fas fa-sign-out-alt text-[10px]
                                  group-hover:translate-x-1 transition-transform duration-300"></i>
                        <span>تسجيل الخروج</span>
                    </button>
                </form>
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