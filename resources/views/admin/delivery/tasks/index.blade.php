@extends('layouts.app')
@section('title', 'المهام')
@section('page-title', 'إدارة مهام التوصيل')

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

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-tasks text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة مهام التوصيل</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>متابعة وإدارة جميع مهام التوصيل</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Stats Cards --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
            @foreach([
                ['key' => 'pending_assignment', 'label' => 'بانتظار الإسناد', 'color' => 'slate', 'icon' => 'fa-hourglass-start'],
                ['key' => 'accepted',           'label' => 'مقبولة',          'color' => 'sky', 'icon' => 'fa-check-circle'],
                ['key' => 'picked_up',          'label' => 'تم الاستلام',    'color' => 'indigo', 'icon' => 'fa-box-open'],
                ['key' => 'delivered',          'label' => 'مسلَّمة',         'color' => 'emerald', 'icon' => 'fa-check-double'],
                ['key' => 'failed',             'label' => 'فاشلة',          'color' => 'rose', 'icon' => 'fa-times'],
            ] as $s)
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 bg-{{ $s['color'] }}-100 rounded-lg flex items-center justify-center shrink-0">
                        <i class="fas {{ $s['icon'] }} text-{{ $s['color'] }}-600 text-[10px]"></i>
                    </div>
                    <p class="text-[10px] text-slate-500 font-bold truncate">{{ $s['label'] }}</p>
                </div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">
                    {{ \App\Models\DeliveryTask::where('status', $s['key'])->count() }}
                </p>
            </div>
            @endforeach
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Filters --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div class="sm:col-span-2 lg:col-span-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث برقم المهمة..."
                           class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>

                <select name="status" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                    <option value="">كل الحالات</option>
                    @foreach(\App\Enums\Delivery\TaskStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>

                <select name="priority" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                    <option value="">كل الأولويات</option>
                    @foreach(\App\Enums\Delivery\TaskPriority::cases() as $p)
                    <option value="{{ $p->value }}" @selected(request('priority') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>

                <select name="agent_id" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                    <option value="">كل المندوبين</option>
                    @foreach(\App\Models\DeliveryAgent::with('user')->get() as $a)
                    <option value="{{ $a->id }}" @selected(request('agent_id') == $a->id)>{{ $a->full_name }}</option>
                    @endforeach
                </select>

                <div class="flex gap-2">
                    <button class="flex-1 min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                    </button>
                    <a href="{{ route('admin.delivery.tasks.index') }}" class="min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl active:scale-95 transition-all inline-flex items-center justify-center">
                        <i class="fas fa-undo text-xs"></i>
                    </a>
                </div>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Table --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- ═══ Desktop Table ═══ --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">رقم المهمة</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المندوب</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الأولوية</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">SLA</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tasks as $task)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.delivery.tasks.show', $task) }}"
                                   class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg hover:bg-indigo-100 transition-colors">
                                    {{ $task->task_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-900 text-sm">{{ $task->customer->user->full_name ?? '—' }}</p>
                                <p class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1">
                                    <i class="fas fa-map-marker-alt text-[8px] text-rose-400"></i>
                                    {{ data_get($task->delivery_address_snapshot, 'city') }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                @if($task->agent)
                                <div class="flex items-center gap-2">
                                    <img src="{{ $task->agent->user->avatar_url }}"
                                         class="w-7 h-7 rounded-lg object-cover ring-2 ring-white shadow-sm"
                                         decoding="async"
                                         onerror="this.onerror=null;this.style.display='none';">
                                    <span class="text-xs font-bold text-slate-800 truncate">{{ $task->agent->short_name }}</span>
                                </div>
                                @else
                                <span class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-bold">
                                    <i class="fas fa-user-slash text-[9px]"></i> غير مُسند
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @include('agent.components.status-badge', ['status' => $task->status])
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $pColor = match($task->priority->value) {
                                        'urgent' => 'red',
                                        'high'   => 'amber',
                                        'normal' => 'blue',
                                        'low'    => 'gray',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-{{ $pColor }}-100 text-{{ $pColor }}-700 text-[11px] font-bold rounded-full ring-1 ring-{{ $pColor }}-200/60">
                                    {{ $task->priority->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($task->due_at)
                                    @if($task->sla_breached)
                                    <span class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-bold">
                                        <i class="fas fa-exclamation-triangle text-[9px]"></i> متأخر
                                    </span>
                                    @elseif($task->due_at->isPast())
                                    <span class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-bold">
                                        <i class="fas fa-clock text-[9px]"></i> انتهى
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 text-[11px] text-emerald-600 font-bold">
                                        <i class="fas fa-hourglass-half text-[9px]"></i>
                                        {{ $task->due_at->diffForHumans() }}
                                    </span>
                                    @endif
                                @else
                                <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <a href="{{ route('admin.delivery.tasks.show', $task) }}"
                                   class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all"
                                   title="عرض">
                                    <i class="fas fa-eye text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                                    <i class="fas fa-tasks text-slate-400 text-2xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد مهام</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ═══ Mobile Cards ═══ --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($tasks as $task)
                @php
                    $pColor = match($task->priority->value) {
                        'urgent' => 'red',
                        'high'   => 'amber',
                        'normal' => 'blue',
                        'low'    => 'gray',
                    };
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('admin.delivery.tasks.show', $task) }}"
                               class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded inline-block mb-1 hover:bg-indigo-100 transition">
                                {{ $task->task_number }}
                            </a>
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $task->customer->user->full_name ?? '—' }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1 truncate">
                                <i class="fas fa-map-marker-alt text-[8px] text-rose-400"></i>
                                {{ data_get($task->delivery_address_snapshot, 'city') }}
                            </p>
                        </div>
                        @include('agent.components.status-badge', ['status' => $task->status])
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5 flex items-center gap-2">
                            @if($task->agent)
                            <img src="{{ $task->agent->user->avatar_url }}" class="w-6 h-6 rounded-lg object-cover shrink-0" decoding="async">
                            <div class="min-w-0">
                                <p class="text-[10px] text-slate-500">المندوب</p>
                                <p class="font-bold text-slate-800 text-[11px] truncate">{{ $task->agent->short_name }}</p>
                            </div>
                            @else
                            <i class="fas fa-user-slash text-slate-400 text-xs"></i>
                            <p class="text-[10px] text-slate-400 font-bold">غير مُسند</p>
                            @endif
                        </div>
                        <div class="bg-{{ $pColor }}-50 border border-{{ $pColor }}-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">الأولوية</p>
                            <p class="font-bold text-{{ $pColor }}-700 text-[11px]">{{ $task->priority->label() }}</p>
                        </div>
                    </div>

                    @if($task->due_at)
                    <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5 flex items-center justify-between">
                        <span class="text-[10px] text-slate-500">SLA</span>
                        @if($task->sla_breached)
                        <span class="text-[11px] text-rose-600 font-bold"><i class="fas fa-exclamation-triangle text-[9px]"></i> متأخر</span>
                        @elseif($task->due_at->isPast())
                        <span class="text-[11px] text-rose-600 font-bold"><i class="fas fa-clock text-[9px]"></i> انتهى</span>
                        @else
                        <span class="text-[11px] text-emerald-600 font-bold">{{ $task->due_at->diffForHumans() }}</span>
                        @endif
                    </div>
                    @endif

                    <a href="{{ route('admin.delivery.tasks.show', $task) }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i> عرض التفاصيل
                    </a>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-tasks text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد مهام</p>
                </div>
                @endforelse
            </div>

            {{-- ═══ Pagination ═══ --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $tasks->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection