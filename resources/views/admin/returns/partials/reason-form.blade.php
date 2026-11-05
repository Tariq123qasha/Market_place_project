<div>
    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">السبب بالعربية <span class="text-rose-500">*</span></label>
    <input type="text" name="reason_ar" value="{{ old('reason_ar', $reason->reason_ar ?? '') }}" required
           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('reason_ar') border-rose-300 @enderror">
    @error('reason_ar')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
</div>

<div>
    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">السبب بالإنجليزية</label>
    <input type="text" name="reason_en" value="{{ old('reason_en', $reason->reason_en ?? '') }}" dir="ltr"
           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('reason_en') border-rose-300 @enderror">
    @error('reason_en')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
</div>

<div>
    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الفئة</label>
    <select name="category" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        @foreach([
            'defective' => 'معيب',
            'wrong_item' => 'منتج خاطئ',
            'not_as_described' => 'لا يطابق الوصف',
            'changed_mind' => 'تغيير رأي',
            'late_delivery' => 'تأخر التسليم',
            'other' => 'أخرى',
        ] as $value => $label)
            <option value="{{ $value }}" {{ old('category', $reason->category ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>

<div>
    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">طرف تحمل الشحن</label>
    <select name="return_shipping_paid_by" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        <option value="branch" {{ old('return_shipping_paid_by', $reason->return_shipping_paid_by ?? '') == 'branch' ? 'selected' : '' }}>الفرع</option>
        <option value="customer" {{ old('return_shipping_paid_by', $reason->return_shipping_paid_by ?? '') == 'customer' ? 'selected' : '' }}>العميل</option>
        <option value="platform" {{ old('return_shipping_paid_by', $reason->return_shipping_paid_by ?? '') == 'platform' ? 'selected' : '' }}>المنصة</option>
    </select>
</div>

{{-- خيارات متعددة --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <label class="flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
        <input type="checkbox" name="requires_images" value="1" {{ old('requires_images', $reason->requires_images ?? false) ? 'checked' : '' }}
               class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
        <span class="font-bold text-slate-700 text-sm">يتطلب صور</span>
    </label>
    <label class="flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
        <input type="checkbox" name="requires_inspection" value="1" {{ old('requires_inspection', $reason->requires_inspection ?? false) ? 'checked' : '' }}
               class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
        <span class="font-bold text-slate-700 text-sm">يتطلب فحص</span>
    </label>
    <label class="flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
        <input type="checkbox" name="refund_shipping" value="1" {{ old('refund_shipping', $reason->refund_shipping ?? false) ? 'checked' : '' }}
               class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
        <span class="font-bold text-slate-700 text-sm">استرداد الشحن</span>
    </label>
</div>

<div>
    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">أقصى أيام من التسليم</label>
    <input type="number" name="max_days_from_delivery" value="{{ old('max_days_from_delivery', $reason->max_days_from_delivery ?? '') }}" min="1" max="30"
           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('max_days_from_delivery') border-rose-300 @enderror">
    @error('max_days_from_delivery')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
</div>