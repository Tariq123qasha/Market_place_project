@extends('layouts.app')

@section('title', 'الرئيسية')
@section('meta_description', 'منصة تجارة إلكترونية متعددة الفروع - تسوق من آلاف المنتجات')

@push('styles')
<style>
    body, html { overflow-x: hidden; max-width: 100vw; }
    img { max-width: 100%; height: auto; }

    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    .promo-slide { scroll-snap-align: start; }

    .line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }

    @media (min-width: 1024px) {
        @keyframes float { 0%,100% { transform: translateY(0) rotate(6deg); } 50% { transform: translateY(-20px) rotate(6deg); } }
        @keyframes float-delayed { 0%,100% { transform: translateY(0) rotate(-6deg); } 50% { transform: translateY(-15px) rotate(-6deg); } }
        @keyframes float-slow { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        .animate-float { animation: float 4s ease-in-out infinite; }
        .animate-float-delayed { animation: float-delayed 5s ease-in-out infinite; }
        .animate-float-slow { animation: float-slow 6s ease-in-out infinite; }
    }

    @media (prefers-reduced-motion: reduce) {
        .animate-float, .animate-float-delayed, .animate-float-slow { animation: none !important; }
    }

    .section-badge {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 4px 10px;
        background: linear-gradient(135deg, #eef2ff, #e0e7ff);
        color: #4338ca; border-radius: 9999px;
        font-size: 11px; font-weight: 600; letter-spacing: 0.02em; margin-bottom: 8px;
    }
    @media (min-width: 640px) { .section-badge { font-size: 12px; padding: 5px 12px; } }

    .section-title { font-size: 20px; font-weight: 900; color: #111827; line-height: 1.2; margin-bottom: 4px; }
    @media (min-width: 640px) { .section-title { font-size: 28px; } }
    @media (min-width: 1024px) { .section-title { font-size: 36px; } }

    .section-subtitle { font-size: 12px; color: #6b7280; line-height: 1.5; }
    @media (min-width: 640px) { .section-subtitle { font-size: 14px; } }
    @media (min-width: 1024px) { .section-subtitle { font-size: 16px; } }
</style>
@endpush

@section('content')
<div class="overflow-x-hidden bg-slate-50">

    @php
        $heroImagePath = public_path('Hero_image/Hero.png');
        $heroImageUrl  = file_exists($heroImagePath) ? asset('Hero_image/Hero.png') : null;

        // ✅ إصلاح حرج: خريطة ألوان كاملة (بدلاً من interpolation)
        $featureColors = [
            'blue'   => ['bg' => 'bg-blue-100',   'text' => 'text-blue-600'],
            'green'  => ['bg' => 'bg-emerald-100','text' => 'text-emerald-600'],
            'purple' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-600'],
            'orange' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-600'],
        ];
    @endphp

{{-- 📱 MOBILE HERO --}}
<section class="lg:hidden relative bg-slate-50 px-3 pt-3 pb-3">
    <div class="relative rounded-2xl overflow-hidden shadow-lg">
        {{-- ✅ إضافة طبقة تعتيم متدرجة لضمان وضوح النص فوق الصورة --}}
        <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/40 to-transparent z-10"></div>

        @if($heroImageUrl)
            <img src="{{ $heroImageUrl }}" alt="Hero"
                 class="w-full h-auto min-h-[240px] object-cover block"
                 loading="eager" decoding="sync" fetchpriority="high">
        @else
            <div class="w-full h-[240px] bg-gradient-to-br from-indigo-600 via-purple-600 to-pink-500"></div>
        @endif

        {{-- ✅ إزالة text-shadow القوي واستخدام drop-shadow خفيف --}}
        <div class="absolute inset-0 z-20 flex flex-col justify-center items-start p-4 text-right w-full">
            
            {{-- Badge --}}
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-black/50 backdrop-blur-md rounded-full text-[10px] mb-2 border border-white/20 shadow-sm">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                </span>
                <span class="text-white font-medium whitespace-nowrap">
                    توصيل مجاني فوق {{ number_format(settings('free_shipping_threshold', 200), 0) }} ريال
                </span>
            </div>

            {{-- Headline --}}
            <h1 class="text-lg sm:text-xl leading-[1.3] font-black mb-1.5 text-white drop-shadow-md">
                اكتشف عالم
                <span class="relative inline-block text-transparent bg-clip-text bg-gradient-to-r from-yellow-300 to-orange-400">التسوق</span>
                المميز
            </h1>

            {{-- Subtitle --}}
            <p class="text-[11px] sm:text-xs text-gray-200 leading-snug mb-4 max-w-[85%] drop-shadow-sm">
                {{ settings('site_tagline', 'آلاف المنتجات من أفضل المتاجر. تسوق بثقة مع ضمان الجودة.') }}
            </p>

            {{-- ✅ الأزرار: إزالة الـ absolute لتكون أسفل النص بشكل طبيعي ومرتب --}}
            <div class="flex flex-row gap-2 w-full mt-auto">
                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-white text-indigo-900 rounded-lg font-bold text-xs shadow-md hover:bg-gray-50 active:scale-95 transition">
                    <i class="fas fa-shopping-bag text-[10px]"></i>
                    <span>تسوق الآن</span>
                </a>
                <a href="{{ route('register') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-black/50 backdrop-blur-sm text-white rounded-lg font-bold text-xs border border-white/30 hover:bg-black/70 active:scale-95 transition">
                    <i class="fas fa-store text-[10px]"></i>
                    <span>ابدأ البيع</span>
                </a>
            </div>
        </div>
    </div>
</section>

    {{-- 🖥️ DESKTOP HERO --}}
    <section class="hidden lg:flex relative overflow-hidden bg-slate-900 min-h-[620px] items-center">
        <div class="absolute inset-0">
            @if($heroImageUrl)
                <img src="{{ $heroImageUrl }}" alt="Hero"
                     class="w-full h-full object-cover object-center"
                     loading="eager" decoding="sync" fetchpriority="high">
            @else
                <div class="absolute inset-0 bg-gradient-to-br from-indigo-600 via-purple-600 to-pink-500"></div>
            @endif
        </div>

        <div class="relative w-full max-w-7xl mx-auto px-8 py-16">
            <div class="grid grid-cols-12 gap-8 items-center">

                <div class="col-span-6 text-white text-end"
                     style="text-shadow: 0 2px 12px rgba(0,0,0,0.65), 0 1px 3px rgba(0,0,0,0.9);">

                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-black/35 backdrop-blur-md rounded-full text-sm mb-6 border border-white/25 shadow-lg">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        </span>
                        <span>🚀</span>
                        <span>توصيل مجاني للطلبات فوق {{ number_format(settings('free_shipping_threshold', 200), 0) }} ريال</span>
                    </div>

                    <h1 class="text-5xl xl:text-6xl font-black mb-6 leading-tight">
                        اكتشف عالم
                        <span class="relative inline-block">
                            <span class="relative z-10 text-transparent bg-clip-text bg-gradient-to-r from-yellow-300 to-orange-300">التسوق</span>
                            <span class="absolute bottom-1 inset-x-0 h-3 bg-yellow-400/50 rounded-full -z-0 blur-sm"></span>
                        </span>
                        المميز
                    </h1>

                    <p class="text-lg text-white/95 mb-8 max-w-lg leading-relaxed">
                        {{ settings('site_tagline', 'آلاف المنتجات من أفضل المتاجر السعودية. تسوق بثقة مع ضمان الجودة والتوصيل السريع وخدمة عملاء استثنائية.') }}
                    </p>

                    <div class="flex gap-3 mb-8">
                        <a href="{{ route('products.index') }}"
                           class="group inline-flex items-center gap-2 px-7 py-3.5 bg-white text-indigo-600 rounded-2xl font-bold shadow-2xl hover:scale-[1.02] active:scale-95 transition">
                            <i class="fas fa-shopping-bag group-hover:animate-bounce"></i>
                            <span>تسوق الآن</span>
                        </a>
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center gap-2 px-7 py-3.5 bg-black/35 backdrop-blur-md text-white rounded-2xl font-bold border border-white/40 hover:bg-black/50 hover:scale-[1.02] active:scale-95 transition">
                            <i class="fas fa-store"></i>
                            <span>ابدأ البيع</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-5 text-white/95 text-sm">
                        <div class="flex items-center gap-1.5"><i class="fas fa-shield-alt text-emerald-400"></i><span>دفع آمن 100%</span></div>
                        <div class="flex items-center gap-1.5"><i class="fas fa-truck-fast text-blue-300"></i><span>توصيل 2-5 أيام</span></div>
                        <div class="flex items-center gap-1.5"><i class="fas fa-rotate-left text-yellow-300"></i><span>إرجاع 15 يوم</span></div>
                        <div class="flex items-center gap-1.5"><i class="fas fa-headset text-purple-300"></i><span>دعم 24/7</span></div>
                    </div>
                </div>

                <div class="col-span-6 relative">
                    <div class="relative w-full h-[480px]">
                        @php
                            $heroProducts = $featuredProducts->take(2);
                            $heroProduct1 = $heroProducts[0] ?? null;
                            $heroProduct2 = $heroProducts[1] ?? null;
                        @endphp

                        <div class="absolute top-0 start-0 w-64 h-80 bg-white/95 backdrop-blur-md rounded-3xl shadow-2xl rotate-6 animate-float overflow-hidden border border-white/50">
                            @if($heroProduct1)
                                <img src="{{ $heroProduct1->primary_image_url }}" alt="{{ $heroProduct1->name }}" class="w-full h-2/3 object-cover">
                                <div class="p-3 text-center">
                                    <p class="font-bold text-sm truncate text-slate-800">{{ $heroProduct1->name }}</p>
                                    <p class="text-indigo-600 font-bold">{{ number_format($heroProduct1->price, 2) }} ر.س</p>
                                </div>
                            @else
                                <div class="h-full bg-gradient-to-br from-indigo-100 to-purple-100 flex items-center justify-center">
                                    <i class="fas fa-mobile-alt text-6xl text-indigo-400"></i>
                                </div>
                            @endif
                        </div>

                        <div class="absolute top-24 end-0 w-56 h-64 bg-white/95 backdrop-blur-md rounded-3xl shadow-2xl -rotate-6 animate-float-delayed overflow-hidden border border-white/50">
                            @if($heroProduct2)
                                <img src="{{ $heroProduct2->primary_image_url }}" alt="{{ $heroProduct2->name }}" class="w-full h-2/3 object-cover">
                                <div class="p-3 text-center">
                                    <p class="font-bold text-sm truncate text-slate-800">{{ $heroProduct2->name }}</p>
                                    <p class="text-indigo-600 font-bold">{{ number_format($heroProduct2->price, 2) }} ر.س</p>
                                </div>
                            @else
                                <div class="h-full bg-gradient-to-br from-pink-100 to-rose-100 flex items-center justify-center">
                                    <i class="fas fa-headphones text-5xl text-pink-400"></i>
                                </div>
                            @endif
                        </div>

                        <div class="absolute bottom-4 start-16 bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl p-4 animate-float-slow z-10 border border-white/50">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-check text-emerald-600 text-xl"></i>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">+{{ $totalProducts }}</p>
                                    <p class="text-xs text-slate-500">منتج</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="absolute bottom-0 inset-x-0 pointer-events-none z-10">
            <svg viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-16">
                <path d="M0 60C240 120 480 0 720 60C960 120 1200 0 1440 60V120H0V60Z" fill="#f8fafc"/>
            </svg>
        </div>
    </section>

    {{-- ✨ TRUST / FEATURES --}}
    <section class="bg-white border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-6 sm:py-8 lg:py-10">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 lg:gap-5">
                @php
                    $features = [
                        ['icon' => 'fa-truck',      'color' => 'blue',   'title' => 'توصيل سريع',  'text' => settings('shipping_days_text', '2-5 أيام')],
                        ['icon' => 'fa-shield-alt', 'color' => 'green',  'title' => 'دفع آمن',     'text' => settings('payment_security_text', 'حماية 100%')],
                        ['icon' => 'fa-undo',       'color' => 'purple', 'title' => 'إرجاع مجاني', 'text' => settings('return_days_text', 'خلال 15 يوم')],
                        ['icon' => 'fa-headset',    'color' => 'orange', 'title' => 'دعم فني',     'text' => settings('support_hours_text', '24/7')],
                    ];
                @endphp
                @foreach($features as $feature)
                    @php $fc = $featureColors[$feature['color']] ?? ['bg' => 'bg-slate-100', 'text' => 'text-slate-600']; @endphp
                    <div class="flex items-center gap-3 p-3 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50 hover:bg-slate-100 transition-colors">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 lg:w-12 lg:h-12 {{ $fc['bg'] }} rounded-xl flex items-center justify-center flex-shrink-0">
                            <i class="fas {{ $feature['icon'] }} {{ $fc['text'] }} text-sm sm:text-base lg:text-lg"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-slate-900 text-[11px] sm:text-sm lg:text-base leading-tight truncate">
                                {{ $feature['title'] }}
                            </h3>
                            <p class="text-[10px] sm:text-xs lg:text-sm text-slate-500 truncate mt-0.5">
                                {{ $feature['text'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 📢 BANNERS SLIDER --}}
    @if(isset($heroBanners) && $heroBanners->count() > 0)
    <section class="py-8 sm:py-10 lg:py-14 bg-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

            <div class="flex items-end justify-between mb-5 sm:mb-7">
                <div>
                    <span class="section-badge">
                        <i class="fas fa-bullhorn text-[10px]"></i>
                        إعلانات
                    </span>
                    <h2 class="section-title">عروض وإعلانات</h2>
                    <p class="section-subtitle">اكتشف أحدث العروض الحصرية</p>
                </div>
                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition whitespace-nowrap">
                    <span>عرض الكل</span>
                    <i class="fas fa-arrow-left text-[10px]"></i>
                </a>
            </div>

            <div class="relative">
                <div id="banner-slider" class="w-full overflow-x-auto flex gap-3 sm:gap-4 scroll-smooth no-scrollbar snap-x snap-mandatory">
                    @foreach($heroBanners as $banner)
                        @php
                            $hasImage = !empty($banner->image_url_desktop);

                            $bgClass = match(true) {
                                str_contains($banner->title ?? '', '🚀') => 'from-blue-600 to-indigo-600',
                                str_contains($banner->title ?? '', '📱') => 'from-slate-700 to-slate-900',
                                str_contains($banner->title ?? '', '💻') => 'from-indigo-600 to-purple-600',
                                str_contains($banner->title ?? '', '🛍️') => 'from-pink-500 to-rose-600',
                                str_contains($banner->title ?? '', '🎉') => 'from-amber-500 to-orange-600',
                                str_contains($banner->title ?? '', '⭐') => 'from-purple-600 to-violet-700',
                                str_contains($banner->title ?? '', '👟') => 'from-emerald-600 to-teal-600',
                                str_contains($banner->title ?? '', '🎧') => 'from-cyan-600 to-blue-700',
                                default => 'from-indigo-600 to-purple-600',
                            };

                            $iconClass = match(true) {
                                str_contains($banner->title ?? '', '🚀') => 'fa-rocket',
                                str_contains($banner->title ?? '', '📱') => 'fa-mobile-alt',
                                str_contains($banner->title ?? '', '💻') => 'fa-laptop',
                                str_contains($banner->title ?? '', '🛍️') => 'fa-shopping-bag',
                                str_contains($banner->title ?? '', '🎉') => 'fa-gift',
                                str_contains($banner->title ?? '', '⭐') => 'fa-star',
                                str_contains($banner->title ?? '', '👟') => 'fa-shoe-prints',
                                str_contains($banner->title ?? '', '🎧') => 'fa-headphones',
                                default => 'fa-bullhorn',
                            };

                            $imageUrl = $hasImage ? asset('uploads/' . $banner->image_url_desktop) : '';
                        @endphp

                        <div class="snap-start flex-none w-[85%] sm:w-1/2 lg:w-1/3 xl:w-1/4">
                            <a href="{{ data_get($banner, 'link_url', '#') }}"
                               class="relative group block overflow-hidden rounded-2xl h-[160px] sm:h-[200px] lg:h-[240px] bg-gradient-to-br {{ $bgClass }}"
                               onclick="trackBannerClick(event, {{ $banner->id }})"
                               target="{{ $banner->link_target ?? '_self' }}"
                               @if($hasImage)
                               style="background-image: url('{{ $imageUrl }}'); background-size: cover; background-position: center;"
                               @endif>

                                @if(!$hasImage)
                                    <div class="absolute inset-0 flex items-center justify-center text-white/20 text-4xl sm:text-5xl lg:text-6xl group-hover:scale-110 transition-transform duration-700">
                                        <i class="fas {{ $iconClass }}"></i>
                                    </div>
                                @endif

                                <div class="relative z-10 flex flex-col justify-end h-full p-4 sm:p-5">
                                    @if($banner->subtitle)
                                        <span class="text-white/85 text-[10px] sm:text-xs mb-1.5 font-medium">{{ $banner->subtitle }}</span>
                                    @endif
                                    @if($banner->title)
                                        <h3 class="text-white text-sm sm:text-base lg:text-lg font-bold mb-2 leading-tight line-clamp-2">{{ $banner->title }}</h3>
                                    @endif
                                    @if($banner->description)
                                        <p class="text-white/75 text-[11px] sm:text-xs mb-2.5 line-clamp-2">{{ $banner->description }}</p>
                                    @endif

                                    @if($banner->button_text)
                                        <span class="inline-flex items-center gap-1 bg-white text-slate-900 px-3 py-1.5 rounded-lg text-[11px] sm:text-xs font-bold group-hover:bg-white/90 transition w-fit">
                                            {{ $banner->button_text }}
                                            <i class="fas fa-arrow-left text-[9px] group-hover:-translate-x-1 transition"></i>
                                        </span>
                                    @endif
                                </div>

                                @if($banner->placement === 'home_hero')
                                    <span class="absolute top-3 start-3 bg-yellow-400 text-slate-900 text-[10px] font-bold px-2.5 py-1 rounded-full shadow">
                                        <i class="fas fa-star ms-0.5"></i> مميز
                                    </span>
                                @endif
                            </a>
                        </div>
                    @endforeach
                </div>

                @if($heroBanners->count() > 1)
                    <button id="prev-banner" class="hidden sm:flex absolute top-1/2 -translate-y-1/2 start-2 z-10 w-10 h-10 bg-white/95 hover:bg-white rounded-full shadow-lg items-center justify-center text-slate-700 transition">
                        <i class="fas fa-chevron-right text-sm"></i>
                    </button>
                    <button id="next-banner" class="hidden sm:flex absolute top-1/2 -translate-y-1/2 end-2 z-10 w-10 h-10 bg-white/95 hover:bg-white rounded-full shadow-lg items-center justify-center text-slate-700 transition">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </button>
                @endif
            </div>
        </div>
    </section>
    @endif

    {{-- 🗂️ CATEGORIES --}}
    @if($categories->count() > 0)
    <section class="py-8 sm:py-12 lg:py-16 bg-slate-50">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

            <div class="flex items-end justify-between mb-5 sm:mb-8">
                <div>
                    <span class="section-badge">
                        <i class="fas fa-th-large text-[10px]"></i>
                        تصنيفات
                    </span>
                    <h2 class="section-title">تسوق حسب التصنيف</h2>
                    <p class="section-subtitle">اختر من بين عشرات التصنيفات</p>
                </div>
                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition whitespace-nowrap">
                    <span>عرض الكل</span>
                    <i class="fas fa-arrow-left text-[10px]"></i>
                </a>
            </div>

            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 xl:grid-cols-8 gap-2.5 sm:gap-3 lg:gap-4">
                @foreach($categories as $category)
                    @php
                        $rawImg = $category->getRawOriginal('image_url');
                        $catImgUrl = !empty($rawImg) ? asset('category_image/' . basename($rawImg)) : null;

                        $iconMap = [
                            'عطور' => 'spray-can', 'رجالي' => 'male', 'أزياء' => 'tshirt',
                            'كتب' => 'book', 'رياضة' => 'futbol', 'أثاث' => 'couch',
                            'سيارات' => 'car', 'إلكترونيات' => 'mobile-alt',
                            'أجهزة' => 'laptop', 'مطبخ' => 'utensils', 'ألعاب' => 'gamepad',
                            'هواتف' => 'mobile-alt', 'ساعات' => 'clock', 'حقائب' => 'shopping-bag',
                            'ملابس' => 'tshirt', 'أحذية' => 'shoe-prints',
                        ];
                        $icon = $iconMap[$category->name] ?? 'folder';
                    @endphp

                    <a href="{{ route('products.index', ['category_id' => $category->id]) }}"
                       class="group bg-white rounded-xl sm:rounded-2xl p-3 sm:p-4 text-center border border-slate-100 hover:border-indigo-200 hover:shadow-lg transition-all duration-300">

                        <div class="relative mx-auto mb-2.5 shadow"
                             style="width: 56px; height: 56px; border-radius: 14px; overflow: hidden; background: linear-gradient(135deg, #6366f1, #a855f7);">
                            @if($catImgUrl)
                                <img src="{{ $catImgUrl }}" alt="{{ $category->name }}"
                                     style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; backface-visibility: hidden; transform: translateZ(0);"
                                     loading="eager" decoding="sync"
                                     onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div style="display: none; position: absolute; inset: 0; align-items: center; justify-content: center;">
                                    <i class="fas fa-{{ $icon }} text-white" style="font-size: 20px;"></i>
                                </div>
                            @else
                                <div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-{{ $icon }} text-white" style="font-size: 20px;"></i>
                                </div>
                            @endif
                        </div>

                        <h3 class="font-bold text-slate-800 text-[11px] sm:text-xs lg:text-sm mb-0.5 line-clamp-1 group-hover:text-indigo-600 transition">
                            {{ $category->name }}
                        </h3>
                        <p class="text-[9px] sm:text-[10px] lg:text-xs text-slate-400">
                            {{ $category->products_count ?? 0 }} منتج
                        </p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- 🎁 PROMOTIONS --}}
    @if(isset($activePromotions) && $activePromotions->count() > 0)
    <section class="py-8 sm:py-12 lg:py-14 bg-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

            <div class="flex items-end justify-between mb-5 sm:mb-7">
                <div>
                    <span class="section-badge">
                        <i class="fas fa-tag text-[10px]"></i>
                        عروض
                    </span>
                    <h2 class="section-title">اغتنم الخصومات</h2>
                    <p class="section-subtitle">عروض حصرية قبل انتهائها</p>
                </div>
                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition whitespace-nowrap">
                    <span>عرض الكل</span>
                    <i class="fas fa-arrow-left text-[10px]"></i>
                </a>
            </div>

            <div class="relative">
                <div id="promoSlider" class="promo-slider flex gap-3 sm:gap-4 overflow-x-auto pb-2 snap-x snap-mandatory scroll-smooth no-scrollbar">
                    @foreach($activePromotions as $promotion)
                        <div class="promo-slide snap-start flex-none w-[85%] sm:w-[48%] lg:w-1/3">
                            <div class="relative bg-gradient-to-br from-indigo-600 via-purple-600 to-pink-500 rounded-2xl p-5 sm:p-6 lg:p-7 overflow-hidden group min-h-[180px] sm:min-h-[200px] lg:min-h-[220px]">
                                <div class="absolute top-0 start-0 w-32 h-32 sm:w-40 sm:h-40 bg-white/10 rounded-full -translate-y-1/2 -translate-x-1/2 rtl:translate-x-1/2 group-hover:scale-150 transition-transform duration-700"></div>
                                <div class="absolute bottom-0 end-0 w-24 h-24 bg-white/10 rounded-full translate-y-1/2 translate-x-1/2 rtl:-translate-x-1/2"></div>

                                <div class="relative z-10 flex flex-col h-full justify-between gap-3">
                                    <div>
                                        <span class="inline-block px-2.5 py-1 bg-white/20 backdrop-blur-sm text-white text-[10px] sm:text-xs font-medium rounded-full mb-3">
                                            @if($promotion->type === 'percentage_discount')
                                                خصم {{ $promotion->discount_value }}%
                                            @elseif($promotion->type === 'fixed_discount')
                                                خصم {{ $promotion->discount_value }} ر.س
                                            @else
                                                {{ $promotion->name }}
                                            @endif
                                        </span>

                                        <h3 class="text-base sm:text-lg lg:text-xl font-bold text-white mb-2 leading-tight line-clamp-2">
                                            {{ $promotion->name }}
                                        </h3>

                                        <p class="text-white/85 text-xs sm:text-sm mb-3 line-clamp-2 leading-relaxed">
                                            {{ $promotion->description ?? 'استخدم العرض واستفد من الخصم الفوري' }}
                                        </p>

                                        @if($promotion->code)
                                            <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-sm rounded-lg px-3 py-1.5">
                                                <span class="text-white/80 text-[10px]">الكود:</span>
                                                <span class="font-mono text-white text-xs sm:text-sm font-bold tracking-wider">{{ $promotion->code }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    <a href="{{ route('products.index', ['promo_id' => $promotion->id]) }}"
                                       class="inline-flex items-center gap-1.5 text-white font-semibold text-xs sm:text-sm group-hover:gap-2.5 transition-all w-fit mt-auto">
                                        تسوق الآن
                                        <i class="fas fa-arrow-left text-[10px] group-hover:-translate-x-1 transition"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button id="promoPrev" class="hidden md:flex absolute top-1/2 -translate-y-1/2 start-0 z-10 w-10 h-10 bg-white rounded-full shadow-lg items-center justify-center hover:bg-indigo-50 transition">
                    <i class="fas fa-chevron-right text-slate-700 text-sm"></i>
                </button>
                <button id="promoNext" class="hidden md:flex absolute top-1/2 -translate-y-1/2 end-0 z-10 w-10 h-10 bg-white rounded-full shadow-lg items-center justify-center hover:bg-indigo-50 transition">
                    <i class="fas fa-chevron-left text-slate-700 text-sm"></i>
                </button>
            </div>
        </div>
    </section>
    @endif

    {{-- 🌟 FEATURED PRODUCTS --}}
    <section class="py-8 sm:py-12 lg:py-14 bg-slate-50">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

            <div class="flex items-end justify-between mb-5 sm:mb-8">
                <div>
                    <span class="section-badge">
                        <i class="fas fa-star text-[10px]"></i>
                        مميزة
                    </span>
                    <h2 class="section-title">{{ $sectionTitle ?? 'منتجات مميزة' }}</h2>
                    <p class="section-subtitle">منتجات مختارة بعناية لك</p>
                </div>
                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition whitespace-nowrap">
                    <span>عرض الكل</span>
                    <i class="fas fa-arrow-left text-[10px]"></i>
                </a>
            </div>

            @if($featuredProducts->count() > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4 lg:gap-5">
                    @foreach($featuredProducts as $product)
                        @if($product && $product->id)
                            @include('frontend.partials.product-card', ['product' => $product])
                        @endif
                    @endforeach
                </div>
            @else
                <div class="text-center py-12 bg-white rounded-2xl border border-slate-100">
                    <i class="fas fa-box-open text-4xl text-slate-300 mb-3"></i>
                    <p class="text-slate-500 text-sm">لا توجد منتجات مميزة حالياً</p>
                </div>
            @endif
        </div>
    </section>

    {{-- 🏷️ BRANDS --}}
    @if(isset($navBrands) && is_array($navBrands) && count($navBrands) > 0)
    <section class="py-8 sm:py-12 lg:py-16 bg-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

            <div class="flex items-end justify-between mb-5 sm:mb-8">
                <div>
                    <span class="section-badge">
                        <i class="fas fa-crown text-[10px]"></i>
                        ماركات
                    </span>
                    <h2 class="section-title">تسوق من أشهر الماركات</h2>
                    <p class="section-subtitle">علامات تجارية عالمية ومحلية</p>
                </div>
                <a href="{{ route('products.index') }}"
                   class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition whitespace-nowrap">
                    <span>عرض الكل</span>
                    <i class="fas fa-arrow-left text-[10px]"></i>
                </a>
            </div>

            <div class="relative">
                <div id="brands-slider" class="flex gap-3 sm:gap-4 overflow-x-auto scroll-smooth no-scrollbar snap-x snap-mandatory pb-3">
                    @foreach($navBrands as $brand)
                        @php
                            $rawLogo = $brand['logo_url'] ?? null;
                            $logoUrl = null;
                            if (!empty($rawLogo)) {
                                $logoUrl = str_starts_with($rawLogo, 'http')
                                    ? $rawLogo
                                    : asset('brand_image/' . basename($rawLogo));
                            }
                        @endphp

                        <a href="{{ route('products.index', ['brand_id' => $brand['id']]) }}"
                           class="snap-start flex-none w-[110px] sm:w-[130px] md:w-[150px] group">
                            <div class="bg-white rounded-2xl p-3 sm:p-4 border border-slate-100 hover:shadow-lg hover:border-indigo-100 transition-all duration-300">

                                <div class="relative w-full aspect-square bg-slate-50 rounded-xl mb-3 overflow-hidden">
                                    @if($logoUrl)
                                        <img src="{{ $logoUrl }}"
                                             alt="{{ $brand['name'] }}"
                                             class="absolute inset-0 w-full h-full object-contain p-3"
                                             style="backface-visibility: hidden; transform: translateZ(0);"
                                             loading="eager"
                                             decoding="async"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div style="display:none;" class="absolute inset-0 items-center justify-center">
                                            <i class="fas fa-tag text-slate-300 text-2xl"></i>
                                        </div>
                                    @else
                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <i class="fas fa-tag text-slate-300 text-2xl"></i>
                                        </div>
                                    @endif
                                </div>

                                <p class="text-center text-xs sm:text-sm font-semibold text-slate-700 truncate group-hover:text-indigo-600 transition">
                                    {{ $brand['name'] }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if(count($navBrands) > 5)
                    <button id="brands-prev" class="hidden md:flex absolute top-1/2 -translate-y-1/2 start-0 -ms-4 z-10 w-10 h-10 bg-white rounded-full shadow-lg border border-slate-100 items-center justify-center hover:bg-indigo-50 transition">
                        <i class="fas fa-chevron-right text-slate-600 text-sm"></i>
                    </button>
                    <button id="brands-next" class="hidden md:flex absolute top-1/2 -translate-y-1/2 end-0 -me-4 z-10 w-10 h-10 bg-white rounded-full shadow-lg border border-slate-100 items-center justify-center hover:bg-indigo-50 transition">
                        <i class="fas fa-chevron-left text-slate-600 text-sm"></i>
                    </button>
                @endif
            </div>
        </div>
    </section>
    @endif
{{-- 🏪 TOP STORES --}}
@if($featuredStores->count() > 0)
<section class="py-8 sm:py-12 lg:py-16 bg-slate-50">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

        <div class="flex items-end justify-between mb-5 sm:mb-8">
            <div>
                <span class="section-badge">
                    <i class="fas fa-store text-[10px]"></i>
                    متاجر
                </span>
                <h2 class="section-title">تسوق من أفضل المتاجر</h2>
                <p class="section-subtitle">متاجر معتمدة وموثوقة</p>
            </div>
            <a href="{{ route('products.index') }}"
               class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition whitespace-nowrap">
                <span>عرض الكل</span>
                <i class="fas fa-arrow-left text-[10px]"></i>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4 lg:gap-5">
            @foreach($featuredStores as $store)
                @if($store)
                    <a href="{{ route('products.index', ['branch_id' => $store->branch_id]) }}"
                       class="group relative bg-white rounded-2xl p-4 sm:p-5 text-center border border-slate-100 hover:shadow-lg hover:border-indigo-100 hover:-translate-y-1 transition-all duration-300">

                        @if(!empty($store->featured_label))
                            <span class="absolute top-2.5 end-2.5 z-10 px-2 py-0.5 bg-gradient-to-r from-amber-400 to-amber-500 text-white text-[9px] sm:text-[10px] font-bold rounded-full shadow">
                                ⭐ {{ $store->featured_label }}
                            </span>
                        @endif

                        {{-- ✅ تم استبدال الصورة بأيقونة متجر أنيقة --}}
                        <div class="w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 bg-gradient-to-br from-indigo-50 to-purple-50 rounded-2xl flex items-center justify-center mx-auto mb-3 border border-indigo-100/50 shadow-sm group-hover:scale-105 transition-transform duration-300">
                            <i class="fas fa-store text-2xl lg:text-3xl text-indigo-400 group-hover:text-indigo-600 transition-colors"></i>
                        </div>

                        <h3 class="font-bold text-slate-800 text-xs sm:text-sm lg:text-base mb-1 truncate group-hover:text-indigo-600 transition">
                            {{ $store->name }}
                        </h3>
                        <p class="text-[10px] sm:text-xs text-slate-500 mb-2 truncate">
                            {{ $store->category->name ?? 'متجر' }}
                        </p>

                        <div class="flex items-center justify-center gap-1 mb-2">
                            <i class="fas fa-star text-yellow-400 text-xs"></i>
                            <span class="text-xs sm:text-sm font-semibold text-slate-700">
                                {{ number_format($store->branch->average_rating ?? 0, 1) }}
                            </span>
                            <span class="text-[10px] sm:text-xs text-slate-400">
                                ({{ $store->branch->total_reviews ?? 0 }})
                            </span>
                        </div>

                        <form action="{{ route('chat.start.store', $store->branch) }}" method="POST">
                            @csrf
                            <button type="submit" class="text-[10px] sm:text-xs text-indigo-600 hover:text-indigo-700 font-semibold inline-flex items-center gap-1">
                                <i class="fas fa-comments"></i> راسل المتجر
                            </button>
                        </form>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif

    {{-- 💬 LATEST REVIEWS --}}
    @if(isset($latestReviews) && $latestReviews->count() > 0)
    <section class="py-8 sm:py-12 lg:py-14 bg-white">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">

            <div class="text-center mb-6 sm:mb-10">
                <span class="section-badge mx-auto">
                    <i class="fas fa-quote-right text-[10px]"></i>
                    آراء
                </span>
                <h2 class="section-title">ماذا يقول عملاؤنا؟</h2>
                <p class="section-subtitle max-w-2xl mx-auto">تجارب حقيقية من عملائنا الكرام</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 lg:gap-6">
                @foreach($latestReviews as $review)
                    <div class="bg-slate-50 rounded-2xl p-5 border border-slate-100 hover:shadow-md transition">
                        <div class="flex items-center gap-3 mb-3">
                            <img src="{{ $review->customer->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($review->customer->user->full_name) }}"
                                 class="w-11 h-11 rounded-full object-cover flex-shrink-0 ring-2 ring-white shadow-sm"
                                 alt="{{ $review->customer->user->full_name }}">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $review->customer->user->full_name }}</p>
                                <div class="flex items-center gap-0.5 mt-0.5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fas fa-star {{ $i <= $review->rating ? 'text-yellow-400' : 'text-slate-300' }} text-[10px]"></i>
                                    @endfor
                                </div>
                            </div>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 line-clamp-3 leading-relaxed mb-3">{{ $review->content }}</p>
                        <a href="{{ route('products.show', $review->product) }}"
                           class="inline-flex items-center gap-1 text-xs sm:text-sm text-indigo-600 hover:text-indigo-700 font-semibold transition truncate max-w-full">
                            <i class="fas fa-box text-[10px]"></i>
                            <span class="truncate">{{ $review->product->name }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- 🚀 CTA --}}
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-700 relative overflow-hidden">
        <div class="absolute inset-0 opacity-10" style="background-image: url('data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><circle cx=%2250%22 cy=%2250%22 r=%2240%22 fill=%22white%22/></svg>'); background-size: 200px 200px;"></div>
        <div class="relative max-w-4xl mx-auto px-4 text-center">
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-white mb-3 sm:mb-5 leading-tight">
                هل تريد البيع على منصتنا؟
            </h2>
            <p class="text-white/85 text-sm sm:text-base lg:text-lg mb-6 sm:mb-8 max-w-2xl mx-auto">
                انضم إلى {{ $totalBranches }}+ فرع ناجح وابدأ في بيع منتجاتك اليوم.
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ route('register') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 sm:px-8 sm:py-4 bg-white text-indigo-600 rounded-2xl font-bold text-sm sm:text-base hover:shadow-2xl transition transform hover:-translate-y-0.5 active:scale-95">
                    <i class="fas fa-store"></i>
                    <span>ابدأ البيع الآن - مجاناً</span>
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
// ═══════════════════════════════════════════════════════════
//  Brands Slider
// ═══════════════════════════════════════════════════════════
const brandsSlider = document.getElementById('brands-slider');
const brandsPrev = document.getElementById('brands-prev');
const brandsNext = document.getElementById('brands-next');

function getBrandCardWidth() {
    const first = brandsSlider?.querySelector('.snap-start');
    return first ? first.getBoundingClientRect().width + 12 : 130;
}

brandsNext?.addEventListener('click', () => {
    brandsSlider?.scrollBy({ left: -getBrandCardWidth() * 2, behavior: 'smooth' });
});

brandsPrev?.addEventListener('click', () => {
    brandsSlider?.scrollBy({ left: getBrandCardWidth() * 2, behavior: 'smooth' });
});

// ═══════════════════════════════════════════════════════════
//  Promo + Banner Sliders
// ═══════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function () {

    const promoSlider = document.getElementById('promoSlider');
    const promoPrev = document.getElementById('promoPrev');
    const promoNext = document.getElementById('promoNext');
    let promoInterval = null;

    function getPromoSlideWidth() {
        const first = promoSlider?.querySelector('.promo-slide');
        return first ? first.getBoundingClientRect().width : 300;
    }

    function scrollPromo(dir) {
        if (!promoSlider) return;
        promoSlider.scrollBy({ left: dir * getPromoSlideWidth(), behavior: 'smooth' });
    }

    function startPromoAutoScroll() {
        stopPromoAutoScroll();
        promoInterval = setInterval(() => {
            if (!promoSlider) return;
            const max = promoSlider.scrollWidth - promoSlider.clientWidth;
            if (max <= 0) return;
            if (promoSlider.scrollLeft + getPromoSlideWidth() >= max) {
                promoSlider.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                scrollPromo(1);
            }
        }, 4500);
    }

    function stopPromoAutoScroll() {
        if (promoInterval) { clearInterval(promoInterval); promoInterval = null; }
    }

    promoPrev?.addEventListener('click', () => { stopPromoAutoScroll(); scrollPromo(-1); startPromoAutoScroll(); });
    promoNext?.addEventListener('click', () => { stopPromoAutoScroll(); scrollPromo(1); startPromoAutoScroll(); });
    promoSlider?.addEventListener('mouseenter', stopPromoAutoScroll);
    promoSlider?.addEventListener('mouseleave', startPromoAutoScroll);
    promoSlider?.addEventListener('touchstart', stopPromoAutoScroll);
    promoSlider?.addEventListener('touchend', startPromoAutoScroll);
    if (promoSlider) startPromoAutoScroll();

    const bannerSlider = document.getElementById('banner-slider');
    const bannerPrev = document.getElementById('prev-banner');
    const bannerNext = document.getElementById('next-banner');
    let bannerInterval = null;

    function getBannerSlideWidth() {
        const first = bannerSlider?.querySelector('.snap-start');
        return first ? first.getBoundingClientRect().width + 12 : 300;
    }

    function scrollBannerToNext() {
        if (!bannerSlider) return;
        const max = bannerSlider.scrollWidth - bannerSlider.clientWidth;
        if (max <= 0) return;
        if (bannerSlider.scrollLeft + getBannerSlideWidth() >= max) {
            bannerSlider.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
            bannerSlider.scrollBy({ left: getBannerSlideWidth(), behavior: 'smooth' });
        }
    }

    function scrollBannerToPrev() {
        if (!bannerSlider) return;
        const max = bannerSlider.scrollWidth - bannerSlider.clientWidth;
        if (max <= 0) return;
        if (bannerSlider.scrollLeft <= 10) {
            bannerSlider.scrollTo({ left: max, behavior: 'smooth' });
        } else {
            bannerSlider.scrollBy({ left: -getBannerSlideWidth(), behavior: 'smooth' });
        }
    }

    function startBannerAutoScroll() {
        stopBannerAutoScroll();
        bannerInterval = setInterval(scrollBannerToNext, 5500);
    }

    function stopBannerAutoScroll() {
        if (bannerInterval) { clearInterval(bannerInterval); bannerInterval = null; }
    }

    bannerNext?.addEventListener('click', () => { stopBannerAutoScroll(); scrollBannerToNext(); startBannerAutoScroll(); });
    bannerPrev?.addEventListener('click', () => { stopBannerAutoScroll(); scrollBannerToPrev(); startBannerAutoScroll(); });
    bannerSlider?.addEventListener('mouseenter', stopBannerAutoScroll);
    bannerSlider?.addEventListener('mouseleave', startBannerAutoScroll);
    bannerSlider?.addEventListener('touchstart', stopBannerAutoScroll);
    bannerSlider?.addEventListener('touchend', startBannerAutoScroll);
    if (bannerSlider) startBannerAutoScroll();
});

// ═══════════════════════════════════════════════════════════
//  Banner Click Tracking
// ═══════════════════════════════════════════════════════════
function trackBannerClick(event, bannerId) {
    const csrfToken = '{{ csrf_token() }}';

    if (navigator.sendBeacon) {
        const formData = new FormData();
        formData.append('_token', csrfToken);
        navigator.sendBeacon(`/banners/${bannerId}/track-click`, formData);
    } else {
        fetch(`/banners/${bannerId}/track-click`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json'
            },
            keepalive: true
        }).catch(err => console.error(err));
    }
}
</script>
@endpush