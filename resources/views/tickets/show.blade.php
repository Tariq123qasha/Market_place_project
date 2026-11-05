@extends('layouts.app')
@section('title', 'تذكرة ' . $ticket->ticket_number)
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-5">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">
                <div class="min-w-0 flex-1">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $ticket->subject }}</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-1 tabular-nums">
                        <span class="font-mono">{{ $ticket->ticket_number }}</span> • أنشئت {{ $ticket->created_at->format('Y-m-d H:i') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="px-3 py-1.5 rounded-full text-[10px] sm:text-xs font-bold
                        @if($ticket->status === 'open') bg-cyan-500/20 text-cyan-200 border border-cyan-400/30
                        @elseif($ticket->status === 'in_progress') bg-amber-500/20 text-amber-200 border border-amber-400/30
                        @elseif($ticket->status === 'waiting_customer') bg-violet-500/20 text-violet-200 border border-violet-400/30
                        @elseif($ticket->status === 'resolved') bg-emerald-500/20 text-emerald-200 border border-emerald-400/30
                        @elseif($ticket->status === 'closed') bg-slate-500/20 text-slate-200 border border-slate-400/30
                        @elseif($ticket->status === 'escalated') bg-rose-500/20 text-rose-200 border border-rose-400/30
                        @endif">{{ $ticket->status }}</span>
                    <span class="px-3 py-1.5 rounded-full text-[10px] sm:text-xs font-bold
                        @if($ticket->priority === 'urgent') bg-rose-500/20 text-rose-200 border border-rose-400/30
                        @elseif($ticket->priority === 'high') bg-orange-500/20 text-orange-200 border border-orange-400/30
                        @elseif($ticket->priority === 'medium') bg-amber-500/20 text-amber-200 border border-amber-400/30
                        @else bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 @endif">أولوية: {{ $ticket->priority }}</span>
                </div>
            </div>
        </div>

        {{-- Details --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/70">
                    <p class="text-[10px] text-slate-500 font-bold mb-1">النوع</p>
                    <p class="font-bold text-slate-900 text-xs sm:text-sm">{{ $ticket->type }}</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/70">
                    <p class="text-[10px] text-slate-500 font-bold mb-1">القسم</p>
                    <p class="font-bold text-slate-900 text-xs sm:text-sm">{{ $ticket->department }}</p>
                </div>
                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/70">
                    <p class="text-[10px] text-slate-500 font-bold mb-1">بواسطة</p>
                    <p class="font-bold text-slate-900 text-xs sm:text-sm">{{ $ticket->user->full_name }}</p>
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/70">
                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
            </div>

            {{-- Attachments --}}
            @if($ticket->attachments && count($ticket->attachments) > 0)
            <div>
                <p class="text-xs sm:text-sm font-bold text-slate-700 mb-2">المرفقات:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($ticket->attachments as $attachment)
                    <a href="{{ $attachment }}" target="_blank" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1 bg-slate-100 hover:bg-slate-200 border border-slate-200/70 rounded-lg text-xs font-bold text-slate-700 transition-colors">
                        <i class="fas fa-paperclip text-[10px]"></i> ملف
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Related Order --}}
            @if($ticket->order)
            <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-xl p-4 border border-indigo-200/60">
                <p class="text-xs font-bold text-indigo-900 mb-2"><i class="fas fa-link text-[10px]"></i> مرتبط بالطلب</p>
                <div class="space-y-1 text-xs sm:text-sm text-slate-700">
                    <p>رقم الطلب: <strong class="font-mono">{{ $ticket->order->order_number }}</strong></p>
                    <p>الحالة: <strong>{{ $ticket->order->status }}</strong></p>
                    <p>الإجمالي: <strong class="tabular-nums">{{ number_format($ticket->order->grand_total, 2) }} ر.س</strong></p>
                </div>
            </div>
            @endif

            {{-- Related Product --}}
            @if($ticket->product)
            <div class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-xl p-4 border border-emerald-200/60">
                <p class="text-xs font-bold text-emerald-900 mb-1"><i class="fas fa-box text-[10px]"></i> مرتبط بالمنتج</p>
                <p class="text-xs sm:text-sm text-slate-700">{{ $ticket->product->name }}</p>
            </div>
            @endif
        </div>

        {{-- Replies --}}
        <div>
            <h2 class="text-sm sm:text-base font-bold text-slate-900 mb-3 flex items-center gap-2">
                <span class="w-1 h-5 bg-gradient-to-b from-indigo-500 to-purple-600 rounded-full"></span>
                الردود ({{ $ticket->replies->where('is_internal_note', false)->count() }})
            </h2>

            <div class="space-y-3">
                @foreach($ticket->replies as $reply)
                    @if($reply->is_internal_note && !auth()->user()->isSupportAgent() && !auth()->user()->isAdmin())
                        @continue
                    @endif

                    <div class="rounded-2xl p-4 border shadow-sm {{ $reply->is_internal_note ? 'bg-amber-50/70 border-amber-200/60' : 'bg-white border-slate-200/70' }}">
                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                            <span class="font-bold text-slate-900 text-sm">{{ $reply->user->full_name }}</span>
                            <span class="text-[10px] text-slate-400">{{ $reply->created_at->diffForHumans() }}</span>
                            @if($reply->is_internal_note)
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-bold">
                                <i class="fas fa-lock text-[8px]"></i> ملاحظة داخلية
                            </span>
                            @else
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-bold
                                @if(in_array($reply->user_type, ['support', 'admin'])) bg-indigo-100 text-indigo-700
                                @else bg-slate-100 text-slate-600 @endif">
                                {{ in_array($reply->user_type, ['support', 'admin']) ? 'فريق الدعم' : 'أنت' }}
                            </span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $reply->content }}</p>

                        @if($reply->attachments && count($reply->attachments) > 0)
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($reply->attachments as $attachment)
                            <a href="{{ $attachment }}" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-700 text-xs font-bold hover:underline">
                                <i class="fas fa-file text-[10px]"></i> مرفق
                            </a>
                            @endforeach
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Reply Form --}}
        @if($ticket->status !== 'closed')
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <h3 class="font-bold text-slate-900 text-sm mb-3 flex items-center gap-2">
                <i class="fas fa-reply text-indigo-600 text-xs"></i>
                إضافة رد
            </h3>
            <form action="{{ route('tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <textarea name="content" rows="4" placeholder="اكتب رداً..." required
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none"></textarea>
                <input type="file" name="attachments[]" multiple
                       class="w-full text-sm text-slate-600 file:me-3 file:min-h-[40px] file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold file:cursor-pointer hover:file:bg-indigo-100 transition-all">
                <button type="submit" class="inline-flex items-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-paper-plane text-xs"></i>
                    إرسال الرد
                </button>
            </form>
        </div>
        @endif

        {{-- Close / Reopen --}}
        <div class="flex flex-wrap gap-2">
            @if($ticket->status === 'open' || $ticket->status === 'in_progress' || $ticket->status === 'waiting_customer')
            <form action="{{ route('tickets.close', $ticket) }}" method="POST" class="inline-flex">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 min-h-[48px] px-5 py-3 bg-gradient-to-l from-slate-600 to-slate-700 hover:from-slate-700 hover:to-slate-800 text-white font-bold text-sm rounded-xl shadow-lg shadow-slate-500/30 active:scale-95 transition-all">
                    <i class="fas fa-times-circle text-xs"></i>
                    إغلاق التذكرة
                </button>
            </form>
            @elseif($ticket->status === 'closed' && $ticket->closed_at && $ticket->closed_at->diffInDays(now()) <= 7)
            <form action="{{ route('tickets.reopen', $ticket) }}" method="POST" class="inline-flex">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 min-h-[48px] px-5 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-95 transition-all">
                    <i class="fas fa-redo text-xs"></i>
                    إعادة فتح
                </button>
            </form>
            @endif
        </div>

        {{-- Rating --}}
        @if($ticket->status === 'closed' && !$ticket->rating)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <h3 class="font-bold text-slate-900 text-sm mb-3 flex items-center gap-2">
                <i class="fas fa-star text-amber-500 text-xs"></i>
                قيّم خدمة الدعم
            </h3>
            <form action="{{ route('tickets.rate', $ticket) }}" method="POST" class="flex flex-wrap items-center gap-2">
                @csrf
                <select name="rating" class="min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                    <option value="5">⭐⭐⭐⭐⭐</option>
                    <option value="4">⭐⭐⭐⭐</option>
                    <option value="3">⭐⭐⭐</option>
                    <option value="2">⭐⭐</option>
                    <option value="1">⭐</option>
                </select>
                <input type="text" name="comment" placeholder="تعليق (اختياري)"
                       class="flex-1 min-w-[200px] min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-95 transition-all">
                    <i class="fas fa-check text-xs"></i>
                    إرسال التقييم
                </button>
            </form>
        </div>
        @endif

    </div>
</div>
@endsection