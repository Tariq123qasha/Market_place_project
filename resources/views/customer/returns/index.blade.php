@extends('layouts.app')

@section('title', 'طلبات الإرجاع')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-6xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif
        @if(session('info'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-cyan-50 to-blue-50 border border-cyan-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-cyan-900">{{ session('info') }}</p>
            </div>
        </div>
        @endif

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
                            <i class="fas fa-undo-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلبات الإرجاع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>تتبع وإدارة جميع طلبات الإرجاع والاستبدال</span>
                        </p>
                    </div>
                </div>

                <a href="{{ route('orders.index') }}"
                   class="shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white border border-white/20 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all">
                    <i class="fas fa-list-alt text-[10px]"></i>
                    <span>طلباتي</span>
                </a>
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- Total --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">إجمالي الطلبات</span>
                    <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center">
                        <i class="fas fa-list-alt text-slate-600 text-[10px]"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['total'] }}</p>
            </div>

            {{-- Pending (Gradient) --}}
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-lg shadow-amber-500/30 p-4 sm:p-5 text-white">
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

            {{-- Completed --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">مكتملة</span>
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center">
                        <i class="fas fa-check-circle text-emerald-600 text-[10px]"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['completed'] }}</p>
            </div>

            {{-- Rejected --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">مرفوضة</span>
                    <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center">
                        <i class="fas fa-times text-rose-600 text-[10px]"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['rejected'] }}</p>
            </div>
        </div>

        {{-- Filters --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" action="{{ route('customer.returns.index') }}">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-2">
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}"
                                   placeholder="ابحث برقم الإرجاع أو اسم المنتج..."
                                   class="w-full min-h-[44px] ps-10 pe-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                            <i class="fas fa-search absolute start-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        </div>
                    </div>

                    <select name="status"
                            class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <option value="">كل الحالات</option>
                        <option value="pending_review"    @selected(request('status') == 'pending_review')>قيد المراجعة</option>
                        <option value="awaiting_return"   @selected(request('status') == 'awaiting_return')>بانتظار الإرجاع</option>
                        <option value="item_shipped_back" @selected(request('status') == 'item_shipped_back')>تم الشحن</option>
                        <option value="inspecting"        @selected(request('status') == 'inspecting')>قيد الفحص</option>
                        <option value="refunded"          @selected(request('status') == 'refunded')>تم الاسترداد</option>
                        <option value="replaced"          @selected(request('status') == 'replaced')>تم الاستبدال</option>
                        <option value="rejected"          @selected(request('status') == 'rejected')>مرفوض</option>
                        <option value="cancelled"         @selected(request('status') == 'cancelled')>ملغي</option>
                    </select>

                    <div class="flex gap-2">
                        <button type="submit"
                                class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                            <i class="fas fa-filter text-xs"></i>
                            تصفية
                        </button>
                        @if(request()->hasAny(['search', 'status']))
                            <a href="{{ route('customer.returns.index') }}"
                               class="min-h-[44px] px-3 inline-flex items-center justify-center bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-xl text-sm font-bold active:scale-95 transition-all"
                               title="مسح الفلاتر">
                                <i class="fas fa-times text-xs"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        {{-- Returns List --}}
        @if($returns->count() > 0)
            <div class="space-y-3">
                @foreach($returns as $return)
                    @php
                        $progressSteps = [
                            'pending_review'    => 1,
                            'awaiting_return'   => 2,
                            'item_shipped_back' => 3,
                            'item_received'     => 4,
                            'inspecting'        => 4,
                            'approved'          => 5,
                            'refunded'          => 6,
                            'replaced'          => 6,
                            'completed'         => 6,
                            'rejected'          => -1,
                            'cancelled'         => -1,
                            'escalated'         => 5,
                        ];
                        $currentStep = $progressSteps[$return->status] ?? 1;
                        $isTerminal = in_array($return->status, ['refunded', 'replaced', 'completed', 'rejected', 'cancelled']);
                        $isRejectedOrCancelled = in_array($return->status, ['rejected', 'cancelled']);

                        $typeConfig = match($return->request_type) {
                            'replacement' => ['icon' => '🔄', 'label' => 'استبدال', 'bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'border' => 'border-purple-200'],
                            'refund_only' => ['icon' => '💰', 'label' => 'استرداد', 'bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-200'],
                            default       => ['icon' => '📦', 'label' => 'إرجاع', 'bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'border-blue-200'],
                        };

                        $nextAction = match($return->status) {
                            'pending_review'    => ['label' => 'بانتظار مراجعة الفرع', 'color' => 'text-amber-600', 'icon' => 'clock'],
                            'awaiting_return'   => ['label' => 'يجب شحن المنتج', 'color' => 'text-blue-600', 'icon' => 'truck'],
                            'item_shipped_back' => ['label' => 'بمجرد وصول المنتج', 'color' => 'text-indigo-600', 'icon' => 'inbox'],
                            'item_received'     => ['label' => 'قيد فحص المنتج', 'color' => 'text-purple-600', 'icon' => 'search'],
                            'inspecting'        => ['label' => 'قيد فحص المنتج', 'color' => 'text-purple-600', 'icon' => 'search'],
                            'refunded'          => ['label' => 'تم الاسترداد بنجاح', 'color' => 'text-emerald-600', 'icon' => 'check'],
                            'replaced'          => ['label' => 'تم الاستبدال', 'color' => 'text-emerald-600', 'icon' => 'check'],
                            'completed'         => ['label' => 'مكتمل', 'color' => 'text-emerald-600', 'icon' => 'check'],
                            'rejected'          => ['label' => 'تم الرفض', 'color' => 'text-rose-600', 'icon' => 'x'],
                            'cancelled'         => ['label' => 'ملغي', 'color' => 'text-slate-600', 'icon' => 'x'],
                            'escalated'         => ['label' => 'مُصعَّد للإدارة', 'color' => 'text-orange-600', 'icon' => 'alert'],
                            default             => ['label' => $return->status, 'color' => 'text-slate-600', 'icon' => 'clock'],
                        };
                    @endphp

                    <a href="{{ route('customer.returns.show', $return) }}"
                       class="block bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:shadow-indigo-500/5 hover:border-indigo-200 transition-all group overflow-hidden">
                        <div class="p-4 sm:p-5">
                            {{-- Top Row --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3 mb-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-[10px] bg-slate-100 px-2 py-0.5 rounded text-slate-600 font-bold">{{ $return->return_number }}</span>
                                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-xs px-2 py-0.5 rounded-full {{ $typeConfig['bg'] }} {{ $typeConfig['text'] }} border {{ $typeConfig['border'] }} font-bold">
                                        <span>{{ $typeConfig['icon'] }}</span>
                                        <span>{{ $typeConfig['label'] }}</span>
                                    </span>
                                </div>
                                @include('customer.returns.partials.status-badge', ['status' => $return->status])
                            </div>

                            {{-- Product Row --}}
                            <div class="flex items-start gap-3 sm:gap-4">
                                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden border border-slate-200">
                                    @if($return->product?->images?->isNotEmpty())
                                        <img src="{{ $return->product->images->first()->medium_url ?? $return->product->images->first()->original_url }}"
                                             class="w-full h-full object-cover" alt="{{ $return->product->name }}">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center">
                                            <i class="fas fa-image text-slate-400 text-xl"></i>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <h3 class="font-bold text-slate-900 text-sm truncate group-hover:text-indigo-600 transition-colors">{{ $return->product->name ?? '—' }}</h3>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2 text-[11px] text-slate-500 font-bold">
                                        <span class="flex items-center gap-1"><i class="fas fa-store text-[9px]"></i> {{ $return->branch->store->name ?? $return->branch->user->full_name }}</span>
                                        <span class="flex items-center gap-1"><i class="fas fa-cube text-[9px]"></i> {{ $return->quantity }} قطعة</span>
                                        <span class="flex items-center gap-1"><i class="fas fa-clock text-[9px]"></i> {{ $return->created_at->locale('ar')->diffForHumans() }}</span>
                                    </div>
                                    @if($return->reason)
                                        <p class="text-[10px] sm:text-xs text-slate-500 mt-2 line-clamp-1">
                                            <span class="font-bold text-slate-600">السبب:</span> {{ $return->reason->reason_ar }}
                                        </p>
                                    @endif
                                </div>

                                <div class="text-end flex-shrink-0 hidden sm:block">
                                    @if($return->request_type !== 'replacement')
                                        <p class="text-base sm:text-lg font-bold text-slate-900 tabular-nums">
                                            {{ number_format($return->refund_amount, 2) }}
                                            <span class="text-[10px] font-normal text-slate-500">ر.س</span>
                                        </p>
                                        <p class="text-[10px] text-slate-500 font-bold mt-0.5">مبلغ الاسترداد</p>
                                    @else
                                        @php $priceDiff = (float) ($return->replacement_price_difference ?? 0); @endphp
                                        @if(abs($priceDiff) > 0.01)
                                            <p class="text-xs sm:text-sm font-bold tabular-nums {{ $priceDiff > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                                {{ $priceDiff > 0 ? '+' : '' }}{{ number_format($priceDiff, 2) }} ر.س
                                            </p>
                                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">فرق السعر</p>
                                        @else
                                            <p class="text-xs font-bold text-slate-700">استبدال مباشر</p>
                                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">بدون فرق</p>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            {{-- Progress Bar --}}
                            @if(!$isRejectedOrCancelled && !$isTerminal)
                                <div class="mt-4 pt-4 border-t border-slate-100">
                                    <div class="flex items-center gap-1">
                                        @php $steps = ['مراجعة', 'شحن', 'استلام', 'فحص', 'معالجة']; @endphp
                                        @foreach($steps as $index => $stepLabel)
                                            @php
                                                $stepNum = $index + 1;
                                                $isCompleted = $currentStep > $stepNum;
                                                $isCurrent = $currentStep === $stepNum;
                                            @endphp
                                            <div class="flex-1 flex items-center gap-1">
                                                <div class="flex-shrink-0 w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold
                                                            @if($isCompleted) bg-emerald-500 text-white
                                                            @elseif($isCurrent) bg-indigo-500 text-white ring-4 ring-indigo-100
                                                            @else bg-slate-200 text-slate-500
                                                            @endif">
                                                    @if($isCompleted)
                                                        <i class="fas fa-check text-[8px]"></i>
                                                    @else
                                                        {{ $stepNum }}
                                                    @endif
                                                </div>
                                                <span class="text-[10px] hidden sm:inline whitespace-nowrap font-bold
                                                             @if($isCompleted) text-emerald-600
                                                             @elseif($isCurrent) text-indigo-600
                                                             @else text-slate-400
                                                             @endif">
                                                    {{ $stepLabel }}
                                                </span>
                                                @if(!$loop->last)
                                                    <div class="flex-1 h-0.5 rounded-full
                                                                @if($isCompleted) bg-emerald-500
                                                                @else bg-slate-200
                                                                @endif"></div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Next Action --}}
                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-[10px] sm:text-xs {{ $nextAction['color'] }} min-w-0">
                                    <i class="fas text-xs
                                        @switch($nextAction['icon'])
                                            @case('clock') fa-clock @break
                                            @case('truck') fa-truck @break
                                            @case('inbox') fa-inbox @break
                                            @case('search') fa-search @break
                                            @case('check') fa-check-circle @break
                                            @case('x') fa-times-circle @break
                                            @case('alert') fa-exclamation-triangle @break
                                        @endswitch"></i>
                                    <span class="font-bold truncate">{{ $nextAction['label'] }}</span>
                                    @if($return->status === 'awaiting_return' && $return->customer_return_deadline)
                                        <span class="text-slate-400 hidden sm:inline">•</span>
                                        <span class="text-slate-500 hidden sm:inline whitespace-nowrap">
                                            حتى {{ $return->customer_return_deadline->locale('ar')->translatedFormat('d M Y') }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1 text-[10px] sm:text-xs text-indigo-600 font-bold group-hover:gap-2 transition-all shrink-0">
                                    <span>التفاصيل</span>
                                    <i class="fas fa-chevron-left rtl:rotate-180 text-[9px]"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            @if($returns->hasPages())
                <div class="mt-6">{{ $returns->withQueryString()->links() }}</div>
            @endif
        @else
            {{-- Empty State --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
                <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-box-open text-indigo-400 text-3xl"></i>
                </div>
                @if(request()->hasAny(['search', 'status']))
                    <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد نتائج مطابقة</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mb-5 max-w-md mx-auto">جرب تعديل الفلاتر أو استخدام كلمات بحث مختلفة.</p>
                    <a href="{{ route('customer.returns.index') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs sm:text-sm rounded-xl transition-all">
                        <i class="fas fa-times text-xs"></i> مسح الفلاتر
                    </a>
                @else
                    <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد طلبات إرجاع بعد</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mb-5 max-w-md mx-auto">يمكنك تقديم طلب إرجاع من صفحة تفاصيل الطلب إذا كان لديك منتج يستحق الإرجاع.</p>
                    <a href="{{ route('orders.index') }}"
                       class="inline-flex items-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-br from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-list-alt"></i> عرض طلباتي
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection