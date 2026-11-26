{{-- resources/views/admin/advertising/packages/_table.blade.php --}}
@php
    $headers = ['الاسم', 'النوع', 'السعر', 'المدة', 'المشتريات', 'الإيرادات', 'الحالة', 'إجراءات'];
    $typeConfig = [
        'featured_products' => ['label' => 'منتجات', 'icon' => 'fa-box', 'color' => 'indigo'],
        'featured_store'    => ['label' => 'متجر', 'icon' => 'fa-store', 'color' => 'violet'],
        'banner'            => ['label' => 'بنر', 'icon' => 'fa-image', 'color' => 'amber'],
        'search_priority'   => ['label' => 'أولوية بحث', 'icon' => 'fa-search', 'color' => 'cyan'],
    ];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد باقات إعلانية مطابقة">
    @foreach($packages as $package)
        @php $type = $typeConfig[$package->type] ?? ['label' => $package->type, 'icon' => 'fa-circle', 'color' => 'slate']; @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            <td class="px-5 py-3.5">
                <a href="{{ route('admin.advertising.packages.show', $package) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm truncate">
                    {{ $package->name }}
                </a>
            </td>
            <td class="px-5 py-3.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $type['color'] }}-50 border border-{{ $type['color'] }}-200/60 text-{{ $type['color'] }}-700 rounded-full text-[11px] font-bold whitespace-nowrap">
                    <i class="fas {{ $type['icon'] }} text-[9px]"></i> <span>{{ $type['label'] }}</span>
                </span>
            </td>
            <td class="px-5 py-3.5 text-end">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 border border-emerald-200/60 rounded-lg font-bold text-emerald-700 tabular-nums text-sm">
                    {{ number_format($package->price, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                </span>
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="text-slate-700 font-bold tabular-nums text-sm">{{ $package->duration_days }} <span class="text-[10px] text-slate-500 font-normal">يوم</span></span>
            </td>
            <td class="px-5 py-3.5 text-center">
                <span class="inline-flex items-center justify-center min-w-[40px] px-2.5 py-1 bg-slate-50 border border-slate-200/70 rounded-lg font-bold text-slate-800 tabular-nums text-sm">
                    {{ number_format($package->purchases_count) }}
                </span>
            </td>
            <td class="px-5 py-3.5 text-end">
                <span class="font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($package->purchases_sum_amount ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($package->is_active)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> <span>نشط</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> <span>معطل</span>
                    </span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('admin.advertising.packages.edit', $package) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>

                    {{-- ✅ أزرار AJAX مُحصّنة عبر onclick و @js() --}}
                    <button type="button" 
                            onclick="event.preventDefault(); event.stopPropagation(); PackageActions.toggle({{ $package->id }}, @js(route('admin.advertising.packages.toggle', $package)))" 
                            title="تبديل الحالة" 
                            class="inline-flex items-center justify-center w-9 h-9 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-100 rounded-lg">
                        <i class="fas fa-power-off text-[10px]"></i>
                    </button>

                    <button type="button" 
                            onclick="event.preventDefault(); event.stopPropagation(); PackageActions.destroy({{ $package->id }}, @js(route('admin.advertising.packages.destroy', $package)))" 
                            title="حذف" 
                            class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($packages as $package)
            @php $type = $typeConfig[$package->type] ?? ['label' => $package->type, 'icon' => 'fa-circle', 'color' => 'slate']; @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($package->name) . '&background=6366f1&color=fff'"
                :title="$package->name" :subtitle="$type['label']"
                :status-color="$package->is_active ? 'emerald' : 'slate'" :status-label="$package->is_active ? 'نشط' : 'معطل'"
                :type-color="$type['color']" :type-label="$type['label']"
                :url="route('admin.advertising.packages.show', $package)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-emerald-50 rounded-lg p-2.5">
                        <p class="text-[9px] text-emerald-700 mb-0.5">السعر</p>
                        <p class="font-bold text-emerald-700 tabular-nums text-xs">{{ number_format($package->price, 2) }} <span class="text-[9px]">ر.س</span></p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[9px] text-slate-500 mb-0.5">المدة</p>
                        <p class="font-bold text-slate-800 tabular-nums text-xs">{{ $package->duration_days }} <span class="text-[9px]">يوم</span></p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[9px] text-slate-500 mb-0.5">المشتريات</p>
                        <p class="font-bold text-slate-800 tabular-nums text-xs">{{ number_format($package->purchases_count) }}</p>
                    </div>
                    <div class="bg-indigo-50 rounded-lg p-2.5">
                        <p class="text-[9px] text-indigo-700 mb-0.5">الإيرادات</p>
                        <p class="font-bold text-indigo-700 tabular-nums text-xs">{{ number_format($package->purchases_sum_amount ?? 0, 0) }} <span class="text-[9px]">ر.س</span></p>
                    </div>
                </div>

                <x-slot:actions>
                    <a href="{{ route('admin.advertising.packages.edit', $package) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button" 
                            onclick="event.preventDefault(); PackageActions.toggle({{ $package->id }}, @js(route('admin.advertising.packages.toggle', $package)))" 
                            class="inline-flex items-center justify-center w-11 h-11 bg-amber-50 text-amber-700 rounded-xl">
                        <i class="fas fa-power-off text-xs"></i>
                    </button>
                    <button type="button" 
                            onclick="event.preventDefault(); PackageActions.destroy({{ $package->id }}, @js(route('admin.advertising.packages.destroy', $package)))" 
                            class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

@if($packages->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
        {{ $packages->links() }}
    </div>
@endif