@php
$categoryClasses = [
    'defective'        => 'bg-rose-100 text-rose-700 border-rose-200/60',
    'wrong_item'       => 'bg-orange-100 text-orange-700 border-orange-200/60',
    'not_as_described' => 'bg-amber-100 text-amber-700 border-amber-200/60',
    'changed_mind'     => 'bg-blue-100 text-blue-700 border-blue-200/60',
    'late_delivery'    => 'bg-violet-100 text-violet-700 border-violet-200/60',
    'other'            => 'bg-slate-100 text-slate-600 border-slate-200/60',
];
@endphp

@if($reason && $reason->category)
<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] sm:text-xs font-bold border {{ $categoryClasses[$reason->category] ?? 'bg-slate-100 text-slate-600 border-slate-200/60' }}">
    {{ $reason->reason_ar }}
</span>
@endif