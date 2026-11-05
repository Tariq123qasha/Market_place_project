@extends('layouts.app')
@section('title', $task->task_number)
@section('page-title', 'تفاصيل المهمة')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-tasks text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight font-mono truncate">{{ $task->task_number }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-clock text-[9px]"></i>
                            <span>تم الإنشاء {{ $task->created_at->diffForHumans() }}</span>
                        </p>
                    </div>
                </div>

                <div class="shrink-0">
                    @include('agent.components.status-badge', ['status' => $task->status])
                </div>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- ═══ Main Column ═══ --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                {{-- Progress Bar --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-route text-white text-[10px]"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">مراحل التوصيل</h3>
                    </div>
                    <div class="p-4 sm:p-5">
                        @php
                            $steps = ['pending_assignment', 'accepted', 'picked_up', 'heading_to_customer', 'arrived_at_customer', 'delivered'];
                            $currentIndex = array_search($task->status->value, $steps);
                        @endphp
                        <div class="flex items-center justify-between">
                            @foreach($steps as $i => $step)
                            <div class="flex-1 flex items-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition shrink-0
                                    {{ $currentIndex !== false && $i <= $currentIndex ? 'bg-indigo-600 text-white shadow-md shadow-indigo-500/30' : 'bg-slate-200 text-slate-500' }}">
                                    {{ $i + 1 }}
                                </div>
                                @if($i < count($steps) - 1)
                                <div class="flex-1 h-1 mx-1 rounded
                                    {{ $currentIndex !== false && $i < $currentIndex ? 'bg-indigo-600' : 'bg-slate-200' }}"></div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Customer Card --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-user text-white text-[10px]"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">بيانات العميل</h3>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div class="flex items-center gap-4 mb-4">
                            <img src="{{ $task->customer->user->avatar_url ?? '' }}"
                                 class="w-12 h-12 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($task->customer->user->full_name ?? 'User') }}&background=6366f1&color=fff';">
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $task->customer->user->full_name ?? '—' }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5" dir="ltr">{{ $task->customer->user->phone ?? '—' }}</p>
                            </div>
                            <a href="tel:{{ $task->customer->user->phone ?? '' }}"
                               class="w-11 h-11 bg-emerald-100 hover:bg-emerald-200 text-emerald-700 rounded-xl flex items-center justify-center active:scale-95 transition-all shrink-0"
                               title="اتصال">
                                <i class="fas fa-phone text-sm"></i>
                            </a>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-4 text-sm space-y-2">
                            <p class="flex items-start gap-2 text-slate-700">
                                <i class="fas fa-map-marker-alt text-indigo-600 text-xs mt-0.5 shrink-0"></i>
                                <span>{{ data_get($task->delivery_address_snapshot, 'city') }}، {{ data_get($task->delivery_address_snapshot, 'district') }}</span>
                            </p>
                            @if(data_get($task->delivery_address_snapshot, 'street'))
                            <p class="flex items-start gap-2 text-slate-700">
                                <i class="fas fa-road text-indigo-600 text-xs mt-0.5 shrink-0"></i>
                                <span>{{ data_get($task->delivery_address_snapshot, 'street') }}</span>
                            </p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Timeline --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-history text-white text-[10px]"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">سجل الأحداث</h3>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div class="space-y-4">
                            @forelse($task->logs()->latest()->limit(20)->get() as $log)
                            <div class="flex gap-3">
                                <div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-circle text-indigo-600 text-[8px]"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <p class="text-sm font-bold text-slate-800 truncate">{{ $log->comment ?? $log->new_status }}</p>
                                        <span class="text-[10px] text-slate-400 font-bold tabular-nums shrink-0">{{ $log->created_at->format('H:i') }}</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 mt-0.5">{{ $log->created_at->format('Y-m-d') }} · {{ $log->changer_type }}</p>
                                </div>
                            </div>
                            @empty
                            <div class="text-center py-6">
                                <div class="w-12 h-12 mx-auto mb-2 bg-slate-100 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-history text-slate-400 text-lg"></i>
                                </div>
                                <p class="text-slate-500 text-xs font-bold">لا توجد أحداث</p>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ Sidebar ═══ --}}
            <div class="space-y-4 sm:space-y-6">

                {{-- Agent Card --}}
                @if($task->agent)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-motorcycle text-white text-[10px]"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">المندوب</h3>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div class="flex items-center gap-3">
                            <img src="{{ $task->agent->user->avatar_url }}"
                                 class="w-12 h-12 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($task->agent->full_name ?? 'Agent') }}&background=6366f1&color=fff';">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $task->agent->full_name }}</p>
                                <p class="text-[11px] text-slate-500 font-mono mt-0.5">{{ $task->agent->employee_number }}</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.delivery.agents.show', $task->agent) }}"
                           class="block mt-3 text-center text-[11px] text-indigo-600 hover:text-indigo-700 font-bold hover:underline transition-colors">
                            عرض الملف الكامل →
                        </a>
                    </div>
                </div>
                @endif

                {{-- Summary Card --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-receipt text-white text-[10px]"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">الملخص</h3>
                    </div>
                    <div class="p-4 sm:p-5 space-y-3 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">القطع</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $task->pieces_count }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">الوزن</span>
                            <span class="font-bold text-slate-900 tabular-nums">
                                {{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) . ' كجم' : '—' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">القيمة</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ number_format($task->task_value ?? 0, 2) }} ر.س</span>
                        </div>
                        <div class="flex justify-between items-center border-t border-slate-200 pt-3">
                            <span class="text-slate-500 font-medium">العمولة</span>
                            <span class="font-bold text-emerald-600 tabular-nums">{{ number_format($task->total_commission, 2) }} ر.س</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-medium">المحاولات</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $task->attempt_count }}</span>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                @if(!$task->status->isTerminal())
                <div class="bg-white rounded-2xl md:rounded-3xl border border-rose-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-rose-100 bg-gradient-to-l from-rose-50 via-white to-rose-50/30 flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-ban text-white text-[10px]"></i>
                        </div>
                        <h3 class="font-bold text-rose-900 text-sm sm:text-base">إجراءات</h3>
                    </div>
                    <form method="POST" action="{{ route('admin.delivery.tasks.cancel', $task) }}" class="p-4 sm:p-5 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الإلغاء</label>
                            <textarea name="reason" required rows="3" placeholder="اذكر سبب الإلغاء..."
                                      class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all resize-none"></textarea>
                        </div>
                        <button type="submit"
                                class="w-full min-h-[44px] px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all"
                                onclick="return confirm('تأكيد إلغاء المهمة؟')">
                            <i class="fas fa-ban me-1.5 text-xs"></i>
                            إلغاء المهمة
                        </button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection