@php
    $general = $appSettings['general'] ?? [];

    $siteName        = $general['site_name'] ?? 'منصتي';
    $siteSlogan      = $general['site_slogan'] ?? 'للتجارة الإلكترونية';
    $siteDescription = $general['site_description'] ?? 'أفضل منصة تجارة إلكترونية متعددة الفروع في المملكة العربية السعودية.';
    $siteLogo        = $general['site_logo'] ?? null;
    $contactPhone    = $general['contact_phone'] ?? '+966500000000';
    $contactEmail    = $general['contact_email'] ?? 'info@platform.com';
    $contactAddress  = $general['contact_address'] ?? 'الرياض، المملكة العربية السعودية';

    $facebookUrl     = $general['facebook_url'] ?? '#';
    $twitterUrl      = $general['twitter_url'] ?? '#';
    $instagramUrl    = $general['instagram_url'] ?? '#';
    $whatsappNumber  = $general['whatsapp_number'] ?? '#';

    $copyrightText   = $general['copyright_text'] ?? '© ' . date('Y') . ' ' . $siteName . '. جميع الحقوق محفوظة.';
@endphp

<footer class="bg-slate-900 text-white">

    {{-- ═══ BANNERS ═══ --}}
    @if(isset($footerBanners) && $footerBanners->count() > 0)
    <section class="py-6 sm:py-8 border-b border-slate-800/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                @foreach($footerBanners as $banner)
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

                    <a href="{{ data_get($banner, 'link_url', '#') }}"
                       class="group relative block overflow-hidden rounded-2xl shadow-lg shadow-black/20 hover:shadow-xl transition-shadow duration-300 min-h-[140px] sm:min-h-[150px] bg-gradient-to-br {{ $bgClass }}"
                       onclick="trackBannerClick({{ $banner->id }}, '{{ $banner->link_url }}')"
                       target="{{ $banner->link_target ?? '_self' }}"
                       aria-label="{{ $banner->title ?? 'Banner' }}"
                       @if($hasImage)
                       style="background-image: url('{{ $imageUrl }}'); background-size: cover; background-position: center;"
                       @endif>

                        @if(!$hasImage)
                        <div class="absolute inset-0 flex items-center justify-center text-white/20 text-5xl transition-transform duration-500 group-hover:scale-110">
                            <i class="fas {{ $iconClass }}"></i>
                        </div>
                        @endif

                        <div class="relative z-10 flex flex-col justify-end h-full p-4">
                            @if($banner->title)
                            <h3 class="text-white text-base sm:text-lg md:text-xl font-bold mb-2 drop-shadow">{{ $banner->title }}</h3>
                            @endif
                            @if($banner->button_text)
                            <span class="inline-block bg-white text-slate-900 px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-bold group-hover:bg-white/90 transition-colors">
                                {{ $banner->button_text }}
                            </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ═══ MAIN FOOTER ═══ --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8">

            {{-- Brand --}}
            <div class="sm:col-span-2 lg:col-span-1">
                <div class="flex items-center mb-4">
                    <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center overflow-hidden shrink-0 shadow-lg shadow-indigo-500/30">
                        @if($siteLogo)
                            <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="w-full h-full object-cover">
                        @else
                            <i class="fas fa-store text-white text-sm"></i>
                        @endif
                    </div>
                    <div class="ms-3">
                        <h3 class="text-base sm:text-lg font-bold">{{ $siteName }}</h3>
                        <p class="text-[10px] sm:text-xs text-slate-400">{{ $siteSlogan }}</p>
                    </div>
                </div>

                <p class="text-slate-400 text-xs sm:text-sm leading-relaxed mb-4">{{ $siteDescription }}</p>

                <div class="flex gap-2 flex-wrap">
                    <a href="{{ $facebookUrl }}" target="_blank" rel="noopener" aria-label="فيسبوك"
                       class="w-9 h-9 sm:w-10 sm:h-10 bg-slate-800 hover:bg-indigo-600 rounded-xl flex items-center justify-center transition-colors duration-150">
                        <i class="fab fa-facebook text-sm"></i>
                    </a>
                    <a href="{{ $twitterUrl }}" target="_blank" rel="noopener" aria-label="تويتر"
                       class="w-9 h-9 sm:w-10 sm:h-10 bg-slate-800 hover:bg-indigo-600 rounded-xl flex items-center justify-center transition-colors duration-150">
                        <i class="fab fa-twitter text-sm"></i>
                    </a>
                    <a href="{{ $instagramUrl }}" target="_blank" rel="noopener" aria-label="انستغرام"
                       class="w-9 h-9 sm:w-10 sm:h-10 bg-slate-800 hover:bg-indigo-600 rounded-xl flex items-center justify-center transition-colors duration-150">
                        <i class="fab fa-instagram text-sm"></i>
                    </a>
                    <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener" aria-label="واتساب"
                       class="w-9 h-9 sm:w-10 sm:h-10 bg-slate-800 hover:bg-emerald-600 rounded-xl flex items-center justify-center transition-colors duration-150">
                        <i class="fab fa-whatsapp text-sm"></i>
                    </a>
                </div>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="font-bold text-sm sm:text-base mb-4 text-white">روابط سريعة</h4>
                <ul class="space-y-2 text-slate-400 text-xs sm:text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">الرئيسية</a></li>
                    <li><a href="{{ route('products.index') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">جميع المنتجات</a></li>
                    <li><a href="{{ route('products.index', ['sort' => 'bestselling']) }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">الأكثر مبيعاً</a></li>
                    <li><a href="{{ route('products.index', ['sort' => 'latest']) }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">وصل حديثاً</a></li>
                    <li><a href="{{ route('products.index', ['sort' => 'discount']) }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">المنتجات المخفضة</a></li>
                    <li><a href="{{ route('coupons.index') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">الكوبونات والعروض</a></li>
                    @if(Route::has('blog.index'))
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">المدونة</a></li>
                    @endif
                    @if(Route::has('faq'))
                    <li><a href="{{ route('faq') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">الأسئلة الشائعة</a></li>
                    @endif
                </ul>
            </div>

            {{-- Support --}}
            <div>
                <h4 class="font-bold text-sm sm:text-base mb-4 text-white">خدمة العملاء</h4>
                <ul class="space-y-2 text-slate-400 text-xs sm:text-sm">
                    @if(Route::has('faq'))
                    <li><a href="{{ route('faq') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">مركز المساعدة</a></li>
                    @endif
                    @if(Route::has('about'))
                    <li><a href="{{ route('about') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">من نحن</a></li>
                    @endif
                    @if(Route::has('privacy'))
                    <li><a href="{{ route('privacy') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">سياسة الخصوصية</a></li>
                    @endif
                    @if(Route::has('terms'))
                    <li><a href="{{ route('terms') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">الشروط والأحكام</a></li>
                    @endif
                    @if(Route::has('contact'))
                    <li><a href="{{ route('contact') }}" class="hover:text-white transition-colors duration-150 inline-block min-h-[28px]">اتصل بنا</a></li>
                    @endif
                </ul>
            </div>

            {{-- Contact --}}
            <div>
                <h4 class="font-bold text-sm sm:text-base mb-4 text-white">تواصل معنا</h4>
                <ul class="space-y-3 text-slate-400 text-xs sm:text-sm">
                    <li class="flex items-start gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-slate-800 flex items-center justify-center shrink-0">
                            <i class="fas fa-phone text-indigo-400 text-[10px]"></i>
                        </span>
                        <span class="pt-1 tabular-nums" dir="ltr">{{ $contactPhone }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-slate-800 flex items-center justify-center shrink-0">
                            <i class="fas fa-envelope text-indigo-400 text-[10px]"></i>
                        </span>
                        <span class="pt-1 break-all" dir="ltr">{{ $contactEmail }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-slate-800 flex items-center justify-center shrink-0">
                            <i class="fas fa-map-marker-alt text-indigo-400 text-[10px]"></i>
                        </span>
                        <span class="pt-1">{{ $contactAddress }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Bottom Bar --}}
        <div class="border-t border-slate-800 mt-8 pt-6 sm:pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-slate-500 text-[11px] sm:text-xs text-center md:text-start">{{ $copyrightText }}</p>
            <div class="flex gap-3 sm:gap-4 items-center">
                <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" alt="Visa" class="h-6 sm:h-8 opacity-50 hover:opacity-100 transition-opacity duration-200">
                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" alt="Mastercard" class="h-6 sm:h-8 opacity-50 hover:opacity-100 transition-opacity duration-200">
                <img src="https://upload.wikimedia.org/wikipedia/commons/f/fa/Mada_Logo.svg" alt="Mada" class="h-6 sm:h-8 opacity-50 hover:opacity-100 transition-opacity duration-200">
            </div>
        </div>
    </div>
</footer>