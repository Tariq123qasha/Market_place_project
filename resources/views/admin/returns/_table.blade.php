{{-- resources/views/admin/returns/_table.blade.php --}}
@php
    $headers = ['الرقم', 'المنتج', 'العميل', 'الفرع', 'النوع', 'الحالة', 'المبلغ', 'التاريخ', 'إجراء'];

    $statusClasses = [
        'pending_review' => 'bg-amber-100 text-amber-700 ring-amber-200/50',
        'awaiting_return' => 'bg-sky-100 text-sky-700 ring-sky-200/50',
        'item_shipped_back' => 'bg-indigo-100 text-indigo-700 ring-indigo-200/50',
        'item_received' => 'bg-violet-100 text-violet-700 ring-violet-200/50',
        'inspecting' => 'bg-cyan-100 text-cyan-700 ring-cyan-200/50',
        'approved' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
        'rejected' => 'bg-rose-100 text-rose-700 ring-rose-200/50',
        'refunded' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
        'replaced' => 'bg-teal-100 text-teal-700 ring-teal-200/50',
        'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200/50',
        'escalated' => 'bg-orange-100 text-orange-700 ring-orange-200/50',
        'completed' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
    ];
    $statusLabels = [
        'pending_review' => 'قيد المراجعة',
        'awaiting_return' => 'بانتظار الإرجاع',
        'item_shipped_back' => 'تم الشحن',
        'item_received' => 'تم الاستلام',
        'inspecting' => 'جاري الفحص',
        'approved' => 'مقبول',
        'rejected' => 'مرفوض',
        'refunded' => 'تم الاسترداد',
        'replaced' => 'تم الاستبدال',
        'cancelled' => 'ملغي',
        'escalated' => 'متصاعد',
        'completed' => 'مكتمل',
    ];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا توجد طلبات إرجاع مطابقة">
    @foreach($returns as $return)
        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
            <td class="px-4 py-3.5">
                <span class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg">{{ $return->return_number }}</span>
            </td>
            <td class="px-4 py-3.5">
                <p class="font-bold text-slate-900 text-sm truncate max-w-[200px]">{{ $return->product->name ?? '—' }}</p>
            </td>
            <td class="px-4 py-3.5 text-sm text-slate-800">{{ $return->customer->user->full_name ?? '—' }}</td>
            <td class="px-4 py-3.5 text-sm text-slate-800">{{ $return->branch->user->full_name ?? '—' }}</td>
            <td class="px-4 py-3.5 text-center">
                @switch($return->request_type)
                    @case('return') <span class="inline-flex items-center px-2.5 py-1 bg-sky-100 text-sky-700 rounded-full text-[11px] font-bold">إرجاع</span> @break
                    @case('replacement') <span class="inline-flex items-center px-2.5 py-1 bg-violet-100 text-violet-700 rounded-full text-[11px] font-bold">استبدال</span> @break
                    @case('refund_only') <span class="inline-flex items-center px-2.5 py-1 bg-orange-100 text-orange-700 rounded-full text-[11px] font-bold">استرداد فقط</span> @break
                @endswitch
            </td>
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ring-1 {{ $statusClasses[$return->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                    {{ $statusLabels[$return->status] ?? $return->status }}
                </span>
            </td>
            <td class="px-4 py-3.5 text-end font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($return->refund_amount ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></td>
            <td class="px-4 py-3.5 text-center text-[11px] text-slate-500 tabular-nums">{{ $return->created_at->format('Y-m-d') }}</td>
            <td class="px-4 py-3.5 text-end">
                <a href="{{ route('admin.returns.show', $return) }}" title="عرض التفاصيل"
                   class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all">
                    <i class="fas fa-eye text-[10px]"></i>
                </a>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($returns as $return)
            <x-mobile-card
                :image="$return->product->primary_image_url ?? 'https://ui-avatars.com/api/?name='.urlencode($return->product->name ?? 'Return')"
                :title="$return->product->name ?? '—'"
                :subtitle="'#' . $return->return_number . ' · ' . ($return->customer->user->full_name ?? '')"
                :status-color="explode('-', $statusClasses[$return->status] ?? 'bg-slate-100')[1] ?? 'slate'"
                :status-label="$statusLabels[$return->status] ?? $return->status"
                type-color="indigo"
                :type-label="$return->request_type === 'return' ? 'إرجاع' : ($return->request_type === 'replacement' ? 'استبدال' : 'استرداد')"
                :url="route('admin.returns.show', $return)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/60">
                        <p class="text-[10px] text-slate-500 mb-0.5">الفرع</p>
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $return->branch->user->full_name ?? '—' }}</p>
                    </div>
                    <div class="bg-emerald-50 rounded-lg p-2.5 border border-emerald-200/50">
                        <p class="text-[10px] text-emerald-700 mb-0.5">المبلغ</p>
                        <p class="font-bold text-emerald-700 text-xs tabular-nums">{{ number_format($return->refund_amount ?? 0, 2) }} ر.س</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.returns.show', $return) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px] me-1"></i> عرض
                    </a>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

<x-pagination :paginator="$returns" loading-state="loadingTable" />