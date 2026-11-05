@php
$statusClasses = [
    'pending_review'     => 'bg-amber-100 text-amber-700 border-amber-200/60',
    'awaiting_return'    => 'bg-blue-100 text-blue-700 border-blue-200/60',
    'item_shipped_back'  => 'bg-indigo-100 text-indigo-700 border-indigo-200/60',
    'item_received'      => 'bg-violet-100 text-violet-700 border-violet-200/60',
    'inspecting'         => 'bg-cyan-100 text-cyan-700 border-cyan-200/60',
    'approved'           => 'bg-emerald-100 text-emerald-700 border-emerald-200/60',
    'rejected'           => 'bg-rose-100 text-rose-700 border-rose-200/60',
    'refunded'           => 'bg-emerald-100 text-emerald-700 border-emerald-200/60',
    'replaced'           => 'bg-teal-100 text-teal-700 border-teal-200/60',
    'cancelled'          => 'bg-slate-100 text-slate-600 border-slate-200/60',
    'escalated'          => 'bg-orange-100 text-orange-700 border-orange-200/60',
    'completed'          => 'bg-emerald-100 text-emerald-700 border-emerald-200/60',
];
$statusLabels = [
    'pending_review'     => 'قيد المراجعة',
    'awaiting_return'    => 'بانتظار الإرجاع',
    'item_shipped_back'  => 'تم الشحن',
    'item_received'      => 'تم الاستلام',
    'inspecting'         => 'جاري الفحص',
    'approved'           => 'مقبول',
    'rejected'           => 'مرفوض',
    'refunded'           => 'تم الاسترداد',
    'replaced'           => 'تم الاستبدال',
    'cancelled'          => 'ملغي',
    'escalated'          => 'متصاعد',
    'completed'          => 'مكتمل',
];
@endphp

<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] sm:text-xs font-bold border {{ $statusClasses[$status] ?? 'bg-slate-100 text-slate-600 border-slate-200/60' }}">
    {{ $statusLabels[$status] ?? $status }}
</span>