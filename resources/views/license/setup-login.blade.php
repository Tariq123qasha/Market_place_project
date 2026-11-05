@extends('license.layout')

@section('title', 'إعداد الترخيص')

@section('content')
<div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">

    {{-- Hero --}}
    <div class="hero-gradient bg-gradient-to-br from-indigo-600 via-violet-600 to-purple-700 p-6 sm:p-8 text-center text-white">
        <div class="relative inline-block mb-4">
            <div class="absolute inset-0 rounded-2xl bg-white/30 blur-lg"></div>
            <div class="relative w-16 h-16 sm:w-20 sm:h-20 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas fa-lock text-3xl sm:text-4xl"></i>
            </div>
        </div>
        <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">إعداد الترخيص</h1>
        <p class="relative text-xs sm:text-sm text-white/90">أدخل كلمة مرور الإعداد للمتابعة</p>
    </div>

    <div class="p-5 sm:p-6 md:p-8">

        {{-- Flash: Error --}}
        @if(session('error'))
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4 mb-4">
            <div class="relative flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-xs"></i>
                </div>
                <span class="text-xs sm:text-sm text-rose-900 font-bold pt-1">{{ session('error') }}</span>
            </div>
        </div>
        @endif

        {{-- Flash: Success --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4 mb-4">
            <div class="relative flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-xs"></i>
                </div>
                <span class="text-xs sm:text-sm text-emerald-900 font-bold pt-1">{{ session('success') }}</span>
            </div>
        </div>
        @endif

        {{-- Info --}}
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-cyan-50 to-blue-50 border border-cyan-200/60 p-3.5 sm:p-4 mb-5">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-xs"></i>
                </div>
                <p class="text-[11px] sm:text-xs text-cyan-900 leading-relaxed pt-1">
                    كلمة المرور موجودة في ملف <code class="bg-cyan-100 px-1.5 py-0.5 rounded text-[10px] font-mono text-cyan-800" dir="ltr">.env</code>
                    بالمتغير <code class="bg-cyan-100 px-1.5 py-0.5 rounded text-[10px] font-mono text-cyan-800" dir="ltr">LICENSE_SETUP_PASSWORD</code>.
                </p>
            </div>
        </div>

        {{-- Form --}}
        <form method="POST" action="{{ route('license.setup.authenticate') }}" class="space-y-4 sm:space-y-5">
            @csrf

            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-2">
                    <i class="fas fa-key me-1.5 text-slate-400 text-[10px]"></i>
                    كلمة مرور الإعداد
                </label>
                <div class="relative">
                    <input type="password" name="password" required autofocus
                           placeholder="••••••••"
                           class="w-full min-h-[48px] ps-4 pe-11 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all @error('password') border-rose-300 focus:border-rose-400 focus:ring-rose-500/10 @enderror">
                    <div class="absolute end-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <i class="fas fa-lock text-xs"></i>
                    </div>
                </div>
                @error('password')
                <p class="text-rose-500 text-[10px] sm:text-xs mt-1.5 flex items-center gap-1">
                    <i class="fas fa-exclamation-circle text-[9px]"></i>
                    {{ $message }}
                </p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full min-h-[52px] py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                <i class="fas fa-sign-in-alt"></i>
                دخول
            </button>
        </form>

        {{-- Footer link --}}
        <div class="mt-5 pt-5 border-t border-slate-100 text-center">
            <a href="{{ route('license.show') }}" class="inline-flex items-center gap-1.5 text-[10px] sm:text-xs text-slate-500 hover:text-slate-700 font-bold transition-colors">
                <i class="fas fa-arrow-right rtl:rotate-180 text-[9px]"></i>
                عرض حالة الترخيص
            </a>
        </div>
    </div>
</div>
@endsection