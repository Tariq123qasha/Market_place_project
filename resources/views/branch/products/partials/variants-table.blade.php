@php
    $oldVariants = [];
    if (isset($product) && $product->variants) {
        $oldVariants = $product->variants->map(function($variant) use ($product) {
            $labelParts = [];
            $valuesText = [];
            
            foreach ($variant->optionValues as $optionValue) {
                $optionName = $optionValue->option ? $optionValue->option->name : '';
                if ($optionName) {
                    $labelParts[] = $optionName . ' - ' . $optionValue->value;
                } else {
                    $labelParts[] = $optionValue->value;
                }
                $valuesText[] = $optionValue->value;
            }
            
            // ✅ الاسم الافتراضي سيعتمد على اسم المنتج في قاعدة البيانات
            $label = $variant->label 
                ?: (!empty($labelParts) 
                    ? ($product->name ?? 'منتج') . ' - ' . implode(' - ', $labelParts) 
                    : 'غير محدد');

            return [
                'id' => $variant->id,
                '_key' => 'v_'.$variant->id,
                'label' => $label,
                'sku' => $variant->sku,
                'price' => $variant->price,
                'quantity' => $variant->quantity,
                'is_active' => $variant->is_active,
                'image_preview' => $variant->image_url,
                'option_values_text' => $valuesText,
                'has_movements' => $variant->hasInventoryMovements(),
                '_editing' => false,
            ];
        })->toArray();
    }
$isSimpleProduct = isset($product)
    && $product->product_type === 'simple';
    // مكتبة الخيارات العامة (من الأدمن)
    $libraryOptionsJson = isset($libraryOptions) ? $libraryOptions->toJson() : '[]';
    $productNameJson = json_encode(isset($product) ? $product->name : 'منتج جديد');

    // خيارات المنتج الحالية
    $oldOptions = [];
    if (isset($product) && $product->options) {
        $oldOptions = $product->options->map(function($option) {
            return [
                'name' => $option->name,
                'display_type' => $option->display_type,
                'values' => $option->values->map(fn($v) => ['value' => $v->value, 'color_hex' => $v->color_hex])->values()->toArray(),
            ];
        })->values()->toArray();
    }
@endphp

