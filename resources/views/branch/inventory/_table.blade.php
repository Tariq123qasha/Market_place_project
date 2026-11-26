{{-- resources/views/branch/inventory/_table.blade.php --}}
{{-- ═══ Desktop Table ═══ --}}
<div class="hidden lg:block overflow-x-auto">
    <table class="w-full">
        <thead>
            <tr class="bg-gradient-to-l from-slate-50 to-white border-b border-slate-100">
                <th class="px-5 py-3.5 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتج</th>
                <th class="px-5 py-3.5 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المتغير</th>
                <th class="px-5 py-3.5 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المستودع</th>
                <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الكمية</th>
                <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">محجوز</th>
                <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">متاح</th>
                <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                <th class="px-5 py-3.5 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($inventory as $item)
                @php
                    $available = $item->available_quantity;
                    $threshold = $item->low_stock_threshold;
                    if ($available <= 0) {
                        $statusLabel = 'نفد'; $statusColor = 'rose'; $statusIcon = 'fa-times-circle';
                    } elseif ($threshold && $available <= $threshold) {
                        $statusLabel = 'منخفض'; $statusColor = 'amber'; $statusIcon = 'fa-exclamation-triangle';
                    } else {
                        $statusLabel = 'متوفر'; $statusColor = 'emerald'; $statusIcon = 'fa-check-circle';
                    }
                @endphp
                <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 md:w-12 md:h-12 shrink-0 rounded-xl overflow-hidden bg-slate-100 ring-1 ring-slate-200/50">
                                <img src="{{ $item->product->primary_image_url ?? 'https://placehold.co/48x48' }}" alt="{{ $item->product->name ?? '' }}" class="w-full h-full object-cover">
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900 text-sm truncate tracking-tight">{{ $item->product->name ?? '—' }}</p>
                                <p class="text-[11px] text-slate-400 font-mono truncate mt-0.5">SKU: {{ $item->product->sku ?? '—' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-[11px] font-medium truncate max-w-[160px]">
                            <i class="fas fa-tag text-slate-400 text-[9px]"></i><span class="truncate">{{ $item->variant->option_summary ?? '—' }}</span>
                        </span>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-100 rounded-lg text-[11px] font-medium truncate max-w-[160px]">
                            <i class="fas fa-warehouse text-indigo-400 text-[9px]"></i><span class="truncate">{{ $item->warehouse->name }}</span>
                        </span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="inline-flex items-center justify-center min-w-[52px] px-2.5 py-1 bg-slate-50 border border-slate-200/70 rounded-lg font-bold text-slate-900 text-sm tabular-nums">{{ number_format($item->quantity) }}</span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="inline-flex items-center justify-center min-w-[52px] px-2.5 py-1 bg-amber-50 border border-amber-100 rounded-lg font-bold text-amber-700 text-sm tabular-nums">{{ number_format($item->reserved_quantity) }}</span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="inline-flex items-center justify-center min-w-[52px] px-2.5 py-1 bg-{{ $statusColor }}-50 border border-{{ $statusColor }}-100 rounded-lg font-bold text-{{ $statusColor }}-700 text-sm tabular-nums">{{ number_format($available) }}</span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 rounded-full text-[11px] font-bold whitespace-nowrap">
                            <i class="fas {{ $statusIcon }} text-[9px]"></i><span>{{ $statusLabel }}</span>
                        </span>
                    </td>
                    <td class="px-5 py-4 text-end">
                        @if($item->product)
                        <a href="{{ route('branch.inventory.product-movements', ['product' => $item->product, 'variant_id' => $item->variant_id]) }}" 
                           class="group/btn inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-[11px] rounded-lg active:scale-95 transition-all whitespace-nowrap">
                            <i class="fas fa-history text-[10px] group-hover/btn:rotate-[-90deg] transition-transform"></i><span>حركات المنتج</span>
                        </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-12 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                            <i class="fas fa-box-open text-slate-400 text-xl"></i>
                        </div>
                        <p class="text-slate-700 font-semibold text-sm">لا يوجد مخزون مطابق</p>
                        <p class="text-slate-500 text-xs mt-1">جرب تغيير معايير البحث</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- ═══ Mobile/Tablet Cards ═══ --}}
