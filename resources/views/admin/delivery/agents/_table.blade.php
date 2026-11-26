@php
    $headers = ['المندوب', 'الفرع', 'الحالة', 'KYC', 'الحمل', 'التقييم', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا يوجد مندوبون مطابقون">
    @foreach($agents as $agent)
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            
            {{-- المندوب --}}
            <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                    <div class="relative shrink-0">
                        <img src="{{ $agent->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=6366f1&color=fff' }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm">
                        @if($agent->presence?->value === 'online' && $agent->in_shift)
                            <span class="absolute -bottom-0.5 -end-0.5 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-white"></span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 truncate text-sm">{{ $agent->full_name }}</p>
                        <p class="text-[11px] text-slate-500 font-mono mt-0.5" dir="ltr">{{ $agent->phone }}</p>
                    </div>
                </div>
            </td>

            {{-- الفرع --}}
            <td class="px-4 py-3">
                <p class="text-slate-800 font-bold text-xs truncate max-w-[150px]">{{ $agent->branch?->store?->name ?? '—' }}</p>
            </td>

            {{-- الحالة --}}
            <td class="px-4 py-3 text-center">
                @php
                    $statusClasses = match($agent->status?->value) {
                        'active' => 'bg-emerald-100 text-emerald-700',
                        'pending' => 'bg-amber-100 text-amber-700',
                        'suspended' => 'bg-rose-100 text-rose-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $statusClasses }}">
                    {{ $agent->status?->label() ?? '—' }}
                </span>
            </td>

            {{-- KYC --}}
            <td class="px-4 py-3 text-center">
                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-bold {{ $agent->kyc_status === 'verified' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                    <i class="fas {{ $agent->kyc_status === 'verified' ? 'fa-check-circle' : 'fa-clock' }} text-[9px]"></i>
                    {{ $agent->kyc_status === 'verified' ? 'موثّق' : 'معلق' }}
                </span>
            </td>

            {{-- الحمل --}}
            <td class="px-4 py-3">
                @php
                    $load = (int) $agent->current_load;
                    $limit = max(1, (int) ($agent->daily_limit ?? 5));
                    $loadPercent = min(100, ($load / $limit) * 100);
                @endphp
                <div class="flex items-center justify-center gap-2">
                    <span class="font-bold text-slate-900 tabular-nums text-xs">{{ $load }}</span>
                    <div class="w-12 bg-slate-200 rounded-full h-1.5 overflow-hidden">
                        <div class="h-full rounded-full {{ $loadPercent > 80 ? 'bg-rose-500' : 'bg-emerald-500' }}" style="width: {{ $loadPercent }}%"></div>
                    </div>
                </div>
            </td>

            {{-- التقييم --}}
            <td class="px-4 py-3 text-center">
                @if($agent->rating_count > 0)
                    <div class="flex items-center justify-center gap-1">
                        <i class="fas fa-star text-amber-400 text-[10px]"></i>
                        <span class="font-bold text-slate-900 tabular-nums text-xs">{{ number_format((float) $agent->rating_avg, 1) }}</span>
                    </div>
                @else
                    <span class="text-[10px] text-slate-400">—</span>
                @endif
            </td>

            {{-- إجراءات --}}
            <td class="px-4 py-3 text-end">
                <div class="inline-flex items-center gap-1.5">
                    {{-- عرض --}}
                    <a href="{{ route('admin.delivery.agents.show', $agent) }}" class="inline-flex items-center justify-center w-8 h-8 bg-cyan-50 text-cyan-700 rounded-lg">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    {{-- تعديل --}}
                    <a href="{{ route('admin.delivery.agents.edit', $agent) }}" class="inline-flex items-center justify-center w-8 h-8 bg-indigo-50 text-indigo-700 rounded-lg">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    {{-- توثيق KYC --}}
                    @if($agent->kyc_status === 'pending')
                        <button type="button" onclick="AgentActions.verifyKyc({{ $agent->id }}, @js(route('admin.delivery.agents.verify-kyc', $agent)))" class="inline-flex items-center justify-center w-8 h-8 bg-emerald-50 text-emerald-700 rounded-lg" title="توثيق KYC">
                            <i class="fas fa-check text-[10px]"></i>
                        </button>
                    @endif
                    {{-- إيقاف/تفعيل --}}
                    @if($agent->status?->value === 'active')
                        <button type="button" onclick="AgentActions.toggleSuspend({{ $agent->id }}, @js(route('admin.delivery.agents.suspend', $agent)), true)" class="inline-flex items-center justify-center w-8 h-8 bg-amber-50 text-amber-700 rounded-lg" title="إيقاف مؤقت">
                            <i class="fas fa-pause text-[10px]"></i>
                        </button>
                    @else
                        <button type="button" onclick="AgentActions.toggleSuspend({{ $agent->id }}, @js(route('admin.delivery.agents.reactivate', $agent)), false)" class="inline-flex items-center justify-center w-8 h-8 bg-emerald-50 text-emerald-700 rounded-lg" title="تفعيل">
                            <i class="fas fa-play text-[10px]"></i>
                        </button>
                    @endif
                    {{-- حذف --}}
           <button
    type="button"
    onclick="AgentActions.destroy(
        {{ $agent->id }},
        @js(route('admin.delivery.agents.destroy', ['agent' => $agent->id])),
        @js($agent->full_name)
    )"
    class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl"
    title="حذف المندوب"
>
    <i class="fas fa-trash text-xs"></i>
</button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($agents as $agent)
            <x-mobile-card
                :image="$agent->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($agent->full_name) . '&background=6366f1&color=fff'"
                :title="$agent->full_name"
                :subtitle="$agent->phone"
                :status-color="$agent->status?->value === 'active' ? 'emerald' : 'rose'"
                :status-label="$agent->status?->label() ?? '—'"
                :type-color="$agent->kyc_status === 'verified' ? 'emerald' : 'amber'"
                :type-label="$agent->kyc_status === 'verified' ? 'موثّق' : 'KYC معلق'"
                :url="route('admin.delivery.agents.show', $agent)"
            >
                <div class="grid grid-cols-2 gap-2 mt-2">
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الفرع</p>
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $agent->branch?->store?->name ?? '—' }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الحمل</p>
                        <p class="font-bold text-slate-800 text-xs">{{ $agent->current_load }} / {{ $agent->daily_limit ?? 5 }}</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.delivery.agents.show', $agent) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px]"></i> عرض
                    </a>
                    <a href="{{ route('admin.delivery.agents.edit', $agent) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button" onclick="AgentActions.destroy({{ $agent->id }}, @js(route('admin.delivery.agents.destroy', $agent)), @js($agent->full_name))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

{{-- ✅ استخدام مكون الترقيم الجديد --}}
<x-pagination :paginator="$agents" loading-state="loadingTable" />