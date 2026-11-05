@extends('layouts.app')

@section('title', 'المحادثة')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8">
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden flex flex-col" 
             style="height: calc(100vh - 150px); min-height: 500px;">
            
            {{-- رأس المحادثة --}}
            <div class="px-4 sm:px-6 py-3 sm:py-4 bg-gradient-to-l from-slate-50 via-white to-slate-50 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    @if(auth()->user()->customer)
                        {{-- العميل يرى الفرع --}}
                        <div class="relative shrink-0">
                            <img src="{{ $conversation->branch->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($conversation->branch->user->full_name) }}" 
                                 alt="{{ $conversation->branch->user->full_name }}"
                                 class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl object-cover ring-2 ring-slate-200">
                            @if($conversation->branch->user->last_login_at > now()->subMinutes(5))
                            <span class="absolute -bottom-0.5 -end-0.5 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-white" title="متصل الآن">
                                <span class="absolute inset-0 rounded-full bg-emerald-500 animate-ping opacity-75"></span>
                            </span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $conversation->branch->store->name ?? $conversation->branch->user->full_name }}</h2>
                            <p class="text-[10px] sm:text-xs text-slate-500 truncate">
                                @if($conversation->branch->user->last_login_at > now()->subMinutes(5))
                                    <span class="text-emerald-600 font-bold">● متصل الآن</span>
                                @else
                                    آخر ظهور {{ $conversation->branch->user->last_login_at?->diffForHumans() ?? 'غير معروف' }}
                                @endif
                            </p>
                        </div>
                    @else
                        {{-- الفرع يرى العميل --}}
                        <img src="{{ $conversation->customer->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($conversation->customer->user->full_name) }}" 
                             alt="{{ $conversation->customer->user->full_name }}"
                             class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl object-cover ring-2 ring-slate-200 shrink-0">
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $conversation->customer->user->full_name }}</h2>
                            <p class="text-[10px] sm:text-xs text-slate-500 truncate">{{ $conversation->subject ?? 'محادثة عامة' }}</p>
                        </div>
                    @endif
                </div>

                {{-- أزرار إدارة المحادثة --}}
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    @if($conversation->context_type === 'product' && $conversation->context_id)
                    <a href="{{ route('products.show', $conversation->context_id) }}" 
                       class="w-9 h-9 flex items-center justify-center bg-indigo-50 text-indigo-600 rounded-xl hover:bg-indigo-100 transition" title="عرض المنتج" aria-label="عرض المنتج">
                        <i class="fas fa-box text-xs"></i>
                    </a>
                    @endif

                    <button onclick="confirmArchive()" class="w-9 h-9 flex items-center justify-center bg-slate-50 text-slate-600 rounded-xl hover:bg-slate-100 transition" title="أرشفة المحادثة" aria-label="أرشفة المحادثة">
                        <i class="fas fa-archive text-xs"></i>
                    </button>
                </div>
            </div>

            {{-- رسائل المحادثة --}}
            <div class="flex-1 overflow-y-auto px-3 sm:px-6 py-4 space-y-4 bg-slate-50/70" id="messages-container">
                @forelse($conversation->messages as $message)
                    @if($message->type === 'system_notification')
                    <div class="flex justify-center my-4">
                        <div class="bg-white border border-slate-200 text-slate-500 text-[10px] sm:text-xs px-3 sm:px-4 py-1.5 sm:py-2 rounded-full shadow-sm font-bold">
                            <i class="fas fa-info-circle me-1"></i>
                            {{ $message->content }}
                        </div>
                    </div>
                    @else
                        @php
                            $isMine = 
                                (auth()->user()->customer && $message->sender_type === 'customer') ||
                                (auth()->user()->branch && $message->sender_type === 'branch');
                            
                            $senderName = $isMine ? 'أنت' : 
                                (auth()->user()->customer 
                                    ? ($conversation->branch->store->name ?? $conversation->branch->user->full_name)
                                    : $conversation->customer->user->full_name);
                            
                            $senderAvatar = $isMine 
                                ? auth()->user()->avatar_url 
                                : (auth()->user()->customer 
                                    ? $conversation->branch->user->avatar_url 
                                    : $conversation->customer->user->avatar_url);
                        @endphp

                        <div class="flex gap-2 sm:gap-3 {{ $isMine ? 'flex-row-reverse' : '' }}">
                            {{-- صورة المرسل --}}
                            <img src="{{ $senderAvatar ?? 'https://ui-avatars.com/api/?name=' . urlencode($senderName) }}" 
                                 alt="{{ $senderName }}"
                                 class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg object-cover flex-shrink-0 mt-1 ring-1 ring-slate-200">

                            {{-- محتوى الرسالة --}}
                            <div class="max-w-[78%] sm:max-w-[75%] flex flex-col {{ $isMine ? 'items-end' : 'items-start' }}">
                                <div class="{{ $isMine ? 'bg-gradient-to-br from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/20' : 'bg-white border border-slate-200 text-slate-800' }} rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 {{ $isMine ? 'rounded-tr-sm' : 'rounded-tl-sm' }}">
                                    {{-- المرفقات --}}
                                    @if($message->type === 'image' && $message->attachments)
                                        @foreach($message->attachments as $attachment)
                                        <img src="{{ $attachment }}" alt="مرفق" class="max-w-full rounded-xl mb-2" style="max-height: 250px;">
                                        @endforeach
                                    @endif

                                    {{-- نص الرسالة --}}
                                    @if($message->content)
                                    <p class="text-xs sm:text-sm whitespace-pre-wrap break-words">{{ $message->content }}</p>
                                    @endif

                                    {{-- تذييل الرسالة --}}
                                    <div class="flex items-center gap-1 mt-1 {{ $isMine ? 'justify-end text-indigo-200' : 'text-slate-400' }}">
                                        <span class="text-[9px] sm:text-[10px]">{{ $message->created_at->format('h:i A') }}</span>
                                        @if($isMine)
                                            @if($message->read_at)
                                                <i class="fas fa-check-double text-cyan-300 text-[9px]" title="مقروءة"></i>
                                            @else
                                                <i class="fas fa-check text-[9px]" title="مرسلة"></i>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @empty
                <div class="flex flex-col items-center justify-center h-full text-center">
                    <div class="w-16 h-16 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center mb-3">
                        <i class="fas fa-comments text-indigo-400 text-2xl"></i>
                    </div>
                    <p class="text-slate-500 text-sm font-bold">ابدأ المحادثة الآن</p>
                </div>
                @endforelse
            </div>

            {{-- مؤشر الكتابة (اختياري) --}}
            <div id="typing-indicator" class="hidden px-4 sm:px-6 py-2 bg-slate-50 text-[10px] sm:text-xs text-slate-400 shrink-0">
                <i class="fas fa-ellipsis-h me-1 animate-pulse"></i> جاري الكتابة...
            </div>

            {{-- نموذج الإرسال --}}
            <div class="px-3 sm:px-6 py-3 sm:py-4 bg-white border-t border-slate-100 shrink-0">
                <form action="{{ route('chat.send', $conversation) }}" method="POST" enctype="multipart/form-data" id="message-form" class="flex gap-2 sm:gap-3 items-end">
                    @csrf
                    
                    {{-- معاينة الصورة المرفقة --}}
                    <div id="image-preview" class="hidden relative shrink-0">
                        <img id="preview-img" src="" alt="معاينة" class="w-12 h-12 sm:w-16 sm:h-16 object-cover rounded-xl border border-slate-200">
                        <button type="button" onclick="removeImage()" class="absolute -top-2 -end-2 w-5 h-5 sm:w-6 sm:h-6 bg-rose-500 text-white rounded-full text-[10px] sm:text-xs flex items-center justify-center shadow-md" aria-label="إزالة الصورة">
                            ×
                        </button>
                    </div>

                    {{-- حقل النص --}}
                    <textarea name="content" rows="1" placeholder="اكتب رسالتك..." 
                              class="flex-1 border-2 border-slate-200 rounded-xl px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm bg-slate-50 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none" 
                              style="min-height: 46px; max-height: 120px;" required></textarea>

                    {{-- رفع صورة --}}
                    <label class="cursor-pointer flex items-center justify-center w-11 h-11 sm:w-12 sm:h-12 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition flex-shrink-0" aria-label="رفع صورة">
                        <i class="fas fa-paperclip text-xs sm:text-sm"></i>
                        <input type="file" name="attachment" id="attachment-input" class="hidden" accept="image/*">
                    </label>

                    {{-- زر الإرسال --}}
                    <button type="submit" class="min-h-[44px] sm:min-h-[48px] px-4 sm:px-6 bg-gradient-to-br from-indigo-600 to-purple-600 text-white rounded-xl font-bold text-xs sm:text-sm hover:shadow-lg hover:shadow-indigo-500/30 active:scale-95 transition-all flex-shrink-0">
                        <i class="fas fa-paper-plane me-1"></i> <span class="hidden sm:inline">إرسال</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('messages-container');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }

    // معاينة الصورة قبل الإرسال
    const attachmentInput = document.getElementById('attachment-input');
    const imagePreview = document.getElementById('image-preview');
    const previewImg = document.getElementById('preview-img');

    attachmentInput?.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                imagePreview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }
    });

    // إظهار مؤشر الكتابة (محاكاة)
    const textarea = document.querySelector('textarea[name="content"]');
    const typingIndicator = document.getElementById('typing-indicator');

    textarea?.addEventListener('input', function() {
        if (this.value.length > 0) {
            typingIndicator.classList.remove('hidden');
            setTimeout(() => typingIndicator.classList.add('hidden'), 1000);
        }
    });
});

function removeImage() {
    document.getElementById('image-preview').classList.add('hidden');
    document.getElementById('attachment-input').value = '';
}

function confirmArchive() {
    if (confirm('هل تريد أرشفة هذه المحادثة؟')) {
        // هنا يمكن إضافة نموذج أرشفة أو AJAX
        alert('سيتم تنفيذ الأرشفة');
    }
}
</script>
@endpush