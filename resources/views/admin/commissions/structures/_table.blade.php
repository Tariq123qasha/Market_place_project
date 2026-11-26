@php
    $headers = ['الاسم', 'النطاق', 'النوع', 'القيمة', 'الأولوية', 'الحالة', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد هياكل عمولات مطابقة">
    @foreach($structures as $structure)
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            <td class="px-5 py-3.5 font-bold text-slate-900 text-sm">
                {{ $structure->name }}
            </td>
            <td class="px-5 py-3.5">
                @switch($structure->scope_type)
                    @case('platform') <span class="inline-flex items-center px-2 py-1 rounded-md bg-slate-100 text-slate-700 text-[11px] font-bold">عام</span> @break
                    @case('category') <span class="inline-flex items-center px-2 py-1 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-200/50 text-[11px] font-bold">تصنيف</span> @break
                    @case('branch') <span class="inline-flex items-center px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/50 text-[11px] font-bold">فرع</span> @break
                    @case('product') <span class="inline-flex items-center px-2 py-1 rounded-md bg-violet-50 text-violet-700 border border-violet-200/50 text-[11px] font-bold">منتج</span> @break
                @endswitch
            </td>
            <td class="px-5 py-3.5 text-xs text-slate-700 font-medium">
                @switch($structure->type)
                    @case('percentage') نسبة مئوية @break
                    @case('fixed') مبلغ ثابت @break
                    @case('mixed') مختلط @break
                    @case('tiered') متدرج @break
                @endswitch
            </td>
            <td class="px-5 py-3.5 text-sm font-bold text-slate-900">
                @if($structure->type === 'percentage')
                    <span class="text-indigo-600">{{ $structure->percentage_rate }}%</span>
                @elseif($structure->type === 'fixed')
                    <span class="text-emerald-600">{{ number_format($structure->fixed_amount, 2) }} ر.س</span>
                @elseif($structure->type === 'mixed')
                    <span class="text-amber-600">{{ $structure->percentage_rate }}% + {{ number_format($structure->fixed_amount, 2) }} ر.س</span>
                @else
                    <span class="text-cyan-600">مُتدرج (شرائح)</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center tabular-nums text-sm text-slate-600">{{ $structure->priority }}</td>
            <td class="px-5 py-3.5 text-center">
                @if($structure->is_active)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> نشط</span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('admin.commissions.structures.edit', $structure) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    <button type="button" onclick="event.preventDefault(); CommissionStructureActions.destroy({{ $structure->id }}, @js(route('admin.commissions.structures.destroy', $structure)))" title="حذف" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($structures as $structure)
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($structure->name) . '&background=e0e7ff&color=4f46e5'"
                :title="$structure->name"
                :subtitle="ucfirst($structure->scope_type)"
                :status-color="$structure->is_active ? 'emerald' : 'slate'"
                :status-label="$structure->is_active ? 'نشط' : 'معطل'"
                type-color="indigo"
                type-label="هيكل عمولة"
                :url="route('admin.commissions.structures.edit', $structure)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">القيمة</p>
                        <p class="font-bold text-slate-800 text-xs">
                            @if($structure->type === 'percentage') {{ $structure->percentage_rate }}%
                            @elseif($structure->type === 'fixed') {{ number_format($structure->fixed_amount, 2) }} ر.س
                            @elseif($structure->type === 'mixed') {{ $structure->percentage_rate }}% + {{ number_format($structure->fixed_amount, 2) }}
                            @else متدرج @endif
                        </p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الأولوية</p>
                        <p class="font-bold text-slate-800 text-xs">{{ $structure->priority }}</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.commissions.structures.edit', $structure) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button" onclick="CommissionStructureActions.destroy({{ $structure->id }}, @js(route('admin.commissions.structures.destroy', $structure)))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

@if($structures->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">{{ $structures->links() }}</div>
@endif@php
    $headers = ['الاسم', 'النطاق', 'النوع', 'القيمة', 'الأولوية', 'الحالة', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد هياكل عمولات مطابقة">
    @foreach($structures as $structure)
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            <td class="px-5 py-3.5 font-bold text-slate-900 text-sm">
                {{ $structure->name }}
            </td>
            <td class="px-5 py-3.5">
                @switch($structure->scope_type)
                    @case('platform') <span class="inline-flex items-center px-2 py-1 rounded-md bg-slate-100 text-slate-700 text-[11px] font-bold">عام</span> @break
                    @case('category') <span class="inline-flex items-center px-2 py-1 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-200/50 text-[11px] font-bold">تصنيف</span> @break
                    @case('branch') <span class="inline-flex items-center px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/50 text-[11px] font-bold">فرع</span> @break
                    @case('product') <span class="inline-flex items-center px-2 py-1 rounded-md bg-violet-50 text-violet-700 border border-violet-200/50 text-[11px] font-bold">منتج</span> @break
                @endswitch
            </td>
            <td class="px-5 py-3.5 text-xs text-slate-700 font-medium">
                @switch($structure->type)
                    @case('percentage') نسبة مئوية @break
                    @case('fixed') مبلغ ثابت @break
                    @case('mixed') مختلط @break
                    @case('tiered') متدرج @break
                @endswitch
            </td>
            <td class="px-5 py-3.5 text-sm font-bold text-slate-900">
                @if($structure->type === 'percentage')
                    <span class="text-indigo-600">{{ $structure->percentage_rate }}%</span>
                @elseif($structure->type === 'fixed')
                    <span class="text-emerald-600">{{ number_format($structure->fixed_amount, 2) }} ر.س</span>
                @elseif($structure->type === 'mixed')
                    <span class="text-amber-600">{{ $structure->percentage_rate }}% + {{ number_format($structure->fixed_amount, 2) }} ر.س</span>
                @else
                    <span class="text-cyan-600">مُتدرج (شرائح)</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center tabular-nums text-sm text-slate-600">{{ $structure->priority }}</td>
            <td class="px-5 py-3.5 text-center">
                @if($structure->is_active)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> نشط</span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('admin.commissions.structures.edit', $structure) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    <button type="button" onclick="event.preventDefault(); CommissionStructureActions.destroy({{ $structure->id }}, @js(route('admin.commissions.structures.destroy', $structure)))" title="حذف" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($structures as $structure)
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($structure->name) . '&background=e0e7ff&color=4f46e5'"
                :title="$structure->name"
                :subtitle="ucfirst($structure->scope_type)"
                :status-color="$structure->is_active ? 'emerald' : 'slate'"
                :status-label="$structure->is_active ? 'نشط' : 'معطل'"
                type-color="indigo"
                type-label="هيكل عمولة"
                :url="route('admin.commissions.structures.edit', $structure)"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">القيمة</p>
                        <p class="font-bold text-slate-800 text-xs">
                            @if($structure->type === 'percentage') {{ $structure->percentage_rate }}%
                            @elseif($structure->type === 'fixed') {{ number_format($structure->fixed_amount, 2) }} ر.س
                            @elseif($structure->type === 'mixed') {{ $structure->percentage_rate }}% + {{ number_format($structure->fixed_amount, 2) }}
                            @else متدرج @endif
                        </p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الأولوية</p>
                        <p class="font-bold text-slate-800 text-xs">{{ $structure->priority }}</p>
                    </div>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.commissions.structures.edit', $structure) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button" onclick="CommissionStructureActions.destroy({{ $structure->id }}, @js(route('admin.commissions.structures.destroy', $structure)))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

@if($structures->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">{{ $structures->links() }}</div>
@endif