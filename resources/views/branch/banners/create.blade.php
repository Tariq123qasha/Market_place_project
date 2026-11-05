@extends('layouts.app')

@section('title', 'إنشاء بانر من الباقة')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-image text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إنشاء بانر إعلاني</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-box text-[9px]"></i>
                            <span>الباقة: <strong class="text-white">{{ $purchase->package->name }}</strong></span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums">تنتهي {{ $purchase->expires_at->format('Y-m-d') }}</span>
                        </p>
                        @if($maxBanners !== null)
                        <p class="text-[10px] sm:text-xs text-amber-200 mt-1 font-bold tabular-nums">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            البانرات المستخدمة: {{ $createdBanners }} من {{ $maxBanners }}
                        </p>
                        @endif
                    </div>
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

        <form action="{{ route('branch.banners.store') }}" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-3xl mx-auto w-full">
            @csrf
            <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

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
                        <input type="text" name="title" value="{{ old('title') }}" required
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">العنوان الفرعي</label>
                        <input type="text" name="subtitle" value="{{ old('subtitle') }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الوصف</label>
                        <textarea name="description" rows="3"
                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('description') }}</textarea>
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
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">صورة الديسكتوب <span class="text-slate-400 font-normal">(اختياري)</span></label>
                        <input type="file" name="image_desktop" accept="image/*"
                               class="w-full text-sm file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all cursor-pointer">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">صورة الموبايل <span class="text-slate-400 font-normal">(اختياري)</span></label>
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
                                <option value="{{ $placement }}">{{ $placement }}</option>
                            @endforeach
                        </select>
                        @if(count($allowedPlacements) === 1)
                            <p class="text-[11px] text-slate-500 mt-1.5 font-bold">
                                <i class="fas fa-lock text-[9px]"></i> باقتك تسمح بهذا الموضع فقط
                            </p>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الحجم <span class="text-rose-500">*</span></label>
                        <select name="size" required
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-50 outline-none transition-all">
                            @foreach($allowedSizes as $size)
                                <option value="{{ $size }}">{{ $size }}</option>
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
                            <option value="internal" {{ old('link_type') == 'internal' ? 'selected' : '' }}>داخلي</option>
                            <option value="external" {{ old('link_type') == 'external' ? 'selected' : '' }}>خارجي</option>
                            <option value="product" {{ old('link_type') == 'product' ? 'selected' : '' }}>منتج</option>
                            <option value="category" {{ old('link_type') == 'category' ? 'selected' : '' }}>تصنيف</option>
                            <option value="promotion" {{ old('link_type') == 'promotion' ? 'selected' : '' }}>عرض</option>
                        </select>
                    </div>

                    <div id="product_select_wrapper" style="{{ old('link_type') == 'product' ? '' : 'display:none;' }}">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اختر المنتج <span class="text-rose-500">*</span></label>
                        <select name="product_id" id="product_id" onchange="updateLinkUrl()"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                            <option value="">-- اختر منتجاً --</option>
                            @foreach($branchProducts as $product)
                                <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
                                    {{ $product->name }} (ID: {{ $product->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="category_select_wrapper" style="{{ old('link_type') == 'category' ? '' : 'display:none;' }}">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اختر التصنيف <span class="text-rose-500">*</span></label>
                        <select name="category_id" id="category_id" onchange="updateLinkUrl()"
                                class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                            <option value="">-- اختر تصنيفاً --</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رابط البنر</label>
                        <input type="text" name="link_url" id="link_url" value="{{ old('link_url') }}"
                               placeholder="سيتم تعبئته تلقائياً عند اختيار منتج أو تصنيف"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">فتح الرابط في <span class="text-rose-500">*</span></label>
                            <select name="link_target" required
                                    class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                                <option value="_self" {{ old('link_target') == '_self' ? 'selected' : '' }}>نفس النافذة</option>
                                <option value="_blank" {{ old('link_target') == '_blank' ? 'selected' : '' }}>نافذة جديدة</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">نص الزر</label>
                            <input type="text" name="button_text" value="{{ old('button_text') }}"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الترتيب</label>
                        <input type="number" name="position" value="{{ old('position', 0) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white focus:ring-4 focus:ring-emerald-50 outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- Submit --}}
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-check-circle text-xs"></i>
                    <span>إنشاء البانر</span>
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