<div class="lg:hidden divide-y divide-slate-100">
    @forelse($inventory as $item)
        @php
            $available = $item->available_quantity;
            $threshold = $item->low_stock_threshold;
            if ($available <= 0) {
                $statusLabel = 'نفد'; $statusColor = 'rose'; $statusIcon = 'fa-times-circle';
            } elseif ($threshold && $available <= $threshold) {
                $statusLabel = 'منخفض'; $statusColor = 'amber'; $statusIcon = 'fa-exclamation-triangle';
            } else {
                $statusLabel = 'متوفر'; $statusColor = 'emerald'; $statusIcon = 'fa-check-circle';
            }
        @endphp
        <div class="p-3.5 sm:p-4 space-y-3">
            <div class="flex items-start gap-3">
                <div class="w-14 h-14 sm:w-16 sm:h-16 shrink-0 rounded-xl overflow-hidden bg-slate-100 ring-1 ring-slate-200/50">
                    <img src="{{ $item->product->primary_image_url ?? 'https://placehold.co/64x64' }}" alt="{{ $item->product->name ?? '' }}" class="w-full h-full object-cover">
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <p class="font-semibold text-slate-900 text-xs sm:text-sm line-clamp-2 leading-tight tracking-tight">{{ $item->product->name ?? '—' }}</p>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 rounded-full text-[9px] sm:text-[10px] font-bold">
                            <i class="fas {{ $statusIcon }} text-[8px]"></i><span>{{ $statusLabel }}</span>
                        </span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-400 font-mono truncate">SKU: {{ $item->product->sku ?? '—' }}</p>
                    <div class="flex items-center gap-1.5 flex-wrap mt-2">
                        @if($item->variant && $item->variant->option_summary)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-700 rounded-md text-[9px] sm:text-[10px] font-medium truncate max-w-[140px]">
                            <i class="fas fa-tag text-slate-400 text-[8px]"></i><span class="truncate">{{ $item->variant->option_summary }}</span>
                        </span>
                        @endif
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-100 rounded-md text-[9px] sm:text-[10px] font-medium truncate max-w-[140px]">
                            <i class="fas fa-warehouse text-indigo-400 text-[8px]"></i><span class="truncate">{{ $item->warehouse->name }}</span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5 text-center">
                    <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">الكمية</p>
                    <p class="font-bold text-slate-900 tabular-nums text-sm sm:text-base">{{ number_format($item->quantity) }}</p>
                </div>
                <div class="bg-amber-50 rounded-lg border border-amber-100 p-2.5 text-center">
                    <p class="text-[9px] sm:text-[10px] text-amber-700 mb-0.5">محجوز</p>
                    <p class="font-bold text-amber-700 tabular-nums text-sm sm:text-base">{{ number_format($item->reserved_quantity) }}</p>
                </div>
                <div class="bg-{{ $statusColor }}-50 rounded-lg border border-{{ $statusColor }}-100 p-2.5 text-center">
                    <p class="text-[9px] sm:text-[10px] text-{{ $statusColor }}-700 mb-0.5">متاح</p>
                    <p class="font-bold text-{{ $statusColor }}-700 tabular-nums text-sm sm:text-base">{{ number_format($available) }}</p>
                </div>
            </div>
            @if($item->product)
            <a href="{{ route('branch.inventory.product-movements', ['product' => $item->product, 'variant_id' => $item->variant_id]) }}"
               class="group/btn flex items-center justify-center gap-2 w-full min-h-[44px] bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs sm:text-sm rounded-xl active:scale-95 transition-all duration-200">
                <i class="fas fa-history text-xs group-hover/btn:rotate-[-90deg] transition-transform duration-300"></i>
                <span>عرض حركات المنتج</span>
            </a>
            @endif
        </div>
    @empty
        <div class="p-8 sm:p-12 text-center">
            <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                <i class="fas fa-box-open text-slate-400 text-xl"></i>
            </div>
            <p class="text-slate-700 font-semibold text-sm">لا يوجد مخزون مطابق</p>
            <p class="text-slate-500 text-xs mt-1">جرب تغيير معايير البحث</p>
        </div>
    @endforelse
</div>

{{-- ═══ Pagination ═══ --}}
@if($inventory->hasPages())
<div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
    {{ $inventory->links() }}
</div>
@endif