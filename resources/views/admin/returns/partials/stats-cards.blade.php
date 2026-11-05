<div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md flex items-center justify-center">
                <i class="fas fa-inbox text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">الإجمالي</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['total'] ?? 0 }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                <i class="fas fa-clock text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">قيد المراجعة</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ $stats['pending'] ?? 0 }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center">
                <i class="fas fa-check text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">مقبولة</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-sky-600 tabular-nums">{{ $stats['approved'] ?? 0 }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                <i class="fas fa-undo text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">مستردة</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ $stats['refunded'] ?? 0 }}</p>
    </div>
</div>