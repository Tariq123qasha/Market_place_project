@extends('layouts.app')

@section('title', 'الإشعارات')

@php
    $typeConfig = [
        'new_message' => [
            'iconBg'    => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'iconRing'  => 'ring-1 ring-indigo-200/50',
            'iconColor' => 'text-indigo-600',
            'icon'      => 'fa-envelope',
            'label'     => 'رسالة جديدة',
        ],
        'new_review' => [
            'iconBg'    => 'bg-gradient-to-br from-amber-50 to-amber-100',
            'iconRing'  => 'ring-1 ring-amber-200/50',
            'iconColor' => 'text-amber-600',
            'icon'      => 'fa-star',
            'label'     => 'مراجعة جديدة',
        ],
        'payment_success' => [
            'iconBg'    => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'iconRing'  => 'ring-1 ring-emerald-200/50',
            'iconColor' => 'text-emerald-600',
            'icon'      => 'fa-check-circle',
            'label'     => 'دفع ناجح',
        ],
        'payment_failed' => [
            'iconBg'    => 'bg-gradient-to-br from-rose-50 to-rose-100',
            'iconRing'  => 'ring-1 ring-rose-200/50',
            'iconColor' => 'text-rose-600',
            'icon'      => 'fa-times-circle',
            'label'     => 'دفع فاشل',
        ],
    ];

    $defaultConfig = [
        'iconBg'    => 'bg-gradient-to-br from-slate-50 to-slate-100',
        'iconRing'  => 'ring-1 ring-slate-200/50',
        'iconColor' => 'text-slate-600',
        'icon'      => 'fa-bell',
        'label'     => 'إشعار',
    ];

    $unreadCount = auth()->user()->unreadNotifications()->count();
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">

            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-bell text-white text-base sm:text-lg md:text-xl"></i>
                        @if($unreadCount > 0)
                        <span class="absolute -top-1 -end-1 min-w-[20px] h-5 px-1
                                     bg-gradient-to-br from-rose-500 to-red-600
                                     text-white
                                     text-[10px] font-bold leading-none
                                     rounded-full
                                     ring-2 ring-slate-50
                                     flex items-center justify-center
                                     tabular-nums">
                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                        </span>
                        @endif
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        الإشعارات
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        @if($unreadCount > 0)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="relative flex w-1.5 h-1.5">
                                <span class="absolute inline-flex w-full h-full rounded-full bg-rose-400 opacity-75 animate-ping"></span>
                                <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-rose-400"></span>
                            </span>
                            <span class="font-bold text-rose-600 tabular-nums">{{ $unreadCount }}</span>
                            <span>غير مقروء</span>
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5">
                            <i class="fas fa-check-circle text-emerald-500 text-[10px]"></i>
                            <span>كل الإشعارات مقروءة</span>
                        </span>
                        @endif
                    </p>
                </div>
            </div>

            @if($unreadCount > 0)
            <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit"
                        class="group inline-flex items-center gap-2
                               min-h-[44px] px-4 sm:px-5
                               bg-white hover:bg-indigo-50
                               border border-slate-200/70 hover:border-indigo-200
                               text-indigo-600 hover:text-indigo-700
                               font-bold text-xs sm:text-sm
                               rounded-xl
                               shadow-sm hover:shadow-md hover:-translate-y-0.5
                               active:scale-95
                               transition-all duration-300">
                    <i class="fas fa-check-double text-xs group-hover:scale-110 transition-transform duration-300"></i>
                    <span>تعليم الكل كمقروء</span>
                </button>
            </form>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             NOTIFICATIONS LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm
                    overflow-hidden">

            {{-- List Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            كل الإشعارات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ method_exists($notifications, 'total') ? number_format($notifications->total()) : $notifications->count() }} إشعار
                        </p>
                    </div>
                </div>
            </div>

            {{-- List Items --}}
            <div class="divide-y divide-slate-100">
                @forelse($notifications as $notification)
                @php
                    $data = $notification->data ?? [];
                    $type = $data['type'] ?? 'default';
                    $title = $data['title'] ?? 'إشعار';
                    $body = $data['body'] ?? '';
                    $actionUrl = $data['action_url'] ?? null;
                    $isUnread = !$notification->read_at;

                    $cfg = $typeConfig[$type] ?? $defaultConfig;
                @endphp

                {{-- الخلفية المطابقة للصورة --}}
                <div class="group relative p-4 sm:p-5 transition-all duration-200
                            {{ $isUnread
                                ? 'bg-[#e7f3ff] hover:bg-[#d8eaff]'
                                : 'bg-white hover:bg-slate-50' }}">

                    <div class="flex items-start gap-3 sm:gap-4">
                        {{-- Icon --}}
                        <div class="shrink-0">
                            <div class="w-10 h-10 sm:w-11 sm:h-11
                                        rounded-xl
                                        {{ $cfg['iconBg'] }}
                                        {{ $cfg['iconRing'] }}
                                        flex items-center justify-center
                                        group-hover:scale-105
                                        transition-transform duration-300">
                                <i class="fas {{ $cfg['icon'] }} {{ $cfg['iconColor'] }} text-sm sm:text-base"></i>
                            </div>
                        </div>

                        {{-- Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2 sm:gap-3 mb-1">
                                <div class="flex items-center gap-2 min-w-0 flex-wrap">
                                    <h3 class="text-xs sm:text-sm tracking-tight truncate
                                               {{ $isUnread ? 'font-bold text-slate-900' : 'font-medium text-slate-600' }}">
                                        {{ $title }}
                                    </h3>
                                </div>
                                <span class="shrink-0 text-[10px] sm:text-[11px] text-slate-400 tabular-nums whitespace-nowrap">
                                    <i class="far fa-clock text-[9px] me-0.5"></i>
                                    {{ $notification->created_at->diffForHumans() }}
                                </span>
                            </div>

                            @if($body)
                            <p class="text-[11px] sm:text-xs text-slate-600 leading-relaxed line-clamp-2 mb-2 {{ $isUnread ? 'text-slate-700' : 'text-slate-500' }}">
                                {{ $body }}
                            </p>
                            @endif

                            <div class="flex items-center gap-1.5 sm:gap-2 mt-2 flex-wrap">
                                @if($isUnread)
                                <form action="{{ route('notifications.mark-read', $notification->id) }}" method="POST" class="inline-flex">
                                    @csrf
                                    <button type="submit"
                                            class="group/btn inline-flex items-center gap-1.5
                                                   min-h-[36px] px-2.5 sm:px-3
                                                   bg-blue-100/50 hover:bg-blue-200/50
                                                   text-blue-700
                                                   border border-blue-200/60 hover:border-blue-300
                                                   font-bold text-[10px] sm:text-[11px]
                                                   rounded-lg
                                                   active:scale-95
                                                   transition-all duration-200">
                                        <i class="fas fa-check text-[10px] group-hover/btn:scale-110 transition-transform duration-300"></i>
                                        <span>تحديد كمقروء</span>
                                    </button>
                                </form>
                                @endif

                                {{-- ✨ هنا التعديل: زر عرض التفاصيل يقرأ الإشعار في الخلفية ثم ينتقل --}}
                                @if($actionUrl)
                                <a href="{{ $actionUrl }}"
                                   @if($isUnread)
                                   onclick="event.preventDefault(); 
                                            const btn = this;
                                            btn.style.pointerEvents = 'none';
                                            btn.style.opacity = '0.6';
                                            fetch('{{ route('notifications.mark-read', $notification->id) }}', {
                                                method: 'POST',
                                                headers: {
                                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json'
                                                }
                                            }).finally(() => {
                                                window.location.href = '{{ $actionUrl }}';
                                            });"
                                   @endif
                                   class="group/btn inline-flex items-center gap-1.5
                                          min-h-[36px] px-2.5 sm:px-3
                                          bg-slate-50 hover:bg-slate-100
                                          text-slate-700
                                          border border-slate-200 hover:border-slate-300
                                          font-bold text-[10px] sm:text-[11px]
                                          rounded-lg
                                          active:scale-95
                                          transition-all duration-200">
                                    <i class="fas fa-external-link-alt text-[9px] group-hover/btn:scale-110 transition-transform duration-300"></i>
                                    <span>عرض التفاصيل</span>
                                </a>
                                @endif

                                <form action="{{ route('notifications.destroy', $notification->id) }}"
                                      method="POST" class="inline-flex ms-auto"
                                      onsubmit="return confirm('حذف هذا الإشعار؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="حذف"
                                            aria-label="حذف"
                                            class="group/btn inline-flex items-center justify-center gap-1.5
                                                   min-h-[36px] px-2.5 sm:px-3
                                                   bg-rose-50 hover:bg-rose-100
                                                   text-rose-700
                                                   border border-rose-100 hover:border-rose-200
                                                   font-bold text-[10px] sm:text-[11px]
                                                   rounded-lg
                                                   active:scale-95
                                                   transition-all duration-200">
                                        <i class="fas fa-trash text-[10px] group-hover/btn:scale-110 transition-transform duration-200"></i>
                                        <span>حذف</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                {{-- Empty State --}}
                <div class="relative overflow-hidden p-8 sm:p-12 md:p-16 text-center">
                    <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
                    <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

                    <div class="relative">
                        <div class="relative inline-block mb-5 sm:mb-6">
                            <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-slate-300 to-slate-400 blur-xl opacity-50"></div>
                            <div class="relative w-20 h-20 sm:w-24 sm:h-24
                                        rounded-3xl
                                        bg-gradient-to-br from-slate-400 to-slate-600
                                        shadow-2xl shadow-slate-500/30
                                        flex items-center justify-center">
                                <i class="fas fa-bell-slash text-white text-3xl sm:text-4xl"></i>
                            </div>
                        </div>

                        <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight mb-2">
                            لا توجد إشعارات
                        </h3>
                        <p class="text-slate-500 text-xs sm:text-sm md:text-base max-w-md mx-auto leading-relaxed">
                            ستظهر هنا إشعاراتك الجديدة والتنبيهات المهمة
                        </p>
                    </div>
                </div>
                @endforelse
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             PAGINATION
        ═══════════════════════════════════════════════════════════════ --}}
        @if(method_exists($notifications, 'hasPages') && $notifications->hasPages())
        <div class="flex justify-center">
            {{ $notifications->links() }}
        </div>
        @endif

    </div>
</div>
@endsection