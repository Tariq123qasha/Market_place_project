{{-- resources/views/admin/settings/partials/_audit-log-pager.blade.php --}}
@if($auditLogs->hasPages())
<div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50" id="audit-pager">
    {{ $auditLogs->appends(request()->query())->links() }}
</div>
@endif