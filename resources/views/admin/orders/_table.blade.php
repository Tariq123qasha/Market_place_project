@php
    $headers = ['الطلب', 'العميل', 'المبلغ', 'الدفع', 'الحالة', 'التاريخ', 'إجراءات'];
    
    $statusConfig = [
        'pending_payment' => ['label' => 'بانتظار الدفع', 'color' => 'amber'],
        'confirmed'       => ['label' => 'مؤكد',          'color' => 'blue'],
        'processing'      => ['label' => 'قيد التجهيز',   'color' => 'indigo'],
        'shipped'         => ['label' => 'تم الشحن',      'color' => 'violet'],
        'delivered'       => ['label' => 'تم التسليم',    'color' => 'emerald'],
        'cancelled'       => ['label' => 'ملغي',          'color' => 'rose'],
    ];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد طلبات مطابقة">
    @foreach($orders as $order)
        @php $st = $statusConfig[$order->status] ?? ['label' => $order->status, 'color' => 'slate']; @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors">
            <td class="px-5 py-3.5">
                <p class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg inline-block">{{ $order->order_number }}</p>
                <p class="text-[10px] text-slate-400 mt-1 tabular-nums">{{ $order->created_at->format('H:i') }}</p>
            </td>
            <td class="px-5 py-3.5">
                <p class="text-sm font-bold text-slate-800 truncate max-w-[180px]">{{ $order->customer->user->full_name ?? '—' }}</p>
            </td>
            <td class="px-5 py-3.5 text-end">
                <span class="font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($order->grand_total, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($order->payment_status === 'paid')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> مدفوع</span>
                @elseif($order->payment_status === 'failed')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> فاشل</span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> معلق</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $st['color'] }}-100 text-{{ $st['color'] }}-700 rounded-full text-[10px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-{{ $st['color'] }}-500"></span> {{ $st['label'] }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $order->created_at->format('Y-m-d') }}</td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center justify-center w-8 h-8 bg-indigo-50 text-indigo-700 rounded-lg" title="عرض">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    @if(!in_array($order->status, ['delivered', 'cancelled']))
                        <button type="button" onclick="event.preventDefault(); OrderActions.openCancel({{ $order->id }}, @js(route('admin.orders.cancel', $order)), @js($order->order_number))" class="inline-flex items-center justify-center w-8 h-8 bg-rose-50 text-rose-700 rounded-lg" title="إلغاء">
                            <i class="fas fa-ban text-[10px]"></i>
                        </button>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($orders as $order)
            @php $st = $statusConfig[$order->status] ?? ['label' => $order->status, 'color' => 'slate']; @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($order->customer->user->full_name ?? 'User') . '&background=e0e7ff&color=4f46e5'"
                :title="$order->order_number"
                :subtitle="$order->customer->user->full_name ?? '—'"
                :status-color="$st['color']"
                :status-label="$st['label']"
                type-color="emerald"
                type-label="طلب"
                :url="route('admin.orders.show', $order)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-emerald-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-emerald-700 mb-0.5">المبلغ</p>
                        <p class="font-bold text-emerald-700 text-xs">{{ number_format($order->grand_total, 2) }} ر.س</p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الدفع / التاريخ</p>
                        <p class="font-bold text-slate-800 text-xs">{{ $order->payment_status === 'paid' ? 'مدفوع' : 'معلق' }} · {{ $order->created_at->format('Y-m-d') }}</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.orders.show', $order) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px] me-1"></i> عرض
                    </a>
                    @if(!in_array($order->status, ['delivered', 'cancelled']))
                        <button type="button" onclick="OrderActions.openCancel({{ $order->id }}, @js(route('admin.orders.cancel', $order)), @js($order->order_number))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                            <i class="fas fa-ban text-xs"></i>
                        </button>
                    @endif
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

{{-- ✅ بدون loading-state لمنع اللودر المزدوج --}}
<x-pagination :paginator="$orders" />