@extends('layouts.app')

@section('title', 'المحادثة')

@section('content')
@php
    $user       = auth()->user();
    $isCustomer = (bool) $user->customer;
    $isBlocked  = $isCustomer
        ? $conversation->is_blocked_by_customer
        : $conversation->is_blocked_by_branch;
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8">
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden flex flex-col"
             style="height: calc(100vh - 150px); min-height: 500px;">

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 🔝 رأس المحادثة                                              --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div class="px-4 sm:px-6 py-3 sm:py-4 bg-gradient-to-l from-slate-50 via-white to-slate-50 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    @if($isCustomer)
                        <div class="relative shrink-0">
                            <img src="{{ $conversation->branch->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($conversation->branch->user->full_name) }}"
                                 alt="{{ $conversation->branch->user->full_name }}"
                                 class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl object-cover ring-2 ring-slate-200">
                            @if($conversation->branch->user->last_login_at && $conversation->branch->user->last_login_at > now()->subMinutes(5))
                            <span class="absolute -bottom-0.5 -end-0.5 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-white" title="متصل الآن">
                                <span class="absolute inset-0 rounded-full bg-emerald-500 animate-ping opacity-75"></span>
                            </span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate">
                                {{ $conversation->branch->store->name ?? $conversation->branch->user->full_name }}
                            </h2>
                            <p class="text-[10px] sm:text-xs text-slate-500 truncate">
                                @if($conversation->branch->user->last_login_at && $conversation->branch->user->last_login_at > now()->subMinutes(5))
                                    <span class="text-emerald-600 font-bold">● متصل الآن</span>
                                @else
                                    آخر ظهور {{ $conversation->branch->user->last_login_at?->diffForHumans() ?? 'غير معروف' }}
                                @endif
                            </p>
                        </div>
                    @else
                        <img src="{{ $conversation->customer->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($conversation->customer->user->full_name) }}"
                             alt="{{ $conversation->customer->user->full_name }}"
                             class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl object-cover ring-2 ring-slate-200 shrink-0">
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate">
                                {{ $conversation->customer->user->full_name }}
                            </h2>
                            <p class="text-[10px] sm:text-xs text-slate-500 truncate">
                                {{ $conversation->subject ?? 'محادثة عامة' }}
                            </p>
                        </div>
                    @endif
                </div>

                {{-- أزرار الإدارة --}}
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    @if($conversation->context_type === 'product' && $conversation->context_id)
                    <a href="{{ route('products.show', $conversation->context_id) }}"
                       class="w-9 h-9 flex items-center justify-center bg-indigo-50 text-indigo-600 rounded-xl hover:bg-indigo-100 transition"
                       title="عرض المنتج">
                        <i class="fas fa-box text-xs"></i>
                    </a>
                    @endif
                    <span data-chat-blocked-indicator
                          class="px-2 py-1 bg-rose-100 text-rose-700 text-[10px] sm:text-xs rounded-full font-bold border border-rose-200 {{ $isBlocked ? '' : 'hidden' }}">
                        محظورة
                    </span>
                    <button type="button" onclick="confirmArchive()"
                            class="w-9 h-9 flex items-center justify-center bg-slate-50 text-slate-600 rounded-xl hover:bg-slate-100 transition"
                            title="أرشفة">
                        <i class="fas fa-archive text-xs"></i>
                    </button>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 💬 الرسائل                                                    --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div class="flex-1 overflow-y-auto px-3 sm:px-6 py-4 space-y-4 bg-slate-50/70"
                 id="messages-container"
                 data-conversation-id="{{ $conversation->id }}">

                @forelse($conversation->messages as $message)
                    @if($message->type === 'system_notification')
                    <div class="flex justify-center my-4">
                        <div class="bg-white border border-slate-200 text-slate-500 text-[10px] sm:text-xs px-3 sm:px-4 py-1.5 sm:py-2 rounded-full shadow-sm font-bold">
                            <i class="fas fa-info-circle me-1"></i> {{ $message->content }}
                        </div>
                    </div>
                    @else
                        @php
                            $isMine = ($isCustomer && $message->sender_type === 'customer') || (!$isCustomer && $message->sender_type === 'branch');
                            $senderName = $isMine ? 'أنت' : ($isCustomer ? ($conversation->branch->store->name ?? $conversation->branch->user->full_name) : $conversation->customer->user->full_name);
                            $senderAvatar = $isMine ? $user->avatar_url : ($isCustomer ? $conversation->branch->user->avatar_url : $conversation->customer->user->avatar_url);
                        @endphp

                        <div class="flex gap-2 sm:gap-3 {{ $isMine ? 'flex-row-reverse' : '' }}" data-message-id="{{ $message->id }}">
                            <img src="{{ $senderAvatar ?? 'https://ui-avatars.com/api/?name=' . urlencode($senderName) }}"
                                 alt="{{ $senderName }}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg object-cover flex-shrink-0 mt-1 ring-1 ring-slate-200">
                            <div class="max-w-[78%] sm:max-w-[75%] flex flex-col {{ $isMine ? 'items-end' : 'items-start' }}">
                                <div class="{{ $isMine ? 'bg-gradient-to-br from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/20' : 'bg-white border border-slate-200 text-slate-800' }} rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 {{ $isMine ? 'rounded-tr-sm' : 'rounded-tl-sm' }}">
                                    @if($message->type === 'image' && $message->attachments)
                                        @foreach($message->attachments as $attachment)
                                        <img src="{{ $attachment }}" alt="مرفق" class="max-w-full rounded-xl mb-2" style="max-height: 250px;">
                                        @endforeach
                                    @endif
                                    @if($message->content)
                                    <p class="text-xs sm:text-sm whitespace-pre-wrap break-words">{{ $message->content }}</p>
                                    @endif
                                    <div class="flex items-center gap-1 mt-1 {{ $isMine ? 'justify-end text-indigo-200' : 'text-slate-400' }}">
                                        <span class="text-[9px] sm:text-[10px]">{{ $message->created_at->format('h:i A') }}</span>
                                        @if($isMine)
                                            <i class="fas {{ $message->read_at ? 'fa-check-double text-cyan-300' : 'fa-check' }} text-[9px]"></i>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @empty
                    <div data-empty-chat class="flex flex-col items-center justify-center h-full text-center">
                        <div class="w-16 h-16 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center mb-3">
                            <i class="fas fa-comments text-indigo-400 text-2xl"></i>
                        </div>
                        <p class="text-slate-500 text-sm font-bold">ابدأ المحادثة الآن</p>
                    </div>
                @endforelse
            </div>

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 📝 نموذج الإرسال                                              --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div data-chat-compose-wrap class="{{ $isBlocked ? 'hidden' : '' }} px-3 sm:px-6 py-3 sm:py-4 bg-white border-t border-slate-100 shrink-0">
                <form action="{{ route('chat.send', $conversation) }}" method="POST" enctype="multipart/form-data" id="message-form" data-chat-send-form class="flex gap-2 sm:gap-3 items-end">
                    @csrf

                    <div id="image-preview" class="hidden relative shrink-0">
                        <img id="preview-img" src="" alt="معاينة" class="w-12 h-12 sm:w-16 sm:h-16 object-cover rounded-xl border border-slate-200">
                        <button type="button" onclick="removeImage()" class="absolute -top-2 -end-2 w-5 h-5 sm:w-6 sm:h-6 bg-rose-500 text-white rounded-full text-[10px] sm:text-xs flex items-center justify-center shadow-md">×</button>
                    </div>

                    <textarea name="content" rows="1" placeholder="اكتب رسالتك..." data-chat-textarea
                              class="flex-1 border-2 border-slate-200 rounded-xl px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-slate-50 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none"
                              style="min-height: 46px; max-height: 120px;"></textarea>

                    <label class="cursor-pointer flex items-center justify-center w-11 h-11 sm:w-12 sm:h-12 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition flex-shrink-0">
                        <i class="fas fa-paperclip text-xs sm:text-sm"></i>
                        <input type="file" name="attachment" id="attachment-input" class="hidden" accept="image/*">
                    </label>

                    <button type="submit" data-chat-send-btn
                            class="min-h-[44px] sm:min-h-[48px] px-4 sm:px-6 bg-gradient-to-br from-indigo-600 to-purple-600 text-white rounded-xl font-bold text-xs sm:text-sm hover:shadow-lg hover:shadow-indigo-500/30 active:scale-95 disabled:opacity-70 disabled:cursor-wait transition-all flex-shrink-0">
                        <i class="fas fa-paper-plane me-1"></i> <span class="hidden sm:inline">إرسال</span>
                    </button>
                </form>
            </div>

            <div data-chat-blocked-message class="{{ $isBlocked ? '' : 'hidden' }} px-4 py-5 bg-rose-50 border-t border-rose-100 text-center shrink-0">
                <i class="fas fa-ban text-rose-500 text-lg mb-2"></i>
                <p class="text-xs sm:text-sm text-rose-700 font-bold">هذه المحادثة محظورة</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const container = document.getElementById('messages-container');
    const form = document.querySelector('form[data-chat-send-form]');
    const textarea = form?.querySelector('[data-chat-textarea]');
    const attachInp = document.getElementById('attachment-input');
    const preview = document.getElementById('image-preview');
    const previewImg = document.getElementById('preview-img');
    const submitBtn = form?.querySelector('[data-chat-send-btn]');

    if (container) container.scrollTop = container.scrollHeight;

    function toast(msg, type = 'success') {
        if (window.LiveBadges?.showToast) return window.LiveBadges.showToast(msg, type);
        // Fallback...
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    }

    function scrollToBottom(smooth = true) {
        if (!container) return;
        container.scrollTo({ top: container.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
    }

    function resetForm() {
        if (textarea) { textarea.value = ''; textarea.style.height = ''; }
        if (attachInp) attachInp.value = '';
        if (preview) preview.classList.add('hidden');
        if (previewImg) previewImg.src = '';
    }

    // ✅ بناء رسالة مؤقتة (Pending UI)
    function buildPendingHtml(content, hasImage) {
        const imageHtml = hasImage ? `<div class="w-32 h-32 bg-white/20 animate-pulse rounded-xl mb-2 flex items-center justify-center"><i class="fas fa-image text-white/50"></i></div>` : '';
        const textHtml = content ? `<p class="text-xs sm:text-sm whitespace-pre-wrap break-words">${esc(content)}</p>` : '';
        
        return `
        <div class="flex gap-2 sm:gap-3 flex-row-reverse opacity-70 transition-opacity duration-300" data-pending-msg>
            <img src="{{ auth()->user()->avatar_url }}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg object-cover flex-shrink-0 mt-1 ring-1 ring-slate-200">
            <div class="max-w-[78%] sm:max-w-[75%] flex flex-col items-end">
                <div class="bg-gradient-to-br from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/20 rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 rounded-tr-sm">
                    ${imageHtml}
                    ${textHtml}
                    <div class="flex items-center gap-1 mt-1 justify-end text-indigo-200">
                        <span class="text-[9px] sm:text-[10px]">الآن</span>
                        <i class="fas fa-spinner fa-spin text-[9px]"></i>
                    </div>
                </div>
            </div>
        </div>`;
    }

    // ✅ إرسال سريع (Optimistic UI)
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();

        const content = textarea?.value.trim();
        const file = attachInp?.files[0];

        if (!content && !file) {
            textarea?.focus();
            return;
        }

        // 1️⃣ إخفاء "ابدأ المحادثة"
        container?.querySelector('[data-empty-chat]')?.remove();

        // 2️⃣ إنشاء رسالة مؤقتة وإضافتها فوراً
        const pendingWrapper = document.createElement('div');
        pendingWrapper.innerHTML = buildPendingHtml(content, !!file);
        const pendingMsg = pendingWrapper.firstElementChild;
        container?.appendChild(pendingMsg);
        scrollToBottom(true);

        // 3️⃣ تفريغ النموذج فوراً (لتجربة مستخدم سريعة)
        const formData = new FormData(form); // خذ البيانات قبل التفريغ
        resetForm();
        textarea?.focus();

        // 4️⃣ إظهار سبينر صغير جداً على الزر
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
        }

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل الإرسال');

            // 5️⃣ نجاح: استبدال الرسالة المؤقتة بالحقيقية
            const m = data.data;
            const attachmentsHtml = (m.attachments || []).map(url => `<img src="${esc(url)}" class="max-w-full rounded-xl mb-2" style="max-height: 250px;">`).join('');
            
            pendingMsg.outerHTML = `
            <div class="flex gap-2 sm:gap-3 flex-row-reverse animate-fade-in" data-message-id="${m.id}">
                <img src="${esc(m.sender_avatar)}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg object-cover flex-shrink-0 mt-1 ring-1 ring-slate-200">
                <div class="max-w-[78%] sm:max-w-[75%] flex flex-col items-end">
                    <div class="bg-gradient-to-br from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/20 rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 rounded-tr-sm">
                        ${attachmentsHtml}
                        ${m.content ? `<p class="text-xs sm:text-sm whitespace-pre-wrap break-words">${esc(m.content)}</p>` : ''}
                        <div class="flex items-center gap-1 mt-1 justify-end text-indigo-200">
                            <span class="text-[9px] sm:text-[10px]">${esc(m.created_at)}</span>
                            <i class="fas fa-check text-[9px]"></i>
                        </div>
                    </div>
                </div>
            </div>`;
            
            scrollToBottom(true);

            if (window.BadgeBus && data.counts) window.BadgeBus.emit(data.counts);

        } catch (err) {
            // 6️⃣ فشل: إزالة الرسالة المؤقتة وإرجاع النص
            pendingMsg.remove();
            if (textarea) {
                textarea.value = content;
                textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
            }
            toast(err.message || 'حدث خطأ', 'error');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> <span class="hidden sm:inline">إرسال</span>';
            }
            textarea?.focus();
        }
    });

    textarea?.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });

    textarea?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form?.requestSubmit();
        }
    });

    attachInp?.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) { toast('حجم الصورة كبير', 'error'); this.value = ''; return; }
        
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (previewImg) previewImg.src = ev.target.result;
            if (preview) preview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    window.removeImage = function () {
        if (preview) preview.classList.add('hidden');
        if (attachInp) attachInp.value = '';
        if (previewImg) previewImg.src = '';
    };

    window.confirmArchive = function () {
        if (confirm('هل تريد أرشفة هذه المحادثة؟')) toast('سيتم تنفيذ الأرشفة قريباً', 'info');
    };
})();
</script>

<style>
    /* أنيميشن سريع وناعم للرسالة عند الظهور */
    @keyframes fadeInScale {
        from { opacity: 0; transform: scale(0.95) translateY(10px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .animate-fade-in {
        animation: fadeInScale 0.25s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }
</style>
@endpush