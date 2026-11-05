@extends('layouts.app')

@section('title', 'تعديل تصنيف')

@section('content')
<div class="bg-slate-50/70 min-h-screen"
     x-data="{
         preview: '{{ $category->image_url ?? '' }}',
         removed: false,
         fileName: '',
         handleFile(e) {
             const f = e.target.files[0];
             if (!f) return;
             if (f.size > 2 * 1024 * 1024) { alert('حجم الصورة يجب أن يكون أقل من 2 ميجابايت'); e.target.value = ''; return; }
             this.fileName = f.name;
             this.preview = URL.createObjectURL(f);
             this.removed = false;
             document.getElementById('remove_image').checked = false;
         },
         clearImage() {
             this.preview = null;
             this.fileName = '';
             document.getElementById('image').value = '';
             document.getElementById('remove_image').checked = true;
             this.removed = true;
         }
     }">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-edit text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل التصنيف</h1>
                        <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> {{ $category->name }}</p>
                    </div>
                </div>
                <a href="{{ route('admin.categories.index') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة
                </a>
            </div>
        </div>

        {{-- ═══ Form ═══ --}}
        <form action="{{ route('admin.categories.update', $category) }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-4xl mx-auto">
            @csrf @method('PUT')

            {{-- صورة التصنيف --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-4"><i class="fas fa-image me-1 text-amber-500"></i> صورة التصنيف</label>
                <div class="flex flex-col sm:flex-row items-start gap-5">
                    <div class="shrink-0">
                        <template x-if="preview && !removed">
                            <div class="relative w-32 h-32">
                                <img :src="preview" class="w-32 h-32 rounded-2xl object-cover border-2 border-amber-100 shadow-lg">
                                <button type="button" @click="clearImage()" class="absolute -top-2 -end-2 w-8 h-8 bg-rose-500 text-white rounded-full shadow-lg hover:bg-rose-600 transition flex items-center justify-center active:scale-95" title="حذف الصورة"><i class="fas fa-times text-xs"></i></button>
                            </div>
                        </template>
                        <template x-if="!preview || removed">
                            <label for="image" class="w-32 h-32 rounded-2xl border-2 border-dashed border-slate-200 hover:border-amber-400 hover:bg-amber-50/50 transition flex flex-col items-center justify-center cursor-pointer group">
                                <i class="fas fa-cloud-upload-alt text-3xl text-slate-300 group-hover:text-amber-500 transition"></i>
                                <span class="text-xs text-slate-400 group-hover:text-amber-600 mt-2 font-bold">اختر صورة</span>
                            </label>
                        </template>
                    </div>
                    <div class="flex-1 min-w-0">
                        <ul class="text-xs text-slate-500 space-y-1.5 mb-4">
                            <li><i class="fas fa-check text-emerald-500 me-1"></i> الصيغ: JPG, PNG, WebP, SVG</li>
                            <li><i class="fas fa-check text-emerald-500 me-1"></i> الحجم الأقصى: 2 ميجابايت</li>
                        </ul>
                        <input type="file" id="image" name="image" accept="image/*" class="hidden" @change="handleFile($event)">
                        <input type="checkbox" id="remove_image" name="remove_image" value="1" class="hidden" x-model="removed">
                        <div class="flex flex-wrap gap-2">
                            <label for="image" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/60 rounded-xl text-sm font-bold cursor-pointer transition-all">
                                <i class="fas fa-folder-open"></i> <span x-text="fileName || (preview && !removed ? 'تغيير الصورة' : 'استعرض صورة')"></span>
                            </label>
                            <template x-if="preview && !removed">
                                <button type="button" @click="clearImage()" class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/60 rounded-xl text-sm font-bold transition-all">
                                    <i class="fas fa-trash-alt"></i> <span>حذف</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
                @error('image')<p class="text-rose-500 text-xs mt-2 font-bold"><i class="fas fa-exclamation-circle"></i> {{ $message }}</p>@enderror
            </div>

            {{-- البيانات الأساسية --}}
            <div class="p-4 sm:p-5 md:p-6 space-y-5">
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم التصنيف <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $category->name) }}" required
                           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white focus:ring-4 focus:ring-amber-50 outline-none transition-all @error('name') border-rose-300 @enderror">
                    @error('name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">التصنيف الأب</label>
                    <select name="parent_id" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white focus:ring-4 focus:ring-amber-50 outline-none transition-all">
                        <option value="">بدون (تصنيف رئيسي)</option>
                        @foreach($categories as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $category->parent_id) == $parent->id ? 'selected' : '' }}>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                    <textarea name="description" rows="3" placeholder="وصف مختصر للتصنيف..." class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-amber-400 focus:bg-white focus:ring-4 focus:ring-amber-50 outline-none transition-all resize-none">{{ old('description', $category->description) }}</textarea>
                </div>
                <div class="flex items-center gap-3 p-4 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-amber-50/50 transition">
                    <input type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $category->is_active) ? 'checked' : '' }} class="w-5 h-5 rounded border-slate-300 text-amber-600 focus:ring-amber-500 cursor-pointer">
                    <label for="is_active" class="text-sm text-slate-700 cursor-pointer select-none">
                        <span class="font-bold">نشط</span><span class="text-slate-400 ms-2">— سيظهر في الموقع</span>
                    </label>
                </div>
            </div>

            {{-- Actions --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-save text-xs"></i> حفظ التعديلات
                </button>
                <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</a>
            </div>
        </form>
    </div>
</div>
@endsection