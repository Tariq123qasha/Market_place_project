@extends('layouts.agent')
@section('title', 'الدعم')
@section('page-title', 'الدعم والمساعدة')

@section('content')

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Hero Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6 mb-4 sm:mb-6">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative flex items-center gap-3 sm:gap-4">
        <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                <i class="fas fa-headset text-white text-base sm:text-xl"></i>
            </div>
        </div>
        <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">الدعم والمساعدة</h1>
            <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                <i class="fas fa-info-circle text-[9px]"></i>
                <span>نحن هنا لمساعدتك 24/7</span>
            </p>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-4 sm:gap-6">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Quick Actions Column --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="lg:col-span-2 space-y-4 sm:space-y-6">

        {{-- New Ticket --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-indigo-50 via-white to-indigo-50/30 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-headset text-white text-xs"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">فتح تذكرة دعم</h3>
            </div>

            <form method="POST" action="{{ route('agent.support.store') }}" class="p-4 sm:p-5 space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الموضوع</label>
                    <input type="text" name="subject" required placeholder="موضوع التذكرة..."
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الرسالة</label>
                    <textarea name="message" rows="5" required placeholder="اشرح مشكلتك بالتفصيل..."
                              class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none"></textarea>
                </div>

                <button type="submit"
                        class="w-full min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                    <i class="fas fa-paper-plane text-xs"></i>
                    <span>إرسال التذكرة</span>
                </button>
            </form>
        </div>

        {{-- FAQ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-amber-50 via-white to-amber-50/30 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-question-circle text-white text-xs"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">أسئلة شائعة</h3>
            </div>

            <div class="p-4 sm:p-5 space-y-2">
                @foreach([
                    ['q' => 'كيف أبدأ ورديتي؟', 'a' => 'انتقل إلى صفحة الورديات واضغط "بدء الوردية". يجب السماح بالوصول للموقع.'],
                    ['q' => 'كيف أرفع POD؟', 'a' => 'بعد الوصول للعميل، افتح المهمة واضغط "تأكيد التسليم" ثم اتبع الخطوات.'],
                    ['q' => 'متى تُحرَّر أرباحي؟', 'a' => 'بعد 7 أيام من التسليم، تُحرَّر تلقائياً إلى رصيدك المتاح.'],
                    ['q' => 'كيف أطلب سحباً؟', 'a' => 'من صفحة المحفظة، اضغط "طلب سحب". الحد الأدنى ' . config('delivery.min_withdrawal_amount', 100) . ' ر.س.'],
                    ['q' => 'ماذا لو العميل غير موجود؟', 'a' => 'سجّل محاولة فاشلة مع السبب. بعد 3 محاولات، تُرجع الطلب للمستودع تلقائياً.'],
                ] as $faq)
                <div x-data="{ open: false }" class="bg-white border border-slate-200/70 rounded-xl overflow-hidden hover:border-indigo-200 transition-colors">
                    <button @click="open = !open" type="button"
                            class="w-full flex items-center justify-between gap-3 p-3.5 text-sm font-bold text-slate-800 hover:bg-slate-50 transition-colors text-start">
                        <span class="flex-1">{{ $faq['q'] }}</span>
                        <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform duration-300 shrink-0" :class="open ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="open" x-collapse class="px-3.5 pb-3.5 text-[13px] text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                        {{ $faq['a'] }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Contact Column --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="space-y-4 sm:space-y-6">

        {{-- Contact Card --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl p-5">
            <div class="absolute -top-24 -end-24 w-48 h-48 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="relative">
                <h3 class="font-bold text-white text-sm sm:text-base mb-4 flex items-center gap-2">
                    <i class="fas fa-phone-volume text-indigo-300"></i>
                    <span>التواصل السريع</span>
                </h3>

                <div class="space-y-2">
                    <a href="tel:+966500000000"
                       class="group flex items-center gap-3 p-3 bg-white/5 hover:bg-white/10 ring-1 ring-white/10 hover:ring-white/20 backdrop-blur-sm rounded-xl transition-all">
                        <div class="w-10 h-10 rounded-xl bg-white/10 group-hover:bg-white/20 flex items-center justify-center shrink-0 transition-colors">
                            <i class="fas fa-phone text-white text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] text-indigo-300 font-bold">اتصال</p>
                            <p class="font-bold text-sm text-white font-mono truncate" dir="ltr">+966 50 000 0000</p>
                        </div>
                    </a>

                    <a href="https://wa.me/966500000000" target="_blank"
                       class="group flex items-center gap-3 p-3 bg-white/5 hover:bg-white/10 ring-1 ring-white/10 hover:ring-white/20 backdrop-blur-sm rounded-xl transition-all">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 group-hover:bg-emerald-500/30 flex items-center justify-center shrink-0 transition-colors">
                            <i class="fab fa-whatsapp text-emerald-300 text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] text-indigo-300 font-bold">واتساب</p>
                            <p class="font-bold text-sm text-white">راسلنا الآن</p>
                        </div>
                    </a>

                    <a href="mailto:support@platform.com"
                       class="group flex items-center gap-3 p-3 bg-white/5 hover:bg-white/10 ring-1 ring-white/10 hover:ring-white/20 backdrop-blur-sm rounded-xl transition-all">
                        <div class="w-10 h-10 rounded-xl bg-white/10 group-hover:bg-white/20 flex items-center justify-center shrink-0 transition-colors">
                            <i class="fas fa-envelope text-white text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] text-indigo-300 font-bold">البريد</p>
                            <p class="font-bold text-sm text-white truncate">support@platform.com</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        {{-- Support Hours --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                <i class="fas fa-clock text-sky-500 text-xs"></i>
                <h4 class="font-bold text-slate-900 text-sm">ساعات الدعم</h4>
            </div>
            <div class="p-4 sm:p-5 space-y-2.5 text-sm">
                <div class="flex justify-between items-center">
                    <span class="text-slate-600 text-xs">السبت - الخميس</span>
                    <span class="font-bold text-slate-900 text-xs tabular-nums">9 ص - 9 م</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-600 text-xs">الجمعة</span>
                    <span class="font-bold text-slate-900 text-xs tabular-nums">2 م - 9 م</span>
                </div>
            </div>
        </div>

        {{-- Emergency --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-sky-50 to-blue-50 border border-sky-200/60 shadow-sm">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-sky-200/30 rounded-full blur-2xl"></div>
            <div class="relative p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-info text-white text-[10px]"></i>
                    </div>
                    <p class="text-xs font-bold text-sky-900">حالات الطوارئ</p>
                </div>
                <p class="text-[11px] text-sky-800 leading-relaxed mb-3">
                    في حالة الحوادث أو الطوارئ، استخدم صفحة "الحوادث" للإبلاغ الفوري مع GPS.
                </p>
                <a href="{{ route('agent.incidents.index') }}"
                   class="inline-flex items-center gap-1.5 text-[11px] font-bold text-sky-900 hover:text-sky-700 underline">
                    <span>الانتقال للإبلاغ عن حادث</span>
                    <i class="fas fa-arrow-left text-[9px]"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection