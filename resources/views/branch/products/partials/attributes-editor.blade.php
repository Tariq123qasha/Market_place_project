{{-- يعتمد هذا الملف على وجود متغيرات Alpine.js التالية في النطاق الأب:
     selectedCategory: قيمة التصنيف المختار
     categories: مصفوفة التصنيفات مع سماتها وقيمها --}}

<div x-show="selectedCategory != '' && selectedCategory != null" x-transition class="space-y-4 sm:space-y-6">
    <template x-for="cat in categories" :key="cat.id">
        <div x-show="selectedCategory == cat.id">
            <template x-for="attr in cat.attributes" :key="attr.id">
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2.5">
                        <i class="fas fa-cog text-violet-500 text-[10px] me-1"></i>
                        <span x-text="attr.name"></span>
                        <span x-show="attr.is_required" class="text-rose-500 ms-0.5">*</span>
                    </label>

                    {{-- نص / رقم --}}
                    <template x-if="attr.type === 'text' || attr.type === 'number'">
                        <input :type="attr.type === 'number' ? 'number' : 'text'"
                               :name="'attributes[' + attr.id + '][custom_value]'"
                               :placeholder="attr.name"
                               class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                      text-xs sm:text-sm
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200 rounded-xl
                                      text-slate-800 placeholder:text-slate-400
                                      focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </template>

                    {{-- قائمة منسدلة / لون / صورة --}}
                    <template x-if="attr.type === 'select' || attr.type === 'color' || attr.type === 'image'">
                        <div class="relative">
                            <select :name="'attributes[' + attr.id + '][attribute_value_id]'"
                                    class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                           appearance-none text-xs sm:text-sm
                                           bg-slate-50 hover:bg-slate-100
                                           border-2 border-slate-200 rounded-xl text-slate-800
                                           focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                           outline-none transition-all duration-200">
                                <option value="">اختر</option>
                                <template x-for="val in attr.values" :key="val.id">
                                    <option :value="val.id" x-text="val.value"></option>
                                </template>
                            </select>
                            <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                            </div>
                        </div>
                    </template>

                    {{-- متعدد الاختيار --}}
                    <template x-if="attr.type === 'multi_select'">
                        <div class="space-y-2 p-3 sm:p-4 bg-slate-50 rounded-xl border border-slate-200/70">
                            <template x-for="val in attr.values" :key="val.id">
                                <label class="group flex items-center gap-2.5 cursor-pointer min-h-[36px]">
                                    <input type="checkbox" :value="val.id"
                                           :name="'attributes[' + attr.id + '][attribute_value_ids][]'"
                                           class="peer sr-only">
                                    <span class="relative shrink-0">
                                        <span class="block w-4 h-4 rounded border-2 border-slate-300 bg-white
                                                     peer-checked:bg-gradient-to-br peer-checked:from-violet-500 peer-checked:to-purple-600
                                                     peer-checked:border-violet-500
                                                     group-hover:border-violet-400
                                                     transition-all duration-200"></span>
                                    </span>
                                    <span class="text-xs sm:text-sm text-slate-700" x-text="val.value"></span>
                                </label>
                            </template>
                        </div>
                    </template>

                    {{-- منطقي --}}
                    <template x-if="attr.type === 'boolean'">
                        <label class="group flex items-center gap-2.5 cursor-pointer p-3 sm:p-4
                                      bg-slate-50 rounded-xl border border-slate-200/70
                                      hover:border-violet-300 transition-colors duration-200">
                            <input type="checkbox" value="1"
                                   :name="'attributes[' + attr.id + '][custom_value]'"
                                   class="peer sr-only">
                            <span class="relative shrink-0">
                                <span class="block w-5 h-5 rounded-md border-2 border-slate-300 bg-white
                                             peer-checked:bg-gradient-to-br peer-checked:from-violet-500 peer-checked:to-purple-600
                                             peer-checked:border-violet-500
                                             group-hover:border-violet-400
                                             transition-all duration-200"></span>
                            </span>
                            <span class="text-xs sm:text-sm font-bold text-slate-700">نعم</span>
                        </label>
                    </template>
                </div>
            </template>
        </div>
    </template>
</div>