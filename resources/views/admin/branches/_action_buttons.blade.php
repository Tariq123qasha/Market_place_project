{{-- resources/views/admin/branches/partials/_action_buttons.blade.php --}}
<a href="{{ route('admin.branches.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl transition-all">
    <i class="fas fa-arrow-right"></i> عودة
</a>

@if($branch->status === 'pending')
<button onclick="changeStatus({{ $branch->id }}, 'approve')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
    <i class="fas fa-check"></i> موافقة
</button>
<button onclick="changeStatus({{ $branch->id }}, 'reject', 'سبب الرفض')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
    <i class="fas fa-times"></i> رفض
</button>
@endif

@if($branch->status === 'active')
<button onclick="changeStatus({{ $branch->id }}, 'suspend', 'سبب التعليق')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
    <i class="fas fa-pause"></i> تعليق
</button>
<button onclick="changeStatus({{ $branch->id }}, 'ban', 'سبب الحظر النهائي')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
    <i class="fas fa-ban"></i> حظر
</button>
@endif

@if(in_array($branch->status, ['suspended', 'banned']))
<button onclick="changeStatus({{ $branch->id }}, 'reactivate')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
    <i class="fas fa-play"></i> تنشيط
</button>
@endif