@extends('layouts.app')

@section('title', 'الإشعارات')

@php
    $typeConfig = [
        'new_message' => [
            'iconBg'    => 'bg-indigo-50',
            'iconColor' => 'text-indigo-600',
            'icon'      => 'fa-envelope',
        ],
        'new_review' => [
            'iconBg'    => 'bg-amber-50',
            'iconColor' => 'text-amber-600',
            'icon'      => 'fa-star',
        ],
        'payment_success' => [
            'iconBg'    => 'bg-emerald-50',
            'iconColor' => 'text-emerald-600',
            'icon'      => 'fa-check-circle',
        ],
        'payment_failed' => [
            'iconBg'    => 'bg-rose-50',
            'iconColor' => 'text-rose-600',
            'icon'      => 'fa-times-circle',
        ],
        'default' => [
            'iconBg'    => 'bg-slate-100',
            'iconColor' => 'text-slate-600',
            'icon'      => 'fa-bell',
        ],
    ];

    $unreadCount = auth()->user()->unreadNotifications()->count();
@endphp

@section('content')
<div class="bg-slate-50 min-h-screen pb-20">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- 🎨 HEADER                                                        --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="relative shrink-0">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-bell text-white text-lg"></i>
                    </div>
                    <span data-header-unread-badge
                          class="absolute -top-1.5 -end-1.5 min-w-[22px] h-[22px] px-1 bg-rose-500 text-white text-[11px] font-bold leading-none rounded-full ring-2 ring-white flex items-center justify-center tabular-nums shadow-sm {{ $unreadCount > 0 ? '' : 'hidden' }}">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">الإشعارات</h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                        <span data-header-unread-wrap class="{{ $unreadCount > 0 ? 'inline' : 'hidden' }}">
                            لديك <span data-header-unread-text class="font-bold text-rose-500">{{ $unreadCount }}</span> إشعارات غير مقروءة
                        </span>
                        <span data-header-all-read-wrap class="{{ $unreadCount > 0 ? 'hidden' : 'inline' }} text-emerald-600 font-medium">
                            <i class="fas fa-check-circle me-1"></i> كل الإشعارات مقروءة
                        </span>
                    </p>
                </div>
            </div>

            {{-- ✅ زر "تعليم الكل كمقروء" --}}
            <form action="{{ route('notifications.mark-all-read') }}" method="POST"
                  data-mark-all-read-form
                  class="shrink-0 {{ $unreadCount > 0 ? '' : 'hidden' }}">
                @csrf
                <button type="submit"
                        data-mark-all-read-btn
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5
                               bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300
                               text-slate-700 font-semibold text-sm rounded-xl
                               shadow-sm transition-all active:scale-95 disabled:opacity-50 disabled:cursor-wait">
                    <i class="fas fa-check-double text-indigo-500 text-xs"></i>
                    <span data-btn-text>تحديد الكل كمقروء</span>
                </button>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- 📋 NOTIFICATIONS LIST                                            --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div data-notifications-container class="divide-y divide-slate-100">
                @forelse($notifications as $notification)
                @php
                    $data       = $notification->data ?? [];
                    $type       = $data['type'] ?? 'default';
                    $title      = $data['title'] ?? 'إشعار';
                    $body       = $data['body'] ?? '';
                    $actionUrl  = $data['action_url'] ?? null;
                    $isUnread   = !$notification->read_at;
                    $cfg        = $typeConfig[$type] ?? $typeConfig['default'];
                @endphp

                <div data-notification-row="{{ $notification->id }}"
                     data-notification-unread="{{ $isUnread ? '1' : '0' }}"
                     class="group relative p-4 sm:p-5 transition-colors duration-200
                            {{ $isUnread ? 'bg-indigo-50/40 hover:bg-indigo-50/70' : 'bg-white hover:bg-slate-50' }}">

                    <div class="flex items-start gap-3 sm:gap-4">
                        {{-- 🎨 Icon --}}
                        <div class="shrink-0 mt-0.5">
                            <div class="w-10 h-10 rounded-xl {{ $cfg['iconBg'] }} flex items-center justify-center group-hover:scale-105 transition-transform">
                                <i class="fas {{ $cfg['icon'] }} {{ $cfg['iconColor'] }} text-sm"></i>
                            </div>
                        </div>

                        {{-- 📝 Content --}}
                        <div class="flex-1 min-w-0 pr-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-2 mb-1">
                                <h3 class="text-sm sm:text-base text-slate-900 flex items-center gap-2 {{ $isUnread ? 'font-bold' : 'font-semibold' }}">
                                    {{ $title }}
                                    @if($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0" title="غير مقروء"></span>
                                    @endif
                                </h3>
                                <span class="text-[11px] text-slate-400 whitespace-nowrap shrink-0">
                                    {{ $notification->created_at->diffForHumans() }}
                                </span>
                            </div>

                            @if($body)
                            <p class="text-xs sm:text-sm leading-relaxed mb-3 {{ $isUnread ? 'text-slate-600' : 'text-slate-500' }}">
                                {{ $body }}
                            </p>
                            @endif

                            {{-- 🎯 Action buttons --}}
                            <div class="flex items-center gap-2 mt-auto">
                                {{-- ✅ تعليم كمقروء (يظهر فقط إذا كان غير مقروء) --}}
                                @if($isUnread)
                                <button type="button"
                                        data-mark-read-btn
                                        data-notification-id="{{ $notification->id }}"
                                        data-url="{{ route('notifications.mark-read', $notification->id) }}"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5
                                               bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300
                                               text-slate-600 font-medium text-[11px] rounded-lg
                                               shadow-sm transition-all active:scale-95 disabled:opacity-50">
                                    <i class="fas fa-check text-indigo-500 text-[10px]"></i>
                                    <span>تحديد كمقروء</span>
                                </button>
                                @endif

                                {{-- 🔗 عرض التفاصيل --}}
                                @if($actionUrl)
                                <a href="{{ $actionUrl }}"
                                   data-notification-link="{{ $notification->id }}"
                                   data-notification-url="{{ route('notifications.mark-read', $notification->id) }}"
                                   data-notification-action="{{ $actionUrl }}"
                                   data-is-unread="{{ $isUnread ? '1' : '0' }}"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5
                                          bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300
                                          text-slate-600 font-medium text-[11px] rounded-lg
                                          shadow-sm transition-all active:scale-95 disabled:opacity-50">
                                    <i class="fas fa-external-link-alt text-slate-400 text-[10px]"></i>
                                    <span>عرض</span>
                                </a>
                                @endif

                                {{-- 🗑️ حذف --}}
                                <button type="button"
                                        data-delete-notification-btn
                                        data-notification-id="{{ $notification->id }}"
                                        data-url="{{ route('notifications.destroy', $notification->id) }}"
                                        data-confirm="حذف هذا الإشعار؟"
                                        class="inline-flex items-center justify-center w-8 h-8 ms-auto
                                               text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg
                                               transition-all active:scale-95 disabled:opacity-50"
                                        title="حذف">
                                    <i class="fas fa-trash text-[11px]"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                {{-- 📭 Empty State --}}
                <div data-empty-notifications class="p-12 text-center">
                    <div class="w-20 h-20 mx-auto mb-4 bg-slate-50 rounded-full flex items-center justify-center">
                        <i class="fas fa-bell-slash text-slate-300 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">لا توجد إشعارات</h3>
                    <p class="text-sm text-slate-500">ستظهر هنا إشعاراتك الجديدة والتنبيهات المهمة.</p>
                </div>
                @endforelse
            </div>
        </div>

        {{-- Pagination --}}
        @if(method_exists($notifications, 'hasPages') && $notifications->hasPages())
        <div class="flex justify-center mt-6">
            {{ $notifications->links() }}
        </div>
        @endif

    </div>
</div>
@endsection

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- 🔄 JS — نفس المنطق السابق (بدون تغيير في الوظائف)               --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function toast(msg, type = 'success') {
        if (window.LiveBadges?.showToast) return window.LiveBadges.showToast(msg, type);
        // Fallback
    }

    function updateHeaderUnread(count) {
        count = Math.max(0, parseInt(count, 10) || 0);

        const badge = document.querySelector('[data-header-unread-badge]');
        if (badge) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.classList.toggle('hidden', count === 0);
        }

        const unreadWrap = document.querySelector('[data-header-unread-wrap]');
        const allReadWrap = document.querySelector('[data-header-all-read-wrap]');
        const unreadText = document.querySelector('[data-header-unread-text]');
        const allReadBtn = document.querySelector('[data-mark-all-read-form]');

        if (count > 0) {
            if (unreadText) unreadText.textContent = count;
            unreadWrap?.classList.remove('hidden');
            unreadWrap?.classList.add('inline');
            allReadWrap?.classList.add('hidden');
            allReadWrap?.classList.remove('inline');
            allReadBtn?.classList.remove('hidden');
        } else {
            unreadWrap?.classList.add('hidden');
            unreadWrap?.classList.remove('inline');
            allReadWrap?.classList.remove('hidden');
            allReadWrap?.classList.add('inline');
            allReadBtn?.classList.add('hidden');
        }
    }

    function markRowAsRead(rowId) {
        const row = document.querySelector(`[data-notification-row="${rowId}"]`);
        if (!row) return;

        row.dataset.notificationUnread = '0';
        row.classList.remove('bg-indigo-50/40', 'hover:bg-indigo-50/70');
        row.classList.add('bg-white', 'hover:bg-slate-50');

        // تحديث العنوان وإزالة النقطة
        const h3 = row.querySelector('h3');
        if (h3) {
            h3.classList.remove('font-bold');
            h3.classList.add('font-semibold');
            h3.querySelector('.bg-indigo-500')?.remove(); // إزالة النقطة الزرقاء
        }

        // تحديث لون النص
        const p = row.querySelector('p');
        if (p) {
            p.classList.remove('text-slate-600');
            p.classList.add('text-slate-500');
        }

        // إخفاء زر "تحديد كمقروء"
        row.querySelector('[data-mark-read-btn]')?.remove();
        
        const link = row.querySelector('[data-notification-link]');
        if (link) link.dataset.isUnread = '0';
    }

    /* ✅ تعليم الكل */
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-mark-all-read-form]');
        if (!form) return;
        e.preventDefault();

        const btn = form.querySelector('[data-mark-all-read-btn]');
        const txt = btn?.querySelector('[data-btn-text]');
        const original = btn?.innerHTML;

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin text-xs"></i><span>جاري...</span>';
        }

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل');

            document.querySelectorAll('[data-notification-row]').forEach(row => {
                if (row.dataset.notificationUnread === '1') {
                    markRowAsRead(row.dataset.notificationRow);
                }
            });

            updateHeaderUnread(0);
            if (window.BadgeBus && data.counts) window.BadgeBus.emit(data.counts);
            toast(data.message || 'تم التعليم', 'success');

        } catch (err) {
            toast(err.message || 'حدث خطأ', 'error');
            if (btn && original) {
                btn.disabled = false;
                btn.innerHTML = original;
            }
        }
    });

    /* ✅ تعليم فردي */
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-mark-read-btn]');
        if (!btn || btn.disabled) return;
        e.preventDefault();

        const id  = btn.dataset.notificationId;
        const url = btn.dataset.url;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i>';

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
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل');

            markRowAsRead(id);
            updateHeaderUnread(data.unread_count ?? 0);
            if (window.BadgeBus && data.counts) window.BadgeBus.emit(data.counts);

        } catch (err) {
            toast(err.message || 'حدث خطأ', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check text-indigo-500 text-[10px]"></i> <span>تحديد كمقروء</span>';
        }
    });

    /* 🔗 عرض التفاصيل */
    document.addEventListener('click', async (e) => {
        const link = e.target.closest('[data-notification-link]');
        if (!link) return;

        const isUnread = link.dataset.isUnread === '1';
        const actionUrl = link.dataset.notificationAction;
        const markUrl   = link.dataset.notificationUrl;

        if (!isUnread) return;

        e.preventDefault();
        link.style.pointerEvents = 'none';
        link.style.opacity = '0.5';

        try {
            const res = await fetch(markUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (data.counts) {
                updateHeaderUnread(data.counts.unread ?? 0);
                if (window.BadgeBus) window.BadgeBus.emit(data.counts);
            }
        } catch (err) {
            console.warn(err);
        } finally {
            window.location.href = actionUrl;
        }
    });

    /* 🗑️ حذف */
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-delete-notification-btn]');
        if (!btn || btn.disabled) return;
        e.preventDefault();

        if (!confirm(btn.dataset.confirm || 'حذف هذا الإشعار؟')) return;

        const id  = btn.dataset.notificationId;
        const url = btn.dataset.url;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i>';

        try {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل');

            const row = document.querySelector(`[data-notification-row="${id}"]`);
            if (row) {
                row.style.transition = 'opacity 0.2s, transform 0.2s';
                row.style.opacity = '0';
                row.style.transform = 'translateX(-10px)';
                setTimeout(() => {
                    row.remove();
                    const remaining = document.querySelectorAll('[data-notification-row]').length;
                    if (remaining === 0) {
                        const container = document.querySelector('[data-notifications-container]');
                        if (container) {
                            container.innerHTML = `
                            <div data-empty-notifications class="p-12 text-center">
                                <div class="w-20 h-20 mx-auto mb-4 bg-slate-50 rounded-full flex items-center justify-center">
                                    <i class="fas fa-bell-slash text-slate-300 text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-bold text-slate-800 mb-1">لا توجد إشعارات</h3>
                                <p class="text-sm text-slate-500">ستظهر هنا إشعاراتك الجديدة والتنبيهات المهمة.</p>
                            </div>`;
                        }
                    }
                }, 200);
            }

            if (data.counts) {
                updateHeaderUnread(data.counts.unread ?? 0);
                if (window.BadgeBus) window.BadgeBus.emit(data.counts);
            }
            toast(data.message || 'تم الحذف', 'success');

        } catch (err) {
            toast(err.message || 'حدث خطأ', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash text-[11px]"></i>';
        }
    });

    // المزامنة مع BadgeBus
    if (window.BadgeBus) {
        window.BadgeBus.subscribe((patch) => {
            if (patch?.unread !== undefined) updateHeaderUnread(patch.unread);
        });
    }
})();
</script>
@endpush