{{-- resources/views/admin/categories/_table.blade.php --}}
@php
    $headers = ['التصنيف', 'الرابط', 'المنتجات', 'الحالة', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد تصنيفات مطابقة">
    @foreach($categories as $category)
        
        {{-- ═══ التصنيف الأب (Parent Row) ═══ --}}
        <tr class="group hover:bg-indigo-50/30 transition-colors duration-200 bg-white">
            <td class="px-5 py-3.5">
                <div class="flex items-center gap-3">
                    @if($category->image_url)
                        <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-10 h-10 rounded-lg object-cover ring-1 ring-slate-200">
                    @else
                        <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                            <i class="fas fa-folder text-indigo-500 text-sm"></i>
                        </div>
                    @endif
                    <span class="font-bold text-slate-900 text-sm">{{ $category->name }}</span>
                </div>
            </td>
            <td class="px-5 py-3.5">
                <span class="text-xs text-slate-500 font-mono" dir="ltr">{{ $category->slug }}</span>
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-50 border border-slate-200 text-slate-700 rounded-full text-[11px] font-bold">
                    <i class="fas fa-box text-[9px]"></i> {{ $category->products_count ?? 0 }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($category->is_active)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> غير نشط
                    </span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    {{-- عرض --}}
                    <a href="{{ route('admin.categories.show', $category) }}" title="عرض" class="inline-flex items-center justify-center w-9 h-9 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    {{-- الخصائص --}}
                    <a href="{{ route('admin.categories.attributes', $category) }}" title="الخصائص" class="inline-flex items-center justify-center w-9 h-9 bg-violet-50 hover:bg-violet-100 text-violet-700 border border-violet-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-list text-[10px]"></i>
                    </a>
                    {{-- تعديل --}}
                    <a href="{{ route('admin.categories.edit', $category) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    {{-- حذف AJAX --}}
                    <button type="button" onclick="event.preventDefault(); CategoryActions.destroy({{ $category->id }}, @js(route('admin.categories.destroy', $category)), @js($category->name))" title="حذف" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>

        {{-- ═══ التصنيفات الفرعية (Children Rows) ═══ --}}
        @foreach($category->children as $child)
            <tr class="group hover:bg-slate-50/70 transition-colors duration-200 bg-slate-50/30">
                <td class="px-5 py-3">
                    <div class="flex items-center gap-3 ps-10 relative">
                        {{-- خط الشجرة --}}
                        <div class="absolute start-4 top-0 bottom-0 w-px bg-slate-300"></div>
                        <div class="absolute start-4 top-1/2 w-4 h-px bg-slate-300"></div>
                        
                        @if($child->image_url)
                            <img src="{{ $child->image_url }}" alt="{{ $child->name }}" class="w-8 h-8 rounded-md object-cover ring-1 ring-slate-200">
                        @else
                            <div class="w-8 h-8 rounded-md bg-slate-100 flex items-center justify-center shrink-0">
                                <i class="fas fa-folder text-slate-400 text-xs"></i>
                            </div>
                        @endif
                        <span class="font-bold text-slate-700 text-xs">{{ $child->name }}</span>
                    </div>
                </td>
                <td class="px-5 py-3">
                    <span class="text-[11px] text-slate-400 font-mono" dir="ltr">{{ $child->slug }}</span>
                </td>
                <td class="px-5 py-3 text-center">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-white border border-slate-200 text-slate-600 rounded-full text-[10px] font-bold">
                        {{ $child->products_count ?? 0 }}
                    </span>
                </td>
                <td class="px-5 py-3 text-center">
                    @if($child->is_active)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-600 rounded-full text-[10px] font-bold">نشط</span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-50 text-rose-600 rounded-full text-[10px] font-bold">غير نشط</span>
                    @endif
                </td>
                <td class="px-5 py-3 text-end">
                    <div class="inline-flex items-center gap-1.5">
                        {{-- عرض --}}
                        <a href="{{ route('admin.categories.show', $child) }}" title="عرض" class="inline-flex items-center justify-center w-8 h-8 bg-white hover:bg-cyan-50 text-cyan-600 border border-slate-200 rounded-lg active:scale-95 transition-all">
                            <i class="fas fa-eye text-[9px]"></i>
                        </a>
                        {{-- تعديل --}}
                        <a href="{{ route('admin.categories.edit', $child) }}" title="تعديل" class="inline-flex items-center justify-center w-8 h-8 bg-white hover:bg-indigo-50 text-indigo-600 border border-slate-200 rounded-lg active:scale-95 transition-all">
                            <i class="fas fa-edit text-[9px]"></i>
                        </a>
                        {{-- حذف AJAX --}}
                        <button type="button" onclick="event.preventDefault(); CategoryActions.destroy({{ $child->id }}, @js(route('admin.categories.destroy', $child)), @js($child->name))" title="حذف" class="inline-flex items-center justify-center w-8 h-8 bg-white hover:bg-rose-50 text-rose-600 border border-slate-200 rounded-lg active:scale-95 transition-all">
                            <i class="fas fa-trash text-[9px]"></i>
                        </button>
                    </div>
                </td>
            </tr>
        @endforeach

    @endforeach

    {{-- ═══ Mobile Cards ═══ --}}
    <x-slot:mobile>
        @foreach($categories as $category)
            <div class="border-b border-slate-100 last:border-0">
                
                {{-- Parent Mobile Card --}}
                <x-mobile-card
                    :image="$category->image_url ?: 'https://ui-avatars.com/api/?name=' . urlencode($category->name) . '&background=e0e7ff&color=4f46e5'"
                    :title="$category->name"
                    :subtitle="$category->slug"
                    :status-color="$category->is_active ? 'emerald' : 'rose'"
                    :status-label="$category->is_active ? 'نشط' : 'غير نشط'"
                    type-color="indigo"
                    type-label="رئيسي"
                    :url="route('admin.categories.show', $category)"
                >
                    <div class="bg-slate-50 rounded-lg p-2.5 mt-1 flex items-center justify-between">
                        <span class="text-[10px] text-slate-500">المنتجات</span>
                        <span class="font-bold text-slate-800 text-xs">{{ $category->products_count ?? 0 }}</span>
                    </div>
                    
                    <x-slot:actions>
                        <a href="{{ route('admin.categories.show', $category) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-eye text-[10px]"></i> عرض
                        </a>
                        <a href="{{ route('admin.categories.edit', $category) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px]"></i> تعديل
                        </a>
                        <button type="button" onclick="CategoryActions.destroy({{ $category->id }}, @js(route('admin.categories.destroy', $category)), @js($category->name))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </x-slot:actions>
                </x-mobile-card>

                {{-- Children Mobile Cards --}}
                @foreach($category->children as $child)
                    <div class="ps-6 pe-4 py-3 bg-slate-50/50 border-t border-slate-100">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-1.5 h-1.5 rounded-full bg-indigo-300 shrink-0"></div>
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-700 text-xs truncate block">{{ $child->name }}</span>
                                    <span class="text-[9px] text-slate-400">{{ $child->products_count ?? 0 }} منتجات</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <a href="{{ route('admin.categories.show', $child) }}" class="w-8 h-8 inline-flex items-center justify-center bg-white hover:bg-cyan-50 border border-slate-200 text-cyan-600 rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-eye text-[10px]"></i>
                                </a>
                                <a href="{{ route('admin.categories.edit', $child) }}" class="w-8 h-8 inline-flex items-center justify-center bg-white hover:bg-indigo-50 border border-slate-200 text-indigo-600 rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-edit text-[10px]"></i>
                                </a>
                                <button type="button" onclick="CategoryActions.destroy({{ $child->id }}, @js(route('admin.categories.destroy', $child)), @js($child->name))" class="w-8 h-8 inline-flex items-center justify-center bg-white hover:bg-rose-50 border border-slate-200 text-rose-600 rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-trash text-[10px]"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

{{-- ═══ Pagination ═══ --}}
@if($categories->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
        {{ $categories->links() }}
    </div>
@endif