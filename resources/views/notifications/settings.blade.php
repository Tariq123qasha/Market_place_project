@extends('layouts.app')

@section('title', 'إعدادات الإشعارات')

@php
    /**
     * ✅ إصلاح حرج: كلاسات Tailwind كاملة في PHP arrays
     * لا interpolation — لضمان اكتشافها في production build
     */
    $notificationTypes = [
        'new_message' => [
            'label'     => 'الرسائل الجديدة',
            'desc'      => 'عند استلام رسالة جديدة من مستخدم آخر',
            'icon'      => 'fa-envelope',
            'iconBg'    => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'iconRing'  => 'ring-1 ring-indigo-200/50',
            'iconColor' => 'text-indigo-600',
        ],
        'new_review' => [
            'label'     => 'المراجعات الجديدة',
            'desc'      => 'عند إضافة مراجعة على منتجاتك',
            'icon'      => 'fa-star',
            'iconBg'    => 'bg-gradient-to-br from-amber-50 to-amber-100',
            'iconRing'  => 'ring-1 ring-amber-200/50',
            'iconColor' => 'text-amber-600',
        ],
        'payment_success' => [
            'label'     => 'الدفع الناجح',
            'desc'      => 'عند إتمام عملية دفع بنجاح',
            'icon'      => 'fa-check-circle',
            'iconBg'    => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'iconRing'  => 'ring-1 ring-emerald-200/50',
            'iconColor' => 'text-emerald-600',
        ],
        'payment_failed' => [
            'label'     => 'فشل الدفع',
            'desc'      => 'عند فشل عملية دفع',
            'icon'      => 'fa-times-circle',
            'iconBg'    => 'bg-gradient-to-br from-rose-50 to-rose-100',
            'iconRing'  => 'ring-1 ring-rose-200/50',
            'iconColor' => 'text-rose-600',
        ],
    ];

    /**
     * ✅ كلاسات كاملة لكل قناة (5 حالات لكل قناة × 4 قنوات = 20 كلاس ثابت)
     */
    $channels = [
        'in_app' => [
            'label'   => 'داخل المنصة',
            'icon'    => 'fa-bell',
            'checked' => true,
            'wrapper' => 'hover:bg-indigo-50/50 hover:border-indigo-300 has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-500 has-[:checked]:shadow-md has-[:checked]:shadow-indigo-500/10',
            'iconWrapper' => 'group-hover:ring-indigo-300 group-has-[:checked]:bg-gradient-to-br group-has-[:checked]:from-indigo-500 group-has-[:checked]:to-indigo-600 group-has-[:checked]:ring-indigo-500 group-has-[:checked]:shadow-md group-has-[:checked]:shadow-indigo-500/30',
            'iconColor' => 'group-has-[:checked]:text-white',
            'labelColor' => 'group-has-[:checked]:text-indigo-800',
        ],
        'email' => [
            'label'   => 'البريد',
            'icon'    => 'fa-envelope',
            'checked' => true,
            'wrapper' => 'hover:bg-blue-50/50 hover:border-blue-300 has-[:checked]:bg-blue-50 has-[:checked]:border-blue-500 has-[:checked]:shadow-md has-[:checked]:shadow-blue-500/10',
            'iconWrapper' => 'group-hover:ring-blue-300 group-has-[:checked]:bg-gradient-to-br group-has-[:checked]:from-blue-500 group-has-[:checked]:to-blue-600 group-has-[:checked]:ring-blue-500 group-has-[:checked]:shadow-md group-has-[:checked]:shadow-blue-500/30',
            'iconColor' => 'group-has-[:checked]:text-white',
            'labelColor' => 'group-has-[:checked]:text-blue-800',
        ],
        'sms' => [
            'label'   => 'SMS',
            'icon'    => 'fa-sms',
            'checked' => false,
            'wrapper' => 'hover:bg-amber-50/50 hover:border-amber-300 has-[:checked]:bg-amber-50 has-[:checked]:border-amber-500 has-[:checked]:shadow-md has-[:checked]:shadow-amber-500/10',
            'iconWrapper' => 'group-hover:ring-amber-300 group-has-[:checked]:bg-gradient-to-br group-has-[:checked]:from-amber-500 group-has-[:checked]:to-amber-600 group-has-[:checked]:ring-amber-500 group-has-[:checked]:shadow-md group-has-[:checked]:shadow-amber-500/30',
            'iconColor' => 'group-has-[:checked]:text-white',
            'labelColor' => 'group-has-[:checked]:text-amber-800',
        ],
        'push' => [
            'label'   => 'Push',
            'icon'    => 'fa-mobile-alt',
            'checked' => true,
            'wrapper' => 'hover:bg-violet-50/50 hover:border-violet-300 has-[:checked]:bg-violet-50 has-[:checked]:border-violet-500 has-[:checked]:shadow-md has-[:checked]:shadow-violet-500/10',
            'iconWrapper' => 'group-hover:ring-violet-300 group-has-[:checked]:bg-gradient-to-br group-has-[:checked]:from-violet-500 group-has-[:checked]:to-violet-600 group-has-[:checked]:ring-violet-500 group-has-[:checked]:shadow-md group-has-[:checked]:shadow-violet-500/30',
            'iconColor' => 'group-has-[:checked]:text-white',
            'labelColor' => 'group-has-[:checked]:text-violet-800',
        ],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                rounded-2xl bg-white/15 backdrop-blur-sm
                                ring-1 ring-white/20
                                flex items-center justify-center">
                        <i class="fas fa-sliders-h text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                        إعدادات الإشعارات
                    </h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                        اختر كيف ومتى تُرسل إليك كل نوع من الإشعارات
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             SUCCESS / ERROR
        ═══════════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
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

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             FORM
        ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ route('notifications.settings.update') }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf
            @method('PUT')

            @foreach($notificationTypes as $type => $config)
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        overflow-hidden">

                {{-- Type Header --}}
                <div class="p-4 sm:p-5 border-b border-slate-100
                            bg-gradient-to-l from-slate-50 via-white to-slate-50
                            flex items-center gap-3">
                    <div class="w-10 h-10 sm:w-11 sm:h-11
                                rounded-xl
                                {{ $config['iconBg'] }}
                                {{ $config['iconRing'] }}
                                flex items-center justify-center shrink-0">
                        <i class="fas {{ $config['icon'] }} {{ $config['iconColor'] }} text-sm sm:text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-slate-900 text-xs sm:text-sm md:text-base tracking-tight truncate">
                            {{ $config['label'] }}
                        </h3>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 truncate">
                            {{ $config['desc'] }}
                        </p>
                    </div>
                </div>

                {{-- Channels Grid --}}
                <div class="p-4 sm:p-5">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
                        @foreach($channels as $channelKey => $channelConfig)
                        <label class="group relative
                                      flex flex-col items-center justify-center gap-1.5
                                      p-3 sm:p-4
                                      min-h-[80px]
                                      bg-slate-50
                                      border-2 border-slate-200
                                      rounded-xl
                                      cursor-pointer
                                      transition-all duration-200
                                      {{ $channelConfig['wrapper'] }}">

                            {{-- Hidden native checkbox --}}
            {{-- ✅ إضافة حقل مخفي لضمان إرسال القيمة 0 عند إلغاء التحديد --}}
