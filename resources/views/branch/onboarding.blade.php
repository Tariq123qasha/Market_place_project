@extends('layouts.auth')

@section('title', 'إعداد متجرك الجديد')

@section('content')
<div class="min-h-screen flex bg-slate-50/70">
    {{-- Left Side - Info (Desktop) --}}
    <div class="hidden lg:flex flex-1 relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900">
        {{-- Orbs --}}
        <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -start-40 w-[500px] h-[500px] bg-purple-500/15 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 start-1/2 w-72 h-72 bg-cyan-500/10 rounded-full blur-3xl"></div>

        {{-- Dotted pattern --}}
        <div class="absolute inset-0 opacity-[0.04]"
             style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative w-full flex items-center justify-center p-8 xl:p-12">
            <div class="text-center text-white max-w-lg">
                {{-- Icon with glow --}}
                <div class="relative inline-flex mb-8">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-60"></div>
                    <div class="relative w-20 h-20 xl:w-24 xl:h-24 bg-white/10 backdrop-blur-md ring-1 ring-white/20 rounded-3xl flex items-center justify-center">
                        <i class="fas fa-store-alt text-3xl xl:text-4xl text-white"></i>
                    </div>
                </div>
                <h2 class="text-2xl xl:text-3xl font-bold mb-4 tracking-tight">أهلاً بك في عالم البيع</h2>
                <p class="text-slate-300 text-base xl:text-lg leading-relaxed mb-8">
                    املأ بيانات متجرك الأساسية لتبدأ رحلتك كفرع. يمكنك تعديل هذه البيانات لاحقاً من لوحة التحكم.
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-md ring-1 ring-white/15 rounded-full px-4 py-2">
                        <i class="fas fa-rocket text-emerald-300 text-xs"></i>
                        <span class="text-sm text-white/90">انطلاق سريع</span>
                    </div>
                    <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-md ring-1 ring-white/15 rounded-full px-4 py-2">
                        <i class="fas fa-headset text-cyan-300 text-xs"></i>
                        <span class="text-sm text-white/90">دعم كامل</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Side - Form --}}
    <div class="flex-1 flex items-center justify-center px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 overflow-y-auto">
        <div class="w-full max-w-lg">
            {{-- Logo / Brand --}}
            <div class="text-center mb-6 sm:mb-8">
                <a href="{{ route('home') }}" class="inline-flex items-center group">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40 group-hover:opacity-60 transition-opacity"></div>
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg shadow-indigo-500/30">
                            <i class="fas fa-store text-white text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </a>
                <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 mt-4 tracking-tight">إعداد متجرك</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">أكمل بيانات متجرك للانطلاق</p>
            </div>

            {{-- Steps Indicator --}}
            <div class="flex items-center justify-center mb-6 sm:mb-8">
                <div class="flex items-center gap-2 sm:gap-3">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-emerald-500 text-white rounded-full flex items-center justify-center font-bold text-xs shadow-lg shadow-emerald-500/30">
                            <i class="fas fa-check text-[10px] sm:text-xs"></i>
                        </div>
                        <span class="hidden sm:inline text-xs sm:text-sm font-medium text-emerald-700">البيانات الشخصية</span>
                    </div>
                    <div class="w-8 sm:w-12 h-0.5 bg-emerald-500 rounded-full"></div>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-indigo-600 text-white rounded-full flex items-center justify-center font-bold text-xs shadow-lg shadow-indigo-500/30">2</div>
                        <span class="hidden sm:inline text-xs sm:text-sm font-medium text-indigo-700">بيانات المتجر</span>
                    </div>
                </div>
            </div>

            {{-- Form Card --}}
            <div class="bg-white rounded-2xl md:rounded-3xl shadow-sm border border-slate-200/70 p-4 sm:p-6 md:p-8">
                <form method="POST" action="{{ route('branch.onboarding.store') }}" class="space-y-4 sm:space-y-5" enctype="multipart/form-data">
                    @csrf

                    {{-- Store Logo --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-image me-1.5 text-slate-400 text-xs"></i>
                            شعار المتجر <span class="text-slate-400 text-[10px] sm:text-xs">(اختياري)</span>
                        </label>
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="relative shrink-0">
                                <img id="logo-preview"
                                     src="https://ui-avatars.com/api/?name=Store&background=6366f1&color=fff&size=100"
                                     alt="شعار المتجر"
                                     class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl object-cover border border-slate-200/70">
                                <label for="logo-upload"
                                       class="absolute -bottom-1 -end-1 w-6 h-6 bg-indigo-600 text-white rounded-full flex items-center justify-center cursor-pointer hover:bg-indigo-700 transition shadow-md shadow-indigo-500/30"
                                       aria-label="رفع شعار">
                                    <i class="fas fa-plus text-[10px]"></i>
                                </label>
                            </div>
                            <div class="min-w-0">
                                <label for="logo-upload"
                                       class="inline-flex items-center px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm text-slate-600 cursor-pointer hover:bg-white hover:border-indigo-400 transition min-h-[44px]">
                                    <i class="fas fa-cloud-upload-alt me-1.5 text-slate-400"></i>
                                    رفع شعار
                                </label>
                                <input type="file" id="logo-upload" name="logo" accept="image/*" class="hidden"
                                       onchange="previewLogo(event)">
                                <p class="text-[10px] sm:text-xs text-slate-400 mt-1">PNG, JPG - حتى 2MB</p>
                            </div>
                        </div>
                        @error('logo')
                            <p class="text-rose-500 text-xs sm:text-sm mt-1.5 flex items-center gap-1">
                                <i class="fas fa-exclamation-circle text-[10px]"></i>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Store Name --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-tag me-1.5 text-slate-400 text-xs"></i>
                            اسم المتجر <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="store_name" value="{{ old('store_name') }}" required
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400 @error('store_name') border-rose-300 focus:border-rose-500 focus:ring-rose-500/10 @enderror"
                               placeholder="مثال: متجر الإلكترونيات">
                        @error('store_name')
                            <p class="text-rose-500 text-xs sm:text-sm mt-1.5 flex items-center gap-1">
                                <i class="fas fa-exclamation-circle text-[10px]"></i>
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Store Description --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-align-left me-1.5 text-slate-400 text-xs"></i>
                            وصف المتجر
                        </label>
                        <textarea name="store_description" rows="3"
                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400 resize-none"
                                  placeholder="وصف مختصر عن متجرك وما تبيعه">{{ old('store_description') }}</textarea>
                    </div>

                    {{-- Category --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-list me-1.5 text-slate-400 text-xs"></i>
                            التصنيف الرئيسي
                        </label>
                        <select name="category_id"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900">
                            <option value="">اختر تصنيفاً</option>
                            {{-- هنا يتم جلب التصنيفات من قاعدة البيانات لاحقاً --}}
                            <option value="1">إلكترونيات</option>
                            <option value="2">أزياء</option>
                            <option value="3">عطور</option>
                        </select>
                    </div>

                    {{-- Contact Info --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                                <i class="fas fa-phone me-1.5 text-slate-400 text-xs"></i>
                                رقم الهاتف
                            </label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400"
                                   placeholder="5xxxxxxxx">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                                <i class="fab fa-whatsapp me-1.5 text-slate-400 text-xs"></i>
                                واتساب
                            </label>
                            <input type="tel" name="whatsapp" value="{{ old('whatsapp') }}" dir="ltr"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400"
                                   placeholder="5xxxxxxxx">
                        </div>
                    </div>

                    {{-- Location --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                                <i class="fas fa-globe me-1.5 text-slate-400 text-xs"></i>
                                الدولة
                            </label>
                            <input type="text" name="country" value="{{ old('country') }}"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400"
                                   placeholder="السعودية">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                                <i class="fas fa-city me-1.5 text-slate-400 text-xs"></i>
                                المدينة
                            </label>
                            <input type="text" name="city" value="{{ old('city') }}"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400"
                                   placeholder="الرياض">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-map-marker-alt me-1.5 text-slate-400 text-xs"></i>
                            العنوان
                        </label>
                        <input type="text" name="address" value="{{ old('address') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white transition-all text-sm text-slate-900 placeholder:text-slate-400"
                               placeholder="شارع، حي، رقم المبنى">
                    </div>

                    {{-- Submit --}}
                    <button type="submit"
                            class="w-full min-h-[52px] py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-bold text-sm sm:text-base rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        <i class="fas fa-check-circle"></i>
                        إنشاء المتجر وتقديم الطلب
                    </button>

                    <p class="text-center text-[10px] sm:text-xs text-slate-400 mt-2">
                        <i class="fas fa-shield-alt me-1"></i>
                        سيتم مراجعة متجرك من قبل فريقنا قبل النشر
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function previewLogo(event) {
        const reader = new FileReader();
        reader.onload = function() {
            document.getElementById('logo-preview').src = reader.result;
        }
        reader.readAsDataURL(event.target.files[0]);
    }
</script>
@endpush