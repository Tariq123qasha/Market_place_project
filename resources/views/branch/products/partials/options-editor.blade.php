@php
    $oldOptions = [];
    if (isset($product) && $product->options) {
        $oldOptions = $product->options->map(function($option) {
            return [
                'name' => $option->name,
                'display_type' => $option->display_type,
                'values' => $option->values->map(function($value) {
                    return [
                        'value' => $value->value,
                        'color_hex' => $value->color_hex,
                        'image_preview' => $value->image_url,
                        'id' => $value->id,
                    ];
                })->values()->toArray(),
            ];
        })->values()->toArray();
    }
    $hasVariants = isset($product) && $product->variants && $product->variants->count() > 0;
@endphp

<div x-data="optionsEditor({{ $hasVariants ? 'true' : 'false' }}, {{ json_encode($oldOptions) }})" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
    <div class="flex items-center justify-between mb-5 flex-wrap gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600
                        shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-cubes text-white text-xs"></i>
            </div>
            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">خيارات المنتج</h2>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                    <span x-show="options.length === 0">أضف خياراً جديداً واملأ قيمه</span>
                    <span x-show="options.length > 0">أضف القيم ثم اضغط حفظ لتوليد المتغيرات</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap">
            <button type="button" @click="addOption()"
                    class="group inline-flex items-center gap-1.5 min-h-[44px] px-3 sm:px-4
                           bg-cyan-50 hover:bg-cyan-100 text-cyan-700
                           border border-cyan-100 hover:border-cyan-200
                           font-bold text-[11px] sm:text-xs rounded-xl
                           active:scale-95 transition-all duration-200">
                <i class="fas fa-plus text-[10px] group-hover:rotate-90 transition-transform duration-300"></i>
                <span>إضافة خيار</span>
            </button>

            <button type="button" @click="saveOptions()"
                    x-show="options.length > 0"
                    class="group inline-flex items-center gap-1.5 min-h-[44px] px-3 sm:px-4
                           bg-emerald-50 hover:bg-emerald-100 text-emerald-700
                           border border-emerald-100 hover:border-emerald-200
                           font-bold text-[11px] sm:text-xs rounded-xl
                           active:scale-95 transition-all duration-200">
                <i class="fas fa-save text-[10px]"></i>
                <span>حفظ الخيارات</span>
            </button>
        </div>
    </div>

    {{-- المحرر (الفورمات) --}}
    <template x-for="(option, oIndex) in options" :key="'o-'+oIndex">
        <div class="rounded-2xl border-2 border-slate-200 bg-slate-50/60 p-3 sm:p-4 mb-3 sm:mb-4">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3 mb-3">
                <input type="text" x-model="option.name"
                       placeholder="اسم الخيار (مثال: اللون)"
                       class="flex-1 px-3 sm:px-4 py-2.5 min-h-[44px]
                              text-xs sm:text-sm font-bold
                              bg-white border-2 border-slate-200 rounded-xl
                              focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20
                              outline-none transition-all duration-200">
                <div class="relative">
                    <select x-model="option.display_type"
                            class="w-full sm:w-auto px-3 sm:px-4 py-2.5 min-h-[44px] pe-8
                                   appearance-none text-xs sm:text-sm
                                   bg-white border-2 border-slate-200 rounded-xl
                                   focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20
                                   outline-none transition-all duration-200">
                        <option value="dropdown">قائمة منسدلة</option>
                        <option value="radio">أزرار</option>
                        <option value="color">ألوان</option>
                        <option value="image">صور</option>
                    </select>
                    <div class="absolute end-2.5 top-1/2 -translate-y-1/2 pointer-events-none">
                        <i class="fas fa-chevron-down text-slate-400 text-[10px]"></i>
                    </div>
                </div>
                <button type="button" @click="removeOption(oIndex)"
                        title="حذف الخيار" aria-label="حذف الخيار"
                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3
                               bg-rose-50 hover:bg-rose-100 text-rose-700
                               border border-rose-100 hover:border-rose-200
                               font-bold text-[11px] rounded-xl
                               active:scale-95 transition-all duration-200 shrink-0">
                    <i class="fas fa-trash text-[10px]"></i>
                    <span class="sm:hidden">حذف</span>
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="(value, vIndex) in option.values" :key="'v-'+vIndex">
                    <div class="flex items-center gap-2 p-2 sm:p-2.5 bg-white rounded-xl border border-slate-200/70">
                        <input type="text" x-model="value.value"
                               placeholder="قيمة (مثال: أحمر)"
                               class="flex-1 min-w-0 px-3 py-2 min-h-[40px]
                                      text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg
                                      focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500/20 focus:bg-white
                                      outline-none transition-all duration-200">

                        <input type="color" x-model="value.color_hex"
                               x-show="option.display_type === 'color'"
                               class="w-10 h-10 rounded-lg border-2 border-slate-200 cursor-pointer shrink-0">

                        <div x-show="option.display_type === 'image'" class="relative shrink-0">
                            <img x-show="value.image_preview" :src="value.image_preview"
                                 class="w-10 h-10 rounded-lg object-cover">
                            <input type="file" :id="'tmp_file_'+oIndex+'_'+vIndex"
                                   @change="previewImage($event, oIndex, vIndex)"
                                   class="text-[10px] w-24 sm:w-28">
                        </div>

                        <button type="button" @click="removeValue(oIndex, vIndex)"
                                x-show="option.values.length > 1"
                                title="حذف القيمة" aria-label="حذف القيمة"
                                class="shrink-0 w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600
                                       flex items-center justify-center active:scale-95 transition-all duration-200">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>
                </template>

                <button type="button" @click="addValue(oIndex)"
                        class="group inline-flex items-center gap-1.5 min-h-[40px] px-3
                               text-cyan-700 hover:text-cyan-800 font-bold text-[11px] sm:text-xs
                               rounded-lg hover:bg-cyan-50 transition-all duration-200">
                    <i class="fas fa-plus text-[10px] group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة قيمة</span>
                </button>
            </div>
        </div>
    </template>

    {{-- زر إضافة خيار آخر في الأسفل --}}
    <div x-show="options.length > 0" class="mt-4 text-center">
        <button type="button" @click="addOption()"
                class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-5
                       bg-slate-100 hover:bg-slate-200 text-slate-700
                       border border-slate-200 hover:border-slate-300
                       font-bold text-xs rounded-xl active:scale-95 transition-all duration-200 w-full sm:w-auto">
            <i class="fas fa-plus text-[10px]"></i>
            <span>إضافة خيار آخر</span>
        </button>
    </div>

    {{-- الحالة الفارغة (تظهر فقط إذا كان المنتج يملك متغيرات ولم نضف خياراً جديداً الآن) --}}
    <div x-show="options.length === 0 && hasVariants && submittedOptions.length === 0" class="text-center py-8 sm:py-10">
        <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-gradient-to-br from-slate-100 to-slate-200
                    ring-1 ring-slate-200/50 flex items-center justify-center">
            <i class="fas fa-cubes text-slate-400 text-xl"></i>
        </div>
        <p class="text-slate-700 font-bold text-sm">لا توجد خيارات</p>
        <p class="text-slate-500 text-xs mt-1 max-w-xs mx-auto">
            أضف خيارات مثل اللون أو المقاس لإنشاء متغيرات للمنتج.
        </p>
    </div>

    {{-- ✅ الحقول المخفية (تُرسل للخادم في الخلفية دون أن تظهر في الواجهة) --}}
    <div style="display:none">
        <template x-for="(opt, oIdx) in submittedOptions" :key="'h-'+oIdx">
            <div>
                <input type="text" :name="'options['+oIdx+'][name]'" x-model="opt.name">
                <input type="text" :name="'options['+oIdx+'][display_type]'" x-model="opt.display_type">
                <template x-for="(val, vIdx) in opt.values" :key="'hv-'+vIdx">
                    <div>
                        <input type="text" :name="'options['+oIdx+'][values]['+vIdx+'][value]'" x-model="val.value">
                        <input type="text" :name="'options['+oIdx+'][values]['+vIdx+'][color_hex]'" x-model="val.color_hex">
                        <input type="text" :name="'options['+oIdx+'][values]['+vIdx+'][id]'" x-model="val.id">
                        <input type="hidden" :name="'options['+oIdx+'][values]['+vIdx+'][existing_image]'" :value="val.image_preview && !val.image_preview.startsWith('data:') ? val.image_preview : ''">
                        <input type="file" :id="'submitted_file_'+oIdx+'_'+vIdx" :name="'options['+oIdx+'][values]['+vIdx+'][image]'">
                    </div>
                </template>
            </div>
        </template>
    </div>
