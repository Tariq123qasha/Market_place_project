@extends('layouts.agent')
@section('title', 'الإشعارات')
@section('page-title', 'الإشعارات')

@section('content')

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Hero Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6 mb-4 sm:mb-6">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas fa-bell text-white text-base sm:text-xl"></i>
                    @if(auth()->user()->unreadNotifications->count() > 0)
                    <span class="absolute -top-1 -end-1 min-w-[20px] h-5 px-1 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center ring-2 ring-slate-900">
                        {{ auth()->user()->unreadNotifications->count() > 99 ? '99+' : auth()->user()->unreadNotifications->count() }}
                    </span>
                    @endif
                </div>
            </div>
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">الإشعارات</h1>
                <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                    <i class="fas fa-info-circle text-[9px]"></i>
                    <span>{{ auth()->user()->unreadNotifications->count() }} إشعار غير مقروء</span>
                </p>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Mark All as Read --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if(auth()->user()->unreadNotifications->count() > 0)
<form method="POST" action="{{ route('agent.notifications.mark-all') }}" class="mb-4">
    @csrf
    <button type="submit"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 bg-white hover:bg-indigo-50 border border-indigo-200 hover:border-indigo-300 text-indigo-700 font-bold text-sm rounded-xl shadow-sm active:scale-95 transition-all">
        <i class="fas fa-check-double text-xs"></i>
        <span>تعليم الكل كمقروء</span>
    </button>
</form>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Notifications List --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="space-y-3">
    @forelse($notifications as $notif)
    <div @class([
        'relative overflow-hidden bg-white rounded-2xl border p-4 transition-all hover:shadow-md',
        'border-slate-200/70' => $notif->read_at,
        'border-indigo-300 bg-indigo-50/30 shadow-sm ring-1 ring-indigo-100' => !$notif->read_at,
    ])>
        @if(!$notif->read_at)
        <div class="absolute top-0 end-0 w-1.5 h-full bg-gradient-to-b from-indigo-500 to-purple-600"></div>
        @endif

        <div class="flex items-start gap-3">
            {{-- Icon --}}
            <div @class([
                'w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm',
                'bg-slate-100 text-slate-500' => $notif->read_at,
                'bg-gradient-to-br from-indigo-500 to-purple-600 text-white shadow-indigo-500/30' => !$notif->read_at,
            ])>
                <i class="fas fa-bell text-sm"></i>
            </div>

            {{-- Content --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <p @class([
                        'font-bold text-sm text-slate-900 flex-1',
                        'truncate' => true,
                    ])>{{ $notif->data['title'] ?? 'إشعار' }}</p>
                    <span class="text-[10px] text-slate-500 whitespace-nowrap font-bold tabular-nums">
                        {{ $notif->created_at->diffForHumans() }}
                    </span>
                </div>

                <p class="text-[13px] text-slate-600 mt-1 leading-relaxed">{{ $notif->data['body'] ?? '' }}</p>

                @if(!empty($notif->data['action_url']))
                <div class="flex items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                    <a href="{{ $notif->data['action_url'] }}"
                       class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-arrow-left text-[9px]"></i>
                        <span>فتح</span>
                    </a>
                    @if(!$notif->read_at)
                    <form method="POST" action="{{ route('agent.notifications.read', $notif->id) }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 text-slate-500 hover:text-slate-700 hover:bg-slate-100 text-[11px] font-bold rounded-lg active:scale-95 transition-all">
                            <i class="fas fa-check text-[9px]"></i>
                            <span>تعليم كمقروء</span>
                        </button>
                    </form>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-12 sm:p-16 text-center">
        <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center">
            <i class="fas fa-bell-slash text-slate-400 text-3xl"></i>
        </div>
        <p class="text-slate-700 font-bold text-sm">لا توجد إشعارات</p>
        <p class="text-slate-500 text-xs mt-1">ستظهر إشعاراتك هنا عند وصولها</p>
    </div>
    @endforelse
</div>

{{-- Pagination --}}
@if($notifications->hasPages())
<div class="mt-4">
    {{ $notifications->links() }}
</div>
@endif

@endsection