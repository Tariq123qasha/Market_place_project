@extends('layouts.app')

@section('title', 'إضافة تصنيف جديد')

@section('content')
<div class="bg-slate-50/70 min-h-screen"
     x-data="{
         preview: null,
         fileName: '',
         handleFile(e) {
             const f = e.target.files[0];
             if (!f) return;
             if (f.size > 2 * 1024 * 1024) { alert('حجم الصورة يجب أن يكون أقل من 2 ميجابايت'); e.target.value = ''; return; }
             this.fileName = f.name;
             this.preview = URL.createObjectURL(f);
         },
         clearFile() {
             this.preview = null;
             this.fileName = '';
             document.getElementById('image').value = '';
         }
     }">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-folder-plus text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إضافة تصنيف جديد</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> أضف تصنيفاً مع صورته وخصائصه</p>
                    </div>
                </div>
                <a href="{{ route('admin.categories.index') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة
                </a>
            </div>
        </div>

        {{-- ═══ Form ═══ --}}
        <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-4xl mx-auto">
            @csrf

            {{-- صورة التصنيف --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-4"><i class="fas fa-image me-1 text-indigo-500"></i> صورة التصنيف <span class="text-slate-400 font-normal">(اختياري)</span></label>
                <div class="flex flex-col sm:flex-row items-start gap-5">
                    <div class="shrink-0">
                        <template x-if="preview">
                            <div class="relative w-32 h-32">
                                <img :src="preview" class="w-32 h-32 rounded-2xl object-cover border-2 border-indigo-100 shadow-lg">
                                <button type="button" @click="clearFile()" class="absolute -top-2 -end-2 w-8 h-8 bg-rose-500 text-white rounded-full shadow-lg hover:bg-rose-600 transition flex items-center justify-center active:scale-95"><i class="fas fa-times text-xs"></i></button>
                            </div>
                        </template>
                        <template x-if="!preview">
                            <label for="image" class="w-32 h-32 rounded-2xl border-2 border-dashed border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition flex flex-col items-center justify-center cursor-pointer group">
                                <i class="fas fa-cloud-upload-alt text-3xl text-slate-300 group-hover:text-indigo-500 transition"></i>
                                <span class="text-xs text-slate-400 group-hover:text-indigo-600 mt-2 font-bold">اختر صورة</span>
                            </label>
                        </template>
                    </div>
                    <div class="flex-1 min-w-0">
                        <ul class="text-xs text-slate-500 space-y-1.5 mb-4">
                            <li><i class="fas fa-check text-emerald-500 me-1"></i> الصيغ: JPG, PNG, WebP, SVG</li>
                            <li><i class="fas fa-check text-emerald-500 me-1"></i> الحجم الأقصى: 2 ميجابايت</li>
                            <li><i class="fas fa-info-circle text-sky-500 me-1"></i> يُفضّل صورة مربعة (1:1) بمقاس 400×400</li>
                        </ul>
                        <input type="file" id="image" name="image" accept="image/*" class="hidden" @change="handleFile($event)">
                        <label for="image" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/60 rounded-xl text-sm font-bold cursor-pointer transition-all">
                            <i class="fas fa-folder-open"></i> <span x-text="fileName || 'استعرض الصورة'"></span>
                        </label>
                    </div>
                </div>
                @error('image')<p class="text-rose-500 text-xs mt-2 font-bold"><i class="fas fa-exclamation-circle"></i> {{ $message }}</p>@enderror
            </div>

            {{-- البيانات الأساسية --}}
            <div class="p-4 sm:p-5 md:p-6 space-y-5">
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم التصنيف <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: إلكترونيات"
                           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('name') border-rose-300 @enderror">
                    @error('name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">التصنيف الأب</label>
                    <select name="parent_id" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                        <option value="">بدون (تصنيف رئيسي)</option>
                        @foreach($categories as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id') == $parent->id ? 'selected' : '' }}>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                    <textarea name="description" rows="3" placeholder="وصف مختصر للتصنيف..." class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('description') }}</textarea>
                </div>
                <div class="flex items-center gap-3 p-4 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition">
                    <input type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', true) ? 'checked' : '' }} class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                    <label for="is_active" class="text-sm text-slate-700 cursor-pointer select-none">
                        <span class="font-bold">نشط</span><span class="text-slate-400 ms-2">— سيظهر في الموقع</span>
                    </label>
                </div>
            </div>

            {{-- الخصائص --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/30">
                <h3 class="text-sm font-bold text-slate-900 mb-1"><i class="fas fa-cubes me-1 text-teal-500"></i> الخصائص المرتبطة</h3>
                <p class="text-[11px] text-slate-500 mb-4">حدد الخصائص التي ستظهر عند إضافة منتجات في هذا التصنيف</p>
                @if($allAttributes->count() > 0)
                    <div class="space-y-2 max-h-72 overflow-y-auto pe-2">
                        @foreach($allAttributes as $attribute)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between p-3 sm:p-4 border border-slate-200/70 rounded-xl bg-white hover:border-indigo-300 transition gap-3">
                            <div class="flex items-center gap-3 flex-1">
                                <input type="checkbox" name="attributes[]" value="{{ $attribute->id }}" id="attr_{{ $attribute->id }}"
                                       class="w-5 h-5 rounded border-slate-300 text-indigo-600 cursor-pointer" {{ in_array($attribute->id, old('attributes', [])) ? 'checked' : '' }}>
                                <label for="attr_{{ $attribute->id }}" class="cursor-pointer flex-1">
                                    <span class="font-bold text-slate-800 text-sm">{{ $attribute->name }}</span>
                                    <span class="text-[10px] px-1.5 py-0.5 bg-slate-100 text-slate-500 rounded ms-2">{{ $attribute->type }}</span>
                                </label>
                            </div>
                            <div class="flex items-center gap-3 ps-8 sm:ps-0">
                                <label class="flex items-center gap-1.5 text-xs font-bold text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="is_required[]" value="{{ $attribute->id }}" class="w-4 h-4 rounded border-slate-300 text-indigo-600 cursor-pointer" {{ in_array($attribute->id, old('is_required', [])) ? 'checked' : '' }}><span>إلزامية</span>
                                </label>
                                <input type="number" name="position[{{ $attribute->id }}]" value="{{ old('position.' . $attribute->id, 0) }}" min="0" class="w-16 min-h-[36px] px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-sm text-center focus:border-indigo-400 outline-none tabular-nums" title="الترتيب">
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 bg-white border border-slate-200/70 rounded-xl">
                        <i class="fas fa-cubes text-2xl text-slate-300 mb-2"></i>
                        <p class="text-slate-500 text-xs mb-2">لا توجد خصائص معرفة بعد</p>
                        <a href="{{ route('admin.attributes.create') }}" class="inline-flex items-center gap-1.5 text-xs text-indigo-600 font-bold hover:text-indigo-700"><i class="fas fa-plus"></i> إضافة خاصية</a>
                    </div>
                @endif
            </div>

            {{-- Actions --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-save text-xs"></i> حفظ التصنيف
                </button>
                <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</a>
            </div>
        </form>
    </div>
</div>
@endsection