</div>
@push('scripts')
<script>
    function optionsEditor(hasVariants = false, initialOptions = []) {
        return {
            hasVariants: hasVariants,
            // submittedOptions: الخيارات التي تم حفظها وتُرسل للخادم
            submittedOptions: initialOptions, 
            // options: المحرر. إذا كان هناك خيارات سابقة، نفتحها هنا فوراً
            options: initialOptions.length > 0 ? JSON.parse(JSON.stringify(initialOptions)) : [],
            isEditing: initialOptions.length > 0, // متغير لمعرفة هل هذه أول مرة يتم الحفظ فيها أم لا

            addOption() {
                this.options.push({
                    name: '', display_type: 'dropdown',
                    values: [{ value: '', color_hex: '#6366f1', image_preview: null }]
                });
            },

            removeOption(index) {
                if (!confirm('حذف هذا الخيار سيحذف جميع المتغيرات المرتبطة به. هل أنت متأكد؟')) return;
                this.options.splice(index, 1);
            },

            addValue(optionIndex) {
                this.options[optionIndex].values.push({ value: '', color_hex: '#6366f1', image_preview: null });
            },

            removeValue(optionIndex, valueIndex) {
                this.options[optionIndex].values.splice(valueIndex, 1);
            },

            previewImage(event, oIndex, vIndex) {
                const file = event.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.options[oIndex].values[vIndex].image_preview = e.target.result;
                };
                reader.readAsDataURL(file);
            },

            saveOptions() {
                if (this.options.length === 0) {
                    alert('أضف خيارات أولاً قبل الحفظ');
                    return;
                }

                for (let i = 0; i < this.options.length; i++) {
                    const opt = this.options[i];
                    if (!opt.name || !opt.name.trim()) { alert(`اسم الخيار رقم ${i + 1} مطلوب`); return; }
                    if (!opt.values || opt.values.length === 0) { alert(`الخيار "${opt.name}" يحتاج قيمة`); return; }
                    for (let j = 0; j < opt.values.length; j++) {
                        if (!opt.values[j].value || !opt.values[j].value.trim()) {
                            alert(`القيمة رقم ${j + 1} في "${opt.name}" مطلوبة`); return;
                        }
                    }
                }

                const filesMap = {};
                this.options.forEach((opt, i) => {
                    opt.values.forEach((val, j) => {
                        const input = document.getElementById(`tmp_file_${i}_${j}`);
                        if (input && input.files[0]) filesMap[`${i}_${j}`] = input.files[0];
                    });
                });

                const currentOptions = JSON.parse(JSON.stringify(this.options));
                
                // ✅ منطق الحفظ: إذا كنا نعدل خيارات موجودة، نستبدلها. وإذا كنا نضيف جديداً، نضيفه.
                if (this.isEditing) {
                    this.submittedOptions = currentOptions;
                    this.isEditing = false; 
                } else {
                    const offset = this.submittedOptions.length;
                    this.submittedOptions = [...this.submittedOptions, ...currentOptions];
                    
                    // تحديث المعرفات للملفات المضافة حديثاً
                    this.$nextTick(() => {
                        Object.entries(filesMap).forEach(([key, file]) => {
                            const [i, j] = key.split('_');
                            const savedIndex = offset + parseInt(i);
                            const hiddenInput = document.getElementById(`submitted_file_${savedIndex}_${j}`);
                            if (hiddenInput) {
                                try {
                                    const dt = new DataTransfer();
                                    dt.items.add(file);
                                    hiddenInput.files = dt.files;
                                } catch (e) { console.warn('DataTransfer not supported:', e); }
                            }
                        });
                    });
                }
                
                // مسح المحرر بعد الحفظ
                this.options = [];

                this.$nextTick(() => {
                    // تحديث المتغيرات في الجدول
                    const root = document.getElementById('variants-generator-root');
                    if (root && window.Alpine) {
                        const data = Alpine.$data(root);
                        if (data && typeof data.generateVariants === 'function') {
                            data.generateVariants(this.submittedOptions);
                        }
                    }

                    setTimeout(() => {
                        document.querySelector('#variants-generator-root')
                            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 150);
                });
            }
        };
    }
</script>
@endpush