<div x-data="variantsManager(
    {{ json_encode($oldVariants) }},
    {{ $libraryOptionsJson }},
    {{ $productNameJson }},
    {{ json_encode($oldOptions) }},
    {{ $isSimpleProduct ? 'true' : 'false' }}
)"
     id="variants-generator-root" 
     x-init="init()" 
     class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6 relative">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-5 flex-wrap gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-layer-group text-white text-xs"></i>
            </div>
            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">المتغيرات (<span x-text="variants.length"></span>)</h2>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                    <span x-show="lockedOptions.length === 0">أضف أول متغير لتحديد بنية الخيارات</span>
                    <span x-show="lockedOptions.length > 0">
                        <i class="fas fa-lock text-emerald-500 text-[9px]"></i>
                        البنية مقفلة على: 
                        <template x-for="(opt, idx) in lockedOptions" :key="idx">
                            <span class="font-bold text-emerald-700" x-text="opt.name + (idx < lockedOptions.length - 1 ? ' + ' : '')"></span>
                        </template>
                    </span>
                </p>
            </div>
        </div>
        <button type="button" @click="openVariantModal()" class="group inline-flex items-center gap-1.5 min-h-[44px] px-4 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-100 font-bold text-xs rounded-xl active:scale-95 transition-all">
            <i class="fas fa-plus text-[10px] group-hover:rotate-90 transition-transform"></i>
            <span>إضافة متغير</span>
        </button>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto" x-show="variants.length > 0">
        <table class="w-full text-start">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-3 text-[10px] font-bold text-slate-500 uppercase">#</th>
                    <th class="px-3 py-3 text-[10px] font-bold text-slate-500 uppercase">التوليفة</th>
                    <th class="px-3 py-3 text-[10px] font-bold text-slate-500 uppercase">SKU</th>
                    <th class="px-3 py-3 text-[10px] font-bold text-slate-500 uppercase">السعر</th>
                    <th class="px-3 py-3 text-[10px] font-bold text-slate-500 uppercase">الكمية</th>
                    <th class="px-3 py-3 text-[10px] font-bold text-slate-500 uppercase">الصورة</th>
                    <th class="px-3 py-3 text-center text-[10px] font-bold text-slate-500 uppercase">نشط</th>
                    <th class="px-3 py-3 text-end text-[10px] font-bold text-slate-500 uppercase">حذف</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <template x-for="(v, i) in variants" :key="v._key">
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-3 py-3 text-sm font-bold text-slate-500" x-text="i + 1"></td>
                        
                        <td class="px-3 py-3 min-w-[200px]">
                            <input type="hidden" :name="'variants['+i+'][id]'" x-model="v.id">
                            <input type="hidden" :name="'variants['+i+'][label]'" x-model="v.label">
                            <template x-for="(text, j) in v.option_values_text" :key="j">
                                <input type="hidden" :name="'variants['+i+'][option_values_text][]'" :value="text">
                            </template>

                            {{-- وضع العرض --}}
                            <template x-if="v._editing !== true">
                                <div class="inline-flex items-center gap-1 max-w-full">
                                    <span class="inline-block max-w-[220px] truncate whitespace-nowrap px-2.5 py-1 bg-indigo-50 border border-indigo-100 rounded-lg text-xs font-bold text-indigo-700" 
                                          :title="v.label" 
                                          x-text="v.label"></span>
                                    <button type="button" @click="startEdit(i)" title="تعديل الاسم"
                                            class="w-6 h-6 shrink-0 inline-flex items-center justify-center bg-slate-100 hover:bg-indigo-100 text-slate-500 hover:text-indigo-600 border border-slate-200 hover:border-indigo-200 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-pen text-[8px]"></i>
                                    </button>
                                    {{-- زر إعادة التعيين --}}
                                    <button type="button" @click="resetLabel(i)" 
                                            x-show="v.label !== v.auto_label"
                                            title="إعادة التسمية التلقائية"
                                            class="w-6 h-6 shrink-0 inline-flex items-center justify-center bg-amber-50 hover:bg-amber-100 text-amber-600 hover:text-amber-700 border border-amber-200 hover:border-amber-300 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-undo text-[8px]"></i>
                                    </button>
                                </div>
                            </template>

                            {{-- وضع التعديل --}}
                            <template x-if="v._editing === true">
                                <div class="inline-flex items-center gap-1">
                                    <input type="text" 
                                           x-model="v.label"
                                           x-init="$nextTick(() => $el.focus())"
                                           @keydown.enter.prevent="stopEdit(i)"
                                           @keydown.escape.prevent="cancelEdit(i)"
                                           @blur="stopEdit(i)"
                                           placeholder="اسم التوليفة"
                                           class="min-w-[180px] max-w-[220px] px-2.5 py-1 text-xs font-bold
                                                  bg-white border border-indigo-500 ring-2 ring-indigo-500/20
                                                  text-slate-700 rounded-lg outline-none">
                                    <button type="button" @mousedown.prevent @click="stopEdit(i)" title="حفظ"
                                            class="w-6 h-6 shrink-0 inline-flex items-center justify-center bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-200 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-check text-[8px]"></i>
                                    </button>
                                </div>
                            </template>
                        </td>
                        
                        <td class="px-3 py-3"><input type="text" x-model="v.sku" :name="'variants['+i+'][sku]'" class="w-32 px-2.5 py-1.5 text-xs font-mono border border-slate-200 rounded-lg focus:border-emerald-500 outline-none"></td>
                        <td class="px-3 py-3"><input type="number" x-model="v.price" :name="'variants['+i+'][price]'" class="w-24 px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:border-emerald-500 outline-none"></td>
                        <td class="px-3 py-3">
                            <input type="number" x-model="v.quantity" :name="'variants['+i+'][quantity]'" readonly class="w-20 px-2.5 py-1.5 text-xs tabular-nums bg-slate-100 border border-slate-200 rounded-lg text-slate-500 cursor-not-allowed">
                            <p class="text-[9px] text-slate-400 mt-1"><i class="fas fa-lock text-[8px]"></i> غير قابل للتعديل</p>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-2">
                                <div x-show="v.image_preview" class="shrink-0"><img :src="v.image_preview" class="w-9 h-9 rounded-lg object-cover ring-1 ring-slate-200/50"></div>
                                <input type="file" :name="'variants['+i+'][image]'" @change="previewVariantImage($event, i)" class="text-[10px] w-28">
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center"><input type="checkbox" x-model="v.is_active" :name="'variants['+i+'][is_active]'" value="1" class="w-4 h-4 rounded text-emerald-500 border-slate-300 focus:ring-emerald-500"></td>
                        <td class="px-3 py-3 text-end">
                            <button type="button" @click="removeVariant(i)" :disabled="v.has_movements" :class="v.has_movements ? 'opacity-50 cursor-not-allowed' : 'hover:bg-rose-100'" class="w-8 h-8 inline-flex items-center justify-center text-rose-500 bg-rose-50 rounded-lg transition-colors" :title="v.has_movements ? 'له حركات مخزنية - لا يمكن الحذف' : 'حذف'">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Empty State --}}
    <div x-show="variants.length === 0" class="text-center py-8">
        <i class="fas fa-cubes text-slate-300 text-3xl mb-2"></i>
        <p class="text-slate-500 text-sm">لا توجد متغيرات. اضغط "إضافة متغير" للبدء.</p>
        <p class="text-slate-400 text-xs mt-1">أول متغير سيحدد بنية الخيارات لجميع المتغيرات التالية.</p>
    </div>

    {{-- حقول مخفية للخيارات --}}
    <div style="display:none">
        <template x-for="(opt, oIdx) in productOptionsPayload" :key="oIdx">
            <div>
                <input type="text" :name="'options['+oIdx+'][name]'" x-model="opt.name">
                <input type="text" :name="'options['+oIdx+'][display_type]'" x-model="opt.display_type">
                <template x-for="(val, vIdx) in opt.values" :key="vIdx">
                    <div>
                        <input type="text" :name="'options['+oIdx+'][values]['+vIdx+'][value]'" x-model="val.value">
                        <input type="text" :name="'options['+oIdx+'][values]['+vIdx+'][color_hex]'" x-model="val.color_hex">
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- حقول مخفية لحذف المتغيرات --}}
    <template x-for="(id, idx) in deletedVariantIds" :key="'del-'+idx">
        <input type="hidden" name="deleted_variant_ids[]" :value="id">
    </template>

    {{-- نافذة إضافة متغير --}}
    <template x-teleport="body">
        <div x-show="isModalOpen" class="fixed inset-0 z-[99999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;">
            <div @click.away="isModalOpen = false" class="bg-white rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                
                <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                    <h3 class="font-bold text-slate-800">إضافة متغير جديد</h3>
                    <button type="button" @click="isModalOpen = false" class="w-8 h-8 rounded-lg hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-colors"><i class="fas fa-times"></i></button>
                </div>
                
                <div class="p-5 overflow-y-auto space-y-5">
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                        
                        {{-- البنية مقفلة --}}
                        <template x-if="lockedOptions.length > 0">
                            <div>
                                <div class="flex items-center gap-2 mb-3 pb-2 border-b">
                                    <i class="fas fa-lock text-emerald-600 text-sm"></i>
                                    <p class="text-xs font-bold text-emerald-700">
                                        البنية مقفلة على: 
                                        <span x-text="lockedOptions.map(o => o.name).join(' + ')"></span>
                                    </p>
                                </div>
                                
                                <div class="space-y-3">
                                    <template x-for="(lockedOpt, lIdx) in lockedOptions" :key="'lk-'+lIdx">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-5 h-5 rounded-md bg-indigo-100 text-indigo-600 text-[10px] font-bold flex items-center justify-center" x-text="lIdx + 1"></span>
                                                    <span x-text="lockedOpt.name"></span>
                                                </span>
                                            </label>
                                            <select x-model="currentVariant.attributes[lIdx].value" 
                                                    class="w-full px-3 py-2.5 text-sm bg-white border-2 border-slate-200 rounded-lg focus:border-emerald-500 outline-none transition-colors">
                                                <option value="">-- اختر القيمة --</option>
                                                <template x-for="val in getOptionValues(lockedOpt.id)" :key="val.value">
                                                    <option :value="val.value" x-text="val.value"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- البنية غير مقفلة --}}
                        <template x-if="lockedOptions.length === 0">
                            <div>
                                <div class="flex items-center justify-between mb-3 pb-2 border-b">
                                    <p class="text-xs font-bold text-slate-700">
                                        <i class="fas fa-cog text-indigo-500 me-1"></i>
                                        حدد بنية الخيارات (مثل: اللون، المقاس، الشركة)
                                    </p>
                                    <span class="text-[10px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full" 
                                          x-text="currentVariant.attributes.length + ' خيار'"></span>
                                </div>
                                
                                <div class="space-y-3">
                                    <template x-for="(attr, index) in currentVariant.attributes" :key="'attr-'+index">
                                        <div class="p-3 bg-white rounded-lg border-2 border-slate-200">
                                            <div class="flex items-center gap-2 mb-2">
                                                <span class="w-6 h-6 rounded-md bg-indigo-500 text-white text-[10px] font-bold flex items-center justify-center shrink-0" x-text="index + 1"></span>
                                                <span class="text-[11px] font-bold text-slate-600">الخيار <span x-text="index + 1"></span></span>
                                                <button type="button" @click="removeAttribute(index)" x-show="currentVariant.attributes.length > 1" class="ms-auto w-7 h-7 flex items-center justify-center text-rose-500 bg-rose-50 hover:bg-rose-100 rounded-lg transition-colors">
                                                    <i class="fas fa-trash text-[10px]"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="block text-[10px] text-slate-500 font-bold mb-1">نوع الخيار</label>
                                                    <select x-model="attr.option_id" @change="attr.value = ''" class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:border-indigo-500 outline-none">
                                                        <option value="">-- اختر --</option>
                                                        <template x-for="opt in libraryOptions" :key="opt.id">
                                                            <option :value="opt.id" x-text="opt.name"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-slate-500 font-bold mb-1">القيمة</label>
                                                    <select x-model="attr.value" :disabled="!attr.option_id" class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:border-indigo-500 outline-none disabled:opacity-50 disabled:cursor-not-allowed">
                                                        <option value="">-- اختر --</option>
                                                        <template x-for="val in getOptionValues(attr.option_id)" :key="val.value">
                                                            <option :value="val.value" x-text="val.value"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                
                                <button type="button" @click="addAttribute()" 
                                        class="mt-3 w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-4 
                                               bg-gradient-to-l from-indigo-500 to-purple-500 hover:from-indigo-600 hover:to-purple-600
                                               text-white font-bold text-sm rounded-xl 
                                               shadow-md shadow-indigo-500/20 hover:shadow-lg
                                               active:scale-95 transition-all">
                                    <i class="fas fa-plus-circle text-base"></i>
                                    <span>إضافة خيار آخر</span>
                                </button>
                            </div>
                        </template>
                        
                        <div x-show="libraryOptions.length === 0" class="mt-3 text-xs text-rose-500 font-bold bg-rose-50 p-3 rounded-lg border border-rose-200">
                            <i class="fas fa-exclamation-circle me-1"></i> لم يقم الأدمن بإضافة أي خيارات للمتجر بعد.
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">SKU</label>
                            <input type="text" x-model="currentVariant.sku" class="w-full px-3 py-2.5 text-sm font-mono border-2 border-slate-200 rounded-lg focus:border-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">السعر</label>
                            <input type="number" x-model="currentVariant.price" class="w-full px-3 py-2.5 text-sm border-2 border-slate-200 rounded-lg focus:border-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">الكمية</label>
                            <input type="number" x-model="currentVariant.quantity" readonly class="w-full px-3 py-2.5 text-sm bg-slate-100 border-2 border-slate-200 rounded-lg text-slate-500 cursor-not-allowed outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">الحالة</label>
                            <select x-model="currentVariant.is_active" class="w-full px-3 py-2.5 text-sm bg-white border-2 border-slate-200 rounded-lg focus:border-emerald-500 outline-none">
                                <option :value="1">نشط</option>
                                <option :value="0">مخفي</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end gap-2">
                    <button type="button" @click="isModalOpen = false" class="px-5 py-2.5 text-slate-600 font-bold text-sm bg-white border border-slate-200 rounded-xl hover:bg-slate-50">إلغاء</button>
                    <button type="button" @click="saveVariant()" class="px-5 py-2.5 text-white font-bold text-sm bg-emerald-600 rounded-xl hover:bg-emerald-700 shadow-md shadow-emerald-500/30"><i class="fas fa-check me-1"></i> إضافة المتغير</button>
                </div>
            </div>
        </div>
    </template>

