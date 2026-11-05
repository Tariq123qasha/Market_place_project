@extends('layouts.auth')

@section('title', 'إعادة تعيين كلمة المرور')

@section('content')
<div class="min-h-screen flex bg-slate-50/70"
     x-data="resetForm()">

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
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 xl:w-24 xl:h-24
                                rounded-3xl
                                bg-gradient-to-br from-emerald-500 to-teal-600
                                ring-1 ring-white/20
                                shadow-2xl shadow-emerald-950/50
                                flex items-center justify-center">
                        <i class="fas fa-lock-open text-3xl xl:text-4xl"></i>
                    </div>
                </div>

                <h2 class="text-2xl xl:text-3xl font-bold tracking-tight mb-3 leading-tight">
                    إنشاء كلمة مرور جديدة
                </h2>

                <p class="text-slate-300/90 text-sm xl:text-base leading-relaxed mb-8">
                    اختر كلمة مرور قوية لحماية حسابك. تأكد من استخدام مزيج من الأحرف والأرقام والرموز.
                </p>

                {{-- Password Tips --}}
                <div class="space-y-2 text-start">
                    @php
                        $tips = [
                            'استخدم 8 أحرف على الأقل',
                            'أضف حرفاً كبيراً واحداً على الأقل',
                            'أضف رقماً واحداً على الأقل',
                            'أضف رمزاً خاصاً مثل @ أو #',
                        ];
                    @endphp
                    @foreach($tips as $tip)
                    <div class="flex items-center gap-3
                                bg-white/5 backdrop-blur-sm
                                border border-white/10
                                rounded-xl px-3.5 py-2.5">
                        <div class="w-6 h-6 rounded-lg
                                    bg-emerald-500/20
                                    ring-1 ring-emerald-400/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-check text-emerald-400 text-[10px]"></i>
                        </div>
                        <span class="text-slate-200 text-xs xl:text-sm">{{ $tip }}</span>
                    </div>
                    @endforeach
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
                    إعادة تعيين كلمة المرور
                </h2>
                <p class="text-slate-500 mt-1 text-[11px] sm:text-xs">
                    أدخل كلمة المرور الجديدة
                </p>
            </div>

            {{-- Card --}}
            <div class="bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70
                        shadow-xl shadow-slate-200/40
                        p-5 sm:p-6 md:p-7">

                <form method="POST" action="{{ route('password.update') }}"
                      @submit="submitting = true"
                      class="space-y-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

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
                                   value="{{ old('email', request('email')) }}"
                                   required autocomplete="email"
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
                                          @error('email') border-rose-300 bg-rose-50 focus:border-rose-500 focus:ring-rose-500/20 @enderror">
                        </div>
                        @error('email')
                        <p class="mt-1.5 text-[10px] text-rose-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-circle text-[9px]"></i>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- New Password --}}
                    <div>
                        <label for="password" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-lock text-indigo-500 text-[10px] me-1"></i>
                            كلمة المرور الجديدة
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showPassword ? 'text' : 'password'"
                                   id="password"
                                   name="password"
                                   x-model="password"
                                   @input="checkStrength()"
                                   required autocomplete="new-password"
                                   dir="ltr"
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
                                    ضعيفة
                                </span>
                                <span x-show="passwordStrength === 3">
                                    <i class="fas fa-circle text-[6px]"></i>
                                    متوسطة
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
                        <p class="mt-1.5 text-[10px] text-rose-600 flex items-center gap-1">
                            <i class="fas fa-exclamation-circle text-[9px]"></i>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- Confirm Password --}}
                    <div>
                        <label for="password_confirmation" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-lock text-indigo-500 text-[10px] me-1"></i>
                            تأكيد كلمة المرور
                        </label>
                        <div class="relative group">
                            <i class="fas fa-lock absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input :type="showConfirm ? 'text' : 'password'"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   required autocomplete="new-password"
                                   dir="ltr"
                                   placeholder="••••••••"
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

                    {{-- Submit --}}
                    <button type="submit"
                            :disabled="submitting"
                            class="group relative w-full
                                   py-3.5 sm:py-4
                                   min-h-[52px]
                                   bg-gradient-to-l from-emerald-600 to-teal-600
                                   hover:from-emerald-700 hover:to-teal-700
                                   disabled:opacity-50 disabled:cursor-not-allowed
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-lg shadow-emerald-500/30
                                   hover:shadow-xl hover:shadow-emerald-500/40
                                   hover:-translate-y-0.5
                                   active:scale-[0.98]
                                   flex items-center justify-center gap-2
                                   transition-all duration-300">
                        <i class="fas text-xs"
                           :class="submitting ? 'fa-spinner fa-spin' : 'fa-lock group-hover:scale-110 transition-transform duration-300'"></i>
                        <span x-text="submitting ? 'جارٍ الحفظ...' : 'إعادة تعيين كلمة المرور'"></span>
                    </button>
                </form>
            </div>

            {{-- Footer --}}
            <div class="mt-5 sm:mt-6 text-center space-y-2.5">
                <a href="{{ route('login') }}"
                   class="group inline-flex items-center gap-2
                          text-[11px] sm:text-xs text-slate-500 hover:text-indigo-600
                          transition-colors">
                    <i class="fas fa-arrow-right text-[10px]
                              group-hover:translate-x-1 transition-transform duration-300"></i>
                    <span>العودة لتسجيل الدخول</span>
                </a>

                <p class="text-[10px] sm:text-[11px] text-slate-400">
                    © {{ date('Y') }} {{ $siteName ?? config('app.name') }} — جميع الحقوق محفوظة
                </p>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function resetForm() {
        return {
            password: '',
            showPassword: false,
            showConfirm: false,
            passwordStrength: 0,
            submitting: false,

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
</script>
@endpush