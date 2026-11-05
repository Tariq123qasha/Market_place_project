@extends('layouts.app')

@section('title', 'الأسئلة الشائعة')

@section('content')
@php
    $siteName = $appSettings['general']['site_name'] ?? 'منصتي';
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════ Hero ═══════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-violet-950 to-slate-900 shadow-xl shadow-violet-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-violet-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-violet-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-circle-question text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold text-white tracking-tight truncate">الأسئلة الشائعة</h1>
                    <p class="text-[10px] sm:text-xs text-violet-200 mt-0.5">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        إجابات لأكثر ما يهمك في {{ $siteName }}
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════ FAQ Accordion ═══════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
            <div class="space-y-3 sm:space-y-4" x-data="{ open: null }">
                @php $faqs = [
                    ['q' => 'كيف يمكنني إنشاء حساب؟', 'a' => 'يمكنك إنشاء حساب بالنقر على زر "حساب جديد" في أعلى الصفحة.'],
                    ['q' => 'ما هي طرق الدفع المتاحة؟', 'a' => 'نقبل الدفع بالبطاقات الائتمانية، مدى، آبل باي، والدفع عند الاستلام.'],
                    ['q' => 'كم تستغرق مدة التوصيل؟', 'a' => 'مدة التوصيل من 2-5 أيام عمل حسب منطقتك.'],
                    ['q' => 'هل يمكنني إرجاع المنتج؟', 'a' => 'نعم، يمكنك إرجاع المنتج خلال 15 يوماً من الاستلام.'],
                    ['q' => 'كيف أصبح فرعاً على المنصة؟', 'a' => 'اختر "فرع" عند التسجيل وسيتم مراجعة طلبك من قبل فريقنا.'],
                ]; @endphp

                @foreach($faqs as $i => $faq)
                <div class="border border-slate-200/70 rounded-2xl overflow-hidden bg-white hover:border-violet-300 transition-colors"
                     :class="open === {{ $i }} ? 'ring-2 ring-violet-500/20 border-violet-300' : ''">
                    <button
                        @click="open === {{ $i }} ? open = null : open = {{ $i }}"
                        class="w-full min-h-[56px] flex items-center justify-between gap-3 p-4 sm:p-5 text-start font-medium text-slate-900 hover:bg-slate-50 transition">
                        <span class="text-xs sm:text-sm md:text-base">{{ $faq['q'] }}</span>
                        <span class="shrink-0 w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gradient-to-br from-violet-100 to-purple-100 flex items-center justify-center transition"
                              :class="open === {{ $i }} ? 'bg-gradient-to-br from-violet-500 to-purple-600 text-white shadow-md shadow-violet-500/30' : 'text-violet-600'">
                            <i class="fas text-[10px] sm:text-xs transition-transform" :class="open === {{ $i }} ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                        </span>
                    </button>
                    <div x-show="open === {{ $i }}" x-transition class="px-4 sm:px-5 pb-4 sm:pb-5 text-slate-600 text-xs sm:text-sm leading-relaxed" style="display: none;">
                        <div class="border-t border-slate-100 pt-3 sm:pt-4">{{ $faq['a'] }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ═══════ CTA ═══════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-violet-600 to-purple-700 shadow-lg shadow-violet-500/20 p-5 sm:p-6 md:p-8">
            <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm sm:text-base md:text-lg font-bold text-white mb-1">لم تجد إجابتك؟</h3>
                    <p class="text-[11px] sm:text-xs md:text-sm text-violet-100">فريق دعم {{ $siteName }} جاهز لمساعدتك في أي وقت</p>
                </div>
                <a href="{{ route('contact') ?? '#' }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 bg-white text-violet-700 rounded-xl font-bold text-xs sm:text-sm hover:bg-violet-50 transition shadow-md active:scale-95">
                    <i class="fas fa-headset text-xs"></i>
                    تواصل معنا
                </a>
            </div>
        </div>

    </div>
</div>
@endsection