<input type="hidden" name="settings[{{ $type }}][{{ $channelKey }}]" value="0">

{{-- Hidden native checkbox --}}
<input type="checkbox"
       name="settings[{{ $type }}][{{ $channelKey }}]"
       value="1"
       class="sr-only"
       {{ $channelConfig['checked'] ? 'checked' : '' }}>

                            {{-- Visual Box --}}
                            <div class="relative">
                                <div class="w-9 h-9 sm:w-10 sm:h-10
                                            rounded-lg
                                            bg-white
                                            ring-1 ring-slate-200
                                            flex items-center justify-center
                                            transition-all duration-300
                                            {{ $channelConfig['iconWrapper'] }}">
                                    <i class="fas {{ $channelConfig['icon'] }} text-sm
                                              text-slate-500
                                              transition-colors duration-300
                                              {{ $channelConfig['iconColor'] }}"></i>
                                </div>

                                {{-- Checked Indicator --}}
                                <div class="absolute -top-1 -end-1
                                            w-4 h-4 rounded-full
                                            bg-gradient-to-br from-emerald-500 to-teal-600
                                            ring-2 ring-white
                                            flex items-center justify-center
                                            opacity-0 scale-0
                                            group-has-[:checked]:opacity-100
                                            group-has-[:checked]:scale-100
                                            transition-all duration-300">
                                    <i class="fas fa-check text-white text-[8px]"></i>
                                </div>
                            </div>

                            {{-- Label --}}
                            <span class="text-[10px] sm:text-xs font-bold text-center
                                         text-slate-600
                                         transition-colors duration-200
                                         {{ $channelConfig['labelColor'] }}">
                                {{ $channelConfig['label'] }}
                            </span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
            @endforeach

            {{-- ═══ Info Box ═══ --}}
            <div class="relative overflow-hidden rounded-2xl
                        bg-gradient-to-l from-indigo-50 via-purple-50 to-indigo-50
                        border border-indigo-200/60
                        p-4 sm:p-5">
                <div class="absolute -top-8 -end-8 w-24 h-24 bg-indigo-200/30 rounded-full blur-2xl"></div>

                <div class="relative flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-info text-white text-xs"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-indigo-900 text-xs sm:text-sm mb-1">
                            كيف تعمل الإعدادات؟
                        </p>
                        <ul class="space-y-1 text-[10px] sm:text-xs text-indigo-800/90 leading-relaxed">
                            <li class="flex items-start gap-1.5">
                                <span class="w-1 h-1 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                                <span>الإشعارات المُعطَّلة لن تصلك عبر القناة المحددة</span>
                            </li>
                            <li class="flex items-start gap-1.5">
                                <span class="w-1 h-1 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                                <span>يُنصح بإبقاء <strong>داخل المنصة</strong> مُفعّلاً دائماً</span>
                            </li>
                            <li class="flex items-start gap-1.5">
                                <span class="w-1 h-1 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                                <span>قد تُطبَّق قيود على SMS حسب رصيد حسابك</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- ═══ Sticky Submit Bar ═══ --}}
            <div class="sticky bottom-4 z-40
                        bg-white/95 backdrop-blur-md
                        rounded-2xl
                        border-2 border-indigo-100
                        shadow-2xl shadow-indigo-500/10
                        p-3.5 sm:p-4">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-amber-400 to-orange-500
                                    shadow-md shadow-amber-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-bell text-white text-xs"></i>
                        </div>
                        <p class="text-[10px] sm:text-xs text-slate-600 leading-snug">
                            تُحفظ إعداداتك فوراً عند النقر على حفظ
                        </p>
                    </div>

                    <button type="submit"
                            class="group relative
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
                                   transition-all duration-300
                                   shrink-0">
                        <i class="fas fa-save text-xs
                                  group-hover:scale-110 transition-transform duration-300"></i>
                        <span>حفظ الإعدادات</span>
                    </button>
                </div>
            </div>
        </form>

    </div>
</div>
@endsection