@php
    $headers = ['الشعار', 'الاسم', 'المنتجات', 'التمييز', 'الحالة', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد علامات تجارية مطابقة">
    @foreach($brands as $brand)
        <tr class="group hover:bg-pink-50/30 transition-colors duration-200">
            <td class="px-5 py-3.5">
                @if($brand->logo_url)
                    <div class="w-14 h-14 rounded-xl bg-white border border-slate-200/70 p-1.5 shadow-sm overflow-hidden">
                        <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($brand->name) }}&background=fdf2f8&color=db2777';">
                    </div>
                @else
                    <div class="w-14 h-14 rounded-xl bg-slate-100 flex items-center justify-center border border-slate-200/70">
                        <i class="fas fa-tag text-slate-400"></i>
                    </div>
                @endif
            </td>
            <td class="px-5 py-3.5">
                <p class="font-bold text-slate-900 text-sm">{{ $brand->name }}</p>
                @if($brand->website)
                    <a href="{{ $brand->website }}" target="_blank" class="text-[11px] text-pink-600 inline-flex items-center gap-1 mt-0.5" dir="ltr"><i class="fas fa-external-link-alt text-[10px]"></i> {{ parse_url($brand->website, PHP_URL_HOST) }}</a>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 border border-indigo-200/60 text-indigo-700 rounded-full text-[11px] font-bold tabular-nums">
                    <i class="fas fa-box text-[9px]"></i> {{ $brand->products_count ?? 0 }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($brand->is_featured)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold">
                        <i class="fas fa-crown text-[9px]"></i> مميزة
                    </span>
                @else
                    <span class="text-slate-400 text-xs">—</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($brand->is_active)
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
                    <a href="{{ route('admin.brands.show', $brand) }}" class="inline-flex items-center justify-center w-9 h-9 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-100 rounded-lg" title="عرض">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    <a href="{{ route('admin.brands.edit', $brand) }}" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg" title="تعديل">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    <button type="button" onclick="event.preventDefault(); BrandActions.destroy({{ $brand->id }}, @js(route('admin.brands.destroy', $brand)), @js($brand->name))" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg" title="حذف">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($brands as $brand)
            <x-mobile-card
                :image="$brand->logo_url ?: 'https://ui-avatars.com/api/?name=' . urlencode($brand->name) . '&background=fdf2f8&color=db2777'"
                :title="$brand->name"
                :subtitle="$brand->website ? parse_url($brand->website, PHP_URL_HOST) : 'لا يوجد موقع'"
                :status-color="$brand->is_active ? 'emerald' : 'rose'"
                :status-label="$brand->is_active ? 'نشط' : 'غير نشط'"
                :type-color="$brand->is_featured ? 'amber' : 'slate'"
                :type-label="$brand->is_featured ? 'مميزة' : 'عادية'"
                :url="route('admin.brands.show', $brand)"
            >
                <div class="bg-slate-50 rounded-lg p-2.5 mt-1 flex items-center justify-between">
                    <span class="text-[10px] text-slate-500">المنتجات</span>
                    <span class="font-bold text-slate-800 text-xs">{{ $brand->products_count ?? 0 }}</span>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.brands.show', $brand) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px]"></i> عرض
                    </a>
                    <a href="{{ route('admin.brands.edit', $brand) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button" onclick="BrandActions.destroy({{ $brand->id }}, @js(route('admin.brands.destroy', $brand)), @js($brand->name))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

@if($brands->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">{{ $brands->links() }}</div>
@endif