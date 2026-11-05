<nav class="fixed top-0 right-0 left-0 lg:right-64 bg-white/95 backdrop-blur-md border-b border-slate-200 z-40 h-16 shadow-sm">
    <div class="h-full px-3 sm:px-5 flex items-center justify-between gap-2 sm:gap-4">

        {{-- ═══ Right Side (Menu + Title) ═══ --}}
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            <button @click="sidebarOpen = !sidebarOpen"
                    class="lg:hidden w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 active:scale-95 flex items-center justify-center transition-all shrink-0"
                    aria-label="القائمة">
                <i class="fas fa-bars text-slate-700 text-sm"></i>
            </button>

            <div class="min-w-0">
                <h1 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 truncate tracking-tight">
                    @yield('page-title', 'لوحة المندوب')
                </h1>
                <p class="text-[10px] text-slate-500 hidden sm:block mt-0.5">{{ now()->translatedFormat('l j F Y') }}</p>
            </div>
        </div>

        {{-- ═══ Left Side (Status + Notifications + User) ═══ --}}
        <div class="flex items-center gap-1.5 sm:gap-2">

            {{-- Status Toggle --}}
            @php $agent = auth()->user()->deliveryAgent; @endphp
            @if($agent)
            <div x-data="{ online: {{ $agent->presence->value === 'online' ? 'true' : 'false' }} }"
                 class="hidden sm:flex items-center gap-2">
                <span class="text-[11px] text-slate-600 font-bold hidden md:block">الحالة:</span>
                <button @click="
                    online = !online;
                    fetch('{{ route('agent.status.update') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ presence: online ? 'online' : 'offline' }),
                    }).then(() => toastr.success(online ? 'أنت متصل الآن' : 'أنت غير متصل'));
                "
                    :class="online ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full text-[11px] font-bold border transition-all active:scale-95">
                    <span :class="online ? 'bg-emerald-500' : 'bg-slate-400'"
                          class="w-2 h-2 rounded-full"
                          :class="online ? 'animate-pulse' : ''"></span>
                    <span x-text="online ? 'متصل' : 'غير متصل'"></span>
                </button>
            </div>
            @endif

            {{-- Notifications Bell --}}
            <div x-data="{ open: false, unread: {{ auth()->user()->unreadNotifications()->count() }} }"
                 class="relative">
                <button @click="open = !open"
                        class="relative w-10 h-10 rounded-xl hover:bg-slate-100 active:scale-95 flex items-center justify-center transition-all"
                        aria-label="الإشعارات">
                    <i class="fas fa-bell text-slate-700"></i>
                    <template x-if="unread > 0">
                        <span class="absolute -top-1 -end-1 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center ring-2 ring-white"
                              x-text="unread > 99 ? '99+' : unread"></span>
                    </template>
                </button>

                {{-- Dropdown --}}
                <div x-show="open"
                     @click.away="open = false"
                     x-transition
                     class="absolute end-0 mt-2 w-80 max-w-[calc(100vw-1rem)] bg-white rounded-2xl shadow-xl border border-slate-200/70 py-2 z-50"
                     x-cloak>
                    <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                        <span class="font-bold text-slate-900 text-sm">الإشعارات</span>
                        <a href="{{ route('agent.notifications.index') }}" class="text-[11px] text-indigo-600 hover:text-indigo-700 font-bold">عرض الكل</a>
                    </div>
                    <div class="max-h-80 overflow-y-auto">
                        @forelse(auth()->user()->unreadNotifications()->take(5)->get() as $notif)
                        <a href="{{ $notif->data['action_url'] ?? '#' }}"
                           class="block px-4 py-3 hover:bg-slate-50 border-b border-slate-50 last:border-0 transition-colors">
                            <p class="text-sm font-bold text-slate-800 truncate">{{ $notif->data['title'] ?? 'إشعار' }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">{{ \Illuminate\Support\Str::limit($notif->data['body'] ?? '', 60) }}</p>
                            <p class="text-[10px] text-slate-400 mt-1 tabular-nums">{{ $notif->created_at->diffForHumans() }}</p>
                        </a>
                        @empty
                        <div class="px-4 py-8 text-center">
                            <div class="w-12 h-12 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-bell-slash text-slate-400"></i>
                            </div>
                            <p class="text-xs text-slate-500 font-bold">لا توجد إشعارات جديدة</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- User Menu --}}
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open"
                        class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 active:scale-95 transition-all">
                    <img src="{{ auth()->user()->avatar_url }}"
                         alt="{{ auth()->user()->full_name }}"
                         class="w-9 h-9 rounded-xl ring-2 ring-indigo-100 object-cover"
                         decoding="async"
                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->full_name) }}&background=6366f1&color=fff';">
                    <div class="hidden md:block text-start">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ auth()->user()->first_name }}</p>
                        <p class="text-[10px] text-slate-500">مندوب توصيل</p>
                    </div>
                </button>

                <div x-show="open"
                     @click.away="open = false"
                     x-transition
                     class="absolute end-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200/70 py-2 z-50"
                     x-cloak>
                    <a href="{{ route('agent.profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 transition-colors">
                        <div class="w-7 h-7 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                            <i class="fas fa-user text-indigo-600 text-xs"></i>
                        </div>
                        <span class="text-sm font-bold text-slate-700">الملف الشخصي</span>
                    </a>
                    <a href="{{ route('agent.shifts.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 transition-colors">
                        <div class="w-7 h-7 rounded-lg bg-sky-50 flex items-center justify-center shrink-0">
                            <i class="fas fa-clock text-sky-600 text-xs"></i>
                        </div>
                        <span class="text-sm font-bold text-slate-700">الورديات</span>
                    </a>
                    <hr class="my-1 border-slate-100">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 hover:bg-rose-50 transition-colors">
                            <div class="w-7 h-7 rounded-lg bg-rose-50 flex items-center justify-center shrink-0">
                                <i class="fas fa-sign-out-alt text-rose-600 text-xs"></i>
                            </div>
                            <span class="text-sm font-bold text-rose-600">تسجيل الخروج</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>