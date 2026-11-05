@extends('layouts.app')

@section('title', 'طلبات الإرجاع — لوحة الفرع')

@section('content')
@php
    $branchId = auth()->user()->branch->id ?? null;

    if ($branchId && !isset($stats)) {
        $stats = [
            'pending'  => \App\Models\ReturnRequest::where('branch_id', $branchId)
                ->whereIn('status', [
                    'pending_review', 'awaiting_return',
                    'item_shipped_back', 'item_received', 'inspecting',
                ])->count(),

            'refunded' => \App\Models\ReturnRequest::where('branch_id', $branchId)
                ->where('status', 'refunded')->count(),

            'replaced' => \App\Models\ReturnRequest::where('branch_id', $branchId)
                ->where('status', 'replaced')->count(),

            'rejected' => \App\Models\ReturnRequest::where('branch_id', $branchId)
                ->where('status', 'rejected')->count(),
        ];
    }

    if ($branchId && !isset($urgentCount)) {
        $urgentCount = \App\Models\ReturnRequest::where('branch_id', $branchId)
            ->where('status', 'pending_review')
            ->whereNotNull('branch_response_deadline')
            ->where('branch_response_deadline', '<=', now()->addHours(12))
            ->where('branch_response_deadline', '>', now())
            ->count();
    }

    $stats = $stats ?? ['pending' => 0, 'refunded' => 0, 'replaced' => 0, 'rejected' => 0];
    $urgentCount = $urgentCount ?? 0;
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Flash --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-undo-alt text-white text-base sm:text-xl"></i></div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلبات الإرجاع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2"><i class="fas fa-info-circle text-[9px]"></i> <span>إدارة طلبات الإرجاع والاستبدال</span></p>
                    </div>
                </div>

                @if(($urgentCount ?? 0) > 0)
                <a href="{{ route('branch.returns.index', ['urgency' => 'urgent']) }}"
                   class="shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all animate-pulse">
                    <i class="fas fa-exclamation-triangle text-xs"></i>
                    <span>{{ $urgentCount ?? 0 }} طلب عاجل</span>
                </a>
                @endif
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-lg shadow-amber-500/30 p-4 sm:p-5">
                <div class="absolute -top-8 -end-8 w-24 h-24 bg-white/10 rounded-full blur-xl"></div>
                <div class="relative">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] text-amber-100 font-bold">قيد المعالجة</span>
                        <i class="fas fa-clock text-amber-100 text-xs"></i>
                    </div>
                    <p class="text-2xl sm:text-3xl font-bold tabular-nums">{{ $stats['pending'] }}</p>
                    <p class="text-[10px] text-amber-100 font-bold mt-0.5">تحتاج متابعة</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">مسترد</span>
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-coins text-emerald-600 text-[10px]"></i></div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['refunded'] }}</p>
                <p class="text-[10px] text-slate-500 font-bold mt-0.5">تم استرداد المبلغ</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">مستبدل</span>
                    <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fas fa-exchange-alt text-purple-600 text-[10px]"></i></div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['replaced'] }}</p>
                <p class="text-[10px] text-slate-500 font-bold mt-0.5">تم استبدال المنتج</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">مرفوض</span>
                    <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center"><i class="fas fa-times text-rose-600 text-[10px]"></i></div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['rejected'] }}</p>
                <p class="text-[10px] text-slate-500 font-bold mt-0.5">تم رفض الطلب</p>
            </div>
        </div>

        {{-- Filters --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" action="{{ route('branch.returns.index') }}" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-2">
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث برقم الإرجاع، المنتج، أو العميل..."
                                   class="w-full min-h-[44px] ps-10 pe-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                            <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        </div>
                    </div>
                    <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                        <option value="">كل الحالات</option>
                        <option value="pending_review"    @selected(request('status') == 'pending_review')>قيد المراجعة</option>
                        <option value="awaiting_return"   @selected(request('status') == 'awaiting_return')>بانتظار الإرجاع</option>
                        <option value="item_shipped_back" @selected(request('status') == 'item_shipped_back')>تم الشحن</option>
                        <option value="item_received"     @selected(request('status') == 'item_received')>تم الاستلام</option>
                        <option value="inspecting"        @selected(request('status') == 'inspecting')>قيد الفحص</option>
                        <option value="refunded"          @selected(request('status') == 'refunded')>مسترد</option>
                        <option value="replaced"          @selected(request('status') == 'replaced')>مستبدل</option>
                        <option value="rejected"          @selected(request('status') == 'rejected')>مرفوض</option>
                        <option value="cancelled"         @selected(request('status') == 'cancelled')>ملغي</option>
                        <option value="escalated"         @selected(request('status') == 'escalated')>مُصعَّد</option>
                        <option value="completed"         @selected(request('status') == 'completed')>مكتمل</option>
                    </select>
                    <select name="type" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                        <option value="">كل الأنواع</option>
                        <option value="return"       @selected(request('type') == 'return')>إرجاع</option>
                        <option value="replacement"  @selected(request('type') == 'replacement')>استبدال</option>
                        <option value="refund_only"  @selected(request('type') == 'refund_only')>استرداد فقط</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" dir="ltr" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" dir="ltr" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    <button type="submit" class="min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                    </button>
                    @if(request()->hasAny(['search', 'status', 'type', 'date_from', 'date_to']))
                    <a href="{{ route('branch.returns.index') }}" class="min-h-[44px] px-4 py-2 bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-xl text-sm font-bold active:scale-95 transition-all inline-flex items-center justify-center">
                        <i class="fas fa-times me-1.5 text-xs"></i> مسح
                    </a>
                    @endif
                </div>

                @if(request()->hasAny(['search', 'status', 'type', 'date_from', 'date_to']))
                <div class="flex items-center gap-2 flex-wrap pt-3 border-t border-slate-100">
                    <span class="text-[11px] text-slate-500 font-bold">الفلاتر النشطة:</span>
                    @if(request('search'))<span class="inline-flex items-center gap-1 text-[11px] bg-slate-100 text-slate-700 px-2.5 py-1 rounded-full font-bold"><i class="fas fa-search text-[9px]"></i> "{{ request('search') }}"</span>@endif
                    @if(request('status'))<span class="inline-flex items-center gap-1 text-[11px] bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full font-bold"><i class="fas fa-circle text-[8px]"></i> {{ request('status') }}</span>@endif
                    @if(request('type'))<span class="inline-flex items-center gap-1 text-[11px] bg-purple-100 text-purple-700 px-2.5 py-1 rounded-full font-bold"><i class="fas fa-tag text-[9px]"></i> {{ request('type') }}</span>@endif
                    @if(request('date_from') || request('date_to'))<span class="inline-flex items-center gap-1 text-[11px] bg-sky-100 text-sky-700 px-2.5 py-1 rounded-full font-bold"><i class="fas fa-calendar text-[9px]"></i> {{ request('date_from') ?? '—' }} → {{ request('date_to') ?? '—' }}</span>@endif
                </div>
                @endif
            </form>
        </div>

        {{-- Returns List --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0"><i class="fas fa-list-ul text-white text-[10px]"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">قائمة الطلبات</h2>
                </div>
                <span class="text-[11px] text-slate-500 font-bold tabular-nums">{{ $returns->total() }} طلب</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($returns as $return)
                    @php
                        $isUrgent = $return->status === 'pending_review'
                            && $return->branch_response_deadline
                            && $return->branch_response_deadline->diffInHours(now()) <= 12
                            && $return->branch_response_deadline->isFuture();

                        $isOverdue = $return->status === 'pending_review'
                            && $return->branch_response_deadline
                            && $return->branch_response_deadline->isPast();

                        $typeConfig = match($return->request_type) {
                            'replacement' => ['icon' => '🔄', 'label' => 'استبدال', 'bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'border' => 'border-purple-200'],
                            'refund_only' => ['icon' => '💰', 'label' => 'استرداد فقط', 'bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-200'],
                            default       => ['icon' => '📦', 'label' => 'إرجاع', 'bg' => 'bg-sky-50', 'text' => 'text-sky-700', 'border' => 'border-sky-200'],
                        };
                    @endphp

                    <div class="relative">
                        @if($isOverdue)
                            <div class="absolute top-0 start-0 bottom-0 w-1 bg-rose-500"></div>
                        @elseif($isUrgent)
                            <div class="absolute top-0 start-0 bottom-0 w-1 bg-amber-500 animate-pulse"></div>
                        @endif

                        <a href="{{ route('branch.returns.show', $return) }}"
                           @class([
                               'block p-4 sm:p-5 hover:bg-slate-50/70 transition-colors group',
                               'ps-6' => $isOverdue || $isUrgent,
                           ])>

                            <div class="flex flex-col sm:flex-row sm:items-start gap-3 sm:gap-4">
                                {{-- Image --}}
                                <div class="w-20 h-20 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden border border-slate-200 relative">
                                    @if($return->product?->images?->isNotEmpty())
                                        <img src="{{ $return->product->images->first()->medium_url ?? $return->product->images->first()->original_url }}"
                                             class="w-full h-full object-cover"
                                             alt="{{ $return->product->name }}"
                                             decoding="async"
                                             onerror="this.onerror=null;this.style.display='none';">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center">
                                            <i class="fas fa-image text-slate-400 text-xl"></i>
                                        </div>
                                    @endif
                                    <div class="absolute top-1 end-1 text-[10px] px-1.5 py-0.5 rounded-full {{ $typeConfig['bg'] }} {{ $typeConfig['text'] }} border {{ $typeConfig['border'] }} font-bold">{{ $typeConfig['icon'] }}</div>
                                </div>

                                {{-- Info --}}
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap mb-2">
                                        <span class="font-mono text-[10px] bg-slate-100 px-2 py-0.5 rounded text-slate-600 font-bold">{{ $return->return_number }}</span>
                                        @include('branch.returns.partials.status-badge', ['status' => $return->status])
                                        @if($isOverdue)
                                            <span class="inline-flex items-center gap-1 text-[10px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full font-bold"><i class="fas fa-exclamation-triangle text-[8px]"></i> متأخر</span>
                                        @elseif($isUrgent)
                                            <span class="inline-flex items-center gap-1 text-[10px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-bold animate-pulse"><i class="fas fa-clock text-[8px]"></i> عاجل</span>
                                        @endif
                                    </div>

                                    <h3 class="font-bold text-slate-900 text-sm truncate">{{ $return->product->name ?? '—' }}</h3>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2 text-[11px] text-slate-500 font-bold">
                                        <span class="flex items-center gap-1"><i class="fas fa-user text-[9px]"></i> {{ $return->customer->user->full_name ?? '—' }}</span>
                                        <span class="flex items-center gap-1"><i class="fas fa-cube text-[9px]"></i> {{ $return->quantity }} قطعة</span>
                                        <span class="flex items-center gap-1"><i class="fas fa-clock text-[9px]"></i> {{ $return->created_at->locale('ar')->diffForHumans() }}</span>
                                        @if($return->branch_response_deadline && $return->status === 'pending_review')
                                        <span @class([
                                            'flex items-center gap-1',
                                            'text-rose-600' => $isOverdue,
                                            'text-amber-600' => $isUrgent && !$isOverdue,
                                        ])>
                                            <i class="fas fa-hourglass-half text-[9px]"></i>
                                            @if($isOverdue) متأخر {{ $return->branch_response_deadline->diffForHumans() }}
                                            @else يتبقى {{ $return->branch_response_deadline->diffForHumans(now(), true) }} @endif
                                        </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Amount --}}
                                <div class="flex sm:flex-col items-center sm:items-end gap-2 shrink-0">
                                    @if($return->request_type !== 'replacement')
                                    <div class="text-center sm:text-end">
                                        <p class="text-base sm:text-lg font-bold text-slate-900 tabular-nums">{{ number_format($return->refund_amount, 2) }} <span class="text-[10px] font-normal text-slate-500">ر.س</span></p>
                                        <p class="text-[10px] text-slate-500 font-bold">مبلغ الاسترداد</p>
                                    </div>
                                    @else
                                    @php $priceDiff = (float) ($return->replacement_price_difference ?? 0); @endphp
                                    <div class="text-center sm:text-end">
                                        @if(abs($priceDiff) > 0.01)
                                        <p @class([
                                            'text-xs sm:text-sm font-bold tabular-nums',
                                            'text-amber-600' => $priceDiff > 0,
                                            'text-emerald-600' => $priceDiff < 0,
                                        ])>{{ $priceDiff > 0 ? '+' : '' }}{{ number_format($priceDiff, 2) }} ر.س</p>
                                        <p class="text-[10px] text-slate-500 font-bold">فرق السعر</p>
                                        @else
                                        <p class="text-xs font-bold text-slate-700">استبدال مباشر</p>
                                        <p class="text-[10px] text-slate-500 font-bold">بدون فرق</p>
                                        @endif
                                    </div>
                                    @endif
                                    <div class="w-9 h-9 rounded-xl bg-slate-100 group-hover:bg-indigo-100 flex items-center justify-center transition-colors shrink-0">
                                        <i class="fas fa-chevron-left rtl:rotate-180 text-slate-400 group-hover:text-indigo-600 text-xs transition"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="p-8 sm:p-16 text-center">
                        <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-inbox text-indigo-400 text-3xl"></i>
                        </div>
                        @if(request()->hasAny(['search', 'status', 'type', 'date_from', 'date_to']))
                        <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد نتائج مطابقة</h3>
                        <p class="text-slate-500 text-xs mb-4">جرب تعديل الفلاتر أو البحث بكلمات مختلفة</p>
                        <a href="{{ route('branch.returns.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-all">
                            <i class="fas fa-times text-xs"></i> مسح الفلاتر
                        </a>
                        @else
                        <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد طلبات إرجاع بعد</h3>
                        <p class="text-slate-500 text-xs">ستظهر هنا طلبات الإرجاع والاستبدال من العملاء</p>
                        @endif
                    </div>
                @endforelse
            </div>

            @if($returns->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $returns->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection