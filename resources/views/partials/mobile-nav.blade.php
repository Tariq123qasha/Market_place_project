{{-- resources/views/partials/mobile-nav.blade.php --}}
@php
    $cartCount     = $sharedCounts['cart']     ?? 0;
    $wishlistCount = $sharedCounts['wishlist'] ?? 0;

    $isHome      = request()->routeIs('home');
    $isProducts  = request()->routeIs('products.*');
    $isCart      = request()->routeIs('cart.*');
    $isWishlist  = request()->routeIs('wishlist.*');
    $isDashboard = auth()->check() && request()->routeIs('dashboard');
@endphp

<nav class="md:hidden fixed bottom-0 inset-x-0 z-50
            bg-white/95 backdrop-blur-md
            border-t border-slate-200/70
            shadow-lg shadow-slate-900/5"
     style="padding-bottom: env(safe-area-inset-bottom);">

    <div class="grid grid-cols-5 h-16">

        {{-- الرئيسية --}}
        <a href="{{ route('home') }}"
           class="relative flex flex-col items-center justify-center gap-1 transition-colors duration-150
                  {{ $isHome ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
            @if($isHome)
            <span class="absolute top-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-8 h-0.5 rounded-full bg-gradient-to-r from-indigo-500 to-purple-500"></span>
            @endif
            <i class="fas fa-home text-lg"></i>
            <span class="text-[10px] font-bold">الرئيسية</span>
        </a>

        {{-- التصنيفات --}}
        <a href="{{ route('products.index') }}"
           class="relative flex flex-col items-center justify-center gap-1 transition-colors duration-150
                  {{ $isProducts ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
            @if($isProducts)
            <span class="absolute top-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-8 h-0.5 rounded-full bg-gradient-to-r from-indigo-500 to-purple-500"></span>
            @endif
            <i class="fas fa-th-large text-lg"></i>
            <span class="text-[10px] font-bold">التصنيفات</span>
        </a>

        {{-- السلة --}}
        <a href="{{ route('cart.index') }}"
           class="relative flex flex-col items-center justify-center gap-1 transition-colors duration-150
                  {{ $isCart ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
            @if($isCart)
            <span class="absolute top-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-8 h-0.5 rounded-full bg-gradient-to-r from-indigo-500 to-purple-500"></span>
            @endif
            <span class="relative inline-flex">
                <i class="fas fa-shopping-cart text-lg"></i>
                @if($cartCount > 0)
                <span class="absolute -top-2 -end-2.5 min-w-[18px] h-[18px] px-1
                             bg-gradient-to-br from-indigo-500 to-purple-600
                             text-white text-[9px] font-bold leading-none rounded-full
                             ring-2 ring-white flex items-center justify-center tabular-nums">
                    {{ $cartCount > 99 ? '99+' : $cartCount }}
                </span>
                @endif
            </span>
            <span class="text-[10px] font-bold">السلة</span>
        </a>

        {{-- المفضلة --}}
        <a href="{{ route('wishlist.index') }}"
           class="relative flex flex-col items-center justify-center gap-1 transition-colors duration-150
                  {{ $isWishlist ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
            @if($isWishlist)
            <span class="absolute top-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-8 h-0.5 rounded-full bg-gradient-to-r from-rose-500 to-pink-500"></span>
            @endif
            <span class="relative inline-flex">
                <i class="{{ $isWishlist ? 'fas fa-heart' : 'far fa-heart' }} text-lg"></i>
                @if($wishlistCount > 0)
                <span class="absolute -top-2 -end-2.5 min-w-[18px] h-[18px] px-1
                             bg-gradient-to-br from-rose-500 to-pink-600
                             text-white text-[9px] font-bold leading-none rounded-full
                             ring-2 ring-white flex items-center justify-center tabular-nums">
                    {{ $wishlistCount > 99 ? '99+' : $wishlistCount }}
                </span>
                @endif
            </span>
            <span class="text-[10px] font-bold">المفضلة</span>
        </a>

        {{-- حسابي --}}
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
           class="relative flex flex-col items-center justify-center gap-1 transition-colors duration-150
                  {{ $isDashboard ? 'text-indigo-600' : 'text-slate-500 hover:text-indigo-600' }}">
            @if($isDashboard)
            <span class="absolute top-0 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 w-8 h-0.5 rounded-full bg-gradient-to-r from-indigo-500 to-purple-500"></span>
            @endif
            <i class="fas fa-user text-lg"></i>
            <span class="text-[10px] font-bold">حسابي</span>
        </a>

    </div>
</nav>