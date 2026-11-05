@extends('layouts.app')

@section('title', 'تعديل علامة تجارية')

@section('content')
<div class="bg-slate-50/70 min-h-screen"
     x-data="{
         preview: '{{ $brand->logo_url ?? '' }}',
         removed: false,
         fileName: '',
         handleFile(e) {
             const f = e.target.files[0];
             if (!f) return;
             if (f.size > 2 * 1024 * 1024) {
                 alert('حجم الشعار يجب أن يكون أقل من 2 ميجابايت');
                 e.target.value = '';
                 return;
             }
             this.fileName = f.name;
             this.preview = URL.createObjectURL(f);
             this.removed = false;
             document.getElementById('remove_logo').checked = false;
         },
         clearLogo() {
             this.preview = null;
             this.fileName = '';
             document.getElementById('logo').value = '';
             document.getElementById('remove_logo').checked = true;
             this.removed = true;
         }
     }">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-pink-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-rose-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-pink-400 to-rose-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-tag text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            تعديل العلامة التجارية
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 truncate">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            {{ $brand->name }}
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.brands.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-white/10 hover:bg-white/20 text-white
                          ring-1 ring-white/20 hover:ring-white/40
                          backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl
                          transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>العودة</span>
                </a>
            </div>
        </div>

        {{-- ═══ Form ═══ --}}
        <form action="{{ route('admin.brands.update', $brand) }}" method="POST"
              enctype="multipart/form-data"
              class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @csrf @method('PUT')

            {{-- Logo Section --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600
                                shadow-md shadow-pink-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-image text-white text-xs"></i>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">شعار العلامة التجارية</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">يمكنك تغيير الشعار أو حذفه. التغيير يطبّق فوراً عند الحفظ.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-start gap-4 sm:gap-5">
                    {{-- Preview --}}
                    <div class="shrink-0">
                        <template x-if="preview && !removed">
                            <div class="relative w-32 h-32">
                                <div class="w-32 h-32 rounded-2xl border-2 border-pink-100 shadow-lg bg-slate-50 flex items-center justify-center overflow-hidden">
                                    <img :src="preview" class="max-w-full max-h-full object-contain p-2">
                                </div>
                                <button type="button" @click="clearLogo()"
                                        class="absolute -top-2 -end-2 w-8 h-8 bg-rose-500 text-white rounded-full shadow-lg hover:bg-rose-600 transition flex items-center justify-center active:scale-95">
                                    <i class="fas fa-times text-xs"></i>
                                </button>
                            </div>
                        </template>
                        <template x-if="!preview || removed">
                            <label for="logo"
                                   class="w-32 h-32 rounded-2xl border-2 border-dashed border-slate-200 hover:border-pink-400 hover:bg-pink-50/50 transition flex flex-col items-center justify-center cursor-pointer group">
                                <i class="fas fa-cloud-upload-alt text-3xl text-slate-300 group-hover:text-pink-500 transition"></i>
                                <span class="text-xs text-slate-400 group-hover:text-pink-600 mt-2">اختر شعار</span>
                            </label>
                        </template>
                    </div>

                    {{-- Info --}}
                    <div class="flex-1 min-w-0 w-full">
                        <input type="file" id="logo" name="logo" accept="image/*"
                               class="hidden" @change="handleFile($event)">
                        <input type="checkbox" id="remove_logo" name="remove_logo" value="1"
                               class="hidden" x-model="removed">

                        <div class="flex flex-wrap gap-2">
                            <label for="logo"
                                   class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2
                                          bg-pink-50 hover:bg-pink-100
                                          text-pink-700
                                          border border-pink-200/60 hover:border-pink-300
                                          rounded-xl text-sm font-bold cursor-pointer
                                          active:scale-95 transition-all duration-200">
                                <i class="fas fa-folder-open text-xs"></i>
                                <span x-text="fileName || (preview && !removed ? 'تغيير الشعار' : 'استعرض شعاراً')"></span>
                            </label>

                            <template x-if="preview && !removed">
                                <button type="button" @click="clearLogo()"
                                        class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2
                                               bg-rose-50 hover:bg-rose-100
                                               text-rose-700
                                               border border-rose-200/60 hover:border-rose-300
                                               rounded-xl text-sm font-bold
                                               active:scale-95 transition-all duration-200">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                    <span>حذف</span>
                                </button>
                            </template>
                        </div>

                        @error('logo')
                        <p class="text-rose-500 text-sm mt-2 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Basic Info --}}
            <div class="p-4 sm:p-5 md:p-6 space-y-5">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-info text-white text-xs"></i>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">البيانات الأساسية</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">معلومات العلامة التجارية</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">
                        اسم العلامة <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $brand->name) }}" required
                           class="w-full min-h-[48px] px-4 py-3
                                  bg-slate-50 border-2 border-slate-200 rounded-xl text-sm
                                  focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50
                                  outline-none transition-all
                                  @error('name') border-rose-300 @enderror">
                    @error('name')<p class="text-rose-500 text-xs sm:text-sm mt-1 font-medium">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الموقع الإلكتروني</label>
                    <input type="url" name="website" value="{{ old('website', $brand->website) }}" dir="ltr"
                           placeholder="https://example.com"
                           class="w-full min-h-[48px] px-4 py-3
                                  bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left
                                  focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50
                                  outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-3
                                     bg-slate-50 border-2 border-slate-200 rounded-xl text-sm
                                     focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50
                                     outline-none transition-all resize-none">{{ old('description', $brand->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-4 bg-slate-50 rounded-xl cursor-pointer
                                  border-2 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50
                                  transition-all min-h-[64px]">
                        <input type="checkbox" name="is_active" value="1" id="is_active"
                               {{ old('is_active', $brand->is_active) ? 'checked' : '' }}
                               class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">نشط</span>
                            <span class="text-[11px] text-slate-500">يظهر في الموقع</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-4 bg-slate-50 rounded-xl cursor-pointer
                                  border-2 border-slate-200 hover:border-amber-300 hover:bg-amber-50/50
                                  transition-all min-h-[64px]">
                        <input type="checkbox" name="is_featured" value="1" id="is_featured"
                               {{ old('is_featured', $brand->is_featured) ? 'checked' : '' }}
                               class="w-5 h-5 rounded border-slate-300 text-amber-600 focus:ring-amber-500 cursor-pointer">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">مميزة</span>
                            <span class="text-[11px] text-slate-500">تظهر في الرئيسية</span>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Actions --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                <button type="submit"
                        class="group flex-1 inline-flex items-center justify-center gap-2
                               min-h-[52px] px-5 py-3
                               bg-gradient-to-l from-pink-500 to-rose-600
                               hover:from-pink-600 hover:to-rose-700
                               text-white font-bold text-sm rounded-xl
                               shadow-lg shadow-pink-500/30 hover:shadow-xl hover:shadow-pink-500/40
                               active:scale-[0.98] transition-all duration-300">
                    <i class="fas fa-save text-xs group-hover:scale-110 transition-transform"></i>
                    <span>حفظ التعديلات</span>
                </button>
                <a href="{{ route('admin.brands.index') }}"
                   class="inline-flex items-center justify-center gap-2
                          min-h-[52px] px-6 py-3
                          bg-white text-slate-700
                          border border-slate-200 hover:bg-slate-100
                          font-bold text-sm rounded-xl
                          active:scale-95 transition-all duration-200">
                    إلغاء
                </a>
            </div>
        </form>
    </div>
</div>
@endsection