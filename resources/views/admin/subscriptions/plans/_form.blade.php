<div class="space-y-5 sm:space-y-6">
    
    {{-- المعلومات الأساسية --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
        <div class="md:col-span-2">
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم الخطة <span class="text-rose-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $plan->name ?? '') }}" required
                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('name') border-rose-300 @enderror">
            @error('name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
        </div>

        <div class="md:col-span-2">
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
            <textarea name="description" rows="2" 
                      class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('description', $plan->description ?? '') }}</textarea>
        </div>

        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">السعر (ر.س) <span class="text-rose-500">*</span></label>
            <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $plan->price ?? '') }}" required
                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('price') border-rose-300 @enderror">
            @error('price')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">دورة الفوترة <span class="text-rose-500">*</span></label>
            <select name="billing_cycle" required class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('billing_cycle') border-rose-300 @enderror">
                <option value="monthly" {{ old('billing_cycle', $plan->billing_cycle ?? '') == 'monthly' ? 'selected' : '' }}>شهري</option>
                <option value="quarterly" {{ old('billing_cycle', $plan->billing_cycle ?? '') == 'quarterly' ? 'selected' : '' }}>ربع سنوي</option>
                <option value="yearly" {{ old('billing_cycle', $plan->billing_cycle ?? '') == 'yearly' ? 'selected' : '' }}>سنوي</option>
            </select>
            @error('billing_cycle')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- إعدادات الخطة --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 pt-4 border-t border-slate-100">
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">أيام التجربة</label>
            <input type="number" name="trial_days" min="0" value="{{ old('trial_days', $plan->trial_days ?? 0) }}"
                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        </div>
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">أقصى عدد منتجات</label>
            <input type="number" name="max_products" min="1" value="{{ old('max_products', $plan->max_products ?? '') }}"
                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        </div>
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">خصم على العمولة (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="commission_discount" value="{{ old('commission_discount', $plan->commission_discount ?? '') }}"
                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            <p class="text-[11px] text-slate-500 mt-1.5">اتركه فارغًا إذا لم يوجد خصم.</p>
        </div>
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الترتيب</label>
            <input type="number" name="position" min="0" value="{{ old('position', $plan->position ?? 0) }}"
                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        </div>
    </div>

    {{-- الميزات --}}
    <div class="pt-4 border-t border-slate-100">
        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الميزات (JSON)</label>
        <textarea name="features" rows="3" placeholder='مثال: ["دعم أولوية", "شحن مجاني", "تقارير متقدمة"]'
                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none" dir="ltr">{{ old('features', isset($plan->features) ? (is_array($plan->features) ? json_encode($plan->features) : $plan->features) : '') }}</textarea>
        <p class="text-[11px] text-slate-500 mt-1.5">أدخل الميزات بصيغة JSON صحيحة أو اتركه فارغًا.</p>
    </div>

    {{-- الحالة --}}
    <div class="pt-4 border-t border-slate-100">
        <label class="flex items-center gap-3 p-4 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[60px]">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $plan->is_active ?? true) ? 'checked' : '' }}
                   class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
            <div>
                <span class="font-bold text-slate-800 block text-sm">نشطة</span>
                <span class="text-[11px] text-slate-500">ستظهر هذه الخطة للفروع في صفحة الاشتراك</span>
            </div>
        </label>
    </div>
</div>