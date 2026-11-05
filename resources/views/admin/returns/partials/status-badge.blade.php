@php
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

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ring-1 {{ $statusClasses[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50' }}">
    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
    {{ $statusLabels[$status] ?? $status }}
</span>