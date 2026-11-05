@extends('layouts.app')
@section('title', 'تعديل منتج')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- Header --}}
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ route('branch.products.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للمنتجات</span>
            </a>

            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-amber-500 to-orange-600
                                shadow-lg shadow-amber-500/30
                                flex items-center justify-center">
                        <i class="fas fa-edit text-white text-base sm:text-lg"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight line-clamp-2">
                        تعديل: {{ $product->name }}
                    </h1>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                        <i class="fas fa-sync text-slate-400 text-[10px]"></i>
                        تحديث بيانات المنتج
                    </p>
                </div>
            </div>
        </div>

        <form action="{{ route('branch.products.update', $product) }}" method="POST" enctype="multipart/form-data"
              x-data='productForm(
                  @json(old("category_id", $product->category_id ?? "")),
                  @json($categoriesWithAttrs),
                  @json($product->has_variants),
                  @json(old("quantity", $product->variants->sum("quantity")))
              )'>
            @csrf @method('PUT')
            <input type="hidden" name="product_type" :value="hasVariants ? 'variable' : 'simple'">

            <div class="space-y-4 sm:space-y-6">

                {{-- 1. المعلومات الأساسية --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-info-circle text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">المعلومات الأساسية</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">الاسم والوصف</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-tag text-indigo-500 text-[10px] me-1"></i>
                                اسم المنتج <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                                   class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200 rounded-xl
                                          text-slate-800
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('name') border-rose-300 @enderror">
                            @error('name')<p class="text-rose-500 text-[11px] mt-1.5">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-align-right text-indigo-500 text-[10px] me-1"></i>
                                وصف مختصر
                            </label>
                            <textarea name="short_description" rows="2"
                                      class="w-full px-3 sm:px-4 py-3 text-xs sm:text-sm
                                             bg-slate-50 hover:bg-slate-100
                                             border-2 border-slate-200 rounded-xl
                                             text-slate-800
                                             focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                             outline-none resize-none transition-all duration-200">{{ old('short_description', $product->short_description) }}</textarea>
                        </div>

                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-file-lines text-indigo-500 text-[10px] me-1"></i>
                                الوصف الكامل
                            </label>
                            <textarea name="description" rows="5"
                                      class="w-full px-3 sm:px-4 py-3 text-xs sm:text-sm
                                             bg-slate-50 hover:bg-slate-100
                                             border-2 border-slate-200 rounded-xl
                                             text-slate-800
                                             focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                             outline-none resize-none transition-all duration-200">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- 2. التسعير والمخزون --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                    shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-coins text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">التسعير والمخزون</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">السعر والكمية و SKU</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-money-bill text-emerald-500 text-[10px] me-1"></i>
                                السعر <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="price" value="{{ old('price', $product->price) }}" step="0.01" min="0" required
                                   class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200 rounded-xl
                                          text-slate-800
                                          focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('price') border-rose-300 @enderror">
                            @error('price')<p class="text-rose-500 text-[11px] mt-1.5">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-tags text-emerald-500 text-[10px] me-1"></i>
                                السعر قبل الخصم
                            </label>
                            <input type="number" name="compare_at_price" value="{{ old('compare_at_price', $product->compare_at_price) }}" step="0.01" min="0"
                                   class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200 rounded-xl
                                          text-slate-800
                                          focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                        </div>

                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-lock text-slate-400 text-[10px] me-1"></i>
                                إجمالي الكمية
                            </label>
                            {{-- ✅ تم تعديل القيمة لتكون مجموع كل المتغيرات --}}
                            <input type="number" name="quantity_display" x-ref="quantityDisplay"
                                   value="{{ old('quantity', $product->variants->sum('quantity')) }}"
                                   min="0" readonly tabindex="-1" @keydown.prevent @wheel.prevent
                                   class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-slate-100 border-2 border-slate-200 rounded-xl
                                          text-slate-500 cursor-not-allowed">
                            <input type="hidden" name="quantity" x-ref="quantityHidden" value="{{ old('quantity', $product->variants->sum('quantity')) }}">
                            <p class="text-[10px] text-slate-400 mt-1.5">
                                <i class="fas fa-lock text-[9px]"></i>
                                إجمالي كميات المتغيرات
                            </p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-barcode text-indigo-500 text-[10px] me-1"></i>
                            SKU
                        </label>
                        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}"
                               class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                      text-xs sm:text-sm font-mono
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200 rounded-xl
                                      text-slate-800
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                    </div>
                </div>

                {{-- 3. الوزن والأبعاد --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                    shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-weight-hanging text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الوزن والأبعاد</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">لتحديد تكلفة الشحن</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                        @foreach(['weight' => ['label' => 'الوزن (كجم)', 'icon' => 'fa-weight'], 'length' => ['label' => 'الطول (سم)', 'icon' => 'fa-ruler-horizontal'], 'width' => ['label' => 'العرض (سم)', 'icon' => 'fa-ruler-horizontal'], 'height' => ['label' => 'الارتفاع (سم)', 'icon' => 'fa-ruler-vertical']] as $field => $cfg)
                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas {{ $cfg['icon'] }} text-violet-500 text-[10px] me-1"></i>
                                {{ $cfg['label'] }}
                            </label>
                            <input type="number" name="{{ $field }}" value="{{ old($field, $product->{$field}) }}" step="0.01" min="0"
                                   placeholder="0.00"
                                   class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200 rounded-xl
                                          text-slate-800 placeholder:text-slate-400
                                          focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- 4. التصنيف والعلامة التجارية --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500
                                    shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-tags text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">التصنيف والعلامة التجارية</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">لتصنيف المنتج في المتجر</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-folder text-amber-500 text-[10px] me-1"></i>
                                التصنيف
                            </label>
                            <div class="relative">
                                <select name="category_id" x-model="selectedCategory"
                                        class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                               appearance-none text-xs sm:text-sm
                                               bg-slate-50 hover:bg-slate-100
                                               border-2 border-slate-200 rounded-xl text-slate-800
                                               focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:bg-white
                                               outline-none transition-all duration-200">
                                    <option value="">اختر تصنيفاً</option>
                                    @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                    <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                                <i class="fas fa-award text-amber-500 text-[10px] me-1"></i>
                                العلامة التجارية
                            </label>
                            <div class="relative">
                                <select name="brand_id"
                                        class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                               appearance-none text-xs sm:text-sm
                                               bg-slate-50 hover:bg-slate-100
                                               border-2 border-slate-200 rounded-xl text-slate-800
                                               focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:bg-white
                                               outline-none transition-all duration-200">
                                    <option value="">اختر علامة تجارية</option>
                                    @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                                <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                    <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. الخصائص --}}
                @include('branch.products.partials.attributes-editor')

                {{-- 6. الصور الحالية --}}
                @if($product->images->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600
                                    shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-images text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الصور الحالية</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">{{ $product->images->count() }} صورة</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 sm:gap-3">
                        @foreach($product->images as $image)
                        <div class="relative overflow-hidden rounded-xl bg-slate-100
                                    ring-1 ring-slate-200/50 hover:ring-2 hover:ring-indigo-300
                                    transition-all duration-300
                                    h-24 sm:h-28 md:h-32">
                            <img src="{{ $image->medium_url }}" alt="{{ $image->alt_text }}"
                                 style="display:block; width:100%; height:100%; object-fit:cover;"
                                 class="group-hover:scale-110 transition-transform duration-500">
                            @if($image->is_primary)
                            <span class="absolute top-1.5 start-1.5 inline-flex items-center gap-1
                                         px-1.5 py-0.5
                                         bg-gradient-to-br from-indigo-500 to-purple-600
                                         text-white text-[9px] font-bold rounded-md shadow-md">
                                <i class="fas fa-star text-[7px]"></i>
                                <span>رئيسية</span>
                            </span>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- 7. رفع صور جديدة --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-plus-circle text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">رفع صور جديدة</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">ستُضاف للصور الحالية</p>
                        </div>
                    </div>

                    <div class="relative overflow-hidden rounded-2xl
                                border-2 border-dashed border-slate-300 hover:border-indigo-400
                                bg-gradient-to-br from-slate-50 to-indigo-50/30
                                p-5 sm:p-6 transition-all duration-200">
                        <input type="file" name="images[]" multiple accept="image/*"
                               class="block w-full text-xs sm:text-sm text-slate-500
                                      file:me-4 file:py-2.5 file:px-6 file:rounded-xl file:border-0
                                      file:text-xs file:font-bold
                                      file:bg-gradient-to-br file:from-indigo-600 file:to-purple-600
                                      file:text-white
                                      hover:file:from-indigo-700 hover:file:to-purple-700
                                      file:cursor-pointer file:transition-all file:duration-200">
                    </div>
                </div>

                {{-- 8. تفعيل المتغيرات --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                    <label class="group flex items-start gap-3 p-3 sm:p-4
                                  bg-gradient-to-l from-indigo-50 via-purple-50 to-indigo-50
                                  border-2 border-indigo-200/60 hover:border-indigo-300
                                  rounded-xl cursor-pointer transition-all duration-200">
                        
                        <input type="checkbox" id="has_variants" x-model="hasVariants" class="sr-only">
                        
                        <div class="relative shrink-0 mt-0.5">
                            <div class="w-5 h-5 rounded-md border-2 flex items-center justify-center transition-all duration-200 group-hover:border-indigo-400"
                                 :class="hasVariants ? 'bg-gradient-to-br from-indigo-500 to-purple-600 border-indigo-500' : 'bg-white border-slate-300'">
                                <i class="fas fa-check text-white text-[10px] transition-opacity duration-200"
                                   :class="hasVariants ? 'opacity-100' : 'opacity-0'"></i>
                            </div>
                        </div>
                        
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm">
                                هذا المنتج له متغيرات (مقاسات، ألوان...)
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
                                فعّل هذا الخيار لإضافة خيارات متعددة للمنتج
                            </p>
                        </div>
                    </label>
                </div>

                {{-- 9. جدول المتغيرات --}}
                <div x-show="hasVariants" x-transition class="space-y-4 sm:space-y-6">
                    @include('branch.products.partials.variants-table')
                </div>

                {{-- 10. الحالة --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700
                                    shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-toggle-on text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الحالة</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">حدد حالة المنتج</p>
                        </div>
                    </div>

                    <div class="relative">
                        <select name="status"
                                class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                       appearance-none text-xs sm:text-sm
                                       bg-slate-50 hover:bg-slate-100
                                       border-2 border-slate-200 rounded-xl text-slate-800
                                       focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                       outline-none transition-all duration-200">
                            <option value="draft" {{ $product->status === 'draft' ? 'selected' : '' }}>مسودة</option>
                            <option value="active" {{ $product->status === 'active' ? 'selected' : '' }}>نشط</option>
                            <option value="inactive" {{ $product->status === 'inactive' ? 'selected' : '' }}>مخفي</option>
                        </select>
                        <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                        </div>
                    </div>
                </div>

                {{-- 11. Submit --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5
                            flex flex-col sm:flex-row gap-2 sm:gap-3">
                    <button type="submit"
                            class="group flex-1 inline-flex items-center justify-center gap-2
                                   min-h-[52px] px-6
                                   bg-gradient-to-l from-amber-500 to-orange-600
                                   hover:from-amber-600 hover:to-orange-700
                                   text-white font-bold text-xs sm:text-sm rounded-xl
                                   shadow-lg shadow-amber-500/30 hover:shadow-xl
                                   hover:-translate-y-0.5 active:scale-[0.98]
                                   transition-all duration-300">
                        <i class="fas fa-save text-xs group-hover:scale-110 transition-transform duration-300"></i>
                        <span>حفظ التعديلات</span>
                    </button>
                    <a href="{{ route('branch.products.index') }}"
                       class="group inline-flex items-center justify-center gap-2
                              min-h-[52px] px-6
                              bg-white hover:bg-slate-50
                              border-2 border-slate-200 hover:border-slate-300
                              text-slate-700 font-bold text-xs sm:text-sm rounded-xl
                              active:scale-[0.98] transition-all duration-200">
                        <i class="fas fa-times text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                        <span>إلغاء</span>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

{{-- ========================================== --}}
{{-- Scripts & Styles --}}
{{-- ========================================== --}}

@push('scripts')
<script>
    function productForm(selectedCategory = '', categories = [], hasVariants = false, baseQuantity = 0) {
        return {
            selectedCategory: selectedCategory,
            categories: categories,
            hasVariants: hasVariants,
            baseQuantity: baseQuantity,
            init() {
                // ✅ تحديث إجمالي الكمية فوراً عند إضافة أو حذف متغير من الجدول
                window.addEventListener('variants-updated', (e) => {
                    if (this.$refs.quantityDisplay) this.$refs.quantityDisplay.value = e.detail.total;
                    if (this.$refs.quantityHidden) this.$refs.quantityHidden.value = e.detail.total;
                });
            }
        };
    }
</script>
@endpush

@push('styles')
{{-- مكتبة Tom Select --}}
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<style>
    select.tomselected { display: none !important; }
    .ts-wrapper.single { width: 100%; }
    .ts-wrapper.single .ts-control {
        background-color: #f8fafc !important; border: 2px solid #e2e8f0 !important;
        border-radius: 0.75rem !important; padding: 0.65rem 1rem !important; padding-left: 3rem !important;
        min-height: 48px !important; font-size: 0.875rem !important; color: #1e293b !important;
        box-shadow: none !important; transition: all 0.2s !important; display: flex; align-items: center;
        direction: rtl !important; text-align: right !important;
    }
    .ts-wrapper.single.focus .ts-control, .ts-wrapper.single.input-active .ts-control {
        background-color: #ffffff !important; border-color: #6366f1 !important; box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2) !important;
    }
    .ts-control > input {
        direction: rtl !important; text-align: right !important; font-size: 0.875rem !important;
        color: #1e293b !important; font-family: inherit !important; width: 100% !important;
        padding: 0 !important; margin: 0 !important; border: none !important; background: transparent !important; outline: none !important;
    }
    .ts-control > input::placeholder { color: #94a3b8 !important; }
    .ts-dropdown {
        background-color: #ffffff !important; border: 1px solid #e2e8f0 !important; border-radius: 0.75rem !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
        margin-top: 6px !important; overflow: hidden; z-index: 99999 !important; direction: rtl !important; text-align: right !important;
    }
    .ts-dropdown .option { padding: 0.6rem 1rem !important; font-size: 0.875rem !important; color: #334155 !important; cursor: pointer; transition: background-color 0.15s; }
    .ts-dropdown .option.active { background-color: #eef2ff !important; color: #4f46e5 !important; }
    .ts-dropdown .option.selected { background-color: #e0e7ff !important; font-weight: bold; }
    .ts-wrapper.single::after {
        content: "" !important; display: block !important; position: absolute !important; top: 50% !important;
        left: 15px !important; right: auto !important; margin-top: -2px !important;
        border-width: 6px 5px 0 5px !important; border-style: solid !important;
        border-color: #64748b transparent transparent transparent !important; pointer-events: none !important; z-index: 10 !important;
    }
    .ts-wrapper.single .ts-control::after { display: none !important; }
    .ts-wrapper.single .clear-button {
        position: absolute; left: 35px !important; right: auto !important; color: #94a3b8 !important;
        font-size: 1.2rem; cursor: pointer; background: transparent !important; z-index: 10; line-height: 1;
    }
    .ts-wrapper.single .clear-button:hover { color: #ef4444 !important; }
</style>
@endpush

@push('scripts')
{{-- سكريبت مكتبة Tom Select --}}
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    function initSmartSelects() {
        document.querySelectorAll('select:not(.tomselected)').forEach((el) => {
            if (el.options.length <= 1 && el.options[0]?.value === '') return;
            if (el.options[0] && el.options[0].value === '') { el.options[0].text = ''; }
            new TomSelect(el, {
                create: false, allowEmptyOption: true,
                sortField: { field: "text", direction: "asc" },
                placeholder: 'ابحث أو اختر...', maxOptions: 100,
                plugins: ['clear_button'],
                onFocus: function() { const input = this.control_input; if (input) { input.value = ''; setTimeout(() => { input.setSelectionRange(0, 0); }, 10); } },
                onChange: function(value) { el.dispatchEvent(new Event('change', { bubbles: true })); el.dispatchEvent(new Event('input', { bubbles: true })); }
            });
        });
    }
    document.addEventListener('DOMContentLoaded', () => {
        initSmartSelects();
        let observerTimeout;
        const observer = new MutationObserver(() => {
            clearTimeout(observerTimeout);
            observerTimeout = setTimeout(initSmartSelects, 50);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    });
</script>
@endpush