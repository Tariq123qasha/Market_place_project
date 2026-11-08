{{-- resources/views/partials/navbar.blade.php --}}
@php
    $general  = $appSettings['general']  ?? [];
    $store    = $appSettings['store']    ?? [];
    $security = $appSettings['security'] ?? [];

    $contactPhone    = $general['contact_phone']    ?? '+966500000000';
    $contactEmail    = $general['contact_email']    ?? 'info@platform.com';
    $shippingPromise = $general['shipping_promise'] ?? 'توصيل مجاني للطلبات فوق 200 ريال';
    $facebookUrl     = $general['facebook_url']     ?? '#';
    $twitterUrl      = $general['twitter_url']      ?? '#';
    $instagramUrl    = $general['instagram_url']    ?? '#';
    $whatsappNumber  = $general['whatsapp_number']  ?? '#';
    $siteName = $general['site_name'] ?? 'سوقك';
    $siteLogo = $general['site_logo'] ?? null;
    $enableWishlist = $store['enable_wishlist'] ?? true;
    $enableCompare  = $store['enable_compare']  ?? true;
    $allowBranchRegistration = $security['allow_branch_registration'] ?? true;

    $colorMap = [
        'indigo'  => ['iconBg' => 'bg-gradient-to-br from-indigo-50 to-indigo-100',    'iconRing' => 'ring-1 ring-indigo-200/50',   'iconColor' => 'text-indigo-600',   'badgeBg' => 'bg-indigo-500'],
        'emerald' => ['iconBg' => 'bg-gradient-to-br from-emerald-50 to-emerald-100',  'iconRing' => 'ring-1 ring-emerald-200/50', 'iconColor' => 'text-emerald-600', 'badgeBg' => 'bg-emerald-500'],
        'amber'   => ['iconBg' => 'bg-gradient-to-br from-amber-50 to-amber-100',      'iconRing' => 'ring-1 ring-amber-200/50',   'iconColor' => 'text-amber-600',   'badgeBg' => 'bg-amber-500'],
        'blue'    => ['iconBg' => 'bg-gradient-to-br from-blue-50 to-blue-100',        'iconRing' => 'ring-1 ring-blue-200/50',    'iconColor' => 'text-blue-600',    'badgeBg' => 'bg-blue-500'],
        'purple'  => ['iconBg' => 'bg-gradient-to-br from-purple-50 to-purple-100',    'iconRing' => 'ring-1 ring-purple-200/50',  'iconColor' => 'text-purple-600',  'badgeBg' => 'bg-purple-500'],
        'cyan'    => ['iconBg' => 'bg-gradient-to-br from-cyan-50 to-cyan-100',        'iconRing' => 'ring-1 ring-cyan-200/50',    'iconColor' => 'text-cyan-600',    'badgeBg' => 'bg-cyan-500'],
        'orange'  => ['iconBg' => 'bg-gradient-to-br from-orange-50 to-orange-100',    'iconRing' => 'ring-1 ring-orange-200/50',  'iconColor' => 'text-orange-600',  'badgeBg' => 'bg-orange-500'],
        'teal'    => ['iconBg' => 'bg-gradient-to-br from-teal-50 to-teal-100',        'iconRing' => 'ring-1 ring-teal-200/50',    'iconColor' => 'text-teal-600',    'badgeBg' => 'bg-teal-500'],
        'pink'    => ['iconBg' => 'bg-gradient-to-br from-pink-50 to-pink-100',        'iconRing' => 'ring-1 ring-pink-200/50',    'iconColor' => 'text-pink-600',    'badgeBg' => 'bg-pink-500'],
        'violet'  => ['iconBg' => 'bg-gradient-to-br from-violet-50 to-violet-100',    'iconRing' => 'ring-1 ring-violet-200/50',  'iconColor' => 'text-violet-600',  'badgeBg' => 'bg-violet-500'],
        'red'     => ['iconBg' => 'bg-gradient-to-br from-red-50 to-red-100',          'iconRing' => 'ring-1 ring-red-200/50',     'iconColor' => 'text-red-600',     'badgeBg' => 'bg-red-500'],
        'green'   => ['iconBg' => 'bg-gradient-to-br from-green-50 to-green-100',      'iconRing' => 'ring-1 ring-green-200/50',   'iconColor' => 'text-green-600',   'badgeBg' => 'bg-green-500'],
        'slate'   => ['iconBg' => 'bg-gradient-to-br from-slate-50 to-slate-100',      'iconRing' => 'ring-1 ring-slate-200/50',   'iconColor' => 'text-slate-600',   'badgeBg' => 'bg-slate-500'],
        'rose'    => ['iconBg' => 'bg-gradient-to-br from-rose-50 to-rose-100',        'iconRing' => 'ring-1 ring-rose-200/50',    'iconColor' => 'text-rose-600',    'badgeBg' => 'bg-rose-500'],
        'lime'    => ['iconBg' => 'bg-gradient-to-br from-lime-50 to-lime-100',        'iconRing' => 'ring-1 ring-lime-200/50',    'iconColor' => 'text-lime-600',    'badgeBg' => 'bg-lime-500'],
    ];
    $defaultColor = $colorMap['slate'];

    /* ✅ دالة الصور — مبنية على public/category_image/ */
    $resolveCategoryImage = function (?string $raw): ?string {
        if (empty($raw)) return null;
        if (preg_match('#^https?://#i', $raw) || str_starts_with($raw, '//')) {
            return $raw;
        }
        return asset('category_image/' . basename($raw));
    };
