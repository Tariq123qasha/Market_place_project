@php
    $scopeTypes = [
        'platform' => 'عام',
        'category' => 'تصنيف',
        'branch' => 'فرع',
        'product' => 'منتج',
    ];
    $commissionTypes = [
        'percentage' => 'نسبة مئوية',
        'fixed' => 'مبلغ ثابت',
        'mixed' => 'مختلط (نسبة + مبلغ)',
        'tiered' => 'متدرج',
    ];
@endphp

<div class="space-y-5 sm:space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">النطاق</label>
            <select name="scope_type" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('scope_type') border-rose-300 @enderror" required>
                @foreach($scopeTypes as $value => $label)
                    <option value="{{ $value }}" {{ old('scope_type', $structure->scope_type ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('scope_type') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">معرف النطاق <span class="text-slate-400 font-normal">(اختياري)</span></label>
            <input type="number" name="scope_id" value="{{ old('scope_id', $structure->scope_id ?? '') }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('scope_id') border-rose-300 @enderror" placeholder="اتركه فارغًا إذا كان النطاق عامًا">
            @error('scope_id') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم الهيكل</label>
        <input type="text" name="name" value="{{ old('name', $structure->name ?? '') }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('name') border-rose-300 @enderror" required>
        @error('name') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
        <textarea name="description" rows="2" class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none @error('description') border-rose-300 @enderror">{{ old('description', $structure->description ?? '') }}</textarea>
        @error('description') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
    </div>

    <div class="p-4 sm:p-5 bg-indigo-50/40 rounded-2xl border border-indigo-100 space-y-4">
        <div>
            <label class="block text-xs sm:text-sm font-bold text-indigo-900 mb-2">نوع العمولة</label>
            <select name="type" id="type" class="w-full min-h-[48px] px-4 py-3 bg-white border-2 border-indigo-200 rounded-xl text-sm focus:border-indigo-400 focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('type') border-rose-300 @enderror" required>
                @foreach($commissionTypes as $value => $label)
                    <option value="{{ $value }}" {{ old('type', $structure->type ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
        </div>

        <div id="percentage_fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs text-slate-600 font-bold mb-1.5">النسبة المئوية (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="percentage_rate" value="{{ old('percentage_rate', $structure->percentage_rate ?? '') }}" class="w-full min-h-[44px] px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all @error('percentage_rate') border-rose-300 @enderror">
                @error('percentage_rate') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs text-slate-600 font-bold mb-1.5">المبلغ الثابت (ر.س)</label>
                <input type="number" step="0.01" min="0" name="fixed_amount" value="{{ old('fixed_amount', $structure->fixed_amount ?? '') }}" class="w-full min-h-[44px] px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all @error('fixed_amount') border-rose-300 @enderror">
                @error('fixed_amount') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
            </div>
        </div>

        <div id="tiered_fields" class="hidden">
            <label class="block text-xs sm:text-sm font-bold text-indigo-900 mb-2">شرائح العمولة المتدرجة</label>
            @error('tiers') <p class="text-rose-500 text-xs mb-2 font-medium">{{ $message }}</p> @enderror
            
            <div id="tiers_container" class="space-y-2">
                @php
                    $tiers = old('tiers', $structure->tiers ?? []);
                @endphp
                @if(is_array($tiers) && count($tiers) > 0)
                    @foreach($tiers as $index => $tier)
                        <div class="flex gap-2 sm:gap-3 mb-2 tier-row">
                            <div class="flex-1 min-w-0">
                                <input type="number" step="0.01" min="0" name="tiers[{{ $index }}][min_amount]" value="{{ $tier['min_amount'] ?? '' }}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none @error('tiers.'.$index.'.min_amount') border-rose-300 @enderror" placeholder="من">
                                @error('tiers.'.$index.'.min_amount') <p class="text-rose-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex-1 min-w-0">
                                <input type="number" step="0.01" min="0" name="tiers[{{ $index }}][max_amount]" value="{{ $tier['max_amount'] ?? '' }}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none @error('tiers.'.$index.'.max_amount') border-rose-300 @enderror" placeholder="إلى (فارغ = ما لا نهاية)">
                                @error('tiers.'.$index.'.max_amount') <p class="text-rose-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                            </div>
                            <div class="w-20 sm:w-24">
                                <input type="number" step="0.01" min="0" max="100" name="tiers[{{ $index }}][rate]" value="{{ $tier['rate'] ?? '' }}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none @error('tiers.'.$index.'.rate') border-rose-300 @enderror" placeholder="النسبة %">
                                @error('tiers.'.$index.'.rate') <p class="text-rose-500 text-[10px] mt-1 font-medium">{{ $message }}</p> @enderror
                            </div>
                            <button type="button" class="w-9 h-9 shrink-0 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-100 transition mt-1" onclick="this.parentElement.remove()"><i class="fas fa-times text-xs"></i></button>
                        </div>
                    @endforeach
                @else
                    <div class="flex gap-2 sm:gap-3 mb-2 tier-row">
                        <div class="flex-1 min-w-0">
                            <input type="number" step="0.01" min="0" name="tiers[0][min_amount]" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none" placeholder="من">
                        </div>
                        <div class="flex-1 min-w-0">
                            <input type="number" step="0.01" min="0" name="tiers[0][max_amount]" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none" placeholder="إلى (فارغ = ما لا نهاية)">
                        </div>
                        <div class="w-20 sm:w-24">
                            <input type="number" step="0.01" min="0" max="100" name="tiers[0][rate]" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none" placeholder="النسبة %">
                        </div>
                        <button type="button" class="w-9 h-9 shrink-0 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-100 transition" onclick="this.parentElement.remove()"><i class="fas fa-times text-xs"></i></button>
                    </div>
                @endif
            </div>
            <button type="button" onclick="addTierRow()" class="mt-3 px-4 py-2 bg-white border border-indigo-200 text-indigo-700 font-bold rounded-xl text-xs hover:bg-indigo-50 transition active:scale-95">
                <i class="fas fa-plus me-1"></i> إضافة شريحة
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الأولوية</label>
            <input type="number" name="priority" min="0" value="{{ old('priority', $structure->priority ?? 0) }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('priority') border-rose-300 @enderror">
            @error('priority') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تاريخ البدء</label>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', isset($structure->starts_at) ? $structure->starts_at->format('Y-m-d\TH:i') : '') }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('starts_at') border-rose-300 @enderror" dir="ltr">
            @error('starts_at') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">تاريخ الانتهاء</label>
            <input type="datetime-local" name="expires_at" value="{{ old('expires_at', isset($structure->expires_at) ? $structure->expires_at->format('Y-m-d\TH:i') : '') }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('expires_at') border-rose-300 @enderror" dir="ltr">
            @error('expires_at') <p class="text-rose-500 text-xs mt-1 font-medium">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex items-center gap-6 pt-2">
        <label class="flex items-center gap-2 cursor-pointer group">
       <label class="flex items-center gap-2 cursor-pointer group">
    <input type="hidden" name="is_active" value="0"><input
    type="checkbox"
    name="is_active"
    value="1"
    {{ old('is_active', $structure->is_active ?? true) ? 'checked' : '' }}
    class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
>

<span class="text-sm font-bold text-slate-700 group-hover:text-indigo-700 transition-colors">
    نشط
</span>

</label>
        </label>
        <label class="flex items-center gap-2 cursor-pointer group">
            <input type="checkbox" name="apply_to_shipping" value="1" {{ old('apply_to_shipping', $structure->apply_to_shipping ?? false) ? 'checked' : '' }} class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
            <span class="text-sm font-bold text-slate-700 group-hover:text-indigo-700 transition-colors">تطبيق على الشحن</span>
        </label>
    </div>
</div>

<script>
    function toggleFields() {
        const type = document.getElementById('type').value;
        const percentageFields = document.getElementById('percentage_fields');
        const tieredFields = document.getElementById('tiered_fields');
        
        percentageFields.classList.toggle('hidden', type === 'tiered');
        tieredFields.classList.toggle('hidden', type !== 'tiered');

        // التحقق الشرطي (HTML5) بناءً على النوع
        const rateInput = document.querySelector('input[name="percentage_rate"]');
        const fixedInput = document.querySelector('input[name="fixed_amount"]');

        if (type === 'percentage' || type === 'mixed') {
            rateInput.setAttribute('required', 'required');
        } else {
            rateInput.removeAttribute('required');
        }

        if (type === 'fixed' || type === 'mixed') {
            fixedInput.setAttribute('required', 'required');
        } else {
            fixedInput.removeAttribute('required');
        }
    }

    function addTierRow() {
        const container = document.getElementById('tiers_container');
        const index = container.children.length;
        const row = document.createElement('div');
        row.className = 'flex gap-2 sm:gap-3 mb-2 tier-row';
        row.innerHTML = `
            <div class="flex-1 min-w-0">
                <input type="number" step="0.01" min="0" name="tiers[${index}][min_amount]" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none" placeholder="من">
            </div>
            <div class="flex-1 min-w-0">
                <input type="number" step="0.01" min="0" name="tiers[${index}][max_amount]" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none" placeholder="إلى (فارغ = ما لا نهاية)">
            </div>
            <div class="w-20 sm:w-24">
                <input type="number" step="0.01" min="0" max="100" name="tiers[${index}][rate]" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:border-indigo-400 outline-none" placeholder="النسبة %">
            </div>
            <button type="button" class="w-9 h-9 shrink-0 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-100 transition mt-0.5" onclick="this.parentElement.remove()"><i class="fas fa-times text-xs"></i></button>
        `;
        container.appendChild(row);
    }

    document.addEventListener('DOMContentLoaded', toggleFields);
    document.getElementById('type').addEventListener('change', toggleFields);
</script>