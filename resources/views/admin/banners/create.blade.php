@extends('layouts.app')

@section('title', 'إضافة بنر')

@php
    $placementOptions = [
        'home_hero'      => ['label' => 'البنر الرئيسي',  'icon' => 'fa-home'],
        'home_secondary' => ['label' => 'بنر ثانوي',    'icon' => 'fa-columns'],
        'sidebar'        => ['label' => 'الشريط الجانبي','icon' => 'fa-columns'],
        'footer'         => ['label' => 'أسفل الصفحة',  'icon' => 'fa-arrow-down'],
    ];

    $sizeOptions = [
        'full_width' => ['label' => 'عرض كامل',  'icon' => 'fa-arrows-alt-h'],
        'half_width' => ['label' => 'نصف عرض',   'icon' => 'fa-compress-alt'],
        'square'     => ['label' => 'مربع',      'icon' => 'fa-square'],
        'vertical'   => ['label' => 'عمودي',     'icon' => 'fa-arrows-alt-v'],
        'horizontal' => ['label' => 'أفقي',      'icon' => 'fa-arrows-alt-h'],
    ];

    $linkTypeOptions = [
        'internal'  => ['label' => 'داخلي',      'icon' => 'fa-link'],
        'external'  => ['label' => 'خارجي',      'icon' => 'fa-external-link-alt'],
        'product'   => ['label' => 'منتج',       'icon' => 'fa-box'],
        'category'  => ['label' => 'تصنيف',      'icon' => 'fa-folder'],
        'promotion' => ['label' => 'عرض',        'icon' => 'fa-tag'],
    ];

    $linkTargetOptions = [
        '_self'  => ['label' => 'نفس النافذة',  'icon' => 'fa-window-maximize'],
        '_blank' => ['label' => 'نافذة جديدة', 'icon' => 'fa-external-link-alt'],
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
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ route('admin.banners.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للبنرات</span>
            </a>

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
                            <i class="fas fa-image text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            إضافة بنر جديد
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            أدخل بيانات البنر والصور
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             VALIDATION ERRORS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-rose-900 text-xs sm:text-sm mb-1.5">
                        يرجى تصحيح الأخطاء التالية
                    </p>
                    <ul class="space-y-1 text-[11px] sm:text-xs text-rose-800">
                        @foreach($errors->all() as $error)
                        <li class="flex items-start gap-2">
                            <span class="w-1 h-1 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                            <span>{{ $error }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             FORM
        ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 sm:space-y-5">
            @csrf

            {{-- ═══ 1. المحتوى ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-edit text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            محتوى البنر
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            العنوان والنص
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- Title --}}
                    <div>
                        <label for="title" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-heading text-indigo-500 text-[10px] me-1"></i>
                            عنوان البنر <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="title"
                               name="title"
                               value="{{ old('title') }}"
                               required
                               placeholder="مثال: تخفيضات العيد الكبرى"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none transition-all duration-200
                                      @error('title') border-rose-300 bg-rose-50 @enderror">
                        @error('title')
                        <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    {{-- Subtitle --}}
                    <div>
                        <label for="subtitle" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-heading text-indigo-500 text-[10px] me-1"></i>
                            العنوان الفرعي
                        </label>
                        <input type="text"
                               id="subtitle"
                               name="subtitle"
                               value="{{ old('subtitle') }}"
                               placeholder="عنوان فرعي مساعد"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </div>

                    {{-- Description --}}
                    <div>
                        <label for="description" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-align-right text-indigo-500 text-[10px] me-1"></i>
                            الوصف
                        </label>
                        <textarea id="description"
                                  name="description"
                                  rows="3"
                                  placeholder="وصف تفصيلي للبنر..."
                                  class="w-full px-3 sm:px-4 py-3
                                         text-xs sm:text-sm
                                         bg-slate-50 hover:bg-slate-100
                                         border-2 border-slate-200
                                         rounded-xl
                                         text-slate-900 placeholder:text-slate-400
                                         focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                         outline-none resize-none transition-all duration-200">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- ═══ 2. الصور ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600
                                shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-images text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            الصور
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            صور مخصصة لكل جهاز (اختياري)
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @php
                        $imageFields = [
                            'image_desktop' => ['label' => 'صورة الديسكتوب', 'previewId' => 'desktopPreview', 'icon' => 'fa-desktop', 'color' => 'indigo'],
                            'image_tablet'  => ['label' => 'صورة التابلت',  'previewId' => 'tabletPreview',  'icon' => 'fa-tablet-alt', 'color' => 'violet'],
                            'image_mobile'  => ['label' => 'صورة الموبايل', 'previewId' => 'mobilePreview',  'icon' => 'fa-mobile-alt', 'color' => 'emerald'],
                        ];
                    @endphp

                    @foreach($imageFields as $name => $config)
                    <div>
                        <label for="{{ $name }}" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas {{ $config['icon'] }} text-{{ $config['color'] }}-500 text-[10px] me-1"></i>
                            {{ $config['label'] }}
                            <span class="text-slate-400 font-normal text-[10px]">(اختياري)</span>
                        </label>

                        <div class="relative overflow-hidden rounded-xl
                                    border-2 border-dashed border-slate-300 hover:border-{{ $config['color'] }}-400
                                    bg-gradient-to-br from-slate-50 to-{{ $config['color'] }}-50/30
                                    transition-all duration-200">
                            <input type="file"
                                   id="{{ $name }}"
                                   name="{{ $name }}"
                                   accept="image/*"
                                   onchange="previewImage(this, '{{ $config['previewId'] }}')"
                                   class="block w-full px-3 py-3
                                          text-[10px] sm:text-xs text-slate-600
                                          file:me-3 file:py-2 file:px-3 file:rounded-lg file:border-0
                                          file:text-[10px] sm:file:text-xs file:font-bold
                                          file:bg-gradient-to-br file:from-{{ $config['color'] }}-600 file:to-{{ $config['color'] }}-700
                                          file:text-white
                                          hover:file:from-{{ $config['color'] }}-700 hover:file:to-{{ $config['color'] }}-800
                                          file:cursor-pointer file:transition-all file:duration-200">
                        </div>

                        <div id="{{ $config['previewId'] }}" class="mt-2 hidden">
                            <div class="relative overflow-hidden rounded-xl ring-2 ring-{{ $config['color'] }}-200">
                                <img src="" alt="معاينة"
                                     class="w-full h-32 object-cover">
                                <span class="absolute top-2 end-2
                                             px-2 py-0.5
                                             bg-emerald-500 text-white
                                             text-[9px] font-bold
                                             rounded-full
                                             shadow-md">
                                    <i class="fas fa-check text-[8px]"></i>
                                    تم الرفع
                                </span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- ═══ 3. الإعدادات ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-sliders-h text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            الإعدادات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            الموضع والحجم والنوع
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    {{-- Placement --}}
                    <div>
                        <label for="placement" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-map-marker-alt text-violet-500 text-[10px] me-1"></i>
                            الموضع
                        </label>
                        <div class="relative">
                            <select name="placement" id="placement"
                                    class="w-full ps-3 pe-10 py-3
                                           min-h-[48px]
                                           appearance-none
                                           text-xs sm:text-sm
                                           bg-slate-50 hover:bg-slate-100
                                           border-2 border-slate-200
                                           rounded-xl
                                           text-slate-900
                                           focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                           outline-none transition-all duration-200">
                                @foreach($placementOptions as $key => $opt)
                                <option value="{{ $key }}" @selected(old('placement', 'home_hero') === $key)>
                                    {{ $opt['label'] }}
                                </option>
                                @endforeach
                            </select>
                            <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>

                    {{-- Size --}}
                    <div>
                        <label for="size" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-expand text-violet-500 text-[10px] me-1"></i>
                            الحجم
                        </label>
                        <div class="relative">
                            <select name="size" id="size"
                                    class="w-full ps-3 pe-10 py-3
                                           min-h-[48px]
                                           appearance-none
                                           text-xs sm:text-sm
                                           bg-slate-50 hover:bg-slate-100
                                           border-2 border-slate-200
                                           rounded-xl
                                           text-slate-900
                                           focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                           outline-none transition-all duration-200">
                                @foreach($sizeOptions as $key => $opt)
                                <option value="{{ $key }}" @selected(old('size', 'full_width') === $key)>
                                    {{ $opt['label'] }}
                                </option>
                                @endforeach
                            </select>
                            <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ 4. الرابط ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600
                                shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-link text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            الرابط والإجراء
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            وجهة النقر على البنر
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- Link URL --}}
                    <div>
                        <label for="link_url" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-external-link-alt text-cyan-500 text-[10px] me-1"></i>
                            رابط البنر
                        </label>
                        <input type="text"
                               id="link_url"
                               name="link_url"
                               value="{{ old('link_url') }}"
                               placeholder="https://example.com/offer"
                               dir="ltr"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400 text-end
                                      focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        {{-- Link Type --}}
                        <div>
                            <label for="link_type" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                                <i class="fas fa-tag text-cyan-500 text-[10px] me-1"></i>
                                نوع الرابط
                            </label>
                            <div class="relative">
                                <select name="link_type" id="link_type"
                                        class="w-full ps-3 pe-10 py-3
                                               min-h-[48px]
                                               appearance-none
                                               text-xs sm:text-sm
                                               bg-slate-50 hover:bg-slate-100
                                               border-2 border-slate-200
                                               rounded-xl
                                               text-slate-900
                                               focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:bg-white
                                               outline-none transition-all duration-200">
                                    @foreach($linkTypeOptions as $key => $opt)
                                    <option value="{{ $key }}" @selected(old('link_type', 'internal') === $key)>
                                        {{ $opt['label'] }}
                                    </option>
                                    @endforeach
                                </select>
                                <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                          text-slate-400 text-xs pointer-events-none"></i>
                            </div>
                        </div>

                        {{-- Link Target --}}
                        <div>
                            <label for="link_target" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                                <i class="fas fa-window-maximize text-cyan-500 text-[10px] me-1"></i>
                                فتح الرابط في
                            </label>
                            <div class="relative">
                                <select name="link_target" id="link_target"
                                        class="w-full ps-3 pe-10 py-3
                                               min-h-[48px]
                                               appearance-none
                                               text-xs sm:text-sm
                                               bg-slate-50 hover:bg-slate-100
                                               border-2 border-slate-200
                                               rounded-xl
                                               text-slate-900
                                               focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:bg-white
                                               outline-none transition-all duration-200">
                                    @foreach($linkTargetOptions as $key => $opt)
                                    <option value="{{ $key }}" @selected(old('link_target', '_self') === $key)>
                                        {{ $opt['label'] }}
                                    </option>
                                    @endforeach
                                </select>
                                <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                          text-slate-400 text-xs pointer-events-none"></i>
                            </div>
                        </div>
                    </div>

                    {{-- Button Text --}}
                    <div>
                        <label for="button_text" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-mouse-pointer text-cyan-500 text-[10px] me-1"></i>
                            نص الزر
                        </label>
                        <input type="text"
                               id="button_text"
                               name="button_text"
                               value="{{ old('button_text') }}"
                               placeholder="مثال: اعرف المزيد"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </div>
                </div>
            </div>

            {{-- ═══ 5. التوقيت ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600
                                shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-calendar-alt text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            التوقيت والترتيب
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            فترة ظهور البنر
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4">
                    {{-- Starts At --}}
                    <div>
                        <label for="starts_at" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-play-circle text-emerald-500 text-[10px] me-1"></i>
                            تاريخ البداية
                        </label>
                        <input type="datetime-local"
                               id="starts_at"
                               name="starts_at"
                               value="{{ old('starts_at') }}"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm tabular-nums
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900
                                      focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </div>

                    {{-- Expires At --}}
                    <div>
                        <label for="expires_at" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-stop-circle text-rose-500 text-[10px] me-1"></i>
                            تاريخ النهاية
                        </label>
                        <input type="datetime-local"
                               id="expires_at"
                               name="expires_at"
                               value="{{ old('expires_at') }}"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm tabular-nums
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900
                                      focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    {{-- Position --}}
                    <div>
                        <label for="position" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-sort-numeric-down text-amber-500 text-[10px] me-1"></i>
                            الترتيب
                        </label>
                        <input type="number"
                               id="position"
                               name="position"
                               value="{{ old('position', 0) }}"
                               placeholder="0"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm tabular-nums
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                        <p class="text-[10px] text-slate-400 mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            رقم أصغر = يظهر أولاً
                        </p>
                    </div>

                    {{-- is_active --}}
                    <label for="is_active"
                           class="group flex items-start gap-3
                                  p-3.5 sm:p-4
                                  min-h-[52px]
                                  bg-gradient-to-l from-emerald-50/50 via-teal-50/30 to-emerald-50/50
                                  border-2 border-slate-200/70 hover:border-emerald-300
                                  rounded-xl
                                  cursor-pointer
                                  transition-all duration-200
                                  sm:self-end">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox"
                               id="is_active"
                               name="is_active"
                               value="1"
                               checked
                               class="custom-checkbox shrink-0 mt-0.5">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm">
                                <i class="fas fa-toggle-on text-emerald-500 text-[10px] me-1"></i>
                                البنر نشط
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
                                سيظهر البنر في الموضع المحدد
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- ═══ Submit ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5
                        flex flex-col sm:flex-row gap-2 sm:gap-3">

                <button type="submit"
                        class="group flex-1 inline-flex items-center justify-center gap-2
                               min-h-[52px] px-6
                               bg-gradient-to-l from-indigo-600 to-purple-600
                               hover:from-indigo-700 hover:to-purple-700
                               text-white
                               font-bold text-xs sm:text-sm
                               rounded-xl
                               shadow-lg shadow-indigo-500/30
                               hover:shadow-xl hover:shadow-indigo-500/40
                               hover:-translate-y-0.5
                               active:scale-[0.98]
                               transition-all duration-300">
                    <i class="fas fa-save text-xs
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span>حفظ البنر</span>
                </button>

                <a href="{{ route('admin.banners.index') }}"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[52px] px-6
                          bg-white hover:bg-slate-50
                          border-2 border-slate-200 hover:border-slate-300
                          text-slate-700
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          active:scale-[0.98]
                          transition-all duration-200">
                    <i class="fas fa-times text-xs
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إلغاء</span>
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.querySelector('img').src = e.target.result;
            preview.classList.remove('hidden');
        }
        reader.readAsDataURL(file);
    } else {
        preview.classList.add('hidden');
    }
}
</script>
@endpush

@push('styles')
<style>
    .custom-checkbox {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        width: 20px;
        height: 20px;
        border: 2px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        cursor: pointer;
        position: relative;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .custom-checkbox:hover { border-color: #94a3b8; }
    .custom-checkbox:checked {
        background: linear-gradient(to bottom right, #10b981, #0d9488);
        border-color: #10b981;
        box-shadow: 0 2px 8px -2px rgba(16, 185, 129, 0.4);
    }
    .custom-checkbox:checked::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 5px;
        height: 10px;
        border: solid white;
        border-width: 0 2px 2px 0;
        transform: translate(-50%, -60%) rotate(45deg);
    }
    .custom-checkbox:focus-visible {
        outline: 2px solid #6366f1;
        outline-offset: 2px;
    }
</style>
@endpush