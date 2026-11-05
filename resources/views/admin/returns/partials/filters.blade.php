<form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 mb-4 sm:mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-end">

        {{-- الحالة --}}
        <div>
            <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
            <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                <option value="">كل الحالات</option>
                @foreach([
                    'pending_review' => 'قيد المراجعة',
                    'awaiting_return' => 'بانتظار الإرجاع',
                    'item_shipped_back' => 'تم الشحن',
                    'item_received' => 'تم الاستلام',
                    'inspecting' => 'جاري الفحص',
                    'approved' => 'مقبول',
                    'rejected' => 'مرفوض',
                    'refunded' => 'تم الاسترداد',
                    'replaced' => 'تم الاستبدال',
                    'cancelled' => 'ملغي',
                    'escalated' => 'متصاعد',
                    'completed' => 'مكتمل',
                ] as $value => $label)
                    <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- النوع --}}
        <div>
            <label class="block text-[10px] font-bold text-slate-700 mb-1">نوع الطلب</label>
            <select name="request_type" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                <option value="">كل الأنواع</option>
                <option value="return" {{ request('request_type') == 'return' ? 'selected' : '' }}>إرجاع</option>
                <option value="replacement" {{ request('request_type') == 'replacement' ? 'selected' : '' }}>استبدال</option>
                <option value="refund_only" {{ request('request_type') == 'refund_only' ? 'selected' : '' }}>استرداد فقط</option>
            </select>
        </div>

        {{-- البحث --}}
        <div class="lg:col-span-1">
            <label class="block text-[10px] font-bold text-slate-700 mb-1">بحث</label>
            <input type="text" name="search" placeholder="بحث بالرقم أو المنتج" value="{{ request('search') }}"
                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
        </div>

        {{-- زر --}}
        <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
            <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
        </button>
    </div>
</form>