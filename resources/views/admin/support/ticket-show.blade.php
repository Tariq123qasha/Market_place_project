@extends('layouts.app')
@section('title', 'تفاصيل تذكرة ' . $ticket->ticket_number)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-ticket-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $ticket->subject }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-hashtag text-[9px]"></i> <span class="font-mono">{{ $ticket->ticket_number }}</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums">{{ $ticket->created_at->format('Y-m-d') }}</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.support.tickets') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة للتذاكر
                </a>
            </div>
        </div>

        {{-- Main Content --}}
        <div class="max-w-4xl mx-auto w-full space-y-4 sm:space-y-6">
            
            {{-- Ticket Info --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 md:p-6">
                    <p class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
                    
                    @if($ticket->order)
                    <div class="mt-5 p-4 bg-indigo-50 border border-indigo-200/60 rounded-xl flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-indigo-100 flex items-center justify-center shrink-0"><i class="fas fa-shopping-bag text-indigo-600"></i></div>
                            <div>
                                <p class="font-bold text-slate-900 text-sm">مرتبط بالطلب</p>
                                <p class="text-xs text-slate-600 font-mono mt-0.5">رقم الطلب: {{ $ticket->order->order_number }}</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Replies --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-comments text-white text-xs"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الردود</h2>
                </div>
                
                <div class="p-4 sm:p-5 space-y-4 bg-slate-50/50">
                    @forelse($ticket->replies as $reply)
                        @if($reply->is_internal_note && !auth()->user()->isAdmin())
                            @continue
                        @endif
                        <div class="bg-white rounded-xl border border-slate-200/70 p-4 shadow-sm">
                            <div class="flex items-center gap-2 mb-2 flex-wrap">
                                <div class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center shrink-0"><i class="fas fa-user text-slate-400 text-[10px]"></i></div>
                                <span class="font-bold text-slate-800 text-sm">{{ $reply->user->full_name }}</span>
                                <span class="text-[10px] text-slate-400">{{ $reply->created_at->diffForHumans() }}</span>
                                @if($reply->is_internal_note)
                                    <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 bg-amber-100 text-amber-700 border border-amber-200/60 rounded-full font-bold">
                                        <i class="fas fa-lock text-[8px]"></i> ملاحظة داخلية
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $reply->content }}</p>
                        </div>
                    @empty
                        <div class="text-center py-6 text-slate-500 text-sm">لا توجد ردود بعد</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection