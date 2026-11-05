@extends('layouts.app')
@section('title', 'الإسناد')
@section('page-title', 'إدارة الإسناد')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8" x-data="assignmentPanel()" x-init="init()">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-route text-white text-xl sm:text-2xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-baseline gap-2 flex-wrap">
                            <h1 id="tasks-total-count" class="text-xl sm:text-2xl md:text-3xl font-black text-white tracking-tight tabular-nums">{{ $tasks->total() }}</h1>
                            <p class="text-sm sm:text-base text-indigo-100 font-bold">مهمة</p>
                        </div>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-1 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>بانتظار الإسناد أو معروضة على مندوبين</span>
                        </p>
                    </div>
                </div>

                {{-- Quick Stats --}}
                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    <div data-stat-badge="pending_assignment"
                         style="{{ ($stats['pending'] ?? 0) > 0 ? '' : 'display:none;' }}"
                         class="inline-flex flex-col items-center min-w-[80px] bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-xl px-3 py-2">
                        <p id="pending_assignment-count" class="text-lg font-bold text-white tabular-nums">{{ $stats['pending'] ?? 0 }}</p>
                        <p class="text-[9px] text-indigo-200 font-bold">بانتظار الإسناد</p>
                    </div>

                    <div data-stat-badge="offered_to_agent"
                         style="{{ ($stats['offered'] ?? 0) > 0 ? '' : 'display:none;' }}"
                         class="inline-flex flex-col items-center min-w-[80px] bg-amber-500/20 backdrop-blur-sm ring-1 ring-amber-400/30 rounded-xl px-3 py-2">
                        <p id="offered_to_agent-count" class="text-lg font-bold text-amber-200 tabular-nums">{{ $stats['offered'] ?? 0 }}</p>
                        <p class="text-[9px] text-amber-300 font-bold">معروضة</p>
                    </div>

                    <div data-stat-badge="rejected"
                         style="{{ ($stats['rejected'] ?? 0) > 0 ? '' : 'display:none;' }}"
                         class="inline-flex flex-col items-center min-w-[80px] bg-rose-500/20 backdrop-blur-sm ring-1 ring-rose-400/30 rounded-xl px-3 py-2">
                        <p id="rejected-count" class="text-lg font-bold text-rose-200 tabular-nums">{{ $stats['rejected'] ?? 0 }}</p>
                        <p class="text-[9px] text-rose-300 font-bold">مرفوضة</p>
                    </div>

                    <div data-stat-badge="expired_offer"
                         style="{{ ($stats['expired'] ?? 0) > 0 ? '' : 'display:none;' }}"
                         class="inline-flex flex-col items-center min-w-[80px] bg-orange-500/20 backdrop-blur-sm ring-1 ring-orange-400/30 rounded-xl px-3 py-2">
                        <p id="expired_offer-count" class="text-lg font-bold text-orange-200 tabular-nums">{{ $stats['expired'] ?? 0 }}</p>
                        <p class="text-[9px] text-orange-300 font-bold">منتهية</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Filters --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <select name="status" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <option value="">كل الحالات</option>
                    <option value="pending_assignment" @selected(request('status') === 'pending_assignment')>بانتظار الإسناد</option>
                    <option value="offered_to_agent" @selected(request('status') === 'offered_to_agent')>معروضة على مندوب</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>مرفوضة</option>
                    <option value="expired_offer" @selected(request('status') === 'expired_offer')>منتهية</option>
                </select>

                <select name="priority" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <option value="">كل الأولويات</option>
                    <option value="urgent" @selected(request('priority') === 'urgent')>عاجل</option>
                    <option value="high" @selected(request('priority') === 'high')>عالي</option>
                    <option value="normal" @selected(request('priority') === 'normal')>عادي</option>
                    <option value="low" @selected(request('priority') === 'low')>منخفض</option>
                </select>

                <div class="sm:col-span-2 lg:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                    </button>
                    <a href="{{ route('admin.delivery.assignments.index') }}" class="min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold rounded-xl active:scale-95 transition-all inline-flex items-center justify-center">
                        <i class="fas fa-redo text-xs"></i>
                    </a>
                </div>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Main Content --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid lg:grid-cols-2 gap-4 sm:gap-6">

            {{-- ═══ Column: Tasks ═══ --}}
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm sm:text-base">
                        <i class="fas fa-list text-indigo-500"></i>
                        <span>المهام <span class="text-slate-400 font-normal text-xs tabular-nums">({{ $tasks->total() }})</span></span>
                    </h3>
                    <span class="text-[11px] text-slate-500 font-bold tabular-nums">
                        صفحة {{ $tasks->currentPage() }} من {{ $tasks->lastPage() }}
                    </span>
                </div>

                {{-- حاوية المهام --}}
                <div id="tasks-container" class="space-y-4">
                    @forelse($tasks as $task)
                    <div data-task-id="{{ $task->id }}" data-task-status="{{ $task->status->value }}"
                         @class([
                        'bg-white rounded-2xl border-2 p-4 transition-all hover:shadow-md task-card',
                        'border-slate-200/70' => $task->status->value === 'pending_assignment',
                        'border-amber-200 bg-amber-50/30' => $task->status->value === 'offered_to_agent',
                        'border-rose-200 bg-rose-50/30' => $task->status->value === 'rejected',
                        'border-orange-200 bg-orange-50/30' => $task->status->value === 'expired_offer',
                    ])>

                        {{-- Header --}}
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1 flex-wrap">
                                    <span class="font-mono text-[11px] text-slate-500 bg-slate-100 px-2 py-0.5 rounded font-bold">{{ $task->task_number }}</span>

                                    <span @class([
                                        'inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full',
                                        'bg-slate-100 text-slate-700' => $task->status->value === 'pending_assignment',
                                        'bg-amber-100 text-amber-700' => $task->status->value === 'offered_to_agent',
                                        'bg-rose-100 text-rose-700' => $task->status->value === 'rejected',
                                        'bg-orange-100 text-orange-700' => $task->status->value === 'expired_offer',
                                    ])>
                                        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                        {{ $task->status->label() }}
                                    </span>
                                </div>

                                <p class="font-bold text-slate-900 truncate text-sm">{{ $task->customer->user->full_name ?? '—' }}</p>

                                <p class="text-[11px] text-slate-500 truncate mt-0.5 flex items-center gap-1">
                                    <i class="fas fa-map-marker-alt text-[10px] text-rose-400"></i>
                                    <span>{{ data_get($task->delivery_address_snapshot, 'city', '—') }}
                                    @if(data_get($task->delivery_address_snapshot, 'district'))
                                        ، {{ data_get($task->delivery_address_snapshot, 'district') }}
                                    @endif</span>
                                </p>
                            </div>

                            @if($task->priority->value !== 'normal')
                            <span @class([
                                'shrink-0 px-2 py-1 text-[10px] font-bold rounded-full',
                                'bg-rose-100 text-rose-700' => $task->priority->value === 'urgent',
                                'bg-amber-100 text-amber-700' => $task->priority->value === 'high',
                                'bg-slate-100 text-slate-600' => $task->priority->value === 'low',
                            ])>
                                {{ $task->priority->label() }}
                            </span>
                            @endif
                        </div>

                        {{-- Meta Info --}}
                        <div class="grid grid-cols-3 gap-2 text-xs mb-3">
                            <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-2 text-center">
                                <p class="font-bold text-slate-800 tabular-nums">{{ $task->pieces_count }}</p>
                                <p class="text-[9px] text-slate-500 font-bold">قطعة</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-2 text-center">
                                <p class="font-bold text-slate-800 tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) : '—' }}</p>
                                <p class="text-[9px] text-slate-500 font-bold">كجم</p>
                            </div>
                            <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg py-2 text-center">
                                <p class="font-bold text-emerald-700 tabular-nums">{{ number_format($task->base_commission, 0) }}</p>
                                <p class="text-[9px] text-slate-500 font-bold">ر.س</p>
                            </div>
                        </div>

                        {{-- Offered Agent Info --}}
                        @if($task->status->value === 'offered_to_agent' && $task->currentOfferedAgent)
                        <div class="bg-white border border-amber-200 rounded-xl p-2.5 mb-3 text-xs shadow-sm">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <img src="{{ $task->currentOfferedAgent->user->avatar_url ?? '' }}"
                                         class="w-6 h-6 rounded-full object-cover flex-shrink-0 ring-2 ring-white shadow-sm"
                                         decoding="async"
                                         onerror="this.onerror=null;this.style.display='none';">
                                    <span class="text-amber-800 truncate text-[11px] font-bold">
                                        معروضة على: <strong>{{ $task->currentOfferedAgent->short_name ?: $task->currentOfferedAgent->full_name }}</strong>
                                    </span>
                                </div>
                                @if($task->current_offer_expires_at)
                                <span class="text-amber-600 font-mono text-[10px] flex-shrink-0 font-bold"
                                      data-expires="{{ $task->current_offer_expires_at->timestamp }}">
                                    ⏱ <span class="countdown">...</span>
                                </span>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- Rejection Info --}}
                        @if($task->status->value === 'rejected' && $task->rejection_count > 0)
                        <div class="bg-white border border-rose-200 rounded-xl p-2.5 mb-3 text-[11px] text-rose-700 shadow-sm">
                            <i class="fas fa-times-circle me-1"></i>
                            تم رفضها <strong>{{ $task->rejection_count }}</strong> مرة
                            @if($task->rejection_reason)
                                · السبب: {{ \Illuminate\Support\Str::limit($task->rejection_reason, 50) }}
                            @endif
                        </div>
                        @endif

                        {{-- Actions --}}
                        <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                            <button @click="suggestFor({{ $task->id }}, '{{ $task->task_number }}')"
                                    class="flex-1 min-h-[40px] px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold rounded-xl transition-colors flex items-center justify-center gap-1.5 active:scale-95">
                                <i class="fas fa-magic text-[10px]"></i> اقتراح ذكي
                            </button>
                            <button @click="openManualAssign({{ $task->id }}, '{{ $task->task_number }}')"
                                    class="w-10 h-10 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-colors active:scale-95"
                                    title="إسناد يدوي">
                                <i class="fas fa-hand-pointer text-[11px]"></i>
                            </button>
                            <a href="{{ route('admin.delivery.tasks.show', $task) }}"
                               class="w-10 h-10 inline-flex items-center justify-center bg-sky-50 hover:bg-sky-100 text-sky-700 rounded-xl transition-colors active:scale-95"
                               title="عرض التفاصيل">
                                <i class="fas fa-eye text-[11px]"></i>
                            </a>
                        </div>
                    </div>
                    @empty
                    @endforelse
                </div>

                {{-- Empty State (يظهر عند فراغ القائمة أو بعد حذف آخر مهمة) --}}
                <div id="no-tasks-placeholder" 
                     style="{{ $tasks->count() === 0 ? '' : 'display:none;' }}"
                     class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-12 text-center">
                    <div class="w-20 h-20 bg-emerald-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
                        <i class="fas fa-check-double text-3xl text-emerald-500"></i>
                    </div>
                    <p class="text-slate-800 text-lg font-bold mb-1">لا توجد مهام بانتظار الإسناد</p>
                    <p class="text-sm text-slate-500">جميع المهام تم إسنادها أو معالجتها</p>
                </div>

                @if($tasks->hasPages())
                <div id="tasks-pagination" class="mt-4">{{ $tasks->links() }}</div>
                @endif
            </div>

            {{-- ═══ Column: Suggestions (Sticky) ═══ --}}
            <div class="space-y-4 lg:sticky lg:top-4 self-start">
                <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm sm:text-base">
                    <i class="fas fa-user-check text-indigo-500"></i>
                    <span>اقتراحات المندوبين</span>
                </h3>

                {{-- Empty State --}}
                <div x-show="!selectedTask" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-8 sm:p-12 text-center">
                    <div class="w-20 h-20 bg-slate-50 rounded-2xl mx-auto flex items-center justify-center mb-4">
                        <i class="fas fa-mouse-pointer text-3xl text-slate-300"></i>
                    </div>
                    <p class="text-slate-600 text-sm font-bold">اختر مهمة لعرض المندوبين المقترحين</p>
                    <p class="text-[11px] text-slate-400 mt-1">سيظهر أفضل 5 مندوبين مع نقاط الملاءمة</p>
                </div>

                {{-- Suggestions Panel --}}
                <div x-show="selectedTask" x-cloak class="bg-white rounded-2xl border border-slate-200/70 p-4 sm:p-5 shadow-sm">

                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold">اقتراحات للمهمة</p>
                            <p class="text-sm font-bold text-slate-900 font-mono" x-text="selectedTaskNumber"></p>
                        </div>
                        <button @click="closePanel()"
                                class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition-colors inline-flex items-center justify-center">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>

                    <template x-if="loading">
                        <div class="py-12 text-center">
                            <div class="w-12 h-12 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin mx-auto mb-3"></div>
                            <p class="text-[11px] text-slate-500 font-bold">جاري تحليل المندوبين...</p>
                        </div>
                    </template>

                    <template x-if="!loading && suggestions.length === 0">
                        <div class="py-12 text-center">
                            <div class="w-16 h-16 bg-slate-50 rounded-2xl mx-auto flex items-center justify-center mb-3">
                                <i class="fas fa-user-slash text-2xl text-slate-300"></i>
                            </div>
                            <p class="text-slate-600 font-bold text-sm">لا يوجد مندوبون متاحون</p>
                            <p class="text-[11px] text-slate-400 mt-1">تحقق من الورديات والمناطق</p>
                        </div>
                    </template>

                    <div class="space-y-3" x-show="!loading && suggestions.length > 0">
                        <template x-for="(s, index) in suggestions" :key="s.agent_id">
                            <div class="border border-slate-200/60 rounded-xl p-3 hover:border-indigo-300 hover:shadow-sm transition-all">

                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2 flex-1 min-w-0">
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0"
                                             :class="{
                                                 'bg-amber-100 text-amber-700': index === 0,
                                                 'bg-slate-100 text-slate-600': index === 1,
                                                 'bg-orange-100 text-orange-700': index === 2,
                                                 'bg-slate-50 text-slate-500': index > 2,
                                             }">
                                            <span x-text="index + 1"></span>
                                        </div>

                                        <img :src="s.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(s.name)"
                                             class="w-10 h-10 rounded-full object-cover flex-shrink-0 ring-2 ring-white shadow-sm"
                                             decoding="async">

                                        <div class="min-w-0">
                                            <p class="font-bold text-sm truncate text-slate-900" x-text="s.name"></p>
                                            <div class="flex items-center gap-1.5 text-[10px] text-slate-500 mt-0.5">
                                                <span class="inline-flex items-center gap-1">
                                                    <i class="fas fa-star text-amber-400 text-[9px]"></i>
                                                    <span x-text="parseFloat(s.rating).toFixed(1)"></span>
                                                </span>
                                                <span>·</span>
                                                <span class="inline-flex items-center gap-1">
                                                    <i class="fas fa-motorcycle text-[9px]"></i>
                                                    <span x-text="s.current_load"></span>
                                                </span>
                                                <span>·</span>
                                                <span :class="{
                                                    'text-emerald-600 font-bold': s.workload === 'available',
                                                    'text-amber-600 font-bold': s.workload === 'on_task',
                                                    'text-slate-400': s.workload !== 'available' && s.workload !== 'on_task',
                                                }" x-text="s.workload"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-end flex-shrink-0">
                                        <p class="text-2xl font-black tabular-nums"
                                           :class="{
                                               'text-emerald-600': s.score.total >= 80,
                                               'text-indigo-600': s.score.total >= 60 && s.score.total < 80,
                                               'text-amber-600': s.score.total < 60,
                                           }"
                                           x-text="Math.round(s.score.total)"></p>
                                        <p class="text-[9px] text-slate-500 text-center font-bold">/ 100</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-5 gap-1 mb-3">
                                    <template x-for="(val, key) in s.score.breakdown" :key="key">
                                        <div class="text-center p-1.5 bg-slate-50 border border-slate-200/60 rounded-lg">
                                            <p class="text-[10px] font-bold text-slate-700 tabular-nums" x-text="Math.round(val)"></p>
                                            <p class="text-[8px] text-slate-400 uppercase mt-0.5" x-text="key.replace('_', ' ')"></p>
                                        </div>
                                    </template>
                                </div>

                                <p class="text-[11px] text-slate-600 mb-3 bg-indigo-50 border border-indigo-100 rounded-lg p-2 leading-relaxed">
                                    <i class="fas fa-info-circle text-indigo-500 me-1"></i>
                                    <span x-text="s.reason"></span>
                                </p>

                                <button @click="assign(selectedTask, s.agent_id)"
                                        :disabled="assigning"
                                        class="w-full min-h-[40px] px-3 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-[11px] font-bold rounded-lg transition-colors flex items-center justify-center gap-2 active:scale-95 disabled:cursor-not-allowed">
                                    <template x-if="assigning">
                                        <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                                    </template>
                                    <template x-if="!assigning">
                                        <i class="fas fa-check-circle text-[10px]"></i>
                                    </template>
                                    <span x-text="assigning ? 'جاري الإسناد...' : 'إسناد هذه المهمة للمندوب'"></span>
                                </button>
                            </div>
                        </template>
                    </div>

                    <button @click="suggestFor(selectedTask, selectedTaskNumber)"
                            x-show="!loading && selectedTask"
                            class="w-full mt-3 min-h-[40px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold rounded-lg transition-colors">
                        <i class="fas fa-sync-alt me-1.5 text-[10px]"></i> تحديث الاقتراحات
                    </button>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Modal: Manual Assign --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div x-show="showManual" x-cloak x-transition.opacity
             @keydown.escape.window="closeManual()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4">

            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeManual()"></div>

            <div x-transition.scale @click.stop
                 class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200/50">

                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5">
                    <div class="absolute -top-16 -end-16 w-40 h-40 bg-indigo-500/20 rounded-full blur-3xl"></div>
                    <div class="relative flex items-center gap-3">
                        <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                            <i class="fas fa-hand-pointer text-white"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white text-base">إسناد يدوي</h3>
                            <p class="text-[11px] text-indigo-200 mt-0.5">
                                المهمة: <span x-text="manualTaskNumber" class="font-mono font-bold"></span>
                            </p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="manualAssignSubmit()" class="p-5 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اختر المندوب</label>

                        <div class="relative" @click.away="showAgentDropdown = false">
                            <button type="button" @click="showAgentDropdown = !showAgentDropdown"
                                    :disabled="manualAssigning"
                                    class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm flex items-center justify-between focus:border-indigo-400 focus:bg-white outline-none transition-all disabled:opacity-60 disabled:cursor-not-allowed"
                                    :class="{'text-slate-400': !selectedAgent, 'text-slate-900 font-bold': selectedAgent}">
                                <span x-text="selectedAgent ? selectedAgent.full_name + ' (' + selectedAgent.current_load + ' مهمة)' : '— بحث واختيار مندوب —'"></span>
                                <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                            </button>

                            <div x-show="showAgentDropdown" x-cloak x-transition.opacity
                                 class="absolute z-50 w-full mt-2 bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto">
                                <div class="sticky top-0 bg-white p-2 border-b border-slate-100 z-10">
                                    <input type="text" x-model="agentSearch" placeholder="ابحث بالاسم أو رقم الجوال..."
                                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none">
                                </div>

                                <ul class="py-1">
                                    <template x-for="agent in allAgents.filter(a => a.full_name.toLowerCase().includes(agentSearch.toLowerCase()) || (a.phone && a.phone.includes(agentSearch)))" :key="agent.id">
                                        <li @click="selectedAgent = agent; showAgentDropdown = false; agentSearch = ''"
                                            class="px-4 py-2 hover:bg-indigo-50 cursor-pointer flex items-center justify-between transition-colors">
                                            <div>
                                                <p class="text-sm font-bold text-slate-800" x-text="agent.full_name"></p>
                                                <p class="text-[10px] text-slate-500">
                                                    <span x-text="agent.current_load"></span> مهمة ·
                                                    <span x-text="agent.rating_avg ? parseFloat(agent.rating_avg).toFixed(1) + '★' : 'جديد'"></span>
                                                </p>
                                            </div>
                                            <template x-if="selectedAgent && selectedAgent.id === agent.id">
                                                <i class="fas fa-check text-indigo-600"></i>
                                            </template>
                                        </li>
                                    </template>

                                    <li x-show="allAgents.filter(a => a.full_name.toLowerCase().includes(agentSearch.toLowerCase()) || (a.phone && a.phone.includes(agentSearch))).length === 0"
                                        class="px-4 py-3 text-center text-sm text-slate-500">
                                        لا توجد نتائج مطابقة
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="bg-sky-50 border border-sky-200/60 rounded-xl p-3 text-[11px] text-sky-800 flex items-start gap-2">
                        <i class="fas fa-info-circle text-sky-500 mt-0.5 flex-shrink-0"></i>
                        <span>سيتم إسناد المهمة فوراً وسيصل إشعار للمندوب.</span>
                    </div>

                    <div class="flex gap-3 pt-2 border-t border-slate-100">
                        <button type="submit"
                                :disabled="!selectedAgent || manualAssigning"
                                class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                            <template x-if="manualAssigning">
                                <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                            </template>
                            <template x-if="!manualAssigning">
                                <i class="fas fa-check me-1.5 text-xs"></i>
                            </template>
                            <span x-text="manualAssigning ? 'جاري الإسناد...' : 'تأكيد الإسناد'"></span>
                        </button>

                        <button type="button" @click="closeManual()"
                                :disabled="manualAssigning"
                                class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold rounded-xl active:scale-95 transition-all disabled:opacity-50">
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function assignmentPanel() {
    return {
        // ═══ State ═══
        selectedTask: null,
        selectedTaskNumber: '',
        suggestions: [],
        loading: false,
        assigning: false,

        showManual: false,
        manualTaskId: null,
        manualTaskNumber: '',
        manualAssigning: false,

        allAgents: @json(\App\Models\DeliveryAgent::active()->with('user')->get()),
        agentSearch: '',
        selectedAgent: null,
        showAgentDropdown: false,

        // ═══ Init ═══
        init() {
            this.startCountdowns();
            setInterval(() => this.startCountdowns(), 30000);
        },

        // ═══ Notify آمن (يعمل حتى بدون toastr) ═══
        notify(type, message) {
            if (typeof toastr !== 'undefined') {
                toastr[type](message);
            } else if (type === 'error' || type === 'warning') {
                alert(message);
            } else {
                console.log(`[${type}] ${message}`);
            }
        },

        // ═══ Suggestions ═══
        async suggestFor(taskId, taskNumber) {
            this.selectedTask = taskId;
            this.selectedTaskNumber = taskNumber;
            this.loading = true;
            this.suggestions = [];

            try {
                const r = await fetch(`/admin/delivery/assignments/${taskId}/suggest`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!r.ok) throw new Error('Failed to fetch suggestions');

                const data = await r.json();
                this.suggestions = data.suggestions || [];

                if (this.suggestions.length === 0) {
                    this.notify('info', 'لا يوجد مندوبون متاحون حالياً');
                }
            } catch (e) {
                console.error(e);
                this.notify('error', 'فشل تحميل الاقتراحات');
            } finally {
                this.loading = false;
            }
        },

        // ═══ معالج النجاح (تحديث DOM فوري) ═══
        handleAssignSuccess(taskId, data, oldStatus) {
            const card = document.querySelector(`[data-task-id="${taskId}"]`);

            // 1. إذا المهمة ستختفي من القائمة (حالة جديدة خارج الفلتر)
            if (data.should_remove) {
                if (card) {
                    card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';

                    setTimeout(() => {
                        card.remove();

                        // إذا لم تبقَ أي مهمة → اعرض placeholder
                        const remaining = document.querySelectorAll('.task-card');
                        if (remaining.length === 0) {
                            const placeholder = document.getElementById('no-tasks-placeholder');
                            if (placeholder) placeholder.style.display = 'block';
                            const pagination = document.getElementById('tasks-pagination');
                            if (pagination) pagination.style.display = 'none';
                        }
                    }, 300);
                }

                // حدّث العدّاد الرئيسي
                const totalEl = document.getElementById('tasks-total-count');
                if (totalEl) {
                    totalEl.textContent = Math.max(0, parseInt(totalEl.textContent || '0') - 1);
                }
            } else {
                // 2. المهمة بقيت في القائمة — أعِد التحميل مع كسر الكاش
                setTimeout(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.set('_t', Date.now());
                    window.location.href = url.toString();
                }, 800);
            }

            // 3. حدّث عدّاد الحالة القديمة (نقصان)
            if (oldStatus) {
                const oldCountEl = document.getElementById(`${oldStatus}-count`);
                if (oldCountEl) {
                    const newVal = Math.max(0, parseInt(oldCountEl.textContent || '0') - 1);
                    oldCountEl.textContent = newVal;

                    // أخفِ الشارة إذا أصبحت 0
                    if (newVal === 0) {
                        const badge = oldCountEl.closest('[data-stat-badge]');
                        if (badge) badge.style.display = 'none';
                    }
                }
            }

            // 4. أغلق لوحة الاقتراحات إذا كانت معروضة لهذه المهمة
            if (this.selectedTask == taskId) {
                this.closePanel();
            }
        },

        // ═══ Assign من الاقتراحات (AJAX) ═══
        async assign(taskId, agentId) {
            if (!confirm('هل تريد إسناد هذه المهمة للمندوب المحدد؟')) return;

            const card = document.querySelector(`[data-task-id="${taskId}"]`);
            const oldStatus = card?.dataset?.taskStatus || null;

            this.assigning = true;

            try {
                const response = await fetch(`/admin/delivery/assignments/${taskId}/assign`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ agent_id: agentId })
                });

                // ✅ إذا الرد ليس JSON → أعِد التحميل مباشرة
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    this.notify('warning', 'تم تنفيذ الإسناد — جاري إعادة تحميل الصفحة');
                    setTimeout(() => {
                        const url = new URL(window.location.href);
                        url.searchParams.set('_t', Date.now());
                        window.location.href = url.toString();
                    }, 500);
                    return;
                }

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'حدث خطأ أثناء الإسناد');
                }

                this.notify('success', data.message || 'تم إسناد المهمة بنجاح');
                this.handleAssignSuccess(taskId, data, oldStatus);

            } catch (error) {
                console.error(error);
                this.notify('error', error.message || 'فشل الإسناد');
            } finally {
                this.assigning = false;
            }
        },

        // ═══ Assign اليدوي (AJAX) ═══
        async manualAssignSubmit() {
            if (!this.selectedAgent) {
                this.notify('warning', 'الرجاء اختيار مندوب أولاً');
                return;
            }
            if (this.manualAssigning) return;

            const card = document.querySelector(`[data-task-id="${this.manualTaskId}"]`);
            const oldStatus = card?.dataset?.taskStatus || null;
            const taskId = this.manualTaskId;

            this.manualAssigning = true;

            try {
                const response = await fetch(`/admin/delivery/assignments/${taskId}/assign`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ agent_id: this.selectedAgent.id })
                });

                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    this.notify('warning', 'تم تنفيذ الإسناد — جاري إعادة تحميل الصفحة');
                    this.closeManual();
                    setTimeout(() => {
                        const url = new URL(window.location.href);
                        url.searchParams.set('_t', Date.now());
                        window.location.href = url.toString();
                    }, 500);
                    return;
                }

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'حدث خطأ أثناء الإسناد');
                }

                this.closeManual();
                this.notify('success', data.message || 'تم إسناد المهمة بنجاح');
                this.handleAssignSuccess(taskId, data, oldStatus);

            } catch (error) {
                console.error(error);
                this.notify('error', error.message || 'فشل الإسناد');
            } finally {
                this.manualAssigning = false;
            }
        },

        // ═══ Manual Assign Open ═══
        openManualAssign(taskId, taskNumber) {
            this.manualTaskId = taskId;
            this.manualTaskNumber = taskNumber;
            this.showManual = true;
            this.selectedAgent = null;
            this.agentSearch = '';
            this.showAgentDropdown = false;
            this.manualAssigning = false;
            document.body.style.overflow = 'hidden';
        },

        closeManual() {
            if (this.manualAssigning) return;
            this.showManual = false;
            this.manualTaskId = null;
            this.manualTaskNumber = '';
            this.selectedAgent = null;
            this.agentSearch = '';
            this.showAgentDropdown = false;
            document.body.style.overflow = '';
        },

        // ═══ Close Panel ═══
        closePanel() {
            this.selectedTask = null;
            this.selectedTaskNumber = '';
            this.suggestions = [];
        },

        // ═══ Countdown Timer ═══
        startCountdowns() {
            document.querySelectorAll('[data-expires]').forEach(el => {
                const expiresAt = parseInt(el.dataset.expires) * 1000;
                const now = Date.now();
                const diff = expiresAt - now;

                if (diff <= 0) {
                    el.innerHTML = '<i class="fas fa-hourglass-end"></i> انتهت';
                    el.classList.add('text-rose-500');
                    return;
                }

                const minutes = Math.floor(diff / 60000);
                const seconds = Math.floor((diff % 60000) / 1000);
                const countdownSpan = el.querySelector('.countdown');
                if (countdownSpan) {
                    countdownSpan.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;
                }
            });
        },
    };
}
</script>
@endpush