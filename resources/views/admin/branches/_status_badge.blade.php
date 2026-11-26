{{-- resources/views/admin/branches/partials/_status_badge.blade.php --}}
<span class="absolute -bottom-2 -end-2 px-2 py-0.5 rounded-lg text-[10px] font-bold ring-2 ring-slate-900 transition-colors duration-300
    {{ $branch->status === 'active' ? 'bg-emerald-500 text-white' : '' }}
    {{ $branch->status === 'pending' ? 'bg-amber-500 text-white' : '' }}
    {{ $branch->status === 'banned' ? 'bg-rose-500 text-white' : '' }}
    {{ $branch->status === 'suspended' ? 'bg-orange-500 text-white' : '' }}">
    @if($branch->status === 'active') نشط
    @elseif($branch->status === 'pending') معلق
    @elseif($branch->status === 'banned') محظور
    @elseif($branch->status === 'suspended') معلق مؤقتاً
    @else {{ $branch->status }} @endif
</span>