@extends('layouts.app')
@section('title', 'تفاصيل التذكرة')
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-5">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <div class="relative">
                <p class="text-[10px] sm:text-xs text-indigo-200 font-mono bg-white/10 px-2 py-1 rounded inline-block mb-2">{{ $ticket->ticket_number }}</p>
                <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight">{{ $ticket->subject }}</h1>
            </div>
        </div>

        {{-- Details --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6 space-y-4">
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>

            {{-- Assign --}}
            @if(!$ticket->assigned_to)
            <form action="{{ route('support.tickets.assign-me', $ticket) }}" method="POST" class="pt-4 border-t border-slate-100">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-user-check text-xs"></i>
                    تعيين لي
                </button>
            </form>
            @endif

            {{-- Change Status --}}
            <form action="{{ route('support.tickets.change-status', $ticket) }}" method="POST" class="flex flex-wrap gap-2 pt-4 border-t border-slate-100">
                @csrf
                <select name="status" class="flex-1 min-w-[180px] min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    @foreach(['open','in_progress','waiting_customer','waiting_branch','resolved','closed'] as $st)
                    <option value="{{ $st }}" {{ $ticket->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-cyan-600 to-blue-600 hover:from-cyan-700 hover:to-blue-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-cyan-500/30 active:scale-95 transition-all">
                    <i class="fas fa-sync-alt text-xs"></i>
                    تغيير
                </button>
            </form>
        </div>

        {{-- Replies --}}
        <div class="space-y-3">
            @foreach($ticket->replies as $reply)
            <div class="rounded-2xl p-4 border {{ $reply->is_internal_note ? 'bg-amber-50/70 border-amber-200/60' : 'bg-white border-slate-200/70' }} shadow-sm">
                <div class="flex items-center gap-2 mb-2 flex-wrap">
                    <span class="font-bold text-slate-900 text-sm">{{ $reply->user->full_name }}</span>
                    <span class="text-[10px] text-slate-400">{{ $reply->created_at->diffForHumans() }}</span>
                    @if($reply->is_internal_note)
                    <span class="text-[10px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-bold">
                        <i class="fas fa-lock text-[8px]"></i> ملاحظة داخلية
                    </span>
                    @endif
                </div>
                <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $reply->content }}</p>
            </div>
            @endforeach
        </div>

        {{-- Reply Form --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form action="{{ route('support.tickets.reply', $ticket) }}" method="POST" class="space-y-3">
                @csrf
                <textarea name="content" rows="3" placeholder="اكتب رداً..." required
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none"></textarea>
                <label class="flex items-center gap-2 min-h-[36px] cursor-pointer">
                    <input type="checkbox" name="is_internal" value="1" class="w-4 h-4 accent-amber-600">
                    <span class="text-sm text-slate-700 font-medium">ملاحظة داخلية</span>
                </label>
                <button type="submit" class="inline-flex items-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-paper-plane text-xs"></i>
                    إرسال
                </button>
            </form>
        </div>

    </div>
</div>
@endsection