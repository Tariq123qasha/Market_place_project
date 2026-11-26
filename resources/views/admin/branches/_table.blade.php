{{-- resources/views/admin/branches/_table.blade.php --}}
@php
    $statusConfig = [
        'active'    => ['label' => 'نشط',         'color' => 'emerald'],
        'pending'   => ['label' => 'معلق',        'color' => 'amber'],
        'suspended' => ['label' => 'معلق مؤقتاً', 'color' => 'orange'],
        'banned'    => ['label' => 'محظور',       'color' => 'rose'],
    ];

    $headers = ['الفرع', 'المتجر', 'الحالة', 'تاريخ التسجيل', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا يوجد فروع مطابقة">

    {{-- Desktop Rows --}}
    @foreach($branches as $branch)
        @php $st = $statusConfig[$branch->status] ?? ['label' => $branch->status, 'color' => 'slate']; @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            <td class="px-5 py-3.5">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ $branch->user->avatar_url }}" alt="{{ $branch->user->full_name }}" class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0">
                    <div class="min-w-0">
                        <a href="{{ route('admin.branches.show', $branch) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm tracking-tight transition-colors block truncate">
                            {{ $branch->user->full_name }}
                        </a>
                        <p class="text-[11px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $branch->user->email }}</p>
                    </div>
                </div>
            </td>
            <td class="px-5 py-3.5">
                <span class="inline-flex items-center gap-1.5 text-slate-800 font-medium text-sm">
                    <i class="fas fa-store text-slate-400 text-[10px]"></i>
                    <span>{{ $branch->store->name ?? '-' }}</span>
                </span>
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $st['color'] }}-100 text-{{ $st['color'] }}-700 rounded-full text-[11px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-{{ $st['color'] }}-500"></span>
                    <span>{{ $st['label'] }}</span>
                </span>
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="text-slate-700 tabular-nums text-sm">{{ $branch->created_at->format('Y-m-d') }}</span>
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('admin.branches.show', $branch) }}" class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg active:scale-95 transition-all" title="عرض">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    @if($branch->status === 'pending')
                        <button type="button" onclick="approveBranch({{ $branch->id }})" class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-100 rounded-lg active:scale-95 transition-all" title="موافقة">
                            <i class="fas fa-check text-[10px]"></i>
                        </button>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach

    {{-- Mobile Cards --}}
    <x-slot:mobile>
        @foreach($branches as $branch)
            @php $st = $statusConfig[$branch->status] ?? ['label' => $branch->status, 'color' => 'slate']; @endphp
            <x-mobile-card
                :image="$branch->user->avatar_url"
                :title="$branch->user->full_name"
                :subtitle="$branch->user->email"
                :status-color="$st['color']"
                :status-label="$st['label']"
                type-color="indigo"
                type-label="فرع"
                :url="route('admin.branches.show', $branch)"
                :id="'branch-card-' . $branch->id"
            >
                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">المتجر</p>
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $branch->store->name ?? '-' }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">تاريخ التسجيل</p>
                        <p class="font-bold text-slate-800 tabular-nums text-xs">{{ $branch->created_at->format('Y-m-d') }}</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.branches.show', $branch) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs rounded-xl transition-all">
                        <i class="fas fa-eye text-[10px]"></i> عرض
                    </a>
                    @if($branch->status === 'pending')
                        <button type="button" onclick="approveBranch({{ $branch->id }})" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs rounded-xl transition-all">
                            <i class="fas fa-check text-[10px]"></i> موافقة
                        </button>
                    @endif
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>

</x-desktop-table>

{{-- Pagination --}}
@if($branches->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
        {{ $branches->links() }}
    </div>
@endif