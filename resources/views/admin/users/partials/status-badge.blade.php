@php
    $map = [
        'active'    => ['emerald', 'fa-check-circle', 'نشط'],
        'inactive'  => ['slate',   'fa-circle',       'غير نشط'],
        'pending'   => ['amber',   'fa-clock',        'قيد المراجعة'],
        'suspended' => ['rose',    'fa-ban',          'موقوف'],
        'locked'    => ['orange',  'fa-lock',         'مقفل'],
    ];
    [$color, $icon, $label] = $map[$status] ?? ['slate', 'fa-circle', $status];
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $color }}-100 text-{{ $color }}-700 border border-{{ $color }}-200/60 text-[11px] font-bold rounded-full">
    <i class="fas {{ $icon }} text-[10px]"></i>
    {{ $label }}
</span>