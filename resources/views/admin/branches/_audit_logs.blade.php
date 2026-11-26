{{-- resources/views/admin/branches/partials/_audit_logs.blade.php --}}
@forelse($auditLogs->sortByDesc('created_at') as $log)
<div class="relative ps-6 animate-fade-in">
    <div class="absolute -start-[9px] top-1 w-4 h-4 rounded-full bg-indigo-100 border-2 border-indigo-500"></div>
    <div class="bg-slate-50 border border-slate-200 p-3 rounded-xl">
        <p class="text-sm font-bold text-slate-800">{{ $log->action }}</p>
        <p class="text-xs text-slate-600 mt-1">{{ $log->reason ?? 'لا يوجد سبب مسجل' }}</p>
        <div class="flex items-center gap-3 mt-2 text-[10px] text-slate-500">
            <span><i class="far fa-clock me-1"></i> {{ $log->created_at->format('Y-m-d H:i') }}</span>
            <span><i class="fas fa-user me-1"></i> {{ $log->user->full_name ?? 'نظام' }}</span>
        </div>
    </div>
</div>
@empty
<p class="text-slate-500 text-sm ps-4">لا توجد سجلات أحداث لهذا الفرع.</p>
@endforelse