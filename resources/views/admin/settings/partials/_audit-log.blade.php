{{-- resources/views/admin/settings/partials/_audit-log.blade.php --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden mt-6">
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center shrink-0">
                <i class="fas fa-history text-white text-xs"></i>
            </div>
            <div class="min-w-0">
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">آخر التغييرات</h3>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">أحدث 10 تعديلات على الإعدادات</p>
            </div>
        </div>
        <a href="{{ route('admin.settings.audit-log') }}" class="inline-flex items-center gap-1.5 min-h-[36px] px-2 text-[11px] sm:text-xs font-bold text-indigo-600 hover:text-indigo-700 transition-colors">
            <span>عرض الكل</span>
            <i class="fas fa-arrow-left text-[10px]"></i>
        </a>
    </div>

    @if($auditLogs->isEmpty())
        <div class="p-8 sm:p-12 text-center">
            <i class="fas fa-inbox text-slate-300 text-3xl mb-3"></i>
            <p class="text-slate-700 font-semibold text-sm">لا توجد تغييرات بعد</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-start text-[10px] font-bold text-slate-500 uppercase">
                        <th class="px-4 py-3 text-start">المفتاح</th>
                        <th class="px-4 py-3 text-start">القيمة القديمة</th>
                        <th class="px-4 py-3 text-start">القيمة الجديدة</th>
                        <th class="px-4 py-3 text-start">بواسطة</th>
                        <th class="px-4 py-3 text-start">التاريخ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($auditLogs as $log)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <code class="text-[10px] bg-slate-100 border border-slate-200 text-slate-700 px-2 py-1 rounded-md">{{ $log->setting_key }}</code>
                        </td>
                        <td class="px-4 py-3 text-[11px] text-rose-700">{{ $log->old_value ? \Illuminate\Support\Str::limit($log->old_value, 40) : '— فارغ —' }}</td>
                        <td class="px-4 py-3 text-[11px] text-emerald-700">{{ \Illuminate\Support\Str::limit($log->new_value, 40) }}</td>
                        <td class="px-4 py-3 text-xs text-slate-700">{{ $log->user?->full_name ?? 'نظام' }}</td>
                        <td class="px-4 py-3 text-[10px] text-slate-500">{{ $log->created_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>