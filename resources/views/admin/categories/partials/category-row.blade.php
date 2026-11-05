<tr class="flex flex-col lg:table-row border-b border-slate-100 hover:bg-indigo-50/20 transition-colors duration-200 group">
    
    {{-- التصنيف والصورة --}}
    <td class="p-4 lg:px-5 lg:py-3.5 flex-1 lg:table-cell">
        <div class="flex items-center gap-3" style="padding-inline-start: {{ $depth * 24 }}px">
            @if($depth > 0)
                <span class="text-slate-300 font-mono select-none text-xs">└─</span>
            @endif

            {{-- ✅ صورة التصنيف --}}
            <div class="relative shrink-0 w-11 h-11 rounded-xl bg-white border border-slate-200/70 p-1 shadow-sm overflow-hidden group-hover:scale-105 transition-transform">
                @if($category->image_url)
                    <img src="{{ $category->image_url }}"
                         alt="{{ $category->name }}"
                         class="w-full h-full object-cover rounded-lg"
                         decoding="async"
                         fetchpriority="high"
                         onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg\'><i class=\'fas fa-image text-slate-400 text-sm\'></i></div>';">
                @else
                    <div class="w-full h-full rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center">
                        <i class="fas fa-folder text-slate-400 text-sm"></i>
                    </div>
                @endif
            </div>

            <div class="min-w-0">
                <p class="font-bold text-slate-900 text-sm truncate">{{ $category->name }}</p>
                @if($depth > 0)
                    <span class="inline-flex items-center mt-1 text-[10px] text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md font-bold">
                        فرعي - مستوى {{ $depth }}
                    </span>
                @endif
            </div>
        </div>
    </td>

    {{-- الرابط --}}
    <td class="p-4 lg:px-5 lg:py-3.5 lg:table-cell border-t lg:border-t-0 border-slate-50 flex justify-between items-center lg:justify-start">
        <span class="lg:hidden text-[11px] text-slate-500 font-bold">الرابط</span>
        <code class="text-xs text-slate-600 bg-slate-100 border border-slate-200/60 px-2.5 py-1 rounded-lg font-mono" dir="ltr">{{ $category->slug }}</code>
    </td>

    {{-- المنتجات --}}
    <td class="p-4 lg:px-5 lg:py-3.5 lg:table-cell border-t lg:border-t-0 border-slate-50 flex justify-between items-center lg:justify-start">
        <span class="lg:hidden text-[11px] text-slate-500 font-bold">المنتجات</span>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-50 border border-indigo-200/60 text-indigo-700 rounded-full text-xs font-bold tabular-nums">
            <i class="fas fa-box text-[10px]"></i>
            {{ $category->products_count ?? 0 }}
        </span>
    </td>

    {{-- الحالة --}}
    <td class="p-4 lg:px-5 lg:py-3.5 lg:table-cell border-t lg:border-t-0 border-slate-50 flex justify-between items-center lg:justify-start">
        <span class="lg:hidden text-[11px] text-slate-500 font-bold">الحالة</span>
        @if($category->is_active)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                نشط
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold">
                <span class="w-1.5 h-1.5 bg-rose-500 rounded-full"></span>
                غير نشط
            </span>
        @endif
    </td>

    {{-- الإجراءات --}}
    <td class="p-4 lg:px-5 lg:py-3.5 lg:table-cell border-t lg:border-t-0 border-slate-50 lg:text-end">
        <div class="flex flex-wrap items-center lg:justify-end gap-2">
            <a href="{{ route('admin.categories.edit', $category) }}"
               class="group/btn flex-1 lg:flex-none inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-xl active:scale-95 transition-all"
               title="تعديل التصنيف">
                <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                تعديل
            </a>
            <a href="{{ route('admin.categories.attributes', $category) }}"
               class="group/btn flex-1 lg:flex-none inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 py-2 bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-100 hover:border-teal-200 font-bold text-xs rounded-xl active:scale-95 transition-all"
               title="خصائص التصنيف">
                <i class="fas fa-cubes text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                الخصائص
            </a>
            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="flex-1 lg:flex-none inline-flex"
                  onsubmit="return confirm('هل أنت متأكد من حذف التصنيف «{{ $category->name }}»؟\nسيتم نقل المنتجات إلى التصنيف الأب.')">
                @csrf @method('DELETE')
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 font-bold text-xs rounded-xl active:scale-95 transition-all"
                        title="حذف">
                    <i class="fas fa-trash text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                    حذف
                </button>
            </form>
        </div>
    </td>
</tr>

{{-- ✅ الشجرة العودية --}}
@foreach($category->children as $child)
    @include('admin.categories.partials.category-row', ['category' => $child, 'depth' => $depth + 1])
@endforeach