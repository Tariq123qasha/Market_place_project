{{-- resources/views/orders/show.blade.php --}}
@extends('layouts.app')
@section('title', 'تفاصيل الطلب ' . $order->order_number)

@php
    /* ═══════════════════════════════════════════════════════════════
       المهمة النشطة (للشريط العلوي)
    ═══════════════════════════════════════════════════════════════ */
    $activeTask = $order->subOrders
        ->pluck('deliveryTask')
        ->filter()
        ->first(fn($t) => $t && !$t->status->isTerminal());

    /* ═══════════════════════════════════════════════════════════════
       التذكرة المفتوحة
    ═══════════════════════════════════════════════════════════════ */
    $hasOpenTicket = \App\Models\SupportTicket::where('order_id', $order->id)
        ->where('user_id', auth()->id())
        ->whereIn('status', ['open', 'in_progress', 'waiting_customer', 'escalated'])
        ->exists();

    /* ═══════════════════════════════════════════════════════════════
       خريطة المراحل
    ═══════════════════════════════════════════════════════════════ */
    $taskStepMap = [
        'pending_assignment'   => 1, 'offered_to_agent'     => 1,
        'assigned'             => 2, 'accepted'             => 2,
        'rejected'             => 1, 'expired_offer'        => 1,
        'heading_to_warehouse' => 3, 'at_warehouse'         => 3,
        'picked_up'            => 4, 'heading_to_customer'  => 4,
        'arrived_at_customer'  => 4, 'delivery_attempted'   => 4,
        'delivered'            => 5, 'failed'               => 4,
        'postponed'            => 4, 'returned_to_origin'   => 5,
        'cancelled'            => 0,
    ];

    $taskDescriptions = [
        'pending_assignment'   => 'جاري البحث عن مندوب متاح',
        'offered_to_agent'     => 'عرض الطلب على مندوب',
        'assigned'             => 'تم تعيين المندوب — بانتظار قبوله',
        'accepted'             => 'المندوب قبل طلبك وسيبدأ قريباً',
        'rejected'             => 'المندوب رفض — جاري إعادة التعيين',
        'expired_offer'        => 'انتهى عرض المهمة — جاري إعادة التعيين',
        'heading_to_warehouse' => 'المندوب في طريقه للمستودع',
        'at_warehouse'         => 'المندوب في المستودع لاستلام الطلب',
        'picked_up'            => 'المندوب استلم طلبك 🎉',
        'heading_to_customer'  => 'المندوب في طريقه إليك الآن',
        'arrived_at_customer'  => 'المندوب وصل إلى موقعك',
        'delivery_attempted'   => 'محاولة توصيل — جاري إعادة المحاولة',
        'delivered'            => 'تم تسليم طلبك بنجاح',
        'failed'               => 'تعذر التوصيل — جاري المعالجة',
        'postponed'            => 'تم تأجيل التسليم',
        'returned_to_origin'   => 'الطلب في طريقه للإرجاع',
        'cancelled'            => 'تم إلغاء المهمة',
    ];

    /* ═══════════════════════════════════════════════════════════════
       الحالات
    ═══════════════════════════════════════════════════════════════ */
    $paymentStatusConfig = match($order->payment_status) {
        'paid'                => ['مدفوع',         'emerald', 'fa-check-circle'],
        'partially_refunded'  => ['مسترد جزئياً',  'pink',    'fa-undo'],
        'refunded'            => ['مسترد بالكامل', 'rose',    'fa-undo-alt'],
        'failed'              => ['فشل الدفع',     'red',     'fa-times-circle'],
        default               => ['معلق',          'amber',   'fa-clock'],
    };

    $paymentMethodConfig = match($order->payment_method) {
        'cash_on_delivery' => ['الدفع عند الاستلام', 'fa-hand-holding-usd', 'emerald'],
        'wallet'           => ['المحفظة الإلكترونية', 'fa-wallet',          'indigo'],
        'card'             => ['بطاقة ائتمانية',    'fa-credit-card',       'blue'],
        default            => [$order->payment_method, 'fa-money-bill',      'slate'],
    };

    $steps = [
        ['id' => 1, 'icon' => 'fa-shopping-bag', 'label' => 'تم الطلب'],
        ['id' => 2, 'icon' => 'fa-user-check',   'label' => 'تعيين المندوب'],
        ['id' => 3, 'icon' => 'fa-box-open',     'label' => 'الاستلام'],
        ['id' => 4, 'icon' => 'fa-motorcycle',   'label' => 'في الطريق'],
        ['id' => 5, 'icon' => 'fa-check-double', 'label' => 'التسليم'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════
             1. ACTIVE TRACKING BANNER
        ═══════════════════════════════════════════════════════════════ --}}
        @if($activeTask && $activeTask->tracking_url)
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                    shadow-xl shadow-indigo-500/30
                    p-4 sm:p-5 md:p-6">

            <div class="absolute -top-24 -end-24 w-72 h-72 bg-white/10 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-400/20 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.08]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">

                {{-- Icon --}}
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-white/30 blur-md"></div>
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16
                                bg-white/20 backdrop-blur-md
                                rounded-2xl flex items-center justify-center
                                ring-1 ring-white/30">
                        <i class="fas fa-motorcycle text-white text-2xl sm:text-3xl"></i>
                    </div>
                </div>

                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                        <span class="relative flex w-2 h-2">
                            <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                            <span class="relative inline-flex rounded-full w-2 h-2 bg-emerald-400"></span>
                        </span>
                        <span class="text-[10px] sm:text-[11px] font-bold text-white/90">تحديث مباشر</span>
                        <span class="text-[10px] sm:text-[11px] text-white/60">·</span>
                        <span class="text-[10px] sm:text-[11px] text-white/70">
                            آخر تحديث {{ $activeTask->updated_at->diffForHumans() }}
                        </span>
                    </div>

                    <p class="text-lg sm:text-xl md:text-2xl font-bold text-white tracking-tight mb-1">
                        {{ $activeTask->status->label() }}
                    </p>

                    <p class="text-[11px] sm:text-xs text-white/70 font-mono tabular-nums">
                        <i class="fas fa-hashtag text-[10px]"></i>
                        {{ $activeTask->task_number }}
                    </p>
                </div>

                {{-- CTA --}}
                <a href="{{ $activeTask->tracking_url }}"
                   class="group relative inline-flex items-center justify-center gap-2
                          px-4 sm:px-5 py-3
                          min-h-[48px]
                          bg-white text-indigo-700
                          font-bold text-xs sm:text-sm
                          rounded-xl sm:rounded-2xl
                          shadow-lg shadow-black/10
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300
                          shrink-0">
                    <i class="fas fa-map-marked-alt text-sm sm:text-base
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span>تتبع المندوب</span>
                </a>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             2. HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">

            <div class="flex items-center gap-3 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-receipt text-white text-base sm:text-lg"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        <span class="font-mono tabular-nums">#{{ $order->order_number }}</span>
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-1.5">
                        <i class="far fa-calendar text-slate-400 text-[10px]"></i>
                        <span class="tabular-nums">{{ $order->created_at->format('Y-m-d h:i A') }}</span>
                    </p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-wrap gap-2 shrink-0">
                @if(!$hasOpenTicket)
                <a href="{{ route('tickets.create', ['order_id' => $order->id]) }}"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[44px]
                          px-3 sm:px-4
                          bg-orange-50 hover:bg-orange-100
                          text-orange-700
                          border border-orange-100 hover:border-orange-200
                          font-bold text-[11px] sm:text-xs
                          rounded-xl
                          active:scale-95
                          transition-all duration-200">
                    <i class="fas fa-exclamation-triangle text-[10px]
                              group-hover:scale-110 transition-transform duration-200"></i>
                    <span>الإبلاغ عن مشكلة</span>
                </a>
                @else
                <span class="inline-flex items-center justify-center gap-2
                             min-h-[44px]
                             px-3 sm:px-4
                             bg-emerald-50 text-emerald-700
                             border border-emerald-100
                             font-bold text-[11px] sm:text-xs
                             rounded-xl">
                    <i class="fas fa-ticket-alt text-[10px]"></i>
                    <span>لديك تذكرة مفتوحة</span>
                </span>
                @endif

                @if($order->status === 'delivered')
                <form action="{{ route('orders.reorder', $order) }}" method="POST" class="inline-flex">
                    @csrf
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[44px]
                                   px-3 sm:px-4
                                   bg-indigo-50 hover:bg-indigo-100
                                   text-indigo-700
                                   border border-indigo-100 hover:border-indigo-200
                                   font-bold text-[11px] sm:text-xs
                                   rounded-xl
                                   active:scale-95
                                   transition-all duration-200">
                        <i class="fas fa-redo text-[10px]
                                  group-hover:rotate-180 transition-transform duration-300"></i>
                        <span>إعادة الطلب</span>
                    </button>
                </form>
                @endif

                @if(in_array($order->status, ['pending_payment', 'confirmed']))
                <form action="{{ route('orders.cancel', $order) }}" method="POST" class="inline-flex"
                      onsubmit="return confirm('هل أنت متأكد من إلغاء الطلب؟')">
                    @csrf
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[44px]
                                   px-3 sm:px-4
                                   bg-red-50 hover:bg-red-100
                                   text-red-700
                                   border border-red-100 hover:border-red-200
                                   font-bold text-[11px] sm:text-xs
                                   rounded-xl
                                   active:scale-95
                                   transition-all duration-200">
                        <i class="fas fa-times text-[10px]
                                  group-hover:rotate-90 transition-transform duration-300"></i>
                        <span>إلغاء الطلب</span>
                    </button>
                </form>
                @endif
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. GENERAL INFO (3 CARDS)
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">

            {{-- حالة الطلب --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm
                        p-3.5 sm:p-4
                        hover:border-indigo-200 hover:shadow-md
                        transition-all duration-300">
                <div class="flex items-center gap-2.5 mb-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                                ring-1 ring-indigo-200/50
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-tag text-indigo-600 text-[11px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        حالة الطلب
                    </p>
                </div>
                <div class="ps-0.5">
                    @include('partials.order-status-badge', ['status' => $order->status])
                </div>
            </div>

            {{-- طريقة الدفع --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm
                        p-3.5 sm:p-4
                        hover:border-{{ $paymentMethodConfig[2] }}-200 hover:shadow-md
                        transition-all duration-300">
                <div class="flex items-center gap-2.5 mb-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-{{ $paymentMethodConfig[2] }}-50 to-{{ $paymentMethodConfig[2] }}-100
                                ring-1 ring-{{ $paymentMethodConfig[2] }}-200/50
                                flex items-center justify-center shrink-0">
                        <i class="fas {{ $paymentMethodConfig[1] }} text-{{ $paymentMethodConfig[2] }}-600 text-[11px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        طريقة الدفع
                    </p>
                </div>
                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                    {{ $paymentMethodConfig[0] }}
                </p>
            </div>

            {{-- حالة الدفع --}}
            <div class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm
                        p-3.5 sm:p-4
                        hover:border-{{ $paymentStatusConfig[1] }}-200 hover:shadow-md
                        transition-all duration-300">
                <div class="flex items-center gap-2.5 mb-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-{{ $paymentStatusConfig[1] }}-50 to-{{ $paymentStatusConfig[1] }}-100
                                ring-1 ring-{{ $paymentStatusConfig[1] }}-200/50
                                flex items-center justify-center shrink-0">
                        <i class="fas {{ $paymentStatusConfig[2] }} text-{{ $paymentStatusConfig[1] }}-600 text-[11px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        حالة الدفع
                    </p>
                </div>
                <p class="font-bold text-{{ $paymentStatusConfig[1] }}-700 text-xs sm:text-sm truncate">
                    {{ $paymentStatusConfig[0] }}
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             4. SHIPPING ADDRESS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($order->shippingAddress)
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm
                    p-3.5 sm:p-4 md:p-5">
            <div class="flex items-center gap-2.5 mb-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-map-marker-alt text-indigo-600 text-xs"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-xs sm:text-sm">عنوان الشحن</h3>
            </div>

            <div class="flex items-start gap-3 ps-1">
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl
                            bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-home text-indigo-600 text-sm"></i>
                </div>

                <div class="flex-1 min-w-0 space-y-1">
                    <p class="font-bold text-slate-900 text-xs sm:text-sm">
                        {{ $order->shippingAddress->full_name }}
                    </p>
                    <p class="text-[11px] sm:text-xs text-slate-600 leading-relaxed">
                        {{ $order->shippingAddress->full_address }}
                    </p>
                    <p class="text-[11px] sm:text-xs text-slate-500 tabular-nums" dir="ltr">
                        <i class="fas fa-phone text-[10px]"></i>
                        {{ $order->shippingAddress->phone }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             5. SUB-ORDERS
        ═══════════════════════════════════════════════════════════════ --}}
        @foreach($order->subOrders as $subOrder)
        @php
            $task = $subOrder->deliveryTask;
            $agent = $task?->agent;
            $currentStep = $task ? ($taskStepMap[$task->status->value] ?? 1) : 0;
            $taskDescription = $task ? ($taskDescriptions[$task->status->value] ?? $task->status->label()) : null;
            $isActive = $task && !$task->status->isTerminal();
            $isDelivered = $task && $task->status->value === 'delivered';
            $progressPercent = $currentStep > 1 ? (($currentStep - 1) / 4) * 100 : 0;
        @endphp

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- ═══ Sub-Order Header ═══ --}}
            <div class="p-3.5 sm:p-4 md:p-5
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        border-b border-slate-100
                        flex items-center justify-between gap-3 flex-wrap">

                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="w-10 h-10 sm:w-11 sm:h-11
                                rounded-xl
                                bg-gradient-to-br from-indigo-50 to-indigo-100
                                ring-1 ring-indigo-200/50
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-store text-indigo-600 text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate tracking-tight">
                            {{ $subOrder->store->name }}
                        </h2>
                        <p class="text-[10px] sm:text-xs text-slate-500 font-mono tabular-nums mt-0.5">
                            {{ $subOrder->sub_order_number }}
                        </p>
                    </div>
                </div>

                @include('partials.order-status-badge', ['status' => $subOrder->status])
            </div>

            {{-- ═══ Delivery Tracking Section ═══ --}}
            @if($task)
            <div class="p-3.5 sm:p-4 md:p-5 bg-gradient-to-l from-slate-50/50 to-indigo-50/40
                        border-b border-indigo-100/50">

                {{-- Header --}}
                <div class="flex items-center justify-between gap-2 mb-4 flex-wrap">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-truck text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm">حالة التوصيل</p>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 font-mono tabular-nums">
                                مهمة #{{ $task->task_number }}
                            </p>
                        </div>
                    </div>

                    @if($isActive)
                    <span class="shrink-0 inline-flex items-center gap-1.5
                                 px-2.5 sm:px-3 py-1
                                 bg-emerald-100 text-emerald-700
                                 rounded-full text-[10px] sm:text-xs font-bold">
                        <span class="relative flex w-1.5 h-1.5">
                            <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-500 opacity-75 animate-ping"></span>
                            <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-500"></span>
                        </span>
                        <span>جاري التوصيل</span>
                    </span>
                    @elseif($isDelivered)
                    <span class="shrink-0 inline-flex items-center gap-1.5
                                 px-2.5 sm:px-3 py-1
                                 bg-emerald-100 text-emerald-700
                                 rounded-full text-[10px] sm:text-xs font-bold">
                        <i class="fas fa-check text-[9px]"></i>
                        <span>تم التسليم</span>
                    </span>
                    @endif
                </div>

                {{-- ═══ Timeline ═══ --}}
                <div class="mb-5 sm:mb-6">
                    <div class="relative">
                        {{-- خط الخلفية --}}
                        <div class="absolute top-5 start-5 end-5 h-1 bg-slate-200 rounded-full"></div>

                        {{-- خط التقدم --}}
                        <div class="absolute top-5 start-5 h-1
                                    bg-gradient-to-r from-indigo-500 to-purple-500
                                    rounded-full transition-all duration-700 ease-out"
                             style="width: calc((100% - 2.5rem) * {{ $progressPercent / 100 }});"></div>

                        {{-- الخطوات --}}
                        <div class="relative flex justify-between">
                            @foreach($steps as $step)
                            @php
                                $stepDone = $currentStep >= $step['id'];
                                $stepActive = $currentStep === $step['id'];
                            @endphp
                            <div class="flex flex-col items-center gap-2 flex-1 min-w-0">
                                <div class="relative w-9 h-9 sm:w-10 sm:h-10
                                            rounded-full
                                            flex items-center justify-center
                                            transition-all duration-500
                                            {{ $stepDone
                                                ? 'bg-gradient-to-br from-indigo-500 to-purple-600 text-white shadow-md shadow-indigo-500/40'
                                                : 'bg-white border-2 border-slate-200 text-slate-400' }}
                                            {{ $stepActive ? 'ring-4 ring-indigo-100 scale-110' : '' }}">
                                    <i class="fas {{ $step['icon'] }} text-[11px] sm:text-xs"></i>
                                    @if($stepDone && !$stepActive)
                                    <span class="absolute -top-0.5 -end-0.5 w-3.5 h-3.5
                                                 bg-emerald-500 rounded-full
                                                 ring-2 ring-white
                                                 flex items-center justify-center">
                                        <i class="fas fa-check text-white text-[6px]"></i>
                                    </span>
                                    @endif
                                </div>
                                <span class="text-[9px] sm:text-[10px] md:text-xs font-medium text-center leading-tight
                                             truncate w-full
                                             {{ $stepDone ? 'text-indigo-700 font-bold' : 'text-slate-500' }}">
                                    {{ $step['label'] }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- ═══ Current Status Description ═══ --}}
                <div class="bg-white rounded-xl p-3 sm:p-3.5 mb-3 sm:mb-4
                            border border-indigo-100 shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <span class="relative flex w-2 h-2 shrink-0">
                            @if($isActive)
                            <span class="absolute inline-flex w-full h-full rounded-full bg-indigo-400 opacity-75 animate-ping"></span>
                            @endif
                            <span class="relative inline-flex rounded-full w-2 h-2 bg-indigo-500"></span>
                        </span>
                        <p class="text-xs sm:text-sm font-semibold text-slate-800 leading-relaxed">
                            {{ $taskDescription }}
                        </p>
                    </div>
                </div>

                {{-- ═══ Agent Card ═══ --}}
                @if($agent && $task->status->value !== 'cancelled')
                <div class="bg-white rounded-xl p-3.5 sm:p-4 mb-3 sm:mb-4
                            border border-slate-200/70 shadow-sm">
                    <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-3">
                        المندوب المُكلَّف
                    </p>

                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="relative shrink-0">
                                <img src="{{ $agent->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->short_name ?? 'M') . '&background=6366f1&color=fff&size=100' }}"
                                     alt="{{ $agent->short_name }}"
                                     class="w-12 h-12 sm:w-14 sm:h-14
                                            rounded-full object-cover
                                            ring-2 ring-indigo-100">
                                @if($isActive)
                                <span class="absolute bottom-0 end-0 w-3.5 h-3.5
                                             bg-emerald-500 rounded-full
                                             ring-2 ring-white">
                                    <span class="absolute inset-0 rounded-full bg-emerald-400 animate-ping opacity-75"></span>
                                </span>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                    {{ $agent->short_name ?: $agent->full_name }}
                                </p>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <span class="inline-flex items-center gap-1
                                                 px-2 py-0.5
                                                 bg-amber-50
                                                 border border-amber-100
                                                 rounded-full">
                                        <i class="fas fa-star text-amber-500 text-[9px]"></i>
                                        <span class="text-[10px] sm:text-[11px] font-bold text-amber-700 tabular-nums">
                                            {{ number_format($agent->rating_avg ?? 5, 1) }}
                                        </span>
                                    </span>
                                    <span class="text-[10px] sm:text-[11px] text-slate-500">
                                        ({{ $agent->rating_count ?? 0 }} تقييم)
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Contact Buttons --}}
                        <div class="flex items-center gap-2 shrink-0">
                            @if($agent->phone && $isActive)
                            <a href="tel:{{ $agent->phone }}"
                               title="اتصال"
                               aria-label="اتصال بالمندوب"
                               class="w-11 h-11 rounded-xl
                                      bg-emerald-50 hover:bg-emerald-100
                                      text-emerald-700
                                      border border-emerald-100 hover:border-emerald-200
                                      flex items-center justify-center
                                      active:scale-95
                                      transition-all duration-200">
                                <i class="fas fa-phone text-sm"></i>
                            </a>
                            @endif

                            @if($agent->whatsapp && $isActive)
                            <a href="https://wa.me/{{ preg_replace('/\D/', '', $agent->whatsapp) }}"
                               target="_blank" rel="noopener"
                               title="واتساب"
                               aria-label="واتساب"
                               class="w-11 h-11 rounded-xl
                                      bg-emerald-50 hover:bg-emerald-100
                                      text-emerald-700
                                      border border-emerald-100 hover:border-emerald-200
                                      flex items-center justify-center
                                      active:scale-95
                                      transition-all duration-200">
                                <i class="fab fa-whatsapp text-base"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                {{-- ═══ Track Button ═══ --}}
                @if($isActive && $task->tracking_url)
                <a href="{{ $task->tracking_url }}"
                   class="group relative flex items-center justify-center gap-2.5
                          w-full
                          py-3.5 sm:py-4
                          min-h-[52px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white
                          font-bold text-xs sm:text-sm
                          rounded-xl sm:rounded-2xl
                          shadow-lg shadow-indigo-500/30
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300
                          overflow-hidden">
                    <div class="absolute inset-0 bg-white/0 group-hover:bg-white/10 transition-colors duration-300"></div>
                    <i class="fas fa-map-marked-alt text-sm sm:text-base relative
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span class="relative">تتبع المندوب على الخريطة</span>
                    <i class="fas fa-arrow-left text-[11px] relative
                              group-hover:-translate-x-1 transition-transform duration-300"></i>
                </a>
                @endif

                {{-- ═══ SLA Info ═══ --}}
                @if($isActive && $task->due_at)
                @php $isOverdue = $task->due_at->isPast(); @endphp
                <div class="mt-3.5 sm:mt-4 pt-3.5 sm:pt-4
                            border-t border-indigo-100
                            flex items-center justify-between text-[11px] sm:text-xs gap-2 flex-wrap">
                    <span class="text-slate-500 inline-flex items-center gap-1.5">
                        <i class="far fa-clock text-slate-400"></i>
                        <span>موعد التسليم المتوقع</span>
                    </span>
                    <span class="font-bold tabular-nums
                                 {{ $isOverdue ? 'text-red-600' : 'text-slate-800' }}
                                 inline-flex items-center gap-1.5">
                        {{ $task->due_at->format('d/m · H:i') }}
                        @if($isOverdue)
                        <span class="px-2 py-0.5 bg-red-100 text-red-700 rounded-full text-[10px] font-bold">
                            متأخر
                        </span>
                        @endif
                    </span>
                </div>
                @endif

                {{-- ═══ Delivered Info ═══ --}}
                @if($isDelivered && $task->delivered_at)
                <div class="mt-3.5 sm:mt-4 pt-3.5 sm:pt-4
                            border-t border-indigo-100
                            flex items-center justify-between text-[11px] sm:text-xs gap-2 flex-wrap">
                    <span class="text-slate-500 inline-flex items-center gap-1.5">
                        <i class="fas fa-check-circle text-emerald-500"></i>
                        <span>تم التسليم في</span>
                    </span>
                    <span class="font-bold text-emerald-700 tabular-nums">
                        {{ $task->delivered_at->format('d/m/Y · H:i') }}
                    </span>
                </div>
                @endif

                {{-- ═══ Delivery Attempts ═══ --}}
                @if($task->attempts->count() > 0)
                <div class="mt-3.5 sm:mt-4 pt-3.5 sm:pt-4 border-t border-indigo-100">
                    <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2.5">
                        محاولات التوصيل
                    </p>
                    <div class="space-y-2">
                        @foreach($task->attempts as $attempt)
                        <div class="flex items-center justify-between gap-2
                                    bg-amber-50/70 border border-amber-200/60
                                    rounded-xl p-2.5 sm:p-3
                                    text-[11px] sm:text-xs">
                            <span class="text-amber-900 inline-flex items-center gap-1.5 min-w-0 flex-1">
                                <i class="fas fa-redo text-amber-500 text-[10px] shrink-0"></i>
                                <span class="truncate">
                                    محاولة #{{ $attempt->attempt_number }} — {{ $attempt->result->label() }}
                                </span>
                            </span>
                            <span class="text-slate-500 text-[10px] sm:text-[11px] tabular-nums shrink-0">
                                {{ $attempt->attempted_at->format('d/m · H:i') }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
            @else
            {{-- ═══ Preparing (No Task Yet) ═══ --}}
            <div class="p-3.5 sm:p-4 md:p-5
                        bg-gradient-to-l from-amber-50 to-yellow-50
                        border-b border-amber-200/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 sm:w-11 sm:h-11
                                rounded-xl
                                bg-gradient-to-br from-amber-400 to-orange-500
                                shadow-md shadow-amber-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-hourglass-half text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-amber-900 text-xs sm:text-sm">جاري تحضير طلبك</p>
                        <p class="text-[10px] sm:text-[11px] text-amber-700 mt-0.5 leading-relaxed">
                            سيتم تعيين مندوب لتوصيل طلبك في أقرب وقت
                        </p>
                    </div>
                </div>
            </div>
            @endif

            {{-- ═══ Items ═══ --}}
            <div class="p-3.5 sm:p-4 md:p-5 space-y-3 sm:space-y-4">
                @foreach($subOrder->items as $item)
                <div class="space-y-2">
                    <div class="flex items-center gap-3">

                        {{-- Image --}}
                        <div class="w-14 h-14 sm:w-16 sm:h-16
                                    rounded-xl overflow-hidden shrink-0
                                    bg-slate-100
                                    ring-1 ring-slate-200/50">
                            <img src="{{ $item->product_image ?? 'https://placehold.co/64x64' }}"
                                 alt="{{ $item->product_name }}"
                                 class="w-full h-full object-cover">
                        </div>

                        {{-- Info --}}
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-slate-900 text-xs sm:text-sm truncate">
                                {{ $item->product_name }}
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 tabular-nums">
                                <span class="font-bold text-slate-700">{{ $item->quantity }}</span> ×
                                {{ number_format($item->unit_price, 2) }} ر.س
                            </p>
                        </div>

                        {{-- Line Total --}}
                        <div class="text-end shrink-0">
                            <p class="font-bold text-slate-900 tabular-nums text-xs sm:text-sm">
                                {{ number_format($item->line_total, 2) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>
                    </div>

                    {{-- Return Button --}}
                    @if($subOrder->status === 'delivered' && !in_array($item->product->product_type ?? '', ['digital', 'service']))
                        @php
                            $existingReturn = \App\Models\ReturnRequest::where('order_item_id', $item->id)
                                ->whereNotIn('status', ['cancelled', 'rejected', 'completed'])
                                ->first();
                        @endphp

                        <div class="ps-16 sm:ps-20">
                            @if(!$existingReturn)
                            <a href="{{ route('customer.returns.create', ['order' => $order, 'orderItem' => $item]) }}"
                               class="group/btn inline-flex items-center justify-center gap-1.5
                                      min-h-[40px]
                                      px-3
                                      bg-orange-50 hover:bg-orange-100
                                      text-orange-700
                                      border border-orange-100 hover:border-orange-200
                                      font-bold text-[10px] sm:text-xs
                                      rounded-lg
                                      active:scale-95
                                      transition-all duration-200">
                                <i class="fas fa-undo-alt text-[10px]
                                          group-hover/btn:rotate-180 transition-transform duration-300"></i>
                                <span>طلب إرجاع / استبدال</span>
                            </a>
                            @else
                            <span class="inline-flex items-center gap-1.5
                                         min-h-[40px] px-3
                                         bg-emerald-50 text-emerald-700
                                         border border-emerald-100
                                         font-bold text-[10px] sm:text-xs
                                         rounded-lg">
                                <i class="fas fa-check-circle text-[10px]"></i>
                                <span>حالة الإرجاع: {{ $existingReturn->status }}</span>
                            </span>
                            @endif
                        </div>
                    @endif
                </div>
                @endforeach
            </div>

            {{-- ═══ Sub-Order Total ═══ --}}
            <div class="p-3.5 sm:p-4 md:p-5
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        border-t-2 border-dashed border-slate-200
                        flex justify-between items-center gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-sm shadow-indigo-500/20
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-calculator text-white text-[10px]"></i>
                    </div>
                    <span class="font-bold text-slate-700 text-xs sm:text-sm">
                        إجمالي الطلب الفرعي
                    </span>
                </div>
                <span class="font-black text-indigo-700 tabular-nums tracking-tight
                             text-base sm:text-lg md:text-xl shrink-0">
                    {{ number_format($subOrder->grand_total, 2) }}
                    <span class="text-[10px] sm:text-xs text-slate-500 font-bold">ر.س</span>
                </span>
            </div>
        </div>
        @endforeach

        {{-- ═══════════════════════════════════════════════════════════════
             6. GRAND TOTAL
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6 md:p-8">

            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-400 to-purple-500
                                shadow-lg shadow-indigo-500/30
                                ring-1 ring-white/20
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-coins text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                    <div>
                        <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-indigo-300/90 uppercase tracking-[0.15em]">
                            الإجمالي الكلي
                        </p>
                        <p class="text-[10px] sm:text-xs text-slate-400 mt-0.5">
                            شامل الضريبة والشحن
                        </p>
                    </div>
                </div>

                <p class="font-black text-white tabular-nums tracking-tight
                          text-2xl sm:text-3xl md:text-4xl">
                    {{ number_format($order->grand_total, 2) }}
                    <span class="text-sm sm:text-base md:text-lg text-slate-400 font-bold">ر.س</span>
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             7. STATUS HISTORY
        ═══════════════════════════════════════════════════════════════ --}}
        @if($order->statusHistory && $order->statusHistory->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                    p-4 sm:p-5 md:p-6">

            <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                <div class="w-9 h-9 rounded-lg
                            bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-history text-indigo-600 text-xs"></i>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900 tracking-tight">
                    سجل الطلب
                </h3>
            </div>

            <div class="relative space-y-3.5 sm:space-y-4">
                {{-- Vertical Line --}}
                <div class="absolute top-2 bottom-2 start-[7px] w-0.5 bg-gradient-to-b from-indigo-200 via-slate-200 to-transparent"></div>

                @foreach($order->statusHistory as $history)
                <div class="relative flex items-start gap-3 sm:gap-4 ps-6">
                    {{-- Dot --}}
                    <div class="absolute start-0 top-1.5 w-4 h-4 rounded-full
                                bg-white border-2 border-indigo-400
                                flex items-center justify-center
                                shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-baseline gap-2 flex-wrap">
                            <span class="font-bold text-slate-900 text-xs sm:text-sm">
                                {{ $history->new_status }}
                            </span>
                            <span class="text-[10px] sm:text-[11px] text-slate-500 tabular-nums">
                                {{ $history->created_at->format('Y-m-d H:i') }}
                            </span>
                        </div>
                        @if($history->comment)
                        <p class="text-[11px] sm:text-xs text-slate-600 mt-1 leading-relaxed">
                            {{ $history->comment }}
                        </p>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</div>
@endsection