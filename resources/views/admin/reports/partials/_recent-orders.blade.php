<div class="space-y-3">
    @forelse($recentOrders as $order)
        @if(is_object($order) && isset($order->order_number))
        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-100 hover:bg-slate-100 transition">
            <div>
                <p class="font-mono text-xs font-bold text-slate-800">{{ $order->order_number }}</p>
                <p class="text-[10px] text-slate-500 mt-0.5">{{ $order->customer->user->full_name ?? '—' }}</p>
            </div>
            <div class="text-end">
                <p class="font-bold text-slate-900 text-xs tabular-nums">{{ number_format($order->grand_total, 2) }} ر.س</p>
                @include('partials.order-status-badge', ['status' => $order->status])
            </div>
        </div>
        @endif
    @empty
        <p class="text-xs text-slate-500 text-center py-4">لا توجد طلبات.</p>
    @endforelse
</div>