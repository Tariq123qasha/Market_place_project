@php
    $headers = ['المهمة', 'العميل', 'المندوب', 'الحالة', 'الأولوية', 'القيمة', 'إجراءات'];
    
    $statusColors = [
        'pending_assignment' => 'slate',
        'offered_to_agent'   => 'amber',
        'accepted'           => 'sky',
        'picked_up'          => 'indigo',
        'heading_to_customer'=> 'violet',
        'arrived_at_customer'=> 'purple',
        'delivered'          => 'emerald',
        'cancelled'          => 'rose',
        'failed'             => 'red',
        'returned'           => 'orange',
    ];

    $priorityColors = [
        'urgent' => 'rose',
        'high'   => 'amber',
        'normal' => 'slate',
        'low'    => 'slate',
    ];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا توجد مهام مطابقة">
    @foreach($tasks as $task)
        @php
            $statusColor = $statusColors[$task->status->value] ?? 'slate';
            $priorityColor = $priorityColors[$task->priority->value] ?? 'slate';
        @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            
            {{-- المهمة --}}
            <td class="px-5 py-3.5">
                <p class="font-mono text-xs text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg inline-block font-bold">{{ $task->task_number }}</p>
                <p class="text-[10px] text-slate-400 mt-1">{{ $task->created_at->format('Y-m-d H:i') }}</p>
            </td>

            {{-- العميل --}}
            <td class="px-5 py-3.5">
                <p class="text-slate-800 font-bold text-sm truncate max-w-[150px]">{{ $task->customer->user->full_name ?? '—' }}</p>
                <p class="text-[10px] text-slate-500 truncate max-w-[150px]">{{ data_get($task->delivery_address_snapshot, 'city', '—') }}</p>
            </td>

            {{-- المندوب --}}
            <td class="px-5 py-3.5">
                @if($task->agent)
                    <a href="{{ route('admin.delivery.agents.show', $task->agent) }}" class="text-xs text-indigo-600 font-bold hover:underline">
                        {{ $task->agent->full_name }}
                    </a>
                @else
                    <span class="text-[11px] text-slate-400 italic">— لم يعين —</span>
                @endif
            </td>

            {{-- الحالة --}}
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 rounded-full text-[11px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-{{ $statusColor }}-500"></span> {{ $task->status->label() }}
                </span>
            </td>

            {{-- الأولوية --}}
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2 py-1 bg-{{ $priorityColor }}-100 text-{{ $priorityColor }}-700 rounded-full text-[10px] font-bold">
                    {{ $task->priority->label() }}
                </span>
            </td>

            {{-- القيمة --}}
            <td class="px-5 py-3.5 text-end">
                <span class="font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($task->total_commission, 2) }}</span>
                <span class="text-[10px] text-slate-500">ر.س</span>
            </td>

            {{-- إجراءات --}}
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    {{-- عرض --}}
                    <a href="{{ route('admin.delivery.tasks.show', $task) }}" class="inline-flex items-center justify-center w-8 h-8 bg-cyan-50 text-cyan-700 rounded-lg" title="عرض التفاصيل">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    
                    {{-- إلغاء --}}
                    @if(!$task->status->isTerminal())
                        <button type="button" onclick="event.preventDefault(); TaskActions.openCancel({{ $task->id }}, @js(route('admin.delivery.tasks.cancel', $task)), @js($task->task_number))" class="inline-flex items-center justify-center w-8 h-8 bg-rose-50 text-rose-700 rounded-lg" title="إلغاء المهمة">
                            <i class="fas fa-ban text-[10px]"></i>
                        </button>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($tasks as $task)
            @php
                $statusColor = $statusColors[$task->status->value] ?? 'slate';
            @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($task->customer->user->full_name ?? 'User') . '&background=e0e7ff&color=4f46e5'"
                :title="$task->customer->user->full_name ?? '—'"
                :subtitle="$task->task_number"
                :status-color="$statusColor"
                :status-label="$task->status->label()"
                type-color="indigo"
                type-label="مهمة توصيل"
                :url="route('admin.delivery.tasks.show', $task)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">المندوب</p>
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $task->agent->full_name ?? 'غير معين' }}</p>
                    </div>
                    <div class="bg-emerald-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-emerald-700 mb-0.5">العمولة</p>
                        <p class="font-bold text-emerald-700 text-xs">{{ number_format($task->total_commission, 2) }} ر.س</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.delivery.tasks.show', $task) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px]"></i> عرض
                    </a>
                    @if(!$task->status->isTerminal())
                        <button type="button" onclick="TaskActions.openCancel({{ $task->id }}, @js(route('admin.delivery.tasks.cancel', $task)), @js($task->task_number))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl" title="إلغاء">
                            <i class="fas fa-ban text-xs"></i>
                        </button>
                    @endif
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

{{-- مكون الترقيم الجديد --}}
<x-pagination :paginator="$tasks" loading-state="loadingTable" />l