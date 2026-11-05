@extends('layouts.app')
@section('title', 'تذاكر الدعم')
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-ticket-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تذاكر الدعم</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">تابع استفساراتك وشكاويك مع فريق الدعم</p>
                    </div>
                </div>

                <a href="{{ route('tickets.create') }}"
                   class="shrink-0 inline-flex items-center justify-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/15 hover:bg-white/25 text-white border border-white/20 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span>تذكرة جديدة</span>
                </a>
            </div>
        </div>

        {{-- Flash --}}
        @if (session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif
        @if (session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- Filters --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-2">الحالة</label>
                    <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <option value="">كل الحالات</option>
                        <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>مفتوحة</option>
                        <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>قيد المعالجة</option>
                        <option value="waiting_customer" {{ request('status') == 'waiting_customer' ? 'selected' : '' }}>بانتظارك</option>
                        <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>محلولة</option>
                        <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>مغلقة</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-2">الأولوية</label>
                    <select name="priority" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <option value="">كل الأولويات</option>
                        <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>منخفضة</option>
                        <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>متوسطة</option>
                        <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>عالية</option>
                        <option value="urgent" {{ request('priority') == 'urgent' ? 'selected' : '' }}>عاجلة</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-2">القسم</label>
                    <select name="department" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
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
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-2">بحث</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="رقم التذكرة أو الموضوع"
                               class="w-full min-h-[44px] ps-10 pe-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    </div>
                </div>
                <div class="md:col-span-4">
                    <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter text-xs"></i>
                        تصفية
                    </button>
                </div>
            </form>
        </div>

        {{-- Tickets List --}}
        <div class="space-y-3">
            @forelse($tickets as $ticket)
            <a href="{{ route('tickets.show', $ticket) }}"
               class="block bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-500/5 transition-all duration-200 p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-ticket-alt text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $ticket->subject }}</p>
                            <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 tabular-nums">
                                <span class="font-mono">{{ $ticket->ticket_number }}</span> • {{ $ticket->created_at->format('Y-m-d') }}
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 sm:gap-2">
                        <span class="px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold
                            @if($ticket->status === 'open') bg-cyan-100 text-cyan-700
                            @elseif($ticket->status === 'in_progress') bg-amber-100 text-amber-700
                            @elseif($ticket->status === 'waiting_customer') bg-violet-100 text-violet-700
                            @elseif($ticket->status === 'resolved') bg-emerald-100 text-emerald-700
                            @elseif($ticket->status === 'closed') bg-slate-100 text-slate-600
                            @elseif($ticket->status === 'escalated') bg-rose-100 text-rose-700
                            @endif">{{ $ticket->status }}</span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold
                            @if($ticket->priority === 'urgent') bg-rose-100 text-rose-700
                            @elseif($ticket->priority === 'high') bg-orange-100 text-orange-700
                            @elseif($ticket->priority === 'medium') bg-amber-100 text-amber-700
                            @else bg-emerald-100 text-emerald-700 @endif">{{ $ticket->priority }}</span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200/70">{{ $ticket->department }}</span>
                    </div>
                </div>
            </a>
            @empty
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
                <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-headset text-indigo-400 text-3xl"></i>
                </div>
                <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد تذاكر</h3>
                <p class="text-slate-500 text-xs mb-5">لم تقم بإنشاء أي تذاكر دعم بعد</p>
                <a href="{{ route('tickets.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-plus text-xs"></i>
                    إنشاء تذكرة
                </a>
            </div>
            @endforelse
        </div>

        @if($tickets->hasPages())
        <div class="mt-6">{{ $tickets->links() }}</div>
        @endif

    </div>
</div>
@endsection