// ✅ $sharedCounts تأتي من الـ View Composer
$counts = $sharedCounts;
@endphp
@php
    $userMenuGroups = auth()->check()
        ? \Illuminate\Support\Facades\Cache::remember('nav_menu_' . auth()->id(), 300, function() {
            return app(\App\Services\Navigation\MenuBuilder::class)->build(auth()->user());
        })
        : [];
@endphp

{{-- ✅ إضافة showCategories: false للتحكم في قائمة التصنيفات بالجوال --}}
<nav x-data="{ mobileOpen: false, showCategories: false }"
     class="bg-white/95 backdrop-blur-md shadow-sm sticky top-0 z-50 border-b border-slate-200/60"
     x-init="$watch('mobileOpen', v => document.body.classList.toggle('overflow-hidden', v))">

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 🔝 Top Bar                                                  --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden bg-gradient-to-l from-indigo-600 via-purple-600 to-indigo-700 text-white">
        <div class="absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px;"></div>
        <div class="relative max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8">
            <div class="flex items-center justify-between h-8 sm:h-9 lg:h-10 text-[10px] sm:text-[11px] md:text-xs">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <a href="tel:{{ $contactPhone }}" class="flex items-center gap-1.5 hover:text-white/80 transition-colors shrink-0">
                        <i class="fas fa-phone text-[9px] sm:text-[10px]"></i>
                        <span class="hidden sm:inline font-medium" dir="ltr">{{ $contactPhone }}</span>
                    </a>
                    <a href="mailto:{{ $contactEmail }}" class="hidden md:flex items-center gap-1.5 hover:text-white/80 transition-colors">
                        <i class="fas fa-envelope text-[9px] sm:text-[10px]"></i>
                        <span class="font-medium">{{ $contactEmail }}</span>
                    </a>
                    @if($shippingPromise)
                    <div class="hidden lg:flex items-center gap-2">
                        <span class="w-px h-3 bg-white/20"></span>
                        <span class="flex items-center gap-1.5 text-white/80">
                            <i class="fas fa-truck text-[9px]"></i>
                            <span class="font-medium">{{ $shippingPromise }}</span>
                        </span>
                    </div>
                    @endif
                </div>
                <div class="flex items-center gap-0.5 sm:gap-1 shrink-0">
                    @foreach([['url' => $facebookUrl, 'icon' => 'fa-facebook', 'title' => 'فيسبوك'], ['url' => $twitterUrl, 'icon' => 'fa-twitter', 'title' => 'تويتر'], ['url' => $instagramUrl, 'icon' => 'fa-instagram', 'title' => 'انستغرام']] as $s)
                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="w-7 h-7 rounded-md flex items-center justify-center hover:bg-white/10 hover:scale-110 transition-all duration-200" title="{{ $s['title'] }}"><i class="fab {{ $s['icon'] }} text-[11px]"></i></a>
                    @endforeach
                    <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener" class="w-7 h-7 rounded-md flex items-center justify-center hover:bg-white/10 hover:scale-110 transition-all duration-200" title="واتساب"><i class="fab fa-whatsapp text-[11px]"></i></a>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 🎯 Main Nav                                                 --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8">
        <div class="flex items-center justify-between h-14 sm:h-16 md:h-16 lg:h-20 gap-2 md:gap-4">
            <div class="flex items-center gap-2 md:gap-3 min-w-0 shrink-0">
                {{-- ✅ زر التوجل --}}
                <button @click="mobileOpen = !mobileOpen; if(mobileOpen) showCategories = true;" :aria-expanded="mobileOpen" aria-label="فتح القائمة" class="relative w-10 h-10 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center justify-center text-slate-700 active:scale-95 transition-all duration-200 ring-1 ring-slate-200/50">
                    <i class="fas text-base transition-transform duration-300" :class="mobileOpen ? 'fa-times rotate-90' : 'fa-bars'"></i>
                </button>
                <a href="{{ route('home') }}" class="group flex items-center gap-2 md:gap-2.5 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-0 group-hover:opacity-40 transition-opacity duration-300"></div>
                        <div class="relative w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12 flex items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 group-hover:scale-105 transition-transform duration-300 overflow-hidden">
                            @if($siteLogo)<img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="max-w-full max-h-full object-contain p-1 bg-white rounded-lg">@else<i class="fas fa-store text-white text-base md:text-lg"></i>@endif
                        </div>
                    </div>
                </a>
            </div>

            {{-- 🔍 Search (Desktop) --}}
            <div class="hidden md:flex flex-1 max-w-xl mx-2 lg:mx-6">
                @include('partials.search-dropdown', ['variant' => 'navbar', 'source' => 'navbar', 'placeholder' => 'ابحث عن منتج...', 'initialQuery' => request('search', '')])
            </div>

            {{-- 🎯 Action Buttons --}}
            <div class="flex items-center gap-1 lg:gap-1.5 shrink-0">
                @auth

                {{-- 💬 Messages --}}
                <a href="{{ route('chat.index') }}" class="hidden md:flex relative w-9 h-9 lg:w-10 lg:h-10 rounded-xl hover:bg-slate-100 items-center justify-center text-slate-600 hover:text-slate-900 transition-all duration-200 active:scale-95" title="الرسائل">
                    <i class="fas fa-comments text-base lg:text-lg"></i>
                    <span data-messages-count
                          class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white {{ $counts['messages'] > 0 ? '' : 'hidden' }}">
                        {{ $counts['messages'] > 99 ? '99+' : $counts['messages'] }}
                    </span>
                </a>

                @endauth

                {{-- ❤️ Wishlist --}}
                @if($enableWishlist)
                <a href="{{ route('wishlist.index') }}" class="hidden md:flex relative w-9 h-9 lg:w-10 lg:h-10 rounded-xl hover:bg-slate-100 items-center justify-center text-slate-600 hover:text-slate-900 transition-all duration-200 active:scale-95" title="المفضلة">
                    <i class="far fa-heart text-base lg:text-lg"></i>
                    <span data-wishlist-count
                          class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white {{ $counts['wishlist'] > 0 ? '' : 'hidden' }}">
                        {{ $counts['wishlist'] > 99 ? '99+' : $counts['wishlist'] }}
                    </span>
                </a>
                @endif

                {{-- 🔄 Compare --}}
                @if($enableCompare)
                <a href="{{ route('compare.index') }}" class="hidden md:flex relative w-9 h-9 lg:w-10 lg:h-10 rounded-xl hover:bg-slate-100 items-center justify-center text-slate-600 hover:text-slate-900 transition-all duration-200 active:scale-95" title="المقارنة">
                    <i class="fas fa-exchange-alt text-base lg:text-lg"></i>
                    <span data-compare-count
                          class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 bg-violet-500 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white {{ $counts['compare'] > 0 ? '' : 'hidden' }}">
                        {{ $counts['compare'] > 99 ? '99+' : $counts['compare'] }}
                    </span>
                </a>
                @endif

                {{-- 🛒 Cart --}}
                <a href="{{ route('cart.index') }}" class="hidden md:flex relative w-9 h-9 lg:w-10 lg:h-10 rounded-xl hover:bg-slate-100 items-center justify-center text-slate-600 hover:text-slate-900 transition-all duration-200 active:scale-95" title="السلة">
                    <i class="fas fa-shopping-cart text-base lg:text-lg"></i>
                    <span data-cart-count
                          class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 bg-indigo-600 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white {{ $counts['cart'] > 0 ? '' : 'hidden' }}">
                        {{ $counts['cart'] > 99 ? '99+' : $counts['cart'] }}
                    </span>
                </a>

                @auth

                {{-- 🔔 Notifications --}}
                <a href="{{ route('notifications.index') }}" class="relative w-9 h-9 lg:w-10 lg:h-10 rounded-xl bg-slate-50 hover:bg-slate-100 ring-1 ring-slate-200/50 hover:ring-indigo-200 flex items-center justify-center text-slate-700 active:scale-95 transition-all duration-200" title="الإشعارات">
                    <i class="fas fa-bell text-base lg:text-lg"></i>
                    <span data-unread-count
                          class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white animate-pulse {{ $counts['unread'] > 0 ? '' : 'hidden' }}">
                        {{ $counts['unread'] > 99 ? '99+' : $counts['unread'] }}
                    </span>
                </a>

                {{-- 👤 Account Dropdown --}}
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button @click="open = !open" :aria-expanded="open" aria-label="قائمة الحساب" class="relative w-9 h-9 lg:w-10 lg:h-10 rounded-xl overflow-hidden ring-2 ring-slate-200 hover:ring-indigo-300 active:scale-95 transition-all duration-200 group">
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->full_name }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->full_name) }}&background=6366f1&color=fff&size=100'">
                    </button>
                    <div x-show="open" x-cloak @click.away="open = false"
                         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 -translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                         class="absolute end-0 mt-3 w-[calc(100vw-1.5rem)] sm:w-[420px] md:w-[480px] max-w-[480px] bg-white rounded-2xl md:rounded-3xl shadow-2xl shadow-slate-900/10 ring-1 ring-slate-200/70 z-50 overflow-hidden" style="display: none;">
                        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-4 sm:p-5">
                            <div class="absolute -top-12 -end-12 w-32 h-32 bg-indigo-500/30 rounded-full blur-2xl"></div>
                            <div class="absolute -bottom-12 -start-12 w-32 h-32 bg-purple-500/20 rounded-full blur-2xl"></div>
                            <div class="relative flex items-center gap-3">
                                <div class="relative shrink-0">
                                    <div class="absolute inset-0 rounded-full bg-gradient-to-tr from-indigo-400 to-purple-400 blur-md opacity-60"></div>
                                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->full_name }}" class="relative w-11 h-11 sm:w-12 sm:h-12 rounded-full object-cover ring-2 ring-white/20">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-white text-sm truncate tracking-tight">{{ auth()->user()->full_name }}</p>
                                    <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="max-h-[70vh] overflow-y-auto py-2">
                            @foreach($userMenuGroups as $group)
                            @if(!empty($group['items']) && count(array_filter($group['items'])) > 0)
                            <div class="py-1">
                                <p class="px-4 py-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-[0.15em]">{{ $group['label'] }}</p>
                                @foreach($group['items'] as $item)
                                @if($item)
                                @php
                                    $url = isset($item['query']) ? route($item['route'], $item['query']) : route($item['route']);
                                    $c = $colorMap[$item['color']] ?? $defaultColor;
                                @endphp
                                <a href="{{ $url }}" class="group/item flex items-center gap-3 px-3 mx-2 py-2 rounded-xl hover:bg-slate-50 transition-colors duration-150">
                                    <div class="w-8 h-8 rounded-lg {{ $c['iconBg'] }} {{ $c['iconRing'] }} flex items-center justify-center shrink-0 group-hover/item:scale-110 transition-transform duration-200">
                                        <i class="fas {{ $item['icon'] }} {{ $c['iconColor'] }} text-[11px]"></i>
                                    </div>
                                    <span class="flex-1 text-sm font-medium text-slate-700 group-hover/item:text-slate-900 truncate">{{ $item['title'] }}</span>
                                    @if(!empty($item['badge']))
                                    <span class="shrink-0 min-w-[20px] h-5 px-1.5 {{ $c['badgeBg'] }} text-white text-[10px] font-bold leading-none rounded-full flex items-center justify-center">{{ $item['badge'] }}</span>
                                    @else
                                    <i class="fas fa-chevron-left text-slate-300 text-[10px] group-hover/item:text-slate-500 transition-colors"></i>
                                    @endif
                                </a>
                                @endif
                                @endforeach
                            </div>
                            @endif
                            @endforeach
                        </div>
                        <div class="border-t border-slate-100 p-2">
                            <a href="{{ route('profile.edit') }}" class="group/item flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-slate-50 transition-colors duration-150">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-50 to-slate-100 ring-1 ring-slate-200/50 flex items-center justify-center shrink-0"><i class="fas fa-user-cog text-slate-500 text-[11px]"></i></div>
                                <span class="flex-1 text-sm font-medium text-slate-700">الإعدادات</span>
                                <i class="fas fa-chevron-left text-slate-300 text-[10px]"></i>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="group/item w-full flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-red-50 transition-colors duration-150">
                                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-red-50 to-red-100 ring-1 ring-red-200/50 flex items-center justify-center shrink-0"><i class="fas fa-sign-out-alt text-red-600 text-[11px]"></i></div>
                                    <span class="flex-1 text-start text-sm font-medium text-red-600">تسجيل الخروج</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                @else

                {{-- 🚪 Guest Buttons --}}
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">

                    {{-- زر الدخول --}}
                    <a href="{{ route('login') }}"
                       class="group whitespace-nowrap inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 text-[11px] sm:text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm sm:shadow-md shadow-indigo-500/20 hover:shadow-lg hover:shadow-indigo-500/30 transition-all duration-300 active:scale-95">
                        <i class="fas fa-sign-in-alt text-[10px] sm:text-xs group-hover:-translate-x-0.5 transition-transform"></i>
                        <span>دخول</span>
                    </a>

                    {{-- زر التسجيل --}}
                    @if($allowBranchRegistration)
                    <a href="{{ route('register') }}"
                       class="whitespace-nowrap inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-5 py-2 sm:py-2.5 text-[11px] sm:text-sm font-bold text-white bg-gradient-to-l from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 rounded-xl shadow-sm sm:shadow-md shadow-purple-500/20 hover:shadow-lg hover:shadow-purple-500/30 transition-all duration-300 active:scale-95">
                        <i class="fas fa-user-plus text-[10px] sm:text-xs"></i>
                        <span>حساب جديد</span>
                    </a>
                    @endif

                </div>

                @endauth
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 📱 Mobile Secondary Bar (Search + Quick Actions)            --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="md:hidden bg-white border-t border-slate-100">
        <div class="px-3 py-2 flex items-center gap-2">
            <div class="flex-1 min-w-0">
                @include('partials.search-dropdown', ['variant' => 'navbar', 'source' => 'navbar', 'placeholder' => 'ابحث عن منتج...', 'initialQuery' => request('search', '')])
            </div>

            @auth
            {{-- 💬 Messages (Mobile) --}}
            <a href="{{ route('chat.index') }}" class="relative shrink-0 w-10 h-10 rounded-xl bg-slate-50 hover:bg-slate-100 ring-1 ring-slate-200/50 flex items-center justify-center text-slate-600 active:scale-95 transition-all duration-200" title="الرسائل">
                <i class="fas fa-comments text-base"></i>
                <span data-messages-count
                      class="absolute -top-0.5 -end-0.5 min-w-[16px] h-[16px] px-1 bg-red-500 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white {{ $counts['messages'] > 0 ? '' : 'hidden' }}">
                    {{ $counts['messages'] > 99 ? '99+' : $counts['messages'] }}
                </span>
            </a>
            @endauth

            @if($enableCompare)
            {{-- 🔄 Compare (Mobile) --}}
            <a href="{{ route('compare.index') }}" class="relative shrink-0 w-10 h-10 rounded-xl bg-slate-50 hover:bg-slate-100 ring-1 ring-slate-200/50 flex items-center justify-center text-slate-600 active:scale-95 transition-all duration-200" title="المقارنة">
                <i class="fas fa-exchange-alt text-base"></i>
                <span data-compare-count
                      class="absolute -top-0.5 -end-0.5 min-w-[16px] h-[16px] px-1 bg-violet-500 text-white text-[9px] leading-none rounded-full flex items-center justify-center font-bold ring-2 ring-white {{ $counts['compare'] > 0 ? '' : 'hidden' }}">
                    {{ $counts['compare'] > 99 ? '99+' : $counts['compare'] }}
                </span>
            </a>
            @endif
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 🗂️ Desktop Categories Bar                                   --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="border-t border-slate-100/80 bg-white/80 backdrop-blur-md hidden md:block sticky top-[64px] lg:top-[80px] z-40 transition-all duration-300">
        <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8">

            <div class="flex items-center gap-1.5 lg:gap-2 h-14">

                <a href="{{ route('home') }}" class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-indigo-700 bg-indigo-50/80 hover:bg-indigo-100 ring-1 ring-indigo-100 transition-all duration-300">
                    <i class="fas fa-home text-indigo-500 text-xs"></i>الرئيسية
                </a>

                @if(isset($navCategories) && is_array($navCategories) && count($navCategories) > 0)

                <div class="relative shrink-0" x-data="{ catOpen: false }" @click.away="catOpen = false">

                    <button type="button" @click="catOpen = !catOpen" :aria-expanded="catOpen" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:text-indigo-600 hover:bg-slate-50 transition-all duration-300">
                        <i class="fas fa-th-large text-slate-400 text-xs"></i>
                        <span>التصنيفات</span>
                        <i class="fas fa-chevron-down text-[9px] text-slate-400 transition-transform duration-300" :class="catOpen ? 'rotate-180 text-indigo-500' : ''"></i>
                    </button>

                    {{-- القائمة المنسدلة --}}
                    <div x-show="catOpen" x-cloak
                         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                         class="absolute top-full start-0 pt-3 w-[320px] z-[100] origin-top" style="display: none;">

                        <div class="bg-white rounded-2xl shadow-2xl shadow-indigo-500/10 ring-1 ring-slate-200/60 overflow-hidden" @mouseleave="catOpen = false">
                            <div class="max-h-[70vh] overflow-y-auto p-2 scrollbar-hide">
                                @foreach($navCategories as $cat)
                                    @if(!empty($cat['children']))
                                    {{-- التصنيفات مع أبناء --}}
                                    <div x-data="{ open: false }" class="border-b border-slate-100/80 last:border-0">
                                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-3 hover:bg-slate-50 rounded-lg transition-colors duration-200">
                                            <span class="font-bold text-[13px] text-slate-800" :class="open ? 'text-indigo-600' : ''">{{ $cat['name'] }}</span>
                                            <div class="w-6 h-6 rounded-full bg-slate-50 flex items-center justify-center transition-transform duration-300" :class="open ? 'bg-indigo-50 rotate-180' : ''">
                                                <i class="fas fa-chevron-down text-[9px] transition-colors" :class="open ? 'text-indigo-500' : 'text-slate-400'"></i>
                                            </div>
                                        </button>

                                        <div x-show="open" x-collapse class="bg-slate-50/50 rounded-lg mb-1" style="display: none;">
                                            <div class="p-2 space-y-1">
                                                @foreach($cat['children'] as $child)
                                                    <div class="py-1">
                                                        <a href="{{ route('products.index', ['category_id' => $child['id']]) }}" class="block px-3 py-1.5 text-[13px] font-bold text-violet-700 hover:text-violet-900 hover:bg-white rounded-md transition-all">{{ $child['name'] }}</a>

                                                        @if(!empty($child['children']))
                                                            <div class="flex flex-wrap gap-1.5 mt-1.5 ps-3">
                                                                @foreach($child['children'] as $grandChild)
                                                                    <a href="{{ route('products.index', ['category_id' => $grandChild['id']]) }}"
                                                                       class="inline-flex items-center px-2 py-0.5 rounded-md bg-teal-50 border border-teal-100 text-[11px] font-semibold text-teal-700 hover:bg-teal-100 transition-all duration-200">
                                                                        {{ $grandChild['name'] }}
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    @else
                                    {{-- تصنيفات بدون أبناء --}}
                                    <a href="{{ route('products.index', ['category_id' => $cat['id']]) }}" class="flex items-center justify-between px-3 py-3 hover:bg-slate-50 rounded-lg transition-colors duration-200 border-b border-slate-100/80 last:border-0">
                                        <span class="font-bold text-[13px] text-slate-800">{{ $cat['name'] }}</span>
                                        <i class="fas fa-arrow-left text-[10px] text-slate-400"></i>
                                    </a>
                                    @endif
                                @endforeach
                            </div>

                            <div class="border-t border-slate-100 p-3 text-center bg-slate-50/50">
                                <a href="{{ route('products.index') }}" class="inline-flex items-center justify-center w-full gap-2 text-xs font-bold text-indigo-600 hover:text-indigo-700 transition-all duration-300 py-1">
                                    <span>عرض جميع المنتجات</span><i class="fas fa-arrow-left text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <a href="{{ route('coupons.index') }}" class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50 transition-all duration-300"><i class="fas fa-percent text-xs"></i>العروض</a>
                <a href="{{ route('about') }}" class="shrink-0 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:text-indigo-600 hover:bg-slate-50 transition-all duration-300">من نحن</a>
                <a href="{{ route('contact') }}" class="shrink-0 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:text-indigo-600 hover:bg-slate-50 transition-all duration-300">اتصل بنا</a>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 📱 Mobile Menu (Drawer)                                     --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div x-show="mobileOpen" x-cloak @click.away="mobileOpen = false"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-4"
         class="border-t border-slate-100 bg-slate-50 max-h-[85vh] overflow-y-auto overscroll-contain shadow-inner" style="display: none;">
        <div class="p-4 space-y-2">

            {{-- الرئيسية --}}
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-4 py-3.5 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/50 text-indigo-700 font-bold text-sm active:scale-[0.98] transition-all duration-200">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 flex items-center justify-center">
                    <i class="fas fa-home text-indigo-500 text-sm"></i>
                </div>
                <span class="flex-1">الرئيسية</span>
                <i class="fas fa-chevron-left text-indigo-300 text-[10px]"></i>
            </a>

            @if(isset($navCategories) && is_array($navCategories) && count($navCategories) > 0)

            {{-- عنوان التصنيفات (زر قابل للضغط) --}}
            <button type="button" @click="showCategories = !showCategories" class="w-full pt-4 pb-3 px-2 flex items-center justify-between group hover:bg-slate-100/50 rounded-xl transition-colors cursor-pointer">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-widest group-hover:text-indigo-600 transition-colors">التصنيفات</p>
                </div>
                <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform duration-300" :class="showCategories ? 'rotate-180 text-indigo-500' : ''"></i>
            </button>

            {{-- قائمة التصنيفات --}}
            <div x-show="showCategories" x-collapse style="display: none;">
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200/50 overflow-hidden mt-1">
                    @foreach($navCategories as $cat)
                        @if(!empty($cat['children']))
                        <div x-data="{ open: false }" class="border-b border-slate-100/80 last:border-0">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-4 py-4 hover:bg-slate-50 transition-colors duration-200">
                                <div class="flex items-center gap-3">
                                    <span class="font-bold text-[13px] text-slate-800" :class="open ? 'text-indigo-600' : ''">{{ $cat['name'] }}</span>
                                </div>
                                <div class="w-7 h-7 rounded-full bg-slate-50 flex items-center justify-center transition-transform duration-300" :class="open ? 'bg-indigo-50 rotate-180' : ''">
                                    <i class="fas fa-chevron-down text-[10px] transition-colors" :class="open ? 'text-indigo-500' : 'text-slate-400'"></i>
                                </div>
                            </button>
                            <div x-show="open" x-collapse class="bg-slate-50/50 px-4 py-3" style="display: none;">
                                @foreach($cat['children'] as $child)
                                    <div class="py-2 border-b border-slate-100/50 last:border-0">
                                        <a href="{{ route('products.index', ['category_id' => $child['id']]) }}" class="block px-2 py-1 text-[13px] font-bold text-violet-700 hover:text-violet-900 transition-all">{{ $child['name'] }}</a>

                                        @if(!empty($child['children']))
                                            <div class="flex flex-wrap gap-1.5 mt-2 ps-2">
                                                @foreach($child['children'] as $grandChild)
                                                    <a href="{{ route('products.index', ['category_id' => $grandChild['id']]) }}"
                                                       class="inline-flex items-center px-2.5 py-1 rounded-md bg-teal-50/80 border border-teal-100 text-[11px] font-semibold text-teal-700 hover:bg-teal-100 hover:text-teal-800 transition-all duration-200">
                                                        {{ $grandChild['name'] }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @else
                        <a href="{{ route('products.index', ['category_id' => $cat['id']]) }}" class="flex items-center justify-between px-4 py-4 hover:bg-slate-50 transition-colors duration-200 border-b border-slate-100/80 last:border-0">
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-[13px] text-slate-800">{{ $cat['name'] }}</span>
                            </div>
                            <span class="w-7 h-7 rounded-full bg-slate-50 text-slate-400 flex items-center justify-center"><i class="fas fa-arrow-left text-[10px]"></i></span>
                        </a>
                        @endif
                    @endforeach
                </div>

                <div class="pt-3 pb-1">
                    <a href="{{ route('products.index') }}" class="flex items-center justify-center gap-2 mx-1 px-4 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white rounded-2xl font-bold text-sm shadow-lg shadow-indigo-500/25 active:scale-[0.98] transition-all duration-300">
                        <i class="fas fa-th-large text-xs"></i>
                        <span>عرض جميع المنتجات</span>
                        <i class="fas fa-arrow-left text-[10px]"></i>
                    </a>
                </div>
            </div>
            @endif

            <div class="border-t border-slate-200/60 my-3"></div>

            {{-- روابط ثابتة --}}
            <div class="space-y-1">
                <a href="{{ route('about') }}" class="flex items-center gap-3 px-4 py-3.5 rounded-2xl hover:bg-white text-slate-600 hover:text-indigo-600 text-[13px] font-semibold transition-all duration-200">
                    <i class="fas fa-info-circle text-slate-400 text-sm w-5"></i>
                    <span>من نحن</span>
                </a>
                <a href="{{ route('contact') }}" class="flex items-center gap-3 px-4 py-3.5 rounded-2xl hover:bg-white text-slate-600 hover:text-indigo-600 text-[13px] font-semibold transition-all duration-200">
                    <i class="fas fa-envelope text-slate-400 text-sm w-5"></i>
                    <span>اتصل بنا</span>
                </a>
            </div>
        </div>
    </div>
</nav>

@push('styles')
<style>
    [x-cloak] { display: none !important; }
    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
@endpush