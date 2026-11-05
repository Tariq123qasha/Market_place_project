@extends('layouts.app')

@section('title', 'سياسة الخصوصية')

@section('content')
@php
    // تم التحديث للاعتماد على المتغير المشترك من AppServiceProvider
    $siteName = $appSettings['general']['site_name'] ?? 'منصتي';
    $contactEmail = $appSettings['general']['contact_email'] ?? 'info@platform.com';
    $contactPhone = $appSettings['general']['contact_phone'] ?? '+966500000000';
    $contactAddress = $appSettings['general']['contact_address'] ?? 'الرياض، المملكة العربية السعودية';
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-6 sm:p-8 md:p-10">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative">
                <div class="flex items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-full text-[10px] sm:text-xs font-bold text-indigo-200">
                        <i class="fas fa-shield-alt text-[9px]"></i>
                        <span>سياسة قانونية</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-500/20 backdrop-blur-sm ring-1 ring-emerald-400/30 rounded-full text-[10px] sm:text-xs font-bold text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>آخر تحديث: {{ date('Y-m-d') }}</span>
                    </span>
                </div>

                <div class="flex items-center gap-3 sm:gap-4 mb-4">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-shield-alt text-white text-xl sm:text-2xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-xl sm:text-2xl md:text-3xl font-bold text-white tracking-tight">سياسة الخصوصية</h1>
                        <p class="text-[11px] sm:text-xs md:text-sm text-indigo-200 mt-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            كيف نحمي بياناتك ونحترم خصوصيتك
                        </p>
                    </div>
                </div>

                <p class="text-[11px] sm:text-sm text-indigo-100 leading-relaxed max-w-2xl">
                    نحن في <strong class="text-white">{{ $siteName }}</strong> نلتزم بحماية خصوصية مستخدمينا.
                    تشرح هذه السياسة كيفية جمع واستخدام معلوماتك الشخصية.
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Main Layout: TOC + Content --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-6">

            {{-- ═══ Sidebar: Table of Contents ═══ --}}
            <aside class="lg:col-span-1 order-2 lg:order-1">
                <div class="lg:sticky lg:top-24 space-y-3">

                    {{-- TOC --}}
                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                        <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-list-ul text-white text-[10px]"></i>
                            </div>
                            <h3 class="font-bold text-slate-900 text-sm">المحتويات</h3>
                        </div>
                        <nav class="p-3 space-y-0.5">
                            @php
                                $toc = [
                                    ['id' => 'info', 'label' => 'المعلومات التي نجمعها', 'icon' => 'fa-database'],
                                    ['id' => 'usage', 'label' => 'كيفية استخدام المعلومات', 'icon' => 'fa-cogs'],
                                    ['id' => 'sharing', 'label' => 'مشاركة المعلومات', 'icon' => 'fa-share-alt'],
                                    ['id' => 'security', 'label' => 'أمان المعلومات', 'icon' => 'fa-lock'],
                                    ['id' => 'cookies', 'label' => 'ملفات تعريف الارتباط', 'icon' => 'fa-cookie-bite'],
                                    ['id' => 'rights', 'label' => 'حقوق المستخدم', 'icon' => 'fa-user-shield'],
                                    ['id' => 'changes', 'label' => 'التغييرات على السياسة', 'icon' => 'fa-sync-alt'],
                                    ['id' => 'contact', 'label' => 'تواصل معنا', 'icon' => 'fa-envelope'],
                                ];
                            @endphp
                            @foreach($toc as $item)
                            <a href="#{{ $item['id'] }}"
                               class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-slate-600 hover:text-indigo-700 hover:bg-indigo-50 transition-all">
                                <i class="fas {{ $item['icon'] }} text-[10px] text-slate-400 group-hover:text-indigo-600 w-3 text-center"></i>
                                <span class="font-bold truncate">{{ $item['label'] }}</span>
                            </a>
                            @endforeach
                        </nav>
                    </div>

                    {{-- Info Card --}}
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-50 to-blue-50 border border-sky-200/60 p-4 shadow-sm">
                        <div class="absolute -top-8 -end-8 w-24 h-24 bg-sky-200/30 rounded-full blur-2xl"></div>
                        <div class="relative">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                                    <i class="fas fa-info-circle text-white text-[10px]"></i>
                                </div>
                                <p class="text-[11px] font-bold text-sky-900">نصيحة</p>
                            </div>
                            <p class="text-[10px] text-sky-800 leading-relaxed">
                                يمكنك طلب نسخة من بياناتك أو تصحيحها أو حذفها في أي وقت — تواصل معنا.
                            </p>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- ═══ Main Content ═══ --}}
            <div class="lg:col-span-3 order-1 lg:order-2 space-y-4 sm:space-y-5">

                {{-- Introduction --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-5 sm:p-6">
                        <div class="flex items-start gap-3 p-4 bg-gradient-to-l from-indigo-50 to-purple-50 border border-indigo-200/60 rounded-xl">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-quote-right text-white text-xs"></i>
                            </div>
                            <p class="text-xs sm:text-sm text-indigo-900 leading-relaxed">
                                نحن في <strong class="text-indigo-700">{{ $siteName }}</strong> نلتزم بحماية خصوصية مستخدمينا.
                                تشرح هذه السياسة كيفية جمع واستخدام معلوماتك الشخصية.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Section: Info We Collect --}}
                <div id="info" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-database text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">المعلومات التي نجمعها</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            نجمع المعلومات التي تقدمها عند التسجيل مثل الاسم والبريد الإلكتروني ورقم الهاتف.
                        </p>
                    </div>
                </div>

                {{-- Section: How We Use Info --}}
                <div id="usage" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-cogs text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">كيفية استخدام المعلومات</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            نستخدم معلوماتك لتحسين خدماتنا وتخصيص تجربتك على المنصة.
                        </p>
                    </div>
                </div>

                {{-- Section: Sharing --}}
                <div id="sharing" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-share-alt text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">مشاركة المعلومات</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            لا نبيع أو نؤجر معلوماتك الشخصية لأي طرف ثالث، ونشاركها فقط مع الأطراف الضرورية لتقديم الخدمة.
                        </p>
                    </div>
                </div>

                {{-- Section: Security --}}
                <div id="security" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-lock text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">أمان المعلومات</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            نطبق إجراءات أمنية مناسبة لحماية بياناتك من الوصول غير المصرح به.
                        </p>
                    </div>
                </div>

                {{-- Section: Cookies --}}
                <div id="cookies" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 shadow-md shadow-pink-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-cookie-bite text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">ملفات تعريف الارتباط</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            نستخدم ملفات تعريف الارتباط لتحسين تجربة التصفح وتذكر تفضيلاتك.
                        </p>
                    </div>
                </div>

                {{-- Section: User Rights --}}
                <div id="rights" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-user-shield text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">حقوق المستخدم</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <ul class="space-y-2.5">
                            <li class="flex items-start gap-2.5 p-3 bg-emerald-50/60 border border-emerald-200/60 rounded-xl">
                                <div class="w-6 h-6 rounded-md bg-gradient-to-br from-emerald-500 to-teal-600 shadow-sm flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-check text-white text-[9px]"></i>
                                </div>
                                <span class="text-xs sm:text-sm text-slate-700 font-medium">يمكنك طلب نسخة من بياناتك الشخصية.</span>
                            </li>
                            <li class="flex items-start gap-2.5 p-3 bg-emerald-50/60 border border-emerald-200/60 rounded-xl">
                                <div class="w-6 h-6 rounded-md bg-gradient-to-br from-emerald-500 to-teal-600 shadow-sm flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-check text-white text-[9px]"></i>
                                </div>
                                <span class="text-xs sm:text-sm text-slate-700 font-medium">يمكنك تصحيح بياناتك أو حذفها.</span>
                            </li>
                            <li class="flex items-start gap-2.5 p-3 bg-emerald-50/60 border border-emerald-200/60 rounded-xl">
                                <div class="w-6 h-6 rounded-md bg-gradient-to-br from-emerald-500 to-teal-600 shadow-sm flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fas fa-check text-white text-[9px]"></i>
                                </div>
                                <span class="text-xs sm:text-sm text-slate-700 font-medium">يمكنك الاعتراض على معالجة بياناتك.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                {{-- Section: Changes --}}
                <div id="changes" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-sync-alt text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">التغييرات على السياسة</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            قد نحدّث هذه السياسة من وقت لآخر، وسيتم إشعارك بأي تغييرات جوهرية.
                        </p>
                    </div>
                </div>

                {{-- Section: Contact --}}
                <div id="contact" class="scroll-mt-24 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-envelope text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">تواصل معنا</h2>
                    </div>
                    <div class="p-4 sm:p-5">
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed mb-4">
                            إذا كان لديك أي استفسار حول سياسة الخصوصية، يمكنك التواصل معنا عبر:
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            {{-- Email --}}
                            <a href="mailto:{{ $contactEmail }}"
                               class="group bg-slate-50 border border-slate-200/60 hover:border-sky-300 hover:bg-sky-50 rounded-xl p-3 transition-all active:scale-95">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-sm flex items-center justify-center shrink-0">
                                        <i class="fas fa-envelope text-white text-[9px]"></i>
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-500">البريد الإلكتروني</p>
                                </div>
                                <p class="text-[11px] sm:text-xs font-bold text-slate-900 truncate group-hover:text-sky-700 transition-colors" dir="ltr">
                                    {{ $contactEmail }}
                                </p>
                            </a>

                            {{-- Phone --}}
                            <a href="tel:{{ $contactPhone }}"
                               class="group bg-slate-50 border border-slate-200/60 hover:border-emerald-300 hover:bg-emerald-50 rounded-xl p-3 transition-all active:scale-95">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-sm flex items-center justify-center shrink-0">
                                        <i class="fas fa-phone text-white text-[9px]"></i>
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-500">الهاتف</p>
                                </div>
                                <p class="text-[11px] sm:text-xs font-bold text-slate-900 truncate group-hover:text-emerald-700 transition-colors" dir="ltr">
                                    {{ $contactPhone }}
                                </p>
                            </a>

                            {{-- Address --}}
                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-sm flex items-center justify-center shrink-0">
                                        <i class="fas fa-map-marker-alt text-white text-[9px]"></i>
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-500">العنوان</p>
                                </div>
                                <p class="text-[11px] sm:text-xs font-bold text-slate-900 leading-relaxed">
                                    {{ $contactAddress }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer Note --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-4 sm:p-5 shadow-lg">
                    <div class="absolute -top-12 -end-12 w-32 h-32 bg-indigo-500/20 rounded-full blur-2xl"></div>
                    <div class="relative flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center shrink-0">
                                <i class="fas fa-clock text-white text-[10px]"></i>
                            </div>
                            <div>
                                <p class="text-[10px] text-indigo-200 font-bold">آخر تحديث</p>
                                <p class="text-xs font-bold text-white tabular-nums">{{ date('Y-m-d') }}</p>
                            </div>
                        </div>
                        <p class="text-[10px] text-indigo-300 flex items-center gap-1.5">
                            <i class="fas fa-copyright text-[9px]"></i>
                            <span>{{ $siteName }}</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection