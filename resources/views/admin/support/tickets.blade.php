@extends('layouts.app')
@section('title', 'جميع التذاكر - المشرف')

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
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">جميع التذاكر</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة ومراقبة جميع تذاكر الدعم</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.support.dashboard') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة للوحة
                </a>
            </div>
        </div>

        {{-- Stats --}}
        @php
            $totalTickets = \App\Models\SupportTicket::count();
            $openTickets = \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress', 'waiting_customer', 'waiting_branch'])->count();
            $closedTickets = \App\Models\SupportTicket::whereIn('status', ['resolved', 'closed'])->count();
            $urgentTickets = \App\Models\SupportTicket::where('priority', 'urgent')->count();
        @endphp

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-indigo-100 flex items-center justify-center"><i class="fas fa-ticket-alt text-indigo-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">الإجمالي</span></div>
                <p class="text-xl font-bold text-slate-900 tabular-nums">{{ $totalTickets }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-sky-100 flex items-center justify-center"><i class="fas fa-folder-open text-sky-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">مفتوحة</span></div>
                <p class="text-xl font-bold text-sky-600 tabular-nums">{{ $openTickets }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-check-circle text-emerald-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">محلولة/مغلقة</span></div>
                <p class="text-xl font-bold text-emerald-600 tabular-nums">{{ $closedTickets }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-rose-100 flex items-center justify-center"><i class="fas fa-exclamation-triangle text-rose-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">عاجلة</span></div>
                <p class="text-xl font-bold text-rose-600 tabular-nums">{{ $urgentTickets }}</p>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 items-end">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
                    <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل الحالات</option>
                        <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>مفتوحة</option>
                        <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>قيد المعالجة</option>
                        <option value="waiting_customer" {{ request('status') == 'waiting_customer' ? 'selected' : '' }}>بانتظار العميل</option>
                        <option value="waiting_branch" {{ request('status') == 'waiting_branch' ? 'selected' : '' }}>بانتظار الفرع</option>
                        <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>محلولة</option>
                        <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>مغلقة</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الأولوية</label>
                    <select name="priority" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل الأولويات</option>
                        <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>منخفضة</option>
                        <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>متوسطة</option>
                        <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>عالية</option>
                        <option value="urgent" {{ request('priority') == 'urgent' ? 'selected' : '' }}>عاجلة</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">القسم</label>
                    <select name="department" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل الأقسام</option>
                        <option value="orders" {{ request('department') == 'orders' ? 'selected' : '' }}>الطلبات</option>
                        <option value="payments" {{ request('department') == 'payments' ? 'selected' : '' }}>المدفوعات</option>
                        <option value="shipping" {{ request('department') == 'shipping' ? 'selected' : '' }}>الشحن</option>
                        <option value="products" {{ request('department') == 'products' ? 'selected' : '' }}>المنتجات</option>
                        <option value="technical" {{ request('department') == 'technical' ? 'selected' : '' }}>تقني</option>
                        <option value="general" {{ request('department') == 'general' ? 'selected' : '' }}>عام</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">بحث</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="رقم التذكرة أو الموضوع"
                           class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                </div>
                <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-search me-1.5 text-xs"></i> تصفية
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الرقم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المستخدم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الموضوع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">القسم</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الأولوية</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tickets as $ticket)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg">{{ $ticket->ticket_number }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-bold text-slate-900 text-sm truncate">{{ $ticket->user->full_name ?? '—' }}</span>
                                    @if($ticket->user_type === 'branch')
                                        <span class="shrink-0 px-1.5 py-0.5 bg-violet-100 text-violet-700 rounded text-[9px] font-bold">فرع</span>
                                    @else
                                        <span class="shrink-0 px-1.5 py-0.5 bg-cyan-100 text-cyan-700 rounded text-[9px] font-bold">عميل</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm text-slate-700 line-clamp-1 max-w-[250px]">{{ $ticket->subject }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-xs text-slate-600 font-medium">{{ $ticket->department }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($ticket->priority === 'urgent') bg-rose-100 text-rose-700
                                    @elseif($ticket->priority === 'high') bg-orange-100 text-orange-700
                                    @elseif($ticket->priority === 'medium') bg-amber-100 text-amber-700
                                    @else bg-emerald-100 text-emerald-700 @endif">
                                    {{ $ticket->priority }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($ticket->status === 'open') bg-sky-100 text-sky-700
                                    @elseif($ticket->status === 'in_progress') bg-amber-100 text-amber-700
                                    @elseif($ticket->status === 'waiting_customer') bg-violet-100 text-violet-700
                                    @elseif($ticket->status === 'waiting_branch') bg-indigo-100 text-indigo-700
                                    @elseif($ticket->status === 'resolved') bg-emerald-100 text-emerald-700
                                    @elseif($ticket->status === 'closed') bg-slate-100 text-slate-600
                                    @elseif($ticket->status === 'escalated') bg-rose-100 text-rose-700
                                    @endif">
                                    {{ $ticket->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <a href="{{ route('admin.support.tickets.show', $ticket) ?? route('support.tickets.show', $ticket) }}"
                                   class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-eye text-[10px]"></i> عرض
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-ticket-alt text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد تذاكر مطابقة</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($tickets as $ticket)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded inline-block mb-1">{{ $ticket->ticket_number }}</span>
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $ticket->subject }}</p>
                            <div class="flex items-center gap-1.5 mt-1">
                                <p class="text-[11px] text-slate-500 truncate">{{ $ticket->user->full_name ?? '—' }}</p>
                                @if($ticket->user_type === 'branch')
                                    <span class="px-1.5 py-0.5 bg-violet-100 text-violet-700 rounded text-[9px] font-bold">فرع</span>
                                @else
                                    <span class="px-1.5 py-0.5 bg-cyan-100 text-cyan-700 rounded text-[9px] font-bold">عميل</span>
                                @endif
                            </div>
                        </div>
                        <div class="shrink-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold
                                @if($ticket->status === 'open') bg-sky-100 text-sky-700
                                @elseif($ticket->status === 'in_progress') bg-amber-100 text-amber-700
                                @elseif($ticket->status === 'waiting_customer') bg-violet-100 text-violet-700
                                @elseif($ticket->status === 'waiting_branch') bg-indigo-100 text-indigo-700
                                @elseif($ticket->status === 'resolved') bg-emerald-100 text-emerald-700
                                @elseif($ticket->status === 'closed') bg-slate-100 text-slate-600
                                @elseif($ticket->status === 'escalated') bg-rose-100 text-rose-700
                                @endif">
                                {{ $ticket->status }}
                            </span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">القسم</p>
                            <p class="font-bold text-slate-800 text-xs">{{ $ticket->department }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">الأولوية</p>
                            <p class="font-bold text-xs
                                @if($ticket->priority === 'urgent') text-rose-700
                                @elseif($ticket->priority === 'high') text-orange-700
                                @elseif($ticket->priority === 'medium') text-amber-700
                                @else text-emerald-700 @endif">
                                {{ $ticket->priority }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('admin.support.tickets.show', $ticket) ?? route('support.tickets.show', $ticket) }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i> عرض التذكرة
                    </a>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-ticket-alt text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد تذاكر مطابقة</p>
                </div>
                @endforelse
            </div>

            @if($tickets->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $tickets->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection