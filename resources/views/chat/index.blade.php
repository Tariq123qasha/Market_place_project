@extends('layouts.app')

@section('title', 'المحادثات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 🎨 Hero                                                      --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-comments text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">المحادثات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>جميع محادثاتك مع العملاء والمتاجر</span>
                        </p>
                    </div>
                </div>

                {{-- Search --}}
                <form action="{{ route('chat.index') }}" method="GET" class="relative shrink-0 w-full sm:w-72">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث في المحادثات..."
                           class="w-full min-h-[44px] ps-10 pe-12 py-2.5 bg-white/10 backdrop-blur-md ring-1 ring-white/20 rounded-xl text-sm text-white placeholder:text-indigo-200/70 focus:bg-white/20 focus:ring-2 focus:ring-white/30 outline-none transition-all">
                    <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-indigo-200 text-xs"></i>
                    <button type="submit" class="absolute end-1 top-1/2 -translate-y-1/2 w-9 h-9 bg-white/20 hover:bg-white/30 rounded-lg flex items-center justify-center text-white transition" aria-label="بحث">
                        <i class="fas fa-arrow-left text-[10px] rtl:rotate-180"></i>
                    </button>
                </form>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 💬 Flash Messages                                            --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 📋 Conversations List                                        --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if($conversations->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Card Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">قائمة المحادثات</h2>
                </div>
                <span class="text-[11px] text-slate-500 font-bold tabular-nums">{{ $conversations->count() }} محادثة</span>
            </div>

            {{-- Conversations --}}
            <div class="divide-y divide-slate-100">
                @foreach($conversations as $conversation)
                    @php
                        $isBlocked = auth()->user()->customer
                            ? $conversation->is_blocked_by_customer
                            : $conversation->is_blocked_by_branch;

                        $unreadCount = auth()->user()->customer
                            ? $conversation->unread_count_customer
                            : $conversation->unread_count_branch;
                    @endphp

                    <div data-conversation-row="{{ $conversation->id }}"
                         class="flex items-center gap-3 sm:gap-4 p-4 sm:p-5 hover:bg-slate-50/70 transition-colors {{ $isBlocked ? 'opacity-60' : '' }}">

                        {{-- 👤 صورة الطرف الآخر --}}
                        <div class="relative flex-shrink-0">
                            @if(auth()->user()->customer)
                                <img src="{{ $conversation->branch->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($conversation->branch->user->full_name) }}"
                                     alt="{{ $conversation->branch->user->full_name }}"
                                     class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover ring-2 ring-slate-200">
                            @else
                                <img src="{{ $conversation->customer->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($conversation->customer->user->full_name) }}"
                                     alt="{{ $conversation->customer->user->full_name }}"
                                     class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover ring-2 ring-slate-200">
                            @endif
                            @if($conversation->last_message_at > now()->subMinutes(5) && !$isBlocked)
                            <span class="absolute -bottom-0.5 -end-0.5 w-3.5 h-3.5 bg-emerald-500 rounded-full ring-2 ring-white">
                                <span class="absolute inset-0 rounded-full bg-emerald-500 animate-ping opacity-75"></span>
                            </span>
                            @endif
                        </div>

                        {{-- 📝 المعلومات --}}
                        <a href="{{ route('chat.show', $conversation) }}" class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h3 class="font-bold text-slate-900 text-sm sm:text-base truncate">
                                    @if(auth()->user()->customer)
                                        {{ $conversation->branch->store->name ?? $conversation->branch->user->full_name }}
                                    @else
                                        {{ $conversation->customer->user->full_name }}
                                    @endif
                                </h3>
                                <span class="text-[10px] sm:text-xs text-slate-400 whitespace-nowrap font-medium">
                                    {{ $conversation->last_message_at?->diffForHumans() }}
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 truncate">
                                {{ $conversation->last_message ?? 'بدون رسائل' }}
                            </p>
                        </a>

                        {{-- 🔴 عداد غير المقروء --}}
                        @if($unreadCount > 0 && !$isBlocked)
                        <span data-conversation-unread="{{ $conversation->id }}"
                              class="flex-shrink-0 min-w-[24px] h-6 px-1.5 bg-gradient-to-br from-indigo-500 to-purple-600 text-white text-[10px] sm:text-xs rounded-full flex items-center justify-center font-bold shadow-md shadow-indigo-500/30 tabular-nums">
                            {{ $unreadCount }}
                        </span>
                        @endif

                        {{-- 🚫 شارة محظورة --}}
                        <span data-conversation-blocked-badge="{{ $conversation->id }}"
                              class="flex-shrink-0 px-2 py-1 bg-rose-100 text-rose-700 text-[10px] sm:text-xs rounded-full font-bold border border-rose-200 {{ $isBlocked ? '' : 'hidden' }}">
                            محظورة
                        </span>

                        {{-- 🚫 زر الحظر / إلغاء الحظر — AJAX --}}
                        <div data-block-btn-wrap="{{ $conversation->id }}" class="flex-shrink-0">
                            @if($isBlocked)
                            <button type="button"
                                    data-chat-toggle-block
                                    data-url="{{ route('chat.unblock', $conversation) }}"
                                    data-conversation-id="{{ $conversation->id }}"
                                    data-action="unblock"
                                    class="w-9 h-9 flex items-center justify-center bg-slate-100 text-slate-600 rounded-xl hover:bg-emerald-50 hover:text-emerald-600 transition disabled:opacity-60 disabled:cursor-wait"
                                    title="إلغاء الحظر" aria-label="إلغاء الحظر">
                                <i class="fas fa-unlock text-xs"></i>
                            </button>
                            @else
                            <button type="button"
                                    data-chat-toggle-block
                                    data-url="{{ route('chat.block', $conversation) }}"
                                    data-conversation-id="{{ $conversation->id }}"
                                    data-action="block"
                                    class="w-9 h-9 flex items-center justify-center bg-slate-100 text-slate-600 rounded-xl hover:bg-rose-50 hover:text-rose-600 transition disabled:opacity-60 disabled:cursor-wait"
                                    title="حظر المحادثة" aria-label="حظر المحادثة">
                                <i class="fas fa-ban text-xs"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @else
        {{-- 📭 Empty State --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
            <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center">
                <i class="fas fa-comments text-indigo-400 text-3xl"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد محادثات بعد</h3>
            <p class="text-slate-500 text-xs sm:text-sm">ستظهر هنا محادثاتك مع العملاء والمتاجر</p>
        </div>
        @endif

    </div>
</div>
@endsection

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- 🔄 JS — حظر/إلغاء حظر المحادثات AJAX                          --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

    /* ─────────────────────────────────────────────────────────
       🔔 Toast (مع fallback)
    ───────────────────────────────────────────────────────── */
    function toast(msg, type = 'success') {
        if (window.LiveBadges?.showToast) return window.LiveBadges.showToast(msg, type);
        document.getElementById('chat-toast')?.remove();
        const colors = { success: 'bg-emerald-500', error: 'bg-red-500', info: 'bg-blue-500' };
        const icons  = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
        const t = document.createElement('div');
        t.id = 'chat-toast';
        t.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[99999] ${colors[type]} text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3 text-sm font-semibold`;
        t.style.cssText = 'transition: opacity .3s, transform .3s; opacity: 1;';
        t.innerHTML = `<i class="fas ${icons[type]} text-lg"></i><span>${msg}</span>`;
        document.body.appendChild(t);
        setTimeout(() => {
            t.style.opacity = '0';
            t.style.transform = 'translate(-50%, -20px)';
            setTimeout(() => t.remove(), 300);
        }, 2500);
    }

    /* ─────────────────────────────────────────────────────────
       🚫 معالج حظر/إلغاء حظر
    ───────────────────────────────────────────────────────── */
    async function toggleBlock(btn) {
        const id     = btn.dataset.conversationId;
        const action = btn.dataset.action;
        const url    = btn.dataset.url;

        // تأكيد عند الحظر فقط
        if (action === 'block' && !confirm('هل تريد حظر هذه المحادثة؟ لن تتمكن من إرسال/استقبال الرسائل.')) {
            return;
        }

        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin text-xs"></i>';

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'فشل الإجراء');
            }

            // ═══ تحديث الصف بصرياً ═══
            const row = document.querySelector(`[data-conversation-row="${id}"]`);
            const badge = document.querySelector(`[data-conversation-blocked-badge="${id}"]`);
            const unreadEl = document.querySelector(`[data-conversation-unread="${id}"]`);
            const btnWrap = document.querySelector(`[data-block-btn-wrap="${id}"]`);

            if (data.is_blocked) {
                // ✅ حظر — يباهت + يظهر شارة "محظورة" + يختفي العداد
                row?.classList.add('opacity-60');
                badge?.classList.remove('hidden');
                unreadEl?.classList.add('hidden');

                // تحويل الزر إلى "إلغاء الحظر"
                if (btnWrap) {
                    btnWrap.innerHTML = `
                        <button type="button"
                                data-chat-toggle-block
                                data-url="${url.replace(/\/block$/, '/unblock')}"
                                data-conversation-id="${id}"
                                data-action="unblock"
                                class="w-9 h-9 flex items-center justify-center bg-slate-100 text-slate-600 rounded-xl hover:bg-emerald-50 hover:text-emerald-600 transition"
                                title="إلغاء الحظر">
                            <i class="fas fa-unlock text-xs"></i>
                        </button>`;
                }
            } else {
                // ✅ إلغاء الحظر — يعود طبيعياً + تختفي الشارة
                row?.classList.remove('opacity-60');
                badge?.classList.add('hidden');

                // تحويل الزر إلى "حظر"
                if (btnWrap) {
                    btnWrap.innerHTML = `
                        <button type="button"
                                data-chat-toggle-block
                                data-url="${url.replace(/\/unblock$/, '/block')}"
                                data-conversation-id="${id}"
                                data-action="block"
                                class="w-9 h-9 flex items-center justify-center bg-slate-100 text-slate-600 rounded-xl hover:bg-rose-50 hover:text-rose-600 transition"
                                title="حظر المحادثة">
                            <i class="fas fa-ban text-xs"></i>
                        </button>`;
                }
            }

            // ═══ تحديث العدادات ═══
            if (window.BadgeBus && data.counts) {
                window.BadgeBus.emit(data.counts);
            }

            toast(data.message || (data.is_blocked ? 'تم الحظر' : 'تم إلغاء الحظر'), 'success');

        } catch (err) {
            console.error('[ChatBlock]', err);
            toast(err.message || 'حدث خطأ', 'error');
            btn.disabled = false;
            btn.innerHTML = original;
        }
    }

    /* ─────────────────────────────────────────────────────────
       🔗 ربط الأزرار (delegation — يعمل مع الأزرار الجديدة)
    ───────────────────────────────────────────────────────── */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-chat-toggle-block]');
        if (!btn || btn.disabled) return;
        e.preventDefault();
        toggleBlock(btn);
    });
})();
</script>
@endpush