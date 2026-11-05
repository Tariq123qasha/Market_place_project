@php
$statusClasses = [
    'pending_payment' => 'bg-amber-100 text-amber-700 border-amber-200/60',
    'confirmed'       => 'bg-cyan-100 text-cyan-700 border-cyan-200/60',
    'processing'      => 'bg-orange-100 text-orange-700 border-orange-200/60',
    'shipped'         => 'bg-indigo-100 text-indigo-700 border-indigo-200/60',
    'delivered'       => 'bg-emerald-100 text-emerald-700 border-emerald-200/60',
    'cancelled'       => 'bg-rose-100 text-rose-700 border-rose-200/60',
    'returned'        => 'bg-pink-100 text-pink-700 border-pink-200/60',
    'refunded'        => 'bg-slate-100 text-slate-600 border-slate-200/60',
];
$statusLabels = [
    'pending_payment' => 'بانتظار الدفع',
    'confirmed'       => 'مؤكد',
    'processing'      => 'قيد التجهيز',
    'shipped'         => 'تم الشحن',
    'delivered'       => 'تم التسليم',
    'cancelled'       => 'ملغي',
    'returned'        => 'مرتجع',
    'refunded'        => 'مسترجع',
];
@endphp

<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] sm:text-xs font-bold border {{ $statusClasses[$status] ?? 'bg-slate-100 text-slate-600 border-slate-200/60' }}">
    {{ $statusLabels[$status] ?? $status }}
</span>