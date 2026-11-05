@extends('layouts.app')
@section('title', 'جميع التذاكر')
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-ticket-alt text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">جميع التذاكر</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>عرض وإدارة كل تذاكر الدعم</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gradient-to-l from-slate-50 via-white to-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الرقم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الموضوع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">القسم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الأولوية</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المعين</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($tickets as $ticket)
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-[11px] bg-slate-100 px-2 py-1 rounded text-slate-700 font-bold">
                                    {{ $ticket->ticket_number }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900 text-sm truncate max-w-xs">{{ $ticket->subject }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 border border-slate-200/70 text-slate-700 rounded-full text-[11px] font-bold">
                                    {{ $ticket->department }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($ticket->priority === 'urgent') bg-rose-100 text-rose-700
                                    @elseif($ticket->priority === 'high') bg-orange-100 text-orange-700
                                    @elseif($ticket->priority === 'medium') bg-amber-100 text-amber-700
                                    @else bg-emerald-100 text-emerald-700 @endif">
                                    {{ $ticket->priority }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($ticket->status === 'open') bg-cyan-100 text-cyan-700
                                    @elseif($ticket->status === 'in_progress') bg-amber-100 text-amber-700
                                    @elseif($ticket->status === 'waiting_customer') bg-violet-100 text-violet-700
                                    @elseif($ticket->status === 'resolved') bg-emerald-100 text-emerald-700
                                    @elseif($ticket->status === 'closed') bg-slate-100 text-slate-600
                                    @elseif($ticket->status === 'escalated') bg-rose-100 text-rose-700
                                    @endif">
                                    {{ $ticket->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm text-slate-700">{{ $ticket->assignedAgent?->full_name ?? '—' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <a href="{{ route('support.tickets.show', $ticket) }}"
                                   class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-[11px] rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-eye text-[10px]"></i>
                                    <span>عرض</span>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($tickets as $ticket)
                <a href="{{ route('support.tickets.show', $ticket) }}" class="block p-3.5 sm:p-4 hover:bg-slate-50/70 transition-colors">
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <span class="font-mono text-[10px] bg-slate-100 px-2 py-0.5 rounded text-slate-700 font-bold">
                            {{ $ticket->ticket_number }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold
                            @if($ticket->status === 'open') bg-cyan-100 text-cyan-700
                            @elseif($ticket->status === 'in_progress') bg-amber-100 text-amber-700
                            @elseif($ticket->status === 'waiting_customer') bg-violet-100 text-violet-700
                            @elseif($ticket->status === 'resolved') bg-emerald-100 text-emerald-700
                            @elseif($ticket->status === 'closed') bg-slate-100 text-slate-600
                            @elseif($ticket->status === 'escalated') bg-rose-100 text-rose-700
                            @endif">
                            {{ $ticket->status }}
                        </span>
                    </div>
                    <p class="font-bold text-slate-900 text-xs sm:text-sm mb-2">{{ $ticket->subject }}</p>
                    <div class="flex flex-wrap items-center gap-1.5 text-[10px] sm:text-[11px]">
                        <span class="inline-flex items-center px-2 py-0.5 bg-slate-100 border border-slate-200/70 text-slate-700 rounded-full font-bold">{{ $ticket->department }}</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold
                            @if($ticket->priority === 'urgent') bg-rose-100 text-rose-700
                            @elseif($ticket->priority === 'high') bg-orange-100 text-orange-700
                            @elseif($ticket->priority === 'medium') bg-amber-100 text-amber-700
                            @else bg-emerald-100 text-emerald-700 @endif">{{ $ticket->priority }}</span>
                        @if($ticket->assignedAgent?->full_name)
                        <span class="text-slate-500"><i class="fas fa-user text-[9px]"></i> {{ $ticket->assignedAgent->full_name }}</span>
                        @endif
                    </div>
                </a>
                @endforeach
            </div>
        </div>

        @if($tickets->hasPages())
        <div class="mt-4">{{ $tickets->links() }}</div>
        @endif

    </div>
</div>
@endsection