</div>

@push('scripts')
<script>
   function variantsManager(
    initialVariants,
    libraryOptions,
    productName = 'منتج',
    initialOptions = [],
    isSimpleProduct = false
)  {
        return {
            variants: initialVariants || [],
            isSimpleProduct: isSimpleProduct,
defaultVariantId: null,
defaultVariantAssigned: false,
            libraryOptions: libraryOptions || [],
            productName: productName,
            initialOptions: initialOptions || [],
            isModalOpen: false,
            currentVariant: {},
            productOptionsPayload: [],
            deletedVariantIds: [],
            lockedOptions: [],

          init() {
    if (!Array.isArray(this.libraryOptions)) {
        try {
            this.libraryOptions = JSON.parse(this.libraryOptions);
        } catch (e) {
            this.libraryOptions = [];
        }
    }

    // الاحتفاظ بمعرف المتغير الافتراضي الموجود.
    if (this.isSimpleProduct && this.variants.length > 0) {
        const defaultVariant = this.variants.find(v => v.id);

        if (defaultVariant) {
            this.defaultVariantId = defaultVariant.id;

            this.defaultVariantAssigned =
                Array.isArray(defaultVariant.option_values_text) &&
                defaultVariant.option_values_text.length > 0;
        }
    }

    if (this.variants.length > 0) {
        this.lockedOptions = this.deriveStructureFromVariant(
            this.variants.find(v =>
                v.option_values_text &&
                v.option_values_text.length > 0
            ) || this.variants[0]
        );
    }

    this.buildOptionsPayload();
},

            // ✅ دالة لجلب اسم المنتج ديناميكياً من حقل الإدخال في الصفحة
            getCurrentProductName() {
                const nameInput = document.querySelector('input[name="name"]');
                const val = nameInput ? nameInput.value.trim() : '';
                return val !== '' ? val : this.productName;
            },

            deriveStructureFromVariant(variant) {
                const structure = [];
                if (!variant.option_values_text || !Array.isArray(variant.option_values_text)) return structure;
                
                for (const valText of variant.option_values_text) {
                    for (const opt of this.libraryOptions) {
                        if (opt.values.some(v => v.value === valText)) {
                            if (!structure.find(s => s.id == opt.id)) {
                                structure.push({ id: opt.id, name: opt.name });
                            }
                            break;
                        }
                    }
                }
                return structure;
            },

            getOptionById(optionId) {
                return this.libraryOptions.find(o => o.id == optionId);
            },

            getOptionValues(optionId) {
                const opt = this.getOptionById(optionId);
                return opt ? opt.values : [];
            },

            addAttribute() {
                const newAttrs = [...this.currentVariant.attributes, { option_id: '', value: '' }];
                this.currentVariant = { ...this.currentVariant, attributes: newAttrs };
            },

            removeAttribute(index) {
                const newAttrs = this.currentVariant.attributes.filter((_, i) => i !== index);
                this.currentVariant = { ...this.currentVariant, attributes: newAttrs };
            },

            startEdit(index) {
                const v = this.variants[index];
                v._backupLabel = v.label;
                v._editing = true;
            },

            stopEdit(index) {
                const v = this.variants[index];
                if (!v.label || !String(v.label).trim()) {
                    this.resetLabel(index);
                }
                v._editing = false;
                delete v._backupLabel;
            },

            cancelEdit(index) {
                const v = this.variants[index];
                if (v._backupLabel !== undefined) {
                    v.label = v._backupLabel;
                }
                v._editing = false;
                delete v._backupLabel;
            },

            resetLabel(index) {
                const v = this.variants[index];
                if (!v.option_values_text || !v.option_values_text.length) return;

                let labelParts = [];
                v.option_values_text.forEach(text => {
                    let optName = '';
                    for (const opt of this.libraryOptions) {
                        if (opt.values.some(val => val.value === text)) {
                            optName = opt.name;
                            break;
                        }
                    }
                    if (optName) {
                        labelParts.push(`${optName} - ${text}`);
                    } else {
                        labelParts.push(text);
                    }
                });

                // ✅ استخدام اسم المنتج الحالي من الحقل
                const currentName = this.getCurrentProductName();
                v.label = `${currentName} - ${labelParts.join(' - ')}`;
            },

           openVariantModal() {

    if (!this.libraryOptions || this.libraryOptions.length === 0) {
        return alert('لم يتم إضافة أي خيارات للمتجر من قبل الإدارة. يرجى مراجعة الأدمن.');
    }

    // هل نعيّن التوليفة الأولى للمتغير الافتراضي؟
    const assigningDefault =
        this.isSimpleProduct &&
        this.defaultVariantId &&
        !this.defaultVariantAssigned;

    const defaultVariant = assigningDefault
        ? this.variants.find(v => v.id == this.defaultVariantId)
        : null;

    const currentPrice = {{ isset($product) ? floatval($product->price) : 0 }};

    this.currentVariant = {
        id: defaultVariant ? defaultVariant.id : null,

        sku: defaultVariant
            ? defaultVariant.sku
            : 'SKU-' + Math.random().toString(36).substr(2, 6).toUpperCase(),

        price: defaultVariant
            ? defaultVariant.price
            : currentPrice,

        quantity: defaultVariant
            ? defaultVariant.quantity
            : 0,

        is_active: defaultVariant
            ? (defaultVariant.is_active ? 1 : 0)
            : 1,

        attributes: this.lockedOptions.length > 0
            ? this.lockedOptions.map(opt => ({
                option_id: opt.id,
                value: ''
            }))
            : [{ option_id: '', value: '' }]
    };

    this.isModalOpen = true;
},

            previewVariantImage(event, index) {
                const file = event.target.files[0]; if (!file) return;
                const reader = new FileReader(); 
                reader.onload = (e) => { this.variants[index].image_preview = e.target.result; };
                reader.readAsDataURL(file);
            },

        saveVariant() {

    const validAttrs = this.currentVariant.attributes.filter(
        a => a.option_id && a.value
    );

    if (validAttrs.length === 0) {
        return alert('يرجى اختيار قيمة واحدة على الأقل.');
    }

    const optionIds = validAttrs.map(a => a.option_id);

    if (new Set(optionIds).size !== optionIds.length) {
        return alert('لا يمكنك اختيار نفس الخيار مرتين في نفس المتغير.');
    }

    if (this.lockedOptions.length > 0) {

        const lockedIds = this.lockedOptions
            .map(o => String(o.id))
            .sort();

        const currentIds = optionIds
            .map(String)
            .sort();

        if (JSON.stringify(lockedIds) !== JSON.stringify(currentIds)) {
            return alert('يجب اختيار نفس الخيارات الموجودة في المتغيرات السابقة.');
        }
    }

    let orderedValues = [];
    let labelParts = [];

    if (this.lockedOptions.length > 0) {

        for (const lockedOpt of this.lockedOptions) {

            const attr = validAttrs.find(
                a => a.option_id == lockedOpt.id
            );

            if (!attr) {
                return alert(`يرجى تحديد قيمة الخيار: ${lockedOpt.name}`);
            }

            orderedValues.push(attr.value);
            labelParts.push(`${lockedOpt.name} - ${attr.value}`);
        }

    } else {

        validAttrs.forEach(attr => {

            const opt = this.getOptionById(attr.option_id);

            if (opt) {
                orderedValues.push(attr.value);
                labelParts.push(`${opt.name} - ${attr.value}`);
            }
        });
    }

    // منع تكرار التوليفة مع استثناء المتغير الجاري تعيينه.
    const newKey = orderedValues.join('|');

    const duplicateVariant = this.variants.find(v => {

        if (
            this.currentVariant.id &&
            v.id == this.currentVariant.id
        ) {
            return false;
        }

        return (v.option_values_text || []).join('|') === newKey;
    });

    if (duplicateVariant) {
        return alert(
            `هذا المتغير موجود بالفعل بنفس القيم!\n"${duplicateVariant.label}"`
        );
    }

    const currentName = this.getCurrentProductName();

    const label = `${currentName} - ${labelParts.join(' - ')}`;

    // تحديد بنية الخيارات لأول مرة.
    if (this.lockedOptions.length === 0) {

        this.lockedOptions = validAttrs.map(a => {

            const opt = this.getOptionById(a.option_id);

            return {
                id: opt.id,
                name: opt.name
            };
        });
    }

    /*
    |--------------------------------------------------------------------------
    | الحالة الأولى: تعيين التوليفة للمتغير الافتراضي الموجود
    |--------------------------------------------------------------------------
    */

    if (this.currentVariant.id) {

        const existingIndex = this.variants.findIndex(
            v => v.id == this.currentVariant.id
        );

        if (existingIndex !== -1) {

            const existingVariant = this.variants[existingIndex];

            this.variants[existingIndex] = {
                ...existingVariant,

                // الحفاظ على نفس المعرف.
                id: existingVariant.id,

                // تحديث التوليفة فقط.
                label: label,
                auto_label: label,
                option_values_text: orderedValues,

                // الحفاظ على بيانات المخزون والسعر وSKU.
                sku: existingVariant.sku,
                price: existingVariant.price,
                quantity: existingVariant.quantity,

                is_active: existingVariant.is_active,

                has_movements: existingVariant.has_movements,
                _editing: false
            };

            if (this.isSimpleProduct) {
                this.defaultVariantAssigned = true;
            }

            this.buildOptionsPayload();
            this.isModalOpen = false;

            return;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | الحالة الثانية: إنشاء متغير جديد
    |--------------------------------------------------------------------------
    */

    this.variants.push({

        id: null,

        _key: 'v_' + Date.now(),

        label: label,
        auto_label: label,

        sku: this.currentVariant.sku,
        price: this.currentVariant.price,

        quantity: 0,

        is_active: this.currentVariant.is_active,

        image_preview: null,

        option_values_text: orderedValues,

        has_movements: false,

        _editing: false
    });

    this.buildOptionsPayload();

    this.isModalOpen = false;
},

            removeVariant(index) {
                const v = this.variants[index];
                if (v.has_movements) return alert('لا يمكن حذف متغير له حركات مخزنية.');
                if (confirm('هل أنت متأكد من الحذف؟')) { 
                    if (v.id) {
                        this.deletedVariantIds.push(v.id);
                    }
                    this.variants.splice(index, 1); 
                    
                    if (this.variants.length === 0) {
                        this.lockedOptions = [];
                    }
                    
                    this.buildOptionsPayload(); 
                }
            },

            buildOptionsPayload() {
    // ═══════════════════════════════════════════════════════════════
    // 1. جمع كل القيم المستخدمة فعلاً في المتغيرات
    // ═══════════════════════════════════════════════════════════════
    const usedValues = new Set();
    this.variants.forEach(v => { 
        if (v.option_values_text && Array.isArray(v.option_values_text)) {
            v.option_values_text.forEach(text => {
                if (text) usedValues.add(String(text).trim());
            });
        }
    });
    
    if (usedValues.size === 0) {
        this.productOptionsPayload = [];
        return;
    }

    // ═══════════════════════════════════════════════════════════════
    // 2. دالة تطبيع display_type (لضمان قيمة صحيحة دائماً)
    // ═══════════════════════════════════════════════════════════════
    const normalizeType = (type) => {
        const valid = ['color', 'image', 'dropdown', 'radio'];
        const t = String(type || '').toLowerCase().trim();
        return valid.includes(t) ? t : 'radio';
    };

    // ═══════════════════════════════════════════════════════════════
    // 3. بناء قائمة الخيارات (المكتبة لها الأولوية - مصدر موثوق)
    // ═══════════════════════════════════════════════════════════════
    const allOptions = [];
    const seenNames = new Set();
    
    // المصدر الأول: مكتبة الخيارات (الأكثر مصداقية - display_type صحيح)
    if (Array.isArray(this.libraryOptions)) {
        this.libraryOptions.forEach(opt => {
            if (!opt?.name || seenNames.has(opt.name)) return;
            
            allOptions.push({
                name: opt.name,
                display_type: normalizeType(opt.display_type), // ✅ نوع موثوق
                values: Array.isArray(opt.values) 
                    ? opt.values.map(v => ({
                        value: v.value,
                        color_hex: v.color_hex || null,
                    }))
                    : []
            });
            seenNames.add(opt.name);
        });
    }
    
    // المصدر الثاني: خيارات المنتج الأصلية (للمنتجات القديمة أو المحذوفة من المكتبة)
    if (Array.isArray(this.initialOptions)) {
        this.initialOptions.forEach(opt => {
            if (!opt?.name || seenNames.has(opt.name)) return;
            
            allOptions.push({
                name: opt.name,
                display_type: normalizeType(opt.display_type),
                values: Array.isArray(opt.values) 
                    ? opt.values.map(v => ({
                        value: v.value,
                        color_hex: v.color_hex || null,
                    }))
                    : []
            });
            seenNames.add(opt.name);
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // 4. تصفية القيم: نأخذ فقط القيم المستخدمة فعلاً في المتغيرات
    // ═══════════════════════════════════════════════════════════════
    const payload = [];
    allOptions.forEach(opt => {
        const usedVals = opt.values.filter(val => 
            val.value && usedValues.has(String(val.value).trim())
        );
        
        if (usedVals.length > 0) {
            payload.push({ 
                name: opt.name, 
                display_type: opt.display_type, 
                values: usedVals 
            });
        }
    });
    
    this.productOptionsPayload = payload;
    
    // ═══════════════════════════════════════════════════════════════
    // 5. Console log للتشخيص (في بيئة التطوير فقط)
    // ═══════════════════════════════════════════════════════════════
    if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
        console.log('═══════════════════════════════════');
        console.log('📦 productOptionsPayload:', payload);
        console.log('📚 libraryOptions:', this.libraryOptions);
        console.log('📋 initialOptions:', this.initialOptions);
        console.log('✅ usedValues:', Array.from(usedValues));
        console.log('═══════════════════════════════════');
    }
},
        };
    }
</script>
@endpush