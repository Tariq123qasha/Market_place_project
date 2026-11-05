@props(['status'])

@php
    $config = match($status->value) {
        'pending_assignment'   => ['bg-slate-100 text-slate-700 ring-slate-200/50', 'fa-hourglass-start'],
        'offered_to_agent'     => ['bg-amber-100 text-amber-700 ring-amber-200/50 pulse-ring', 'fa-paper-plane'],
        'assigned'             => ['bg-sky-100 text-sky-700 ring-sky-200/50', 'fa-user-check'],
        'accepted'             => ['bg-sky-100 text-sky-700 ring-sky-200/50', 'fa-check-circle'],
        'rejected'             => ['bg-rose-100 text-rose-700 ring-rose-200/50', 'fa-times-circle'],
        'expired_offer'        => ['bg-slate-100 text-slate-600 ring-slate-200/50', 'fa-clock'],
        'heading_to_warehouse' => ['bg-violet-100 text-violet-700 ring-violet-200/50', 'fa-warehouse'],
        'at_warehouse'         => ['bg-violet-100 text-violet-700 ring-violet-200/50', 'fa-box'],
        'picked_up'            => ['bg-indigo-100 text-indigo-700 ring-indigo-200/50', 'fa-box-open'],
        'heading_to_customer'  => ['bg-indigo-100 text-indigo-700 ring-indigo-200/50', 'fa-motorcycle'],
        'arrived_at_customer'  => ['bg-teal-100 text-teal-700 ring-teal-200/50', 'fa-map-marker-alt'],
        'delivery_attempted'   => ['bg-orange-100 text-orange-700 ring-orange-200/50', 'fa-redo'],
        'delivered'            => ['bg-emerald-100 text-emerald-700 ring-emerald-200/50', 'fa-check-double'],
        'failed'               => ['bg-rose-100 text-rose-700 ring-rose-200/50', 'fa-times'],
        'postponed'            => ['bg-amber-100 text-amber-700 ring-amber-200/50', 'fa-pause-circle'],
        'returned_to_origin'   => ['bg-orange-100 text-orange-700 ring-orange-200/50', 'fa-undo'],
        'cancelled'            => ['bg-slate-100 text-slate-600 ring-slate-200/50', 'fa-ban'],
        default                => ['bg-slate-100 text-slate-600 ring-slate-200/50', 'fa-circle'],
    };
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1 {{ $config[0] }}">
    <i class="fas {{ $config[1] }} text-[8px]"></i>
    <span>{{ $status->label() }}</span>
</span>