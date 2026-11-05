@php
    $statusClasses = [
        'pending' => 'bg-slate-100 text-slate-600 ring-slate-200/50',
        'label_created' => 'bg-sky-100 text-sky-700 ring-sky-200/50',
        'picked_up' => 'bg-indigo-100 text-indigo-700 ring-indigo-200/50',
        'in_transit' => 'bg-violet-100 text-violet-700 ring-violet-200/50',
        'out_for_delivery' => 'bg-orange-100 text-orange-700 ring-orange-200/50',
        'delivered' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
        'failed_delivery' => 'bg-rose-100 text-rose-700 ring-rose-200/50',
        'returned' => 'bg-pink-100 text-pink-700 ring-pink-200/50',
        'cancelled' => 'bg-slate-200 text-slate-600 ring-slate-300/50',
    ];
    $statusLabels = [
        'pending' => 'قيد الانتظار',
        'label_created' => 'تم إنشاء البوليصة',
        'picked_up' => 'تم الاستلام',
        'in_transit' => 'في الطريق',
        'out_for_delivery' => 'جاري التوصيل',
        'delivered' => 'تم التسليم',
        'failed_delivery' => 'فشل التوصيل',
        'returned' => 'مرتجع',
        'cancelled' => 'ملغي',
    ];
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ring-1 {{ $statusClasses[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50' }}">
    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
    <span>{{ $statusLabels[$status] ?? $status }}</span>
</span>