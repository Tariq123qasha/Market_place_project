@php
    $badgeConfig = match($status) {
        'pending_review'    => ['label' => 'قيد المراجعة',   'bg' => 'bg-amber-100',   'text' => 'text-amber-700',   'ring' => 'ring-amber-200/50',   'dot' => 'bg-amber-500'],
        'awaiting_return'   => ['label' => 'بانتظار الإرجاع','bg' => 'bg-sky-100',     'text' => 'text-sky-700',     'ring' => 'ring-sky-200/50',     'dot' => 'bg-sky-500'],
        'item_shipped_back' => ['label' => 'تم الشحن',       'bg' => 'bg-indigo-100',  'text' => 'text-indigo-700',  'ring' => 'ring-indigo-200/50',  'dot' => 'bg-indigo-500'],
        'item_received'     => ['label' => 'تم الاستلام',    'bg' => 'bg-violet-100',  'text' => 'text-violet-700',  'ring' => 'ring-violet-200/50',  'dot' => 'bg-violet-500'],
        'inspecting'        => ['label' => 'قيد الفحص',      'bg' => 'bg-cyan-100',    'text' => 'text-cyan-700',    'ring' => 'ring-cyan-200/50',    'dot' => 'bg-cyan-500'],
        'approved'          => ['label' => 'موافق',          'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'ring' => 'ring-emerald-200/50', 'dot' => 'bg-emerald-500'],
        'rejected'          => ['label' => 'مرفوض',          'bg' => 'bg-rose-100',    'text' => 'text-rose-700',    'ring' => 'ring-rose-200/50',    'dot' => 'bg-rose-500'],
        'refunded'          => ['label' => 'تم الاسترداد',   'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'ring' => 'ring-emerald-200/50', 'dot' => 'bg-emerald-500'],
        'replaced'          => ['label' => 'تم الاستبدال',   'bg' => 'bg-violet-100',  'text' => 'text-violet-700',  'ring' => 'ring-violet-200/50',  'dot' => 'bg-violet-500'],
        'cancelled'         => ['label' => 'ملغي',           'bg' => 'bg-slate-100',   'text' => 'text-slate-700',   'ring' => 'ring-slate-200/50',   'dot' => 'bg-slate-500'],
        'escalated'         => ['label' => 'مُصعَّد',         'bg' => 'bg-orange-100',  'text' => 'text-orange-700',  'ring' => 'ring-orange-200/50',  'dot' => 'bg-orange-500'],
        'completed'         => ['label' => 'مكتمل',          'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'ring' => 'ring-emerald-200/50', 'dot' => 'bg-emerald-500'],
        default             => ['label' => $status,          'bg' => 'bg-slate-100',   'text' => 'text-slate-700',   'ring' => 'ring-slate-200/50',   'dot' => 'bg-slate-500'],
    };
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 {{ $badgeConfig['bg'] }} {{ $badgeConfig['text'] }} rounded-full text-[11px] font-bold ring-1 {{ $badgeConfig['ring'] }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $badgeConfig['dot'] }} animate-pulse"></span>
    <span>{{ $badgeConfig['label'] }}</span>
</span>