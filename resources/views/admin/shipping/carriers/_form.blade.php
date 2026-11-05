<div class="space-y-6">

    {{-- 1) المعلومات الأساسية --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-600 to-slate-800 shadow-md flex items-center justify-center shrink-0">
                <i class="fas fa-info text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">المعلومات الأساسية</h2>
        </div>
        <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم الشركة (داخلي) <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $carrier->name ?? '') }}" required
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('name') border-rose-300 @enderror">
                @error('name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الكود <span class="text-rose-500">*</span></label>
                <input type="text" name="code" value="{{ old('code', $carrier->code ?? '') }}" required
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('code') border-rose-300 @enderror" dir="ltr">
                <p class="text-[11px] text-slate-500 mt-1.5">مثال: aramex, dhl, smsa</p>
                @error('code')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الاسم الظاهر <span class="text-rose-500">*</span></label>
                <input type="text" name="display_name" value="{{ old('display_name', $carrier->display_name ?? '') }}" required
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('display_name') border-rose-300 @enderror">
                @error('display_name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الموقع الإلكتروني</label>
                <input type="url" name="website" value="{{ old('website', $carrier->website ?? '') }}" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                <textarea name="description" rows="2"
                          class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('description', $carrier->description ?? '') }}</textarea>
            </div>
        </div>
    </section>

    {{-- 2) الشعار --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-image text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">الشعار</h2>
        </div>
        <div class="p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                @if(!empty($carrier->logo_url))
                    <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 p-1.5 shadow-sm shrink-0 overflow-hidden">
                        <img src="{{ asset('storage/' . $carrier->logo_url) }}" alt="الشعار الحالي"
                             class="w-full h-full object-contain"
                             decoding="async" fetchpriority="high"
                             onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-slate-100 rounded-lg text-slate-400\'><i class=\'fas fa-image\'></i></div>';">
                    </div>
                @endif
                <div class="flex-1 w-full">
                    <input type="file" name="logo" accept="image/*" 
                           class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1.5">الصيغ المدعومة: JPG, PNG, SVG. (يُفضل بخلفية شفافة)</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3) رابط التتبع --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-link text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">رابط التتبع</h2>
        </div>
        <div class="p-4 sm:p-5">
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">قالب رابط التتبع</label>
                <input type="text" name="tracking_url_template" value="{{ old('tracking_url_template', $carrier->tracking_url_template ?? '') }}"
                       placeholder="https://www.example.com/track?number={tracking_number}" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
        </div>
    </section>

    {{-- 4) إعدادات API --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-key text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">إعدادات API</h2>
        </div>
        <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">API Key</label>
                <input type="text" name="api_key" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                @if(!empty($carrier->api_key))
                    <p class="text-[11px] text-emerald-600 mt-1.5 font-bold flex items-center gap-1"><i class="fas fa-check-circle"></i> يوجد مفتاح محفوظ، اتركه فارغًا للاحتفاظ به.</p>
                @endif
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">API Secret</label>
                <input type="password" name="api_secret" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                @if(!empty($carrier->api_secret))
                    <p class="text-[11px] text-emerald-600 mt-1.5 font-bold flex items-center gap-1"><i class="fas fa-check-circle"></i> يوجد سر محفوظ، اتركه فارغًا للاحتفاظ به.</p>
                @endif
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">API Endpoint</label>
                <input type="url" name="api_endpoint" value="{{ old('api_endpoint', $carrier->api_endpoint ?? '') }}" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">API Sandbox Endpoint</label>
                <input type="url" name="api_sandbox_endpoint" value="{{ old('api_sandbox_endpoint', $carrier->api_sandbox_endpoint ?? '') }}" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div class="md:col-span-2">
                <label class="flex items-center gap-3 p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-amber-50/50 transition min-h-[52px]">
                    <input type="checkbox" name="is_sandbox" value="1" id="is_sandbox" {{ old('is_sandbox', $carrier->is_sandbox ?? true) ? 'checked' : '' }}
                           class="w-5 h-5 rounded border-slate-300 text-amber-600 focus:ring-amber-500 cursor-pointer">
                    <span class="font-bold text-slate-700 text-sm">وضع الاختبار (Sandbox)</span>
                </label>
            </div>
        </div>
    </section>

    {{-- 5) الإمكانيات --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 shadow-md shadow-teal-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-cogs text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">الإمكانيات</h2>
        </div>
        <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-center gap-3 p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
                <input type="checkbox" name="supports_tracking" value="1" {{ old('supports_tracking', $carrier->supports_tracking ?? false) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="font-bold text-slate-700 text-sm">يدعم التتبع</span>
            </label>
            <label class="flex items-center gap-3 p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
                <input type="checkbox" name="supports_label_generation" value="1" {{ old('supports_label_generation', $carrier->supports_label_generation ?? false) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="font-bold text-slate-700 text-sm">يدعم إنشاء بوليصة</span>
            </label>
            <label class="flex items-center gap-3 p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
                <input type="checkbox" name="supports_pickup" value="1" {{ old('supports_pickup', $carrier->supports_pickup ?? false) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="font-bold text-slate-700 text-sm">يدعم الاستلام</span>
            </label>
            <label class="flex items-center gap-3 p-3.5 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[52px]">
                <input type="checkbox" name="supports_international" value="1" {{ old('supports_international', $carrier->supports_international ?? false) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <span class="font-bold text-slate-700 text-sm">يدعم الشحن الدولي</span>
            </label>
        </div>
    </section>

    {{-- 6) الحدود والترتيب --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-weight-hanging text-white text-xs"></i>
            </div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">الحدود والترتيب</h2>
        </div>
        <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">أقصى وزن (كجم)</label>
                <input type="number" step="0.01" name="max_weight_kg" value="{{ old('max_weight_kg', $carrier->max_weight_kg ?? '') }}"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الأبعاد القصوى (سم)</label>
                <input type="text" name="max_dimensions_cm" value="{{ old('max_dimensions_cm', $carrier->max_dimensions_cm ?? '') }}" placeholder="100x50x50" dir="ltr"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div>
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الترتيب</label>
                <input type="number" name="position" value="{{ old('position', $carrier->position ?? 0) }}" min="0"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
        </div>
    </section>

    {{-- 7) التفعيل والافتراضية --}}
    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label class="flex items-center gap-3 p-4 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-emerald-50/50 transition min-h-[60px]">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $carrier->is_active ?? true) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                <div>
                    <span class="font-bold text-slate-800 block text-sm">نشطة</span>
                    <span class="text-[11px] text-slate-500">ستظهر للعملاء في صفحة الدفع</span>
                </div>
            </label>
            <label class="flex items-center gap-3 p-4 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition min-h-[60px]">
                <input type="checkbox" name="is_default" value="1" {{ old('is_default', $carrier->is_default ?? false) ? 'checked' : '' }}
                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                <div>
                    <span class="font-bold text-slate-800 block text-sm">شركة افتراضية للمنصة</span>
                    <span class="text-[11px] text-slate-500">تُطبق تلقائياً على الطلبات الجديدة</span>
                </div>
            </label>
        </div>
    </section>
</div>