{{-- resources/views/customer/shipments/track.blade.php --}}
@extends('layouts.app')
@section('title', 'تتبع الشحنة')
@section('content')

@php
    $statusConfig = match($shipment->status) {
        'pending'    => ['label' => 'قيد الانتظار', 'icon' => 'fa-clock', 'gradient' => 'from-amber-500 to-orange-600', 'text' => 'text-amber-700', 'bg' => 'bg-amber-100'],
        'processing' => ['label' => 'قيد التجهيز', 'icon' => 'fa-cog', 'gradient' => 'from-sky-500 to-blue-600', 'text' => 'text-sky-700', 'bg' => 'bg-sky-100'],
        'shipped'    => ['label' => 'تم الشحن', 'icon' => 'fa-truck', 'gradient' => 'from-indigo-500 to-purple-600', 'text' => 'text-indigo-700', 'bg' => 'bg-indigo-100'],
        'in_transit' => ['label' => 'في الطريق', 'icon' => 'fa-truck-fast', 'gradient' => 'from-cyan-500 to-blue-600', 'text' => 'text-cyan-700', 'bg' => 'bg-cyan-100'],
        'out_for_delivery' => ['label' => 'قيد التوصيل', 'icon' => 'fa-shipping-fast', 'gradient' => 'from-violet-500 to-purple-600', 'text' => 'text-violet-700', 'bg' => 'bg-violet-100'],
        'delivered'  => ['label' => 'تم التسليم', 'icon' => 'fa-check-circle', 'gradient' => 'from-emerald-500 to-teal-600', 'text' => 'text-emerald-700', 'bg' => 'bg-emerald-100'],
        'failed'     => ['label' => 'فشل التسليم', 'icon' => 'fa-times-circle', 'gradient' => 'from-rose-500 to-red-600', 'text' => 'text-rose-700', 'bg' => 'bg-rose-100'],
        'returned'   => ['label' => 'مُعاد للفرع', 'icon' => 'fa-undo', 'gradient' => 'from-slate-500 to-slate-700', 'text' => 'text-slate-700', 'bg' => 'bg-slate-100'],
        'cancelled'  => ['label' => 'ملغي', 'icon' => 'fa-ban', 'gradient' => 'from-slate-400 to-slate-600', 'text' => 'text-slate-700', 'bg' => 'bg-slate-100'],
        default      => ['label' => $shipment->status, 'icon' => 'fa-info-circle', 'gradient' => 'from-slate-500 to-slate-700', 'text' => 'text-slate-700', 'bg' => 'bg-slate-100'],
    };
    $eventCount = $shipment->trackingEvents->count();
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Hero --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">
                    <div class="flex items-center gap-3 sm:gap-4 min-w-0 flex-1">
                        <div class="relative shrink-0">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                                <i class="fas fa-shipping-fast text-white text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight">تتبع الشحنة</h1>
                            <div class="flex items-center gap-2 mt-1 flex-wrap">
                                <span class="font-mono text-[10px] sm:text-xs text-indigo-200 bg-white/10 backdrop-blur-sm px-2 py-0.5 rounded border border-white/15">
                                    {{ $shipment->tracking_number }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Status Badge --}}
                    <div class="shrink-0 self-start">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/15 backdrop-blur-sm ring-1 ring-white/20 text-[10px] sm:text-xs font-bold text-white">
                            <span class="w-2 h-2 rounded-full bg-gradient-to-br {{ $statusConfig['gradient'] }}"></span>
                            {{ $statusConfig['label'] }}
                        </span>
                    </div>
                </div>

                {{-- Info Row: Delivery + External --}}
                <div class="mt-5 pt-4 border-t border-white/10 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {{-- Estimated Delivery --}}
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-white/10 ring-1 ring-white/15 flex items-center justify-center shrink-0">
                            <i class="fas fa-calendar-alt text-indigo-200 text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] text-indigo-200/80 font-bold">التسليم المتوقع</p>
                            <p class="text-xs sm:text-sm font-bold text-white truncate">
                                {{ $shipment->estimated_delivery_date ?? 'غير محدد' }}
                            </p>
                        </div>
                    </div>

                    {{-- External Tracking --}}
                    @if($shipment->tracking_url)
                    <a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener"
                       class="flex items-center justify-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white border border-white/20 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all active:scale-[0.98]">
                        <i class="fas fa-external-link-alt text-[10px]"></i>
                        <span>تتبع خارجي</span>
                    </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Timeline Card --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Card Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-route text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الخط الزمني</h2>
                </div>
                @if($eventCount > 0)
                    <span class="text-[10px] sm:text-[11px] text-slate-500 font-bold tabular-nums">{{ $eventCount }} تحديث</span>
                @endif
            </div>

            {{-- Timeline --}}
            <div class="p-4 sm:p-6">
                @forelse($shipment->trackingEvents as $event)
                    @php
                        $isLatest = $loop->first;
                        $isLast = $loop->last;
                        $eventIcon = match(true) {
                            $isLatest => 'fa-circle-dot',
                            default   => 'fa-circle',
                        };
                    @endphp

                    <div class="relative flex gap-3 sm:gap-4 {{ !$isLast ? 'pb-5 sm:pb-6' : '' }}">
                        {{-- Dot + Connector --}}
                        <div class="flex flex-col items-center shrink-0">
                            <div class="relative">
                                @if($isLatest)
                                    <span class="absolute inset-0 rounded-full bg-emerald-500 animate-ping opacity-40"></span>
                                @endif
                                <div class="relative w-4 h-4 rounded-full flex items-center justify-center border-2
                                            {{ $isLatest
                                                ? 'bg-emerald-500 border-emerald-500 shadow-md shadow-emerald-500/40'
                                                : 'bg-white border-slate-300' }}">
                                    @if($isLatest)
                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    @endif
                                </div>
                            </div>
                            @if(!$isLast)
                                <div class="flex-1 w-0.5 bg-gradient-to-b {{ $isLatest ? 'from-emerald-300 to-slate-200' : 'from-slate-200 to-slate-200' }} rounded-full mt-1"></div>
                            @endif
                        </div>

                        {{-- Content --}}
                        <div class="flex-1 min-w-0 pb-0">
                            <div class="rounded-xl p-3 sm:p-4 {{ $isLatest ? 'bg-gradient-to-l from-emerald-50/70 to-teal-50/50 border border-emerald-200/60' : 'bg-slate-50/70 border border-slate-100' }}">
                                <div class="flex items-start gap-2 flex-wrap">
                                    <p class="font-bold text-xs sm:text-sm {{ $isLatest ? 'text-emerald-900' : 'text-slate-800' }}">
                                        {{ $event->description ?? $event->status }}
                                    </p>
                                    @if($isLatest)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500 text-white text-[9px] sm:text-[10px] font-bold">
                                            <i class="fas fa-bolt text-[8px]"></i>
                                            الأحدث
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 mt-1.5 text-[10px] sm:text-xs text-slate-500 font-medium flex-wrap">
                                    <span class="inline-flex items-center gap-1">
                                        <i class="fas fa-clock text-[9px]"></i>
                                        <span class="tabular-nums">{{ $event->event_timestamp->format('Y-m-d H:i') }}</span>
                                    </span>

                                    @if($event->city)
                                        <span class="text-slate-300">•</span>
                                        <span class="inline-flex items-center gap-1">
                                            <i class="fas fa-map-marker-alt text-[9px]"></i>
                                            <span>{{ $event->city }}{{ $event->country ? ', ' . $event->country : '' }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    {{-- Empty State --}}
                    <div class="text-center py-8 sm:py-12">
                        <div class="w-16 h-16 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-truck text-slate-400 text-2xl"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800 mb-1">لا توجد تحديثات بعد</h3>
                        <p class="text-xs sm:text-sm text-slate-500">ستظهر هنا تحديثات تتبع الشحنة فور توفرها</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection