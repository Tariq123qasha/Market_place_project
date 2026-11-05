@extends('layouts.agent')

@section('title', $task->task_number)
@section('page-title', 'تفاصيل المهمة')

@push('styles')
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
      crossorigin=""/>

<style>
    [x-cloak] { display: none !important; }
    #agent-map { z-index: 1; }

    .agent-marker-pulse { position: relative; width: 50px; height: 50px; }
    .agent-marker-pulse::before {
        content: ''; position: absolute; inset: 0;
        border-radius: 50%; background: rgba(79, 70, 229, 0.4);
        animation: pulse 2s infinite;
    }
    .agent-marker-pulse .agent-icon {
        position: absolute; inset: 6px;
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
        color: white; font-size: 16px;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.5);
        border: 2px solid white;
    }
    @keyframes pulse {
        0% { transform: scale(1); opacity: 1; }
        100% { transform: scale(2); opacity: 0; }
    }
    .customer-marker-icon {
        background: linear-gradient(135deg, #10b981, #059669);
        width: 40px; height: 40px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        color: white; font-size: 14px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.5);
        border: 2px solid white;
    }
    .warehouse-marker-icon {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        width: 36px; height: 36px; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        color: white; font-size: 14px;
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.5);
        border: 2px solid white;
    }

    /* ✅ تحسينات الأداء: أنيميشن أسرع (300/400ms بدلاً من 500/600) */
    [data-task-header] { transition: background 300ms ease; }
    [data-task-progress-bar] { transition: width 400ms cubic-bezier(0.4, 0, 0.2, 1); }

    /* ✅ Toast سفلي — slide-up + fade */
    .bottom-toast { animation: toastIn 0.2s ease-out forwards; }
    .bottom-toast.hiding { animation: toastOut 0.2s ease-in forwards; }
    @keyframes toastIn {
        from { opacity: 0; transform: translate(-50%, 20px); }
        to   { opacity: 1; transform: translate(-50%, 0); }
    }
    @keyframes toastOut {
        from { opacity: 1; transform: translate(-50%, 0); }
        to   { opacity: 0; transform: translate(-50%, 20px); }
    }
</style>
@endpush

@section('content')
<div x-data="taskShowPage()" x-init="init()" class="space-y-4 sm:space-y-6">

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@php
    $statusConfig = match($task->status->value) {
        'pending_assignment'   => ['from-slate-600 to-slate-700',     'fa-hourglass-start',   'بانتظار الإسناد'],
        'offered_to_agent'     => ['from-amber-500 to-orange-500',    'fa-paper-plane',       'معروضة عليك — اقبل أو ارفض'],
        'assigned'             => ['from-sky-500 to-indigo-600',      'fa-user-check',        'تم الإسناد — بانتظار قبولك'],
        'accepted'             => ['from-indigo-600 to-purple-600',   'fa-check-circle',      'مقبولة — ابدأ التوجه'],
        'rejected'             => ['from-rose-500 to-red-600',        'fa-times-circle',      'مرفوضة'],
        'expired_offer'        => ['from-slate-500 to-slate-600',     'fa-clock',             'انتهى العرض'],
        'heading_to_warehouse' => ['from-violet-500 to-purple-600',   'fa-warehouse',         'في الطريق للمستودع'],
        'at_warehouse'         => ['from-purple-600 to-indigo-600',   'fa-box',               'في المستودع'],
        'picked_up'            => ['from-indigo-600 to-sky-600',      'fa-box-open',          'تم الاستلام — توجه للعميل'],
        'heading_to_customer'  => ['from-sky-600 to-purple-600',      'fa-motorcycle',        'في الطريق للعميل'],
        'arrived_at_customer'  => ['from-teal-500 to-emerald-600',    'fa-map-marker-alt',    'وصلت للعميل — سجّل POD'],
        'delivery_attempted'   => ['from-orange-500 to-amber-500',    'fa-redo',              'محاولة توصيل'],
        'delivered'            => ['from-emerald-600 to-teal-600',    'fa-check-double',      'تم التسليم بنجاح'],
        'failed'               => ['from-rose-600 to-red-600',        'fa-times',             'فشل التوصيل'],
        'postponed'            => ['from-amber-500 to-yellow-500',    'fa-pause-circle',      'مؤجل'],
        'returned_to_origin'   => ['from-orange-600 to-rose-600',     'fa-undo',              'إرجاع للمستودع'],
        'cancelled'            => ['from-slate-700 to-slate-800',     'fa-ban',               'ملغي'],
        default                => ['from-slate-600 to-slate-700',     'fa-circle',            $task->status->label()],
    };

    $slaBreached = $task->due_at && $task->due_at->isPast() && !$task->status->isTerminal();
    $slaWarning  = $task->due_at && !$task->due_at->isPast() && $task->due_at->diffInHours(now()) < 2 && !$task->status->isTerminal();

    $progress = match($task->status->value) {
        'assigned', 'offered_to_agent' => 10,
        'pending_assignment'   => 5,
        'accepted'             => 25,
        'heading_to_warehouse' => 40,
        'at_warehouse'         => 55,
        'picked_up'            => 70,
        'heading_to_customer'  => 85,
        'arrived_at_customer'  => 95,
        'delivered'            => 100,
        'failed', 'returned_to_origin', 'cancelled' => 100,
        'postponed'            => 50,
        default                => 5,
    };

    $agent       = auth()->user()?->deliveryAgent;
    $agentId     = $agent?->id;
    $isMyTask    = $task->agent_id && $task->agent_id === $agentId;
    $offeredToMe = $task->current_offered_agent_id === $agentId
        && $task->current_offer_expires_at
        && $task->current_offer_expires_at->isFuture();

    $canSelfAssign = $task->status->value === 'pending_assignment'
        && !$task->agent_id
        && !$task->current_offered_agent_id
        && $agent?->is_available_for_task;

    $isActiveTask = $isMyTask && !$task->status->isTerminal();
@endphp

<div data-task-header class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br {{ $statusConfig[0] }} shadow-xl p-5 sm:p-6 text-white">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-white/10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-white/5 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-5">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-white/30 blur-md opacity-60"></div>
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/20 backdrop-blur-sm ring-1 ring-white/30 flex items-center justify-center shadow-lg">
                        <i data-task-icon class="fas {{ $statusConfig[1] }} text-2xl sm:text-3xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                        <span class="font-mono text-xs font-bold bg-white/20 px-2 py-0.5 rounded backdrop-blur-sm">{{ $task->task_number }}</span>
                        @if($task->priority->value !== 'normal')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full
                            {{ $task->priority->value === 'urgent' ? 'bg-red-500 animate-pulse' : 'bg-amber-500' }}">
                            @if($task->priority->value === 'urgent')
                            <i class="fas fa-fire text-[8px]"></i>
                            @endif
                            {{ $task->priority->label() }}
                        </span>
                        @endif

                        @if($offeredToMe && $task->current_offer_expires_at)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-white/30 backdrop-blur-sm text-[10px] font-bold rounded-full font-mono ring-1 ring-white/40"
                              data-expires="{{ $task->current_offer_expires_at->timestamp }}">
                            <i class="fas fa-clock text-[8px] animate-pulse"></i>
                            <span class="countdown">...</span>
                        </span>
                        @endif
                    </div>
                    <p data-task-status-text class="text-xl sm:text-2xl font-black tracking-tight truncate">{{ $statusConfig[2] }}</p>
                    <p class="text-[11px] sm:text-xs text-white/80 mt-1 flex items-center gap-1">
                        <i class="far fa-clock text-[10px]"></i>
                        <span>منذ {{ $task->created_at->diffForHumans() }}</span>
                    </p>
                </div>
            </div>

            @if($task->due_at)
            <div class="text-start sm:text-end shrink-0 bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-xl px-3 py-2">
                <p class="text-[10px] text-white/70 mb-0.5 font-bold">موعد التسليم</p>
                <p @class([
                    'font-bold text-base tabular-nums',
                    'text-rose-200 animate-pulse' => $slaBreached,
                    'text-amber-200' => $slaWarning && !$slaBreached,
                ])>
                    {{ $task->due_at->format('H:i · d/m') }}
                </p>
                <p class="text-[10px] text-white/70 mt-0.5" data-sla="{{ $task->due_at->timestamp }}">
                    <span class="sla-countdown font-bold">جاري الحساب...</span>
                </p>
            </div>
            @endif
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-white/80 font-bold">التقدم</span>
                <span data-task-progress-text class="font-bold tabular-nums">{{ $progress }}%</span>
            </div>
            <div class="w-full bg-white/20 rounded-full h-2 overflow-hidden backdrop-blur-sm">
                <div data-task-progress-bar class="h-2 bg-gradient-to-r from-white to-white/80 rounded-full shadow-sm"
                     style="width: {{ $progress }}%"></div>
            </div>
            <div class="flex justify-between text-[10px] text-white/70 mt-2 font-bold">
                <span>استلام</span><span>من المستودع</span><span>في الطريق</span><span>وصلت</span><span>تسليم</span>
            </div>
        </div>
    </div>
</div>

{{-- ═══ SLA Warning ═══ --}}
@if($slaBreached)
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4 flex items-center gap-3 animate-pulse shadow-sm">
    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-exclamation-triangle text-white text-xl"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-rose-900 text-sm">تجاوزت موعد التسليم المحدد</p>
        <p class="text-[11px] text-rose-700 mt-0.5">أكمل المهمة في أقرب وقت ممكن</p>
    </div>
</div>
@elseif($slaWarning)
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-amber-50 to-orange-50 border border-amber-200/60 p-4 flex items-center gap-3 shadow-sm">
    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-clock text-white text-xl"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-amber-900 text-sm">اقترب موعد التسليم</p>
        <p class="text-[11px] text-amber-700 mt-0.5">تبقى أقل من ساعتين — أسرع بإكمال المهمة</p>
    </div>
</div>
@endif

{{-- ═══ Live Map ═══ --}}
@if($isActiveTask && $task->delivery_lat && $task->delivery_lng)
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
    <div class="relative">
        <div id="agent-map" style="height: 380px; z-index: 1;"></div>

        <div class="absolute top-3 start-3 z-[400] pointer-events-none">
            <div class="bg-white/95 backdrop-blur rounded-2xl shadow-lg border border-slate-200/60 px-4 py-2.5">
                <div class="flex items-center gap-4">
                    <div class="text-center">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">الوقت المتوقع</p>
                        <p class="text-lg font-bold text-indigo-600 tabular-nums" x-text="etaText"></p>
                    </div>
                    <div class="w-px h-8 bg-slate-200"></div>
                    <div class="text-center">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">المسافة</p>
                        <p class="text-lg font-bold text-indigo-600 tabular-nums" x-text="distanceText"></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="absolute top-3 end-3 z-[400]">
            <div class="bg-white/95 backdrop-blur rounded-full shadow-lg border border-slate-200/60 px-3 py-1.5 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full"
                      :class="gpsActive && !gpsError ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                <span class="text-[11px] font-bold text-slate-800"
                      x-text="gpsActive ? (gpsError ? 'GPS — خطأ' : 'GPS مُفعَّل') : 'GPS متوقف'"></span>
            </div>
        </div>

        <div x-show="routeLoading" x-transition.opacity.duration.150ms x-cloak
             class="absolute inset-0 bg-white/70 backdrop-blur-sm z-[500] flex items-center justify-center">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200/60 px-6 py-4 flex items-center gap-3">
                <i class="fas fa-spinner fa-spin text-indigo-600 text-xl"></i>
                <span class="text-sm font-bold text-slate-700">جاري حساب المسار...</span>
            </div>
        </div>

        <button type="button" @click="locateMe()" title="اذهب لموقعي"
                class="absolute bottom-4 end-4 z-[400] w-11 h-11 bg-white rounded-full shadow-lg hover:bg-indigo-50 active:scale-95 transition-all flex items-center justify-center border border-slate-200">
            <i class="fas fa-crosshairs text-indigo-600 text-base"></i>
        </button>

        <button type="button" @click="recalculateRoute()" :disabled="routeLoading" title="تحديث المسار"
                class="absolute bottom-4 start-4 z-[400] h-11 px-4 bg-white rounded-full shadow-lg hover:bg-indigo-50 active:scale-95 transition-all flex items-center gap-2 border border-slate-200 disabled:opacity-50">
            <i class="fas text-indigo-600 text-xs" :class="routeLoading ? 'fa-spinner fa-spin' : 'fa-route'"></i>
            <span class="text-xs font-bold text-slate-800 hidden sm:inline">تحديث</span>
        </button>
    </div>

    <div class="border-t border-slate-100 grid grid-cols-2 divide-x divide-x-reverse divide-slate-100">
        <a :href="googleMapsUrl" target="_blank" rel="noopener"
           class="group flex items-center justify-center gap-2 py-4 hover:bg-sky-50 transition-colors">
            <i class="fab fa-google text-sky-500 text-lg group-hover:scale-110 transition-transform"></i>
            <span class="text-sm font-bold text-slate-800">Google Maps</span>
        </a>
        <a :href="wazeUrl" target="_blank" rel="noopener"
           class="group flex items-center justify-center gap-2 py-4 hover:bg-cyan-50 transition-colors">
            <i class="fas fa-location-arrow text-cyan-500 text-lg group-hover:scale-110 transition-transform"></i>
            <span class="text-sm font-bold text-slate-800">Waze</span>
        </a>
    </div>
</div>

