@extends('license.layout')

@section('title', 'انتهت صلاحية الترخيص')

@section('content')
<div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">

    {{-- Hero --}}
    <div class="hero-gradient bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600 p-6 sm:p-8 text-center text-white">
        <div class="relative inline-block mb-4">
            <div class="absolute inset-0 rounded-2xl bg-white/30 blur-lg"></div>
            <div class="relative w-16 h-16 sm:w-20 sm:h-20 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas fa-clock text-3xl sm:text-4xl"></i>
            </div>
        </div>
        <h1 class="relative text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">انتهت صلاحية الترخيص</h1>
        <p class="relative text-xs sm:text-sm text-white/90">لا يمكن الوصول إلى المنصة حتى يتم تجديد الترخيص</p>
    </div>

    <div class="p-5 sm:p-6 md:p-8">

        @if(isset($context['expired_since']))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200/60 p-4 sm:p-5 mb-6">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-amber-900 mb-3 text-xs sm:text-sm">تفاصيل الانتهاء</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                        <div class="bg-white/60 rounded-lg p-2.5 border border-amber-200/60">
                            <dt class="text-[10px] sm:text-xs text-amber-700 mb-1 font-bold">تاريخ الانتهاء</dt>
                            <dd class="font-bold text-amber-900 tabular-nums" dir="ltr">
                                {{ \Carbon\Carbon::parse($context['expired_since'])->format('Y-m-d') }}
                            </dd>
                        </div>
                        @if(isset($context['days_expired']))
                        <div class="bg-white/60 rounded-lg p-2.5 border border-amber-200/60">
                            <dt class="text-[10px] sm:text-xs text-amber-700 mb-1 font-bold">عدد الأيام منذ الانتهاء</dt>
                            <dd class="font-bold text-amber-900 tabular-nums">{{ $context['days_expired'] }} يوم</dd>
                        </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
        @endif

        <div class="text-center mb-6">
            <p class="text-slate-800 text-sm sm:text-base mb-2 font-bold">عزيزي العميل،</p>
            <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                يبدو أن الترخيص الخاص بمنصتك قد انتهى. جميع البيانات محفوظة بأمان،
                ولن تُحذف. يمكنك استعادة الوصول كاملاً بمجرد تجديد الترخيص.
            </p>
        </div>

        {{-- Steps --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-50 via-slate-50 to-purple-50 border border-indigo-200/60 p-4 sm:p-5 mb-6">
            <h3 class="font-bold text-slate-900 mb-4 flex items-center gap-2 text-xs sm:text-sm">
                <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-key text-white text-[10px]"></i>
                </span>
                خطوات التجديد
            </h3>
            <ol class="space-y-3">
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-indigo-500/30 tabular-nums">1</span>
                    <span class="text-[11px] sm:text-xs text-slate-700 pt-1 leading-relaxed">تواصل مع فريق الدعم لطلب تجديد الترخيص.</span>
                </li>
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-indigo-500/30 tabular-nums">2</span>
                    <span class="text-[11px] sm:text-xs text-slate-700 pt-1 leading-relaxed">ستحصل على مفتاح ترخيص جديد.</span>
                </li>
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-indigo-500/30 tabular-nums">3</span>
                    <span class="text-[11px] sm:text-xs text-slate-700 pt-1 leading-relaxed">
                        استبدل قيمة <code class="bg-slate-200 px-1.5 py-0.5 rounded text-[10px] font-mono text-slate-800" dir="ltr">LICENSE_KEY</code> في ملف <code class="bg-slate-200 px-1.5 py-0.5 rounded text-[10px] font-mono text-slate-800" dir="ltr">.env</code>
                    </span>
                </li>
                <li class="flex gap-3 items-start">
                    <span class="flex-shrink-0 w-7 h-7 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-bold text-[11px] shadow-md shadow-indigo-500/30 tabular-nums">4</span>
                    <span class="text-[11px] sm:text-xs text-slate-700 pt-1 leading-relaxed">
                        شغّل: <code class="bg-slate-900 text-emerald-400 px-2 py-1 rounded text-[10px] font-mono" dir="ltr">php artisan config:clear</code>
                    </span>
                </li>
            </ol>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            @php
                $email = config('license.support.email', 'support@your-platform.com');
                $subject = urlencode('طلب تجديد ترخيص');
            @endphp
            <a href="mailto:{{ $email }}?subject={{ $subject }}"
               class="flex-1 min-h-[52px] px-6 py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-xs sm:text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] text-center">
                <i class="fas fa-envelope me-1.5"></i>
                تواصل لتجديد الترخيص
            </a>
            <a href="{{ route('license.show') }}"
               class="min-h-[52px] px-5 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs sm:text-sm rounded-xl transition-all active:scale-[0.98] text-center">
                <i class="fas fa-sync-alt me-1.5"></i>
                تحديث الحالة
            </a>
        </div>

    </div>
</div>

{{-- Trust badge --}}
<div class="mt-5 inline-flex items-center gap-2 mx-auto px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200/60">
    <i class="fas fa-shield-alt text-emerald-600 text-[10px]"></i>
    <span class="text-[10px] sm:text-xs text-emerald-800 font-bold">بياناتك محفوظة بشكل كامل ولن تُحذف</span>
</div>
@endsection