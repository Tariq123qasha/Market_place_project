<div class="space-y-2">
    @forelse($alerts as $alert)
        @php $isDanger = $alert['type'] === 'danger'; @endphp
        <div class="flex items-center gap-2 p-2.5 rounded-lg border {{ $isDanger ? 'bg-rose-50 border-rose-100 text-rose-700' : 'bg-amber-50 border-amber-100 text-amber-700' }}">
            <i class="fas {{ $isDanger ? 'fa-exclamation-circle' : 'fa-exclamation-triangle' }} text-xs"></i>
            <span class="text-xs font-bold">{{ $alert['message'] }}</span>
        </div>
    @empty
        <p class="text-xs text-slate-500 text-center py-4">لا توجد تنبيهات حالياً.</p>
    @endforelse
</div>

@if($lowStockProducts->count() > 0)
<div class="mt-4 pt-4 border-t border-slate-100">
    <h3 class="text-xs font-bold text-slate-700 mb-2 flex items-center gap-1">
        <i class="fas fa-cubes text-amber-500"></i> منخفضة المخزون
    </h3>
    <div class="space-y-2">
        @foreach($lowStockProducts as $product)
            @if(is_object($product))
            <div class="flex items-center justify-between gap-2 p-2.5 bg-slate-50 hover:bg-rose-50 rounded-lg border border-slate-200 transition">
                <span class="text-[11px] text-slate-700 truncate">{{ $product->name }}</span>
                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 rounded text-[10px] font-bold">
                    {{ $product->variants->sum('quantity') }}
                </span>
            </div>
            @endif
        @endforeach
    </div>
</div>
@endif