{{-- GPS Toggle --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0 transition-colors"
                 :class="gpsActive ? 'bg-emerald-100' : 'bg-slate-100'">
                <i class="fas fa-satellite-dish text-lg transition-colors"
                   :class="gpsActive ? 'text-emerald-600' : 'text-slate-500'"></i>
            </div>
            <div class="min-w-0">
                <p class="font-bold text-slate-900 text-sm">مشاركة موقعي مع العميل</p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    <span x-show="gpsActive">يُحدَّث كل 30 ثانية — آخر إرسال: <span x-text="lastPingText" class="font-bold text-slate-700"></span></span>
                    <span x-show="!gpsActive" class="text-rose-500 font-bold">مُتوقف — لن يعرف العميل موقعك</span>
                </p>
            </div>
        </div>
        <button type="button" @click="toggleGps()" :disabled="loading"
                class="relative inline-flex h-8 w-16 items-center rounded-full transition-all active:scale-95 flex-shrink-0 disabled:opacity-50"
                :class="gpsActive ? 'bg-emerald-500' : 'bg-slate-300'">
            <span class="inline-block h-6 w-6 transform rounded-full bg-white shadow-md transition-transform"
                  :class="gpsActive ? '-translate-x-9' : '-translate-x-1'"></span>
        </button>
    </div>
    <div x-show="gpsError" x-transition.opacity.duration.150ms x-cloak
         class="mt-3 flex items-start gap-2 p-3 bg-rose-50 border border-rose-200/60 rounded-xl text-[11px] text-rose-700">
        <i class="fas fa-exclamation-triangle mt-0.5 flex-shrink-0"></i>
        <span x-text="gpsError"></span>
    </div>
</div>

@elseif($isActiveTask)
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-amber-50 to-orange-50 border border-amber-200/60 p-4 flex items-center gap-3 shadow-sm">
    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-map-marked-alt text-white text-xl"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-amber-900 text-sm">لا تتوفر إحداثيات لهذه المهمة</p>
        <p class="text-[11px] text-amber-700 mt-0.5">تواصل مع الإدارة لتصحيح عنوان العميل</p>
    </div>
</div>
@endif

{{-- ═══ Action Buttons ═══ --}}
@php
    $actions = match($task->status->value) {
        'pending_assignment' => $canSelfAssign ? ['self_assign'] : [],
        'offered_to_agent' => $offeredToMe ? ['accept', 'reject'] : [],
        'assigned' => $isMyTask ? ['accept', 'reject'] : [],
        'accepted' => $isMyTask ? ['heading_to_warehouse', 'cancel'] : [],
        'heading_to_warehouse' => $isMyTask ? ['at_warehouse'] : [],
        'at_warehouse'         => $isMyTask ? ['pickup'] : [],
        'picked_up'            => $isMyTask ? ['heading_to_customer'] : [],
        'heading_to_customer'  => $isMyTask ? ['arrived_at_customer'] : [],
        'arrived_at_customer'  => $isMyTask ? ['pod', 'failed', 'postpone'] : [],
        'delivery_attempted'   => $isMyTask ? ['failed', 'postpone'] : [],
        'failed'               => $isMyTask ? ['rto'] : [],
        default => [],
    };
@endphp

@if(!empty($actions))
<div data-task-actions-section class="bg-white rounded-2xl md:rounded-3xl border-2 border-indigo-300/70 p-4 sm:p-5 shadow-lg shadow-indigo-500/10 sticky top-20 z-30 ring-1 ring-indigo-100">
    <div class="flex items-center gap-2 mb-4">
        <span class="w-2 h-2 bg-indigo-500 rounded-full animate-pulse ring-4 ring-indigo-500/20"></span>
        <p class="text-sm font-bold text-slate-800">الإجراء المطلوب</p>
        @if($offeredToMe && $task->current_offer_expires_at)
        <span class="ms-auto text-xs font-mono font-bold text-amber-600 inline-flex items-center gap-1.5"
              data-expires="{{ $task->current_offer_expires_at->timestamp }}">
            <i class="fas fa-clock text-[10px] animate-pulse"></i>
            <span class="countdown">...</span>
        </span>
        @endif
    </div>

    <div data-task-actions-grid class="grid gap-2.5
        {{ count($actions) === 1 ? 'grid-cols-1' : '' }}
        {{ count($actions) === 2 ? 'grid-cols-2' : '' }}
        {{ count($actions) === 3 ? 'grid-cols-3' : '' }}">

        @foreach($actions as $action)
            @php
                $btnConfig = match($action) {
                    'self_assign' => ['bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 shadow-indigo-500/30', 'fa-hand-pointer', 'أسند لنفسي', 'button', null],
                    'accept' => ['bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-emerald-500/30', 'fa-check-circle', 'قبول المهمة', 'button', null],
                    'reject' => ['bg-rose-600 hover:bg-rose-700 shadow-rose-500/30', 'fa-times-circle', 'رفض', 'button', null],
                    'heading_to_warehouse' => ['bg-violet-600 hover:bg-violet-700 shadow-violet-500/30', 'fa-warehouse', 'التوجه للمستودع', 'button', null],
                    'at_warehouse' => ['bg-purple-600 hover:bg-purple-700 shadow-purple-500/30', 'fa-map-marker-alt', 'وصلت المستودع', 'button', null],
                    'pickup' => ['bg-indigo-600 hover:bg-indigo-700 shadow-indigo-500/30', 'fa-box-open', 'تأكيد الاستلام', 'button', null],
                    'heading_to_customer' => ['bg-sky-600 hover:bg-sky-700 shadow-sky-500/30', 'fa-motorcycle', 'التوجه للعميل', 'button', null],
                    'arrived_at_customer' => ['bg-teal-600 hover:bg-teal-700 shadow-teal-500/30', 'fa-map-marker-alt', 'وصلت للعميل', 'button', null],
                    'pod' => ['bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-emerald-500/30', 'fa-camera', 'إثبات التسليم (POD)', 'link', 'agent.pod.show'],
                    'failed' => ['bg-rose-500 hover:bg-rose-600 shadow-rose-500/30', 'fa-times', 'فشل التسليم', 'button', null],
                    'postpone' => ['bg-amber-500 hover:bg-amber-600 shadow-amber-500/30', 'fa-pause-circle', 'تأجيل', 'button', null],
                    'cancel' => ['bg-slate-500 hover:bg-slate-600 shadow-slate-500/30', 'fa-ban', 'إلغاء', 'button', null],
                    'rto' => ['bg-orange-600 hover:bg-orange-700 shadow-orange-500/30', 'fa-undo-alt', 'بدء الإرجاع (RTO)', 'button', null],
                    default => ['bg-slate-500 hover:bg-slate-600 shadow-slate-500/30', 'fa-circle', $action, 'button', null],
                };
                $isLink = $btnConfig[3] === 'link';
            @endphp

            @if($isLink)
            <a href="{{ route($btnConfig[4], $task) }}"
               class="{{ $btnConfig[0] }} px-4 py-3.5 text-white font-bold rounded-xl transition-all inline-flex items-center justify-center gap-2 shadow-lg active:scale-[0.98]">
                <i class="fas {{ $btnConfig[1] }} text-base"></i>
                <span class="text-sm truncate">{{ $btnConfig[2] }}</span>
            </a>
            @else
            <button type="button" data-action="{{ $action }}" :disabled="loading"
                    class="{{ $btnConfig[0] }} px-4 py-3.5 text-white font-bold rounded-xl transition-all inline-flex items-center justify-center gap-2 shadow-lg active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas {{ $btnConfig[1] }} text-base"></i>
                <span class="text-sm truncate">{{ $btnConfig[2] }}</span>
            </button>
            @endif
        @endforeach
    </div>

    @if($offeredToMe)
    <div class="mt-3 pt-3 border-t border-slate-100 flex items-start gap-1.5 text-[11px] text-amber-800 bg-amber-50 border border-amber-200/60 rounded-xl p-3">
        <i class="fas fa-clock text-[10px] mt-0.5 flex-shrink-0"></i>
        <span><strong>معروضة عليك مؤقتاً</strong> — اقبلها قبل انتهاء المهلة أو ارفضها</span>
    </div>
    @elseif($canSelfAssign)
    <div class="mt-3 pt-3 border-t border-slate-100 flex items-start gap-1.5 text-[11px] text-indigo-800 bg-indigo-50 border border-indigo-200/60 rounded-xl p-3">
        <i class="fas fa-coins text-[10px] mt-0.5 flex-shrink-0"></i>
        <span>أسندها لنفسك واحصل على مكافأة <strong>+{{ number_format(config('delivery.self_assign_bonus_per_task', 5), 0) }} ر.س</strong></span>
    </div>
    @elseif($task->status->value === 'assigned' && $isMyTask)
    <div class="mt-3 pt-3 border-t border-slate-100 flex items-start gap-1.5 text-[11px] text-sky-800 bg-sky-50 border border-sky-200/60 rounded-xl p-3">
        <i class="fas fa-info-circle text-[10px] mt-0.5 flex-shrink-0"></i>
        <span><strong>تم إسناد المهمة لك من المشرف</strong> — اقبلها لبدء التنفيذ</span>
    </div>
    @endif
</div>
@elseif(in_array($task->status->value, ['pending_assignment', 'expired_offer']))
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-slate-50 to-slate-100 border border-slate-200/60 p-4 flex items-center gap-3 shadow-sm">
    <div class="w-10 h-10 rounded-xl bg-slate-200 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-info-circle text-slate-500"></i>
    </div>
    <div class="flex-1 text-[11px] text-slate-700 leading-relaxed">
        @if($task->status->value === 'pending_assignment')
            <strong>هذه المهمة بانتظار الإسناد</strong> — غير متاحة لك حالياً (خارج التغطية أو الحمل ممتلئ)
        @else
            <strong>انتهى عرض هذه المهمة</strong> — ستُعرض على مندوب آخر تلقائياً
        @endif
    </div>
</div>
@endif

{{-- ═══ Missing Warehouse Warning ═══ --}}
@if(!$task->pickup_warehouse_id && in_array($task->status->value, ['assigned', 'accepted', 'heading_to_warehouse']))
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-amber-50 to-orange-50 border border-amber-200/60 p-4 flex items-center gap-3 shadow-sm">
    <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-warehouse text-amber-600"></i>
    </div>
    <div class="flex-1 text-[11px] text-amber-800">
        <strong>لا يوجد مستودع استلام محدَّد</strong> — تواصل مع الإدارة قبل التوجه
    </div>
</div>
@endif

{{-- ═══ Main Grid ═══ --}}
<div class="grid lg:grid-cols-3 gap-4 sm:gap-6">

    {{-- Left Column --}}
    <div class="lg:col-span-2 space-y-4 sm:space-y-6">

        {{-- Customer Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-user text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات العميل</h3>
            </div>

            <div class="p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 mb-5">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <img src="{{ $task->customer->user->avatar_url ?? '' }}"
                             alt="{{ $task->customer->user->full_name ?? 'عميل' }}"
                             class="w-14 h-14 rounded-xl ring-2 ring-white shadow-sm object-cover shrink-0"
                             decoding="async"
                             onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($task->customer->user->full_name ?? 'User') }}&background=6366f1&color=fff';">

                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $task->customer->user->full_name ?? '—' }}</p>
                            <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 inline-flex items-center gap-1" dir="ltr">
                                <i class="fas fa-phone text-[10px]"></i>
                                <span>{{ $task->customer->user->phone ?? '—' }}</span>
                            </p>
                        </div>
                    </div>

                    @if($task->customer->user->phone)
                    <div class="flex gap-2 shrink-0">
                        <a href="tel:{{ $task->customer->user->phone }}"
                           class="w-11 h-11 bg-emerald-100 hover:bg-emerald-200 text-emerald-700 rounded-xl flex items-center justify-center active:scale-95 transition-all shadow-sm"
                           title="اتصال">
                            <i class="fas fa-phone text-sm"></i>
                        </a>
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $task->customer->user->phone) }}"
                           target="_blank"
                           class="w-11 h-11 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl flex items-center justify-center active:scale-95 transition-all shadow-md shadow-emerald-500/30"
                           title="واتساب">
                            <i class="fab fa-whatsapp text-lg"></i>
                        </a>
                    </div>
                    @endif
                </div>

                <div class="bg-gradient-to-l from-sky-50 to-indigo-50 border border-sky-200/60 rounded-xl p-4 mb-3">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-lg bg-sky-100 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-map-marker-alt text-sky-600 text-xs"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[10px] text-sky-700 font-bold mb-1">عنوان التسليم</p>
                            <div class="text-xs sm:text-sm text-slate-800 space-y-0.5">
                                @if(data_get($task->delivery_address_snapshot, 'city'))
                                <p><strong class="text-slate-900">المدينة:</strong> {{ data_get($task->delivery_address_snapshot, 'city') }}</p>
                                @endif
                                @if(data_get($task->delivery_address_snapshot, 'district'))
                                <p><strong class="text-slate-900">الحي:</strong> {{ data_get($task->delivery_address_snapshot, 'district') }}</p>
                                @endif
                                @if(data_get($task->delivery_address_snapshot, 'street'))
                                <p><strong class="text-slate-900">الشارع:</strong> {{ data_get($task->delivery_address_snapshot, 'street') }}</p>
                                @endif
                                @if(data_get($task->delivery_address_snapshot, 'building_number'))
                                <p class="text-[11px]">
                                    <strong class="text-slate-900">المبنى:</strong> {{ data_get($task->delivery_address_snapshot, 'building_number') }}
                                    @if(data_get($task->delivery_address_snapshot, 'apartment_number'))
                                    · شقة {{ data_get($task->delivery_address_snapshot, 'apartment_number') }}
                                    @endif
                                    @if(data_get($task->delivery_address_snapshot, 'floor_number'))
                                    · دور {{ data_get($task->delivery_address_snapshot, 'floor_number') }}
                                    @endif
                                </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if(data_get($task->delivery_address_snapshot, 'additional_directions'))
                <div class="bg-amber-50 border border-amber-200/60 rounded-xl p-3 mb-3">
                    <p class="text-[11px] text-amber-800 flex items-start gap-1.5">
                        <i class="fas fa-info-circle text-amber-600 text-[10px] mt-0.5 shrink-0"></i>
                        <span><strong>ملاحظة العميل:</strong> {{ data_get($task->delivery_address_snapshot, 'additional_directions') }}</span>
                    </p>
                </div>
                @endif

                @if($task->delivery_lat && $task->delivery_lng)
                <div class="grid grid-cols-2 gap-2">
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $task->delivery_lat }},{{ $task->delivery_lng }}&travelmode=driving"
                       target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-gradient-to-l from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-lg shadow-sky-500/30 transition-all">
                        <i class="fas fa-route text-[10px]"></i>
                        <span>الملاحة</span>
                    </a>
                    <a href="https://www.google.com/maps?q={{ $task->delivery_lat }},{{ $task->delivery_lng }}"
                       target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-white hover:bg-sky-50 border-2 border-sky-200 hover:border-sky-300 text-sky-700 text-xs font-bold rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-map text-[10px]"></i>
                        <span>عرض الخريطة</span>
                    </a>
                </div>
                @endif
            </div>
        </div>

        {{-- Order Items --}}
        @if($task->subOrder && $task->subOrder->items->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-box-open text-white text-[10px]"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">محتويات الشحنة</h3>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full">
                    <i class="fas fa-cube text-[8px]"></i>
                    {{ $task->subOrder->items->count() }} عنصر
                </span>
            </div>

            <div class="p-4 sm:p-5 space-y-2.5">
                @foreach($task->subOrder->items as $item)
                <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200/60 rounded-xl hover:bg-slate-100/70 transition-colors">
                    <img src="{{ $item->product_image ?? 'https://placehold.co/64x64?text=؟' }}"
                         alt="{{ $item->product_name }}"
                         class="w-12 h-12 rounded-lg object-cover bg-white ring-2 ring-white shadow-sm shrink-0"
                         decoding="async"
                         onerror="this.onerror=null;this.src='https://placehold.co/64x64?text=؟';">

                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $item->product_name }}</p>
                        @if($item->variant_details)
                        <p class="text-[10px] text-slate-500 truncate">
                            {{ collect($item->variant_details)->pluck('value')->implode(' / ') }}
                        </p>
                        @endif
                        <p class="text-[9px] text-slate-400 font-mono mt-0.5">SKU: {{ $item->product_sku ?? '—' }}</p>
                    </div>

                    <div class="text-center shrink-0">
                        <p class="text-lg sm:text-xl font-bold text-indigo-600 tabular-nums leading-none">{{ $item->quantity }}</p>
                        <p class="text-[9px] text-slate-500 font-bold mt-0.5">قطعة</p>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50 grid grid-cols-3 gap-3 text-center">
                <div>
                    <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $task->pieces_count }}</p>
                    <p class="text-[10px] text-slate-500 font-bold mt-0.5">إجمالي القطع</p>
                </div>
                <div>
                    <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 2) : '—' }}</p>
                    <p class="text-[10px] text-slate-500 font-bold mt-0.5">الوزن (كجم)</p>
                </div>
                <div>
                    <p class="font-bold text-emerald-600 text-sm tabular-nums">{{ number_format($task->task_value, 0) }}</p>
                    <p class="text-[10px] text-slate-500 font-bold mt-0.5">القيمة (ر.س)</p>
                </div>
            </div>
        </div>
        @endif

        {{-- Attempts --}}
        @if($task->attempts->count() > 0)
        <div data-task-attempts-card class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-rose-50 via-white to-rose-50/30 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-redo text-white text-[10px]"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">محاولات التوصيل</h3>
                </div>
                <span data-task-attempts-count class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-full tabular-nums">
                    {{ $task->attempts->count() }} / {{ $settings['max_attempts'] }}
                </span>
            </div>

            <div data-task-attempts-list class="p-4 sm:p-5 space-y-2.5">
                @foreach($task->attempts as $attempt)
                <div class="flex items-start gap-3 p-3 bg-rose-50/50 border border-rose-200/60 rounded-xl">
                    <div class="w-9 h-9 rounded-lg bg-rose-100 flex items-center justify-center flex-shrink-0">
                        <span class="font-bold text-rose-700 text-xs tabular-nums">{{ $attempt->attempt_number }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-1 flex-wrap">
                            <span class="font-bold text-xs text-rose-800">{{ $attempt->result->label() }}</span>
                            <span class="text-[10px] text-slate-500 font-bold tabular-nums">{{ $attempt->attempted_at->format('H:i · d/m') }}</span>
                        </div>
                        @if($attempt->notes)
                        <p class="text-[11px] text-slate-600 flex items-start gap-1">
                            <i class="fas fa-comment text-slate-400 text-[9px] mt-0.5"></i>
                            <span>{{ $attempt->notes }}</span>
                        </p>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Logs --}}
        @if($task->logs->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-history text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">سجل الأحداث</h3>
            </div>

            <div class="p-4 sm:p-5">
                <div class="space-y-3 relative">
                    <div class="absolute top-0 bottom-0 end-5 w-0.5 bg-slate-200"></div>
                    @foreach($task->logs->take(15) as $log)
                    <div class="flex gap-3 relative">
                        <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 ring-4 ring-white z-10 shadow-sm">
                            <i class="fas {{ $log->changer_icon ?? 'fa-circle' }} text-indigo-600 text-[10px]"></i>
                        </div>
                        <div class="flex-1 pt-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <p class="text-xs sm:text-sm font-bold text-slate-800">
                                    {{ $log->comment ?? ($log->new_status ? \App\Enums\Delivery\TaskStatus::tryFrom($log->new_status)?->label() : '—') }}
                                </p>
                                <span class="text-[10px] text-slate-500 font-bold tabular-nums shrink-0">
                                    {{ $log->created_at?->format('H:i · d/m') ?? '—' }}
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-500 mt-0.5 inline-flex items-center gap-1">
                                <i class="fas fa-user-circle text-[9px]"></i>
                                <span>{{ $log->changer_type_label ?? $log->changer_type }}</span>
                            </p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Right Column --}}
    <div class="space-y-4 sm:space-y-6">

        {{-- Commission --}}
        @php $commission = (float) $task->total_commission; $hasCommission = $commission > 0; @endphp

        <div @class([
            'relative overflow-hidden rounded-2xl md:rounded-3xl border-2 shadow-sm p-5',
            'bg-gradient-to-br from-emerald-50 to-teal-50 border-emerald-300/60' => $hasCommission,
            'bg-gradient-to-br from-slate-50 to-slate-100 border-slate-200' => !$hasCommission,
        ])>
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative">
                <div class="flex items-center gap-3 mb-3">
                    <div @class(['w-11 h-11 rounded-xl flex items-center justify-center shadow-md shrink-0', 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-emerald-500/30' => $hasCommission, 'bg-slate-200 shadow-slate-300/30' => !$hasCommission])>
                        <i @class(['fas fa-coins', 'text-white' => $hasCommission, 'text-slate-500' => !$hasCommission])></i>
                    </div>
                    <div class="min-w-0">
                        <p @class(['text-[11px] font-bold', 'text-emerald-700' => $hasCommission, 'text-slate-600' => !$hasCommission])>العمولة المتوقعة</p>
                        @if($hasCommission)
                        <p class="text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($commission, 2) }} <span class="text-sm font-bold">ر.س</span></p>
                        @else
                        <p class="text-lg font-bold text-slate-600">جاري الحساب</p>
                        @endif
                    </div>
                </div>
                @if($hasCommission && $task->bonus_commission > 0)
                <div class="space-y-1.5 text-[11px] pt-3 border-t border-emerald-200/60">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600 font-bold">العمولة الأساسية</span>
                        <span class="font-bold text-slate-800 tabular-nums">{{ number_format($task->base_commission, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600 font-bold">مكافأة</span>
                        <span class="font-bold text-emerald-600 tabular-nums">+{{ number_format($task->bonus_commission, 2) }}</span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- Task Info --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info-circle text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm">معلومات المهمة</h3>
            </div>
            <div class="p-4 sm:p-5 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 font-bold inline-flex items-center gap-1"><i class="fas fa-user text-[10px]"></i><span>المندوب</span></span>
                    <span class="font-bold text-slate-800 truncate">{{ $task->agent?->short_name ?: '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 font-bold inline-flex items-center gap-1"><i class="fas fa-store text-[10px]"></i><span>الفرع</span></span>
                    <span class="font-bold text-slate-800 truncate max-w-[60%] text-end">{{ $task->branch?->store?->name ?? '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 font-bold inline-flex items-center gap-1"><i class="fas fa-warehouse text-[10px]"></i><span>المستودع</span></span>
                    @if($task->pickupWarehouse)
                    <span class="font-bold text-slate-800 truncate max-w-[60%] text-end">{{ $task->pickupWarehouse->name }}</span>
                    @else
                    <span class="font-bold text-amber-600 inline-flex items-center gap-1"><i class="fas fa-exclamation-triangle text-[9px]"></i><span>غير محدد</span></span>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 font-bold inline-flex items-center gap-1"><i class="fas fa-tag text-[10px]"></i><span>طريقة الإسناد</span></span>
                    <span class="font-bold text-slate-800 truncate">{{ $task->assignment_method ?? '—' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500 font-bold inline-flex items-center gap-1"><i class="fas fa-sync text-[10px]"></i><span>المحاولات</span></span>
                    <span data-task-attempt-info @class(['font-bold tabular-nums', 'text-rose-600' => $task->attempt_count >= $settings['max_attempts'], 'text-slate-800' => $task->attempt_count < $settings['max_attempts']])>
                        {{ $task->attempt_count }} / {{ $settings['max_attempts'] }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
                    <span class="text-slate-500 font-bold inline-flex items-center gap-1"><i class="fas fa-shield-alt text-[10px]"></i><span>POD المطلوب</span></span>
                    <span class="font-bold text-[10px]">
                        @if($task->task_value >= $settings['pod_id_verify_threshold'])
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-rose-100 text-rose-700 rounded font-bold"><i class="fas fa-id-card text-[8px]"></i><span>هوية + OTP + توقيع</span></span>
                        @elseif($task->task_value >= $settings['pod_otp_threshold'])
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded font-bold"><i class="fas fa-mobile-alt text-[8px]"></i><span>OTP + توقيع</span></span>
                        @else
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-emerald-100 text-emerald-700 rounded font-bold"><i class="fas fa-signature text-[8px]"></i><span>توقيع + صورة</span></span>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- Timeline --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-stream text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm">مسار المهمة</h3>
            </div>
            <div class="p-4 sm:p-5">
                @php
                    $timeline = [
                        'accepted_at'         => ['قبول المهمة', 'fa-check-circle'],
                        'picked_up_at'        => ['الاستلام من المستودع', 'fa-box-open'],
                        'customer_arrived_at' => ['الوصول للعميل', 'fa-map-marker-alt'],
                        'delivered_at'        => ['التسليم', 'fa-check-double'],
                    ];
                @endphp
                <div class="space-y-3">
                    @foreach($timeline as $field => $info)
                        @php $time = $task->{$field}; @endphp
                        <div class="flex items-center gap-3" data-timeline-field="{{ $field }}">
                            <div @class(['w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 transition-all', 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/30' => $time, 'bg-slate-200 text-slate-400' => !$time])>
                                <i class="fas {{ $info[1] }} text-[10px]"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p @class(['text-xs font-bold', 'text-slate-800' => $time, 'text-slate-400' => !$time])>{{ $info[0] }}</p>
                                <p class="text-[10px] text-slate-500 font-bold tabular-nums" data-timeline-time>{{ $time?->format('H:i · d/m') ?? '' }}</p>
                            </div>
                            @if($time)
                            <i class="fas fa-check-circle text-emerald-500 text-xs"></i>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- RTO --}}
        @if($task->rto)
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-orange-50 to-rose-50 border-2 border-orange-200/60 shadow-sm">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-orange-200/30 rounded-full blur-3xl"></div>
            <div class="relative p-4 sm:p-5">
                <div class="flex items-center gap-2.5 mb-3">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-orange-500 to-red-600 shadow-md shadow-orange-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-undo-alt text-white text-[10px]"></i>
                    </div>
                    <h3 class="font-bold text-orange-900 text-sm">إرجاع (RTO)</h3>
                </div>
                <div class="space-y-2 text-[11px]">
                    <div class="flex justify-between items-center"><span class="text-slate-600 font-bold">رقم RTO</span><span class="font-mono font-bold text-orange-900">{{ $task->rto->rto_number }}</span></div>
                    <div class="flex justify-between items-center"><span class="text-slate-600 font-bold">السبب</span><span class="font-bold text-orange-800">{{ $task->rto->reason->label() }}</span></div>
                    <div class="flex justify-between items-center"><span class="text-slate-600 font-bold">الحالة</span><span class="font-bold text-orange-800">{{ $task->rto->status }}</span></div>
                    <div class="flex justify-between items-center pt-2 border-t border-orange-200/60"><span class="text-slate-600 font-bold">تعويضك</span><span class="font-bold text-emerald-600 tabular-nums">+{{ number_format($task->rto->agent_compensation, 2) }} ر.س</span></div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

{{-- ═══ Modals ═══ --}}

{{-- Reject --}}
<div x-show="modals.reject" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="closeModal('reject')"
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeModal('reject')"></div>
    <div @click.stop x-transition.scale.duration.150ms class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200/50">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-rose-950 to-slate-900 p-5">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-rose-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-times-circle text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-white text-base">رفض المهمة</h3>
                    <p class="text-[11px] text-rose-200 mt-0.5">يرجى ذكر سبب واضح</p>
                </div>
            </div>
        </div>
        <form data-ajax-form data-action-type="reject" action="{{ route('agent.tasks.reject', $task) }}" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الرفض <span class="text-rose-500">*</span></label>
                <textarea name="reason" required rows="4" minlength="5" maxlength="500" placeholder="مثال: بعيد جداً، غير متاح..."
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all resize-none"></textarea>
            </div>
            <div class="bg-amber-50 border border-amber-200/60 rounded-xl p-3 text-[11px] text-amber-800 flex items-start gap-1.5">
                <i class="fas fa-exclamation-triangle text-amber-600 text-[10px] mt-0.5 shrink-0"></i>
                <span>سيتم عرض المهمة على مندوب آخر تلقائياً</span>
            </div>
            <div class="flex gap-2 pt-2 border-t border-slate-100">
                <button type="submit" class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-[0.98] transition-all">
                    تأكيد الرفض
                </button>
                <button type="button" @click="closeModal('reject')" class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Failed --}}
<div x-show="modals.failed" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="closeModal('failed')"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeModal('failed')"></div>
    <div @click.stop x-transition.scale.duration.150ms class="relative bg-white rounded-2xl md:rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200/50 my-8">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-rose-950 to-slate-900 p-5">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-rose-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-white text-base">تسجيل فشل التوصيل</h3>
                    <p class="text-[11px] text-rose-200 mt-0.5">المحاولة {{ $task->attempt_count + 1 }} من {{ $settings['max_attempts'] }}</p>
                </div>
            </div>
        </div>
        <form data-ajax-form data-action-type="failed" action="{{ route('agent.tasks.attempts.store', $task) }}" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="lat" :value="coords.lat">
            <input type="hidden" name="lng" :value="coords.lng">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الفشل <span class="text-rose-500">*</span></label>
                <select name="result" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white outline-none transition-all">
                    <option value="">اختر السبب</option>
                    @foreach(\App\Enums\Delivery\AttemptResult::cases() as $r)
                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">ملاحظات</label>
                <textarea name="notes" rows="3" maxlength="1000" placeholder="تفاصيل إضافية..."
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white outline-none transition-all resize-none"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">صورة (اختياري)</label>
                <input type="file" name="photo" accept="image/*" capture="environment"
                       class="w-full text-sm file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 transition-all cursor-pointer">
            </div>
            <div class="flex gap-2 pt-2 border-t border-slate-100">
                <button type="submit" class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-[0.98] transition-all">
                    تسجيل الفشل
                </button>
                <button type="button" @click="closeModal('failed')" class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Postpone --}}
<div x-show="modals.postpone" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="closeModal('postpone')"
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeModal('postpone')"></div>
    <div @click.stop x-transition.scale.duration.150ms class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200/50">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 p-5">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-pause-circle text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-white text-base">تأجيل المهمة</h3>
                    <p class="text-[11px] text-amber-200 mt-0.5">حدد التاريخ الجديد</p>
                </div>
            </div>
        </div>
        <form data-ajax-form data-action-type="postpone" action="{{ route('agent.tasks.postpone', $task) }}" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">التاريخ الجديد <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="new_date" required dir="ltr"
                       min="{{ now()->addHour()->format('Y-m-d\TH:i') }}"
                       class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">السبب</label>
                <textarea name="reason" rows="3" maxlength="500" placeholder="مثال: العميل غير جاهز..."
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white outline-none transition-all resize-none"></textarea>
            </div>
            <div class="flex gap-2 pt-2 border-t border-slate-100">
                <button type="submit" class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all">
                    تأكيد التأجيل
                </button>
                <button type="button" @click="closeModal('postpone')" class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

{{-- RTO --}}
<div x-show="modals.rto" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="closeModal('rto')"
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeModal('rto')"></div>
    <div @click.stop x-transition.scale.duration.150ms class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200/50">
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-orange-950 to-slate-900 p-5">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-orange-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-undo-alt text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-white text-base">بدء الإرجاع للمستودع</h3>
                    <p class="text-[11px] text-orange-200 mt-0.5">سيتم إرجاع الشحنة للمستودع</p>
                </div>
            </div>
        </div>
        <form data-ajax-form data-action-type="rto" action="{{ route('agent.tasks.rto', $task) }}" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">السبب <span class="text-rose-500">*</span></label>
                <select name="reason" required class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-orange-400 focus:bg-white outline-none transition-all">
                    <option value="">اختر السبب</option>
                    @foreach(\App\Enums\Delivery\RtoReason::cases() as $r)
                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">وصف</label>
                <textarea name="description" rows="3" maxlength="1000"
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-orange-400 focus:bg-white outline-none transition-all resize-none"></textarea>
            </div>
            @php $compensation = (float) config('delivery.rto_compensation', 10); @endphp
            @if($compensation > 0)
            <div class="bg-emerald-50 border border-emerald-200/60 rounded-xl p-3 text-[11px] text-emerald-800 flex items-start gap-1.5">
                <i class="fas fa-coins text-emerald-600 text-[10px] mt-0.5 shrink-0"></i>
                <span>ستحصل على تعويض <strong>{{ number_format($compensation, 2) }} ر.س</strong></span>
            </div>
            @endif
            <div class="flex gap-2 pt-2 border-t border-slate-100">
                <button type="submit" class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-orange-600 to-red-600 hover:from-orange-700 hover:to-red-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-orange-500/30 active:scale-[0.98] transition-all">
                    تأكيد الإرجاع
                </button>
                <button type="button" @click="closeModal('rto')" class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""></script>

<script>
/* ═══════════════════════════════════════════════════════════════
   ✅ Toast سفلي — رسائل احترافية أسفل الشاشة
═══════════════════════════════════════════════════════════════ */
function showToast(message, type = 'info', duration = 2500) {
    const colors = {
        success: 'from-emerald-600 to-teal-600',
        error:   'from-red-600 to-rose-600',
        info:    'from-indigo-600 to-purple-600',
        warning: 'from-amber-500 to-orange-600',
    };
    const icons = {
        success: 'fa-check-circle',
        error:   'fa-times-circle',
        info:    'fa-info-circle',
        warning: 'fa-exclamation-triangle',
    };

    const toast = document.createElement('div');
    toast.className = `bottom-toast fixed bottom-6 left-1/2 -translate-x-1/2 z-[10000]
                       px-5 py-3.5 rounded-2xl shadow-2xl
                       text-white text-sm font-bold
                       bg-gradient-to-l ${colors[type] || colors.info}
                       flex items-center gap-2.5
                       max-w-md w-auto text-center`;
    toast.innerHTML = `
        <i class="fas ${icons[type] || icons.info} text-base shrink-0"></i>
        <span>${message}</span>
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 200);
    }, duration);
}

function taskShowPage() {
    return {
        taskId: {{ $task->id }},
        currentStatus: '{{ $task->status->value }}',
        isMyTask: {{ $isMyTask ? 'true' : 'false' }},
        isActiveTask: {{ $isActiveTask ? 'true' : 'false' }},

        destinationLat: {{ $task->delivery_lat ?? 'null' }},
        destinationLng: {{ $task->delivery_lng ?? 'null' }},
        pickupLat: {{ $task->pickupWarehouse?->latitude ?? 'null' }},
        pickupLng: {{ $task->pickupWarehouse?->longitude ?? 'null' }},

        loading: false,
        routeLoading: false,

        coords: {
            lat: {{ $agent?->last_lat ?? 'null' }},
            lng: {{ $agent?->last_lng ?? 'null' }},
            accuracy: null,
        },

        gpsActive: false,
        gpsError: null,
        lastPingAt: null,
        pingTimer: null,

        route: { distance_km: null, eta_minutes: null },

        map: null, agentMarker: null, destMarker: null,
        pickupMarker: null, routeLine: null, hasFitBounds: false,

        modals: { reject: false, failed: false, postpone: false, rto: false },

        statusConfigs: {
            'pending_assignment':   { gradient: 'from-slate-600 to-slate-700',     icon: 'fa-hourglass-start',   label: 'بانتظار الإسناد',     progress: 5 },
            'offered_to_agent':     { gradient: 'from-amber-500 to-orange-500',    icon: 'fa-paper-plane',       label: 'معروضة عليك — اقبل أو ارفض', progress: 10 },
            'assigned':             { gradient: 'from-sky-500 to-indigo-600',      icon: 'fa-user-check',        label: 'تم الإسناد — بانتظار قبولك', progress: 10 },
            'accepted':             { gradient: 'from-indigo-600 to-purple-600',   icon: 'fa-check-circle',      label: 'مقبولة — ابدأ التوجه', progress: 25 },
            'rejected':             { gradient: 'from-rose-500 to-red-600',        icon: 'fa-times-circle',      label: 'مرفوضة',               progress: 5 },
            'expired_offer':        { gradient: 'from-slate-500 to-slate-600',     icon: 'fa-clock',             label: 'انتهى العرض',          progress: 5 },
            'heading_to_warehouse': { gradient: 'from-violet-500 to-purple-600',   icon: 'fa-warehouse',         label: 'في الطريق للمستودع',   progress: 40 },
            'at_warehouse':         { gradient: 'from-purple-600 to-indigo-600',   icon: 'fa-box',               label: 'في المستودع',          progress: 55 },
            'picked_up':            { gradient: 'from-indigo-600 to-sky-600',      icon: 'fa-box-open',          label: 'تم الاستلام — توجه للعميل', progress: 70 },
            'heading_to_customer':  { gradient: 'from-sky-600 to-purple-600',      icon: 'fa-motorcycle',        label: 'في الطريق للعميل',     progress: 85 },
            'arrived_at_customer':  { gradient: 'from-teal-500 to-emerald-600',    icon: 'fa-map-marker-alt',    label: 'وصلت للعميل — سجّل POD', progress: 95 },
            'delivery_attempted':   { gradient: 'from-orange-500 to-amber-500',    icon: 'fa-redo',              label: 'محاولة توصيل',         progress: 60 },
            'delivered':            { gradient: 'from-emerald-600 to-teal-600',    icon: 'fa-check-double',      label: 'تم التسليم بنجاح',     progress: 100 },
            'failed':               { gradient: 'from-rose-600 to-red-600',        icon: 'fa-times',             label: 'فشل التوصيل',          progress: 100 },
            'postponed':            { gradient: 'from-amber-500 to-yellow-500',    icon: 'fa-pause-circle',      label: 'مؤجل',                 progress: 50 },
            'returned_to_origin':   { gradient: 'from-orange-600 to-rose-600',     icon: 'fa-undo',              label: 'إرجاع للمستودع',       progress: 100 },
            'cancelled':            { gradient: 'from-slate-700 to-slate-800',     icon: 'fa-ban',               label: 'ملغي',                 progress: 100 },
        },

        actionTransitions: {
            'self_assign': 'assigned',
            'accept': 'accepted',
            'heading_to_warehouse': 'heading_to_warehouse',
            'at_warehouse': 'at_warehouse',
            'pickup': 'picked_up',
            'heading_to_customer': 'heading_to_customer',
            'arrived_at_customer': 'arrived_at_customer',
            'reject': 'rejected',
            'failed': 'delivery_attempted',
            'postpone': 'postponed',
            'rto': 'returned_to_origin',
            'cancel': 'cancelled',
        },

        actionsByStatus: {
            'pending_assignment': [],
            'offered_to_agent': ['accept', 'reject'],
            'assigned': ['accept', 'reject'],
            'accepted': ['heading_to_warehouse', 'cancel'],
            'heading_to_warehouse': ['at_warehouse'],
            'at_warehouse': ['pickup'],
            'picked_up': ['heading_to_customer'],
            'heading_to_customer': ['arrived_at_customer'],
            'arrived_at_customer': ['pod', 'failed', 'postpone'],
            'delivery_attempted': ['failed', 'postpone'],
            'failed': ['rto'],
        },

        actionButtonConfigs: {
            'self_assign': { class: 'bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 shadow-indigo-500/30', icon: 'fa-hand-pointer', text: 'أسند لنفسي' },
            'accept': { class: 'bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-emerald-500/30', icon: 'fa-check-circle', text: 'قبول المهمة' },
            'reject': { class: 'bg-rose-600 hover:bg-rose-700 shadow-rose-500/30', icon: 'fa-times-circle', text: 'رفض' },
            'heading_to_warehouse': { class: 'bg-violet-600 hover:bg-violet-700 shadow-violet-500/30', icon: 'fa-warehouse', text: 'التوجه للمستودع' },
            'at_warehouse': { class: 'bg-purple-600 hover:bg-purple-700 shadow-purple-500/30', icon: 'fa-map-marker-alt', text: 'وصلت المستودع' },
            'pickup': { class: 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-500/30', icon: 'fa-box-open', text: 'تأكيد الاستلام' },
            'heading_to_customer': { class: 'bg-sky-600 hover:bg-sky-700 shadow-sky-500/30', icon: 'fa-motorcycle', text: 'التوجه للعميل' },
            'arrived_at_customer': { class: 'bg-teal-600 hover:bg-teal-700 shadow-teal-500/30', icon: 'fa-map-marker-alt', text: 'وصلت للعميل' },
            'pod': { class: 'bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-emerald-500/30', icon: 'fa-camera', text: 'إثبات التسليم (POD)', isLink: true, href: '{{ route('agent.pod.show', $task) }}' },
            'failed': { class: 'bg-rose-500 hover:bg-rose-600 shadow-rose-500/30', icon: 'fa-times', text: 'فشل التسليم' },
            'postpone': { class: 'bg-amber-500 hover:bg-amber-600 shadow-amber-500/30', icon: 'fa-pause-circle', text: 'تأجيل' },
            'cancel': { class: 'bg-slate-500 hover:bg-slate-600 shadow-slate-500/30', icon: 'fa-ban', text: 'إلغاء' },
            'rto': { class: 'bg-orange-600 hover:bg-orange-700 shadow-orange-500/30', icon: 'fa-undo-alt', text: 'بدء الإرجاع (RTO)' },
        },

        init() {
            if (this._initialized) return;
            this._initialized = true;
            window.__taskPage = this;

            // ✅ ربط فوري (بدون انتظار)
            this.bindActionButtons();
            this.bindFormHandlers();

            // ✅ المهام الثقيلة في الخلفية
            this.$nextTick(() => {
                if (this.isActiveTask && this.destinationLat && this.destinationLng) {
                    this.initMap();
                    this.startGps();
                }
                this.startSlaCountdown();
                this.startOfferCountdown();
            });
        },

        bindActionButtons() {
            if (this._actionsBound) return;
            this._actionsBound = true;
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-action]');
                if (!btn || btn.disabled) return;
                e.preventDefault();
                this.performAction(btn.dataset.action);
            });
        },

        bindFormHandlers() {
            document.querySelectorAll('form[data-ajax-form]').forEach(form => {
                if (form._bound) return;
                form._bound = true;
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.submitFormAjax(form);
                });
            });
        },

        async submitFormAjax(form) {
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalHTML = submitBtn?.innerHTML;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            }

            try {
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) throw new Error(data.message || 'فشل الطلب');

                const action = form.dataset.actionType || this.detectFormAction(form.action);
                const newStatus = data.status || this.actionTransitions[action];

                this.closeAllModals();

                if (newStatus) {
                    this.currentStatus = newStatus;
                    this.updateTaskUI(newStatus);
                }

                showToast(data.message || '✅ تم بنجاح', 'success');

            } catch (err) {
                showToast(err.message || 'حدث خطأ', 'error');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalHTML;
                }
            }
        },

        detectFormAction(url) {
            if (url.includes('/reject')) return 'reject';
            if (url.includes('/attempts')) return 'failed';
            if (url.includes('/postpone')) return 'postpone';
            if (url.includes('/rto')) return 'rto';
            return null;
        },

        closeAllModals() {
            Object.keys(this.modals).forEach(k => this.modals[k] = false);
            document.body.style.overflow = '';
        },

        updateTaskUI(newStatus) {
            const config = this.statusConfigs[newStatus];
            if (!config) return;

            const header = document.querySelector('[data-task-header]');
            if (header) {
                Object.values(this.statusConfigs).forEach(c => {
                    c.gradient.split(' ').forEach(cls => header.classList.remove(cls));
                });
                config.gradient.split(' ').forEach(cls => header.classList.add(cls));
            }

            const icon = document.querySelector('[data-task-icon]');
            if (icon) icon.className = `fas ${config.icon} text-2xl sm:text-3xl`;

            const statusText = document.querySelector('[data-task-status-text]');
            if (statusText) statusText.textContent = config.label;

            const bar = document.querySelector('[data-task-progress-bar]');
            if (bar) bar.style.width = config.progress + '%';
            const pct = document.querySelector('[data-task-progress-text]');
            if (pct) pct.textContent = config.progress + '%';

            this.renderActionsForStatus(newStatus);

            if (newStatus === 'accepted') this.isMyTask = true;
        },

        renderActionsForStatus(newStatus) {
            const section = document.querySelector('[data-task-actions-section]');
            if (!section) return;

            const actions = this.actionsByStatus[newStatus] || [];

            if (actions.length === 0) {
                section.innerHTML = `
                    <div class="flex items-center gap-2 mb-0">
                        <span class="w-2 h-2 bg-slate-400 rounded-full"></span>
                        <p class="text-sm font-bold text-slate-700">لا توجد إجراءات مطلوبة حالياً</p>
                    </div>`;
                return;
            }

            const gridClass = actions.length === 1 ? 'grid-cols-1'
                            : actions.length === 2 ? 'grid-cols-2'
                            : 'grid-cols-3';

            const buttonsHtml = actions.map(action => this.renderActionButton(action)).join('');

            section.innerHTML = `
                <div class="flex items-center gap-2 mb-4">
                    <span class="w-2 h-2 bg-indigo-500 rounded-full animate-pulse ring-4 ring-indigo-500/20"></span>
                    <p class="text-sm font-bold text-slate-800">الإجراء المطلوب</p>
                </div>
                <div data-task-actions-grid class="grid gap-2.5 ${gridClass}">
                    ${buttonsHtml}
                </div>`;
        },

        renderActionButton(action) {
            const c = this.actionButtonConfigs[action];
            if (!c) return '';
            if (c.isLink) {
                return `<a href="${c.href}" class="${c.class} px-4 py-3.5 text-white font-bold rounded-xl transition-all inline-flex items-center justify-center gap-2 shadow-lg active:scale-[0.98]">
                    <i class="fas ${c.icon} text-base"></i>
                    <span class="text-sm truncate">${c.text}</span>
                </a>`;
            }
            return `<button type="button" data-action="${action}" class="${c.class} px-4 py-3.5 text-white font-bold rounded-xl transition-all inline-flex items-center justify-center gap-2 shadow-lg active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas ${c.icon} text-base"></i>
                <span class="text-sm truncate">${c.text}</span>
            </button>`;
        },

        // ═══════════════════════════════════════════════════════════
        // ✅ performAction — Optimistic UI (بدون تأخير)
        // ═══════════════════════════════════════════════════════════
        async performAction(action) {
            // مودال
            if (['reject', 'failed', 'postpone', 'rto'].includes(action)) {
                this.openModal(action);
                return;
            }

            // تأكيدات
            if (action === 'self_assign' && !confirm('هل تريد إسناد هذه المهمة لنفسك؟')) return;
            if (action === 'accept' && !confirm('تأكيد قبول المهمة؟')) return;

            let reason = null;
            if (action === 'cancel') {
                reason = prompt('سبب الإلغاء:');
                if (!reason) return;
            }
            if (action === 'pickup' && !confirm('تأكيد استلام الشحنة من المستودع؟')) return;

            const endpoints = {
                'self_assign': { url: `/agent/tasks/${this.taskId}/self-assign`, body: null },
                'accept': { url: `/agent/tasks/${this.taskId}/accept`, body: null },
                'cancel': { url: `/agent/tasks/${this.taskId}/status`, body: { status: 'cancelled', note: reason } },
                'pickup': { url: `/agent/tasks/${this.taskId}/pickup`, body: { barcode: null, notes: 'تم الاستلام من المستودع' } },
                'heading_to_warehouse': { url: `/agent/tasks/${this.taskId}/status`, body: { status: 'heading_to_warehouse' } },
                'at_warehouse': { url: `/agent/tasks/${this.taskId}/status`, body: { status: 'at_warehouse' } },
                'heading_to_customer': { url: `/agent/tasks/${this.taskId}/status`, body: { status: 'heading_to_customer' } },
                'arrived_at_customer': { url: `/agent/tasks/${this.taskId}/status`, body: { status: 'arrived_at_customer' } },
            };

            const endpoint = endpoints[action];
            if (!endpoint) return;

            // ✅ 1) Optimistic: احفظ الحالة القديمة وحدث فوراً
            const previousStatus = this.currentStatus;
            const expectedStatus = this.actionTransitions[action];
            if (expectedStatus) {
                this.currentStatus = expectedStatus;
                this.updateTaskUI(expectedStatus);
            }

            this.loading = true;

            try {
                const options = {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                };
                if (endpoint.body) {
                    options.headers['Content-Type'] = 'application/json';
                    options.body = JSON.stringify(endpoint.body);
                }

                const res = await fetch(endpoint.url, options);
                const data = await res.json().catch(() => ({}));

                if (!res.ok || !data.success) throw new Error(data.message || 'فشل الإجراء');

                // ✅ 2) إذا رجع الخادم حالة مختلفة — حدثها
                if (data.status && data.status !== expectedStatus) {
                    this.currentStatus = data.status;
                    this.updateTaskUI(data.status);
                }

                showToast(data.message || '✅ تم بنجاح', 'success');

            } catch (err) {
                // ❌ 3) فشل → rollback
                this.currentStatus = previousStatus;
                this.updateTaskUI(previousStatus);
                showToast(err.message || 'حدث خطأ', 'error');
            } finally {
                this.loading = false;
            }
        },

        openModal(name) {
            this.modals[name] = true;
            document.body.style.overflow = 'hidden';
        },

        closeModal(name) {
            this.modals[name] = false;
            document.body.style.overflow = '';
        },

        // ═══════════════════════════════════════════════════════════
        // Map Init
        // ═══════════════════════════════════════════════════════════
        initMap() {
            if (this.map) return;
            if (typeof L === 'undefined') { setTimeout(() => this.initMap(), 200); return; }
            const container = document.getElementById('agent-map');
            if (!container) return;
            if (container._leaflet_id) delete container._leaflet_id;
            const center = [
                this.coords.lat || this.destinationLat || 15.3694,
                this.coords.lng || this.destinationLng || 44.1910,
            ];
            try {
                this.map = L.map('agent-map', { center, zoom: 13, zoomControl: true, attributionControl: false });
            } catch (e) {
                container.innerHTML = '';
                try { this.map = L.map('agent-map', { center, zoom: 13 }); } catch (e2) { return; }
            }
            L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png?key=cb1_4c1t_1_358f77d724594dc4f8529302', {
                maxZoom: 20, subdomains: 'abcd', crossOrigin: true, attribution: '© OSM © CARTO',
            }).addTo(this.map);
            L.control.attribution({ position: 'bottomleft', prefix: false }).addAttribution('© OSM').addTo(this.map);
            this.updateMarkers(true);
            setTimeout(() => this.map?.invalidateSize(), 200);
        },

        updateMarkers(fitBounds = false) {
            if (!this.map) return;

            if (this.destinationLat && this.destinationLng) {
                const icon = L.divIcon({
                    className: '',
                    html: '<div class="customer-marker-icon"><i class="fas fa-home"></i></div>',
                    iconSize: [40, 40], iconAnchor: [20, 20],
                });
                if (!this.destMarker) {
                    this.destMarker = L.marker([this.destinationLat, this.destinationLng], { icon, title: 'موقع العميل' }).addTo(this.map);
                }
            }

            if (this.pickupLat && this.pickupLng) {
                const icon = L.divIcon({
                    className: '',
                    html: '<div class="warehouse-marker-icon"><i class="fas fa-warehouse"></i></div>',
                    iconSize: [36, 36], iconAnchor: [18, 18],
                });
                if (!this.pickupMarker) {
                    this.pickupMarker = L.marker([this.pickupLat, this.pickupLng], { icon, title: 'المستودع' }).addTo(this.map);
                }
            }

            if (this.coords.lat && this.coords.lng) {
                const icon = L.divIcon({
                    className: '',
                    html: '<div class="agent-marker-pulse"><div class="agent-icon"><i class="fas fa-motorcycle"></i></div></div>',
                    iconSize: [50, 50], iconAnchor: [25, 25],
                });
                if (!this.agentMarker) {
                    this.agentMarker = L.marker([this.coords.lat, this.coords.lng], { icon, title: 'موقعك' }).addTo(this.map);
                } else {
                    this.agentMarker.setLatLng([this.coords.lat, this.coords.lng]);
                }

                if (this.destinationLat && this.destinationLng) {
                    const coords = [
                        [this.coords.lat, this.coords.lng],
                        [this.destinationLat, this.destinationLng],
                    ];
                    if (!this.routeLine) {
                        this.routeLine = L.polyline(coords, { color: '#4f46e5', weight: 3, dashArray: '8, 8', opacity: 0.7 }).addTo(this.map);
                    } else {
                        this.routeLine.setLatLngs(coords);
                    }
                }
            }

            if (fitBounds && !this.hasFitBounds) {
                const points = [];
                if (this.coords.lat && this.coords.lng) points.push([this.coords.lat, this.coords.lng]);
                if (this.destinationLat && this.destinationLng) points.push([this.destinationLat, this.destinationLng]);
                if (this.pickupLat && this.pickupLng) points.push([this.pickupLat, this.pickupLng]);
                if (points.length >= 2) {
                    this.map.fitBounds(points, { padding: [50, 50] });
                    this.hasFitBounds = true;
                } else if (points.length === 1) {
                    this.map.setView(points[0], 15);
                    this.hasFitBounds = true;
                }
            }
        },

        // ═══════════════════════════════════════════════════════════
        // GPS
        // ═══════════════════════════════════════════════════════════
        toggleGps() { this.gpsActive ? this.stopGps() : this.startGps(); },

        startGps() {
            if (!navigator.geolocation) { this.gpsError = 'متصفحك لا يدعم تحديد الموقع'; return; }
            this.gpsActive = true;
            this.gpsError = null;
            this.sendPing();
            if (this.pingTimer) clearInterval(this.pingTimer);
            this.pingTimer = setInterval(() => this.sendPing(), 30000);
        },

        stopGps() {
            if (this.pingTimer) { clearInterval(this.pingTimer); this.pingTimer = null; }
            this.gpsActive = false;
        },

        async sendPing() {
            return new Promise((resolve) => {
                if (!navigator.geolocation) { this.gpsError = 'متصفحك لا يدعم تحديد الموقع'; return resolve(); }
                navigator.geolocation.getCurrentPosition(
                    async (pos) => {
                        this.coords.lat = pos.coords.latitude;
                        this.coords.lng = pos.coords.longitude;
                        this.coords.accuracy = Math.round(pos.coords.accuracy);
                        try {
                            const res = await fetch('{{ route('agent.ping') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: JSON.stringify({
                                    lat: this.coords.lat, lng: this.coords.lng,
                                    accuracy: this.coords.accuracy, task_id: this.taskId,
                                }),
                            });
                            if (res.ok) {
                                const json = await res.json();
                                this.lastPingAt = new Date();
                                this.gpsError = null;
                                const routeData = json.route || json.data || json;
                                if (routeData.distance_km || routeData.distance) {
                                    this.route.distance_km = routeData.distance_km || routeData.distance;
                                }
                                if (routeData.eta_minutes || routeData.duration) {
                                    this.route.eta_minutes = routeData.eta_minutes || routeData.duration;
                                }
                                this.updateMarkers();
                            } else {
                                this.gpsError = 'فشل الاتصال بالخادم';
                            }
                        } catch (err) { this.gpsError = 'حدث خطأ أثناء إرسال الموقع'; }
                        resolve();
                    },
                    (err) => { this.gpsError = this.geolocationErrorMessage(err); resolve(); },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 5000 }
                );
            });
        },

        geolocationErrorMessage(err) {
            switch (err.code) {
                case 1: return 'تم رفض الوصول للموقع.';
                case 2: return 'الموقع غير متاح. تأكد من تشغيل GPS.';
                case 3: return 'انتهت مهلة تحديد الموقع.';
                default: return 'فشل تحديد الموقع.';
            }
        },

        locateMe() {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.coords.lat = pos.coords.latitude;
                    this.coords.lng = pos.coords.longitude;
                    if (this.map) this.map.setView([this.coords.lat, this.coords.lng], 16);
                    this.updateMarkers();
                },
                () => showToast('تعذر تحديد موقعك', 'error'),
                { enableHighAccuracy: true, timeout: 10000 }
            );
        },

        async recalculateRoute() {
            if (this.routeLoading) return;
            this.routeLoading = true;
            await this.sendPing();
            this.routeLoading = false;
            showToast('✅ تم تحديث المسار', 'success');
        },

        // ═══════════════════════════════════════════════════════════
        // Timers
        // ═══════════════════════════════════════════════════════════
        startSlaCountdown() {
            const update = () => {
                document.querySelectorAll('[data-sla]').forEach(el => {
                    const dueAt = parseInt(el.dataset.sla) * 1000;
                    const diff = dueAt - Date.now();
                    const span = el.querySelector('.sla-countdown');
                    if (!span) return;
                    if (diff <= 0) {
                        const overdue = Math.abs(diff);
                        const h = Math.floor(overdue / 3600000);
                        const m = Math.floor((overdue % 3600000) / 60000);
                        span.textContent = `متأخر ${h > 0 ? h + 'س ' : ''}${m}د`;
                        return;
                    }
                    const h = Math.floor(diff / 3600000);
                    const m = Math.floor((diff % 3600000) / 60000);
                    span.textContent = h > 0 ? `متبقي ${h}س ${m}د` : `متبقي ${m} دقيقة`;
                });
            };
            update();
            setInterval(update, 60000);
        },

        startOfferCountdown() {
            const update = () => {
                document.querySelectorAll('[data-expires]').forEach(el => {
                    const expiresAt = parseInt(el.dataset.expires) * 1000;
                    const diff = expiresAt - Date.now();
                    const countdown = el.querySelector('.countdown');
                    if (!countdown) return;
                    if (diff <= 0) { countdown.textContent = 'انتهت'; return; }
                    const minutes = Math.floor(diff / 60000);
                    const seconds = Math.floor((diff % 60000) / 1000);
                    countdown.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;
                });
            };
            update();
            setInterval(update, 1000);
        },

        // ═══════════════════════════════════════════════════════════
        // Computed
        // ═══════════════════════════════════════════════════════════
        get etaText() {
            const m = this.route.eta_minutes;
            if (m == null) return '—';
            if (m < 1) return '<1 د';
            if (m < 60) return `${m} د`;
            return `${Math.floor(m / 60)}س ${m % 60}د`;
        },

        get distanceText() {
            const km = this.route.distance_km;
            if (km == null) return '—';
            if (km < 1) return `${Math.round(km * 1000)} م`;
            return `${km.toFixed(1)} كم`;
        },

        get lastPingText() {
            if (!this.lastPingAt) return 'الآن';
            const secs = Math.floor((Date.now() - this.lastPingAt.getTime()) / 1000);
            if (secs < 10) return 'الآن';
            if (secs < 60) return `منذ ${secs} ث`;
            return `منذ ${Math.floor(secs / 60)} د`;
        },

        get googleMapsUrl() {
            if (!this.destinationLat || !this.destinationLng) return '#';
            return `https://www.google.com/maps/dir/?api=1&destination=${this.destinationLat},${this.destinationLng}&travelmode=driving`;
        },

        get wazeUrl() {
            if (!this.destinationLat || !this.destinationLng) return '#';
            return `https://waze.com/ul?ll=${this.destinationLat},${this.destinationLng}&navigate=yes`;
        },
    };
}
</script>
@endpush