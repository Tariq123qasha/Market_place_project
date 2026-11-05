@extends('layouts.app')

@section('title', 'تعديل بانر')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-edit text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل بانر إعلاني</h1>
                    <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-box text-[9px]"></i>
                        <span>الباقة: <strong class="text-white">{{ $banner->branchAdPurchase?->package?->name ?? 'غير مرتبطة بباقة' }}</strong></span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Errors --}}
        @if ($errors->any())
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء:</p>
                    <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        <form action="{{ route('branch.banners.update', $banner) }}" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-3xl mx-auto w-full">
            @csrf
            @method('PUT')

            {{-- Section 1: Basic Info --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-info-circle text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">المعلومات الأساسية</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">عنوان البنر <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $banner->title) }}" required
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">العنوان الفرعي</label>
                        <input type="text" name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الوصف</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('description', $banner->description) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Section 2: Images --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-image text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">صور البانر</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Desktop Image --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">صورة الديسكتوب <span class="text-slate-400 font-normal">(اختياري)</span></label>

                        @if($banner->image_url_desktop)
                            @php
                                $desktopPath = public_path('uploads/' . $banner->image_url_desktop);
                                $desktopExists = file_exists($desktopPath);
                            @endphp

                            @if($desktopExists)
                            {{-- ✅ الصورة موجودة — عرض آمن بمساحة ثابتة --}}
                            <div class="mb-3 flex items-start gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl">
                                <div class="relative shrink-0 w-32 h-20 rounded-lg overflow-hidden bg-slate-200 border border-slate-200">
                                    <img src="{{ asset('uploads/' . $banner->image_url_desktop) }}"
                                         class="w-full h-full object-cover"
                                         alt="الصورة الحالية"
                                         decoding="async"
                                         fetchpriority="high"
                                         onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div style="display:none;" class="absolute inset-0 flex items-center justify-center bg-slate-100">
                                        <i class="fas fa-image text-slate-400 text-2xl"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[11px] font-bold text-emerald-700 flex items-center gap-1.5 mb-1">
                                        <i class="fas fa-check-circle text-[10px]"></i>
                                        <span>الصورة الحالية</span>
                                    </p>
                                    <p class="text-[10px] text-slate-500 font-mono truncate" dir="ltr">{{ $banner->image_url_desktop }}</p>
                                    <a href="{{ asset('uploads/' . $banner->image_url_desktop) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 text-[10px] text-indigo-600 hover:text-indigo-700 font-bold mt-1.5">
                                        <i class="fas fa-external-link-alt text-[8px]"></i>
                                        <span>عرض بالحجم الكامل</span>
                                    </a>
                                </div>
                            </div>
                            @else
                            {{-- ⚠️ الملف مفقود في السيرفر --}}
                            <div class="mb-3 p-3 bg-amber-50 border-2 border-amber-200 rounded-xl">
                                <p class="text-[11px] font-bold text-amber-800 flex items-center gap-1.5 mb-1.5">
                                    <i class="fas fa-exclamation-triangle text-[10px]"></i>
                                    <span>الصورة مسجلة في البيانات لكن الملف مفقود</span>
                                </p>
                                <p class="text-[10px] text-amber-700 font-mono break-all mb-1" dir="ltr">{{ $banner->image_url_desktop }}</p>
                                <p class="text-[10px] text-amber-700">
                                    ارفع صورة جديدة بالأسفل لاستبدالها
                                </p>
                            </div>
                            @endif
                        @endif

                        <input type="file" name="image_desktop" accept="image/*"
                               class="w-full text-sm file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all cursor-pointer">
                    </div>

                    {{-- Mobile Image --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">صورة الموبايل <span class="text-slate-400 font-normal">(اختياري)</span></label>

                        @if($banner->image_url_mobile)
                            @php
                                $mobilePath = public_path('uploads/' . $banner->image_url_mobile);
                                $mobileExists = file_exists($mobilePath);
                            @endphp

                            @if($mobileExists)
                            <div class="mb-3 flex items-start gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl">
                                <div class="relative shrink-0 w-20 h-24 rounded-lg overflow-hidden bg-slate-200 border border-slate-200">
                                    <img src="{{ asset('uploads/' . $banner->image_url_mobile) }}"
                                         class="w-full h-full object-cover"
                                         alt="الصورة الحالية"
                                         decoding="async"
                                         fetchpriority="high"
                                         onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div style="display:none;" class="absolute inset-0 flex items-center justify-center bg-slate-100">
                                        <i class="fas fa-image text-slate-400 text-2xl"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[11px] font-bold text-emerald-700 flex items-center gap-1.5 mb-1">
                                        <i class="fas fa-check-circle text-[10px]"></i>
                                        <span>الصورة الحالية</span>
                                    </p>
                                    <p class="text-[10px] text-slate-500 font-mono truncate" dir="ltr">{{ $banner->image_url_mobile }}</p>
                                    <a href="{{ asset('uploads/' . $banner->image_url_mobile) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 text-[10px] text-indigo-600 hover:text-indigo-700 font-bold mt-1.5">
                                        <i class="fas fa-external-link-alt text-[8px]"></i>
                                        <span>عرض بالحجم الكامل</span>
                                    </a>
                                </div>
                            </div>
                            @else
                            <div class="mb-3 p-3 bg-amber-50 border-2 border-amber-200 rounded-xl">
                                <p class="text-[11px] font-bold text-amber-800 flex items-center gap-1.5 mb-1.5">
                                    <i class="fas fa-exclamation-triangle text-[10px]"></i>
                                    <span>الصورة مسجلة لكن الملف مفقود</span>
                                </p>
                                <p class="text-[10px] text-amber-700 font-mono break-all" dir="ltr">{{ $banner->image_url_mobile }}</p>
                            </div>
                            @endif
                        @endif

                        <input type="file" name="image_mobile" accept="image/*"
                               class="w-full text-sm file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all cursor-pointer">
                    </div>
                </div>
            </div>

            {{-- Section 3: Placement + Size --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marker-alt text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الموضع والحجم</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الموضع <span class="text-rose-500">*</span></label>
                        <select name="placement" required
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-50 outline-none transition-all">
                            @foreach($allowedPlacements as $placement)
                                <option value="{{ $placement }}" {{ $banner->placement == $placement ? 'selected' : '' }}>{{ $placement }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الحجم <span class="text-rose-500">*</span></label>
                        <select name="size" required
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-50 outline-none transition-all">
                            @foreach($allowedSizes as $size)
                                <option value="{{ $size }}" {{ $banner->size == $size ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Section 4: Link --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-link text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الرابط والوجهة</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع الرابط <span class="text-rose-500">*</span></label>
                        <select name="link_type" id="link_type" required onchange="toggleLinkFields()"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                            <option value="internal" {{ $banner->link_type == 'internal' ? 'selected' : '' }}>داخلي</option>
                            <option value="external" {{ $banner->link_type == 'external' ? 'selected' : '' }}>خارجي</option>
                            <option value="product" {{ $banner->link_type == 'product' ? 'selected' : '' }}>منتج</option>
                            <option value="category" {{ $banner->link_type == 'category' ? 'selected' : '' }}>تصنيف</option>
                            <option value="promotion" {{ $banner->link_type == 'promotion' ? 'selected' : '' }}>عرض</option>
                        </select>
                    </div>

                    <div id="product_select_wrapper" style="{{ $banner->link_type == 'product' ? '' : 'display:none;' }}">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اختر المنتج <span class="text-rose-500">*</span></label>
                        <select name="product_id" id="product_id" onchange="updateLinkUrl()"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                            <option value="">-- اختر منتجاً --</option>
                            @foreach($branchProducts as $product)
                                <option value="{{ $product->id }}" {{ old('product_id', $banner->link_url == '/products/'.$product->id ? $product->id : '') == $product->id ? 'selected' : '' }}>
                                    {{ $product->name }} (ID: {{ $product->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="category_select_wrapper" style="{{ $banner->link_type == 'category' ? '' : 'display:none;' }}">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اختر التصنيف <span class="text-rose-500">*</span></label>
                        <select name="category_id" id="category_id" onchange="updateLinkUrl()"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                            <option value="">-- اختر تصنيفاً --</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $banner->link_url == '/products?category_id='.$category->id ? $category->id : '') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رابط البنر</label>
                        <input type="text" name="link_url" id="link_url" value="{{ old('link_url', $banner->link_url) }}"
                               placeholder="سيتم تعبئته تلقائياً عند اختيار منتج أو تصنيف"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">فتح الرابط في <span class="text-rose-500">*</span></label>
                            <select name="link_target" required
                                    class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                                <option value="_self" {{ $banner->link_target == '_self' ? 'selected' : '' }}>نفس النافذة</option>
                                <option value="_blank" {{ $banner->link_target == '_blank' ? 'selected' : '' }}>نافذة جديدة</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">نص الزر</label>
                            <input type="text" name="button_text" value="{{ old('button_text', $banner->button_text) }}"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الترتيب</label>
                        <input type="number" name="position" value="{{ old('position', $banner->position) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- Submit --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-sync text-xs"></i>
                    <span>تحديث البانر</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleLinkFields() {
        const type = document.getElementById('link_type').value;
        document.getElementById('product_select_wrapper').style.display = type === 'product' ? '' : 'none';
        document.getElementById('category_select_wrapper').style.display = type === 'category' ? '' : 'none';
        document.getElementById('link_url').readOnly = (type === 'product' || type === 'category');
        updateLinkUrl();
    }

    function updateLinkUrl() {
        const type = document.getElementById('link_type').value;
        const linkUrl = document.getElementById('link_url');

        if (type === 'product') {
            const productId = document.getElementById('product_id').value;
            linkUrl.value = productId ? '/products/' + productId : '';
        } else if (type === 'category') {
            const categoryId = document.getElementById('category_id').value;
            linkUrl.value = categoryId ? '/products?category_id=' + categoryId : '';
        } else {
            linkUrl.value = '';
            linkUrl.readOnly = false;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        toggleLinkFields();
    });
</script>
@endpush
@endsection