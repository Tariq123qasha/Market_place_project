@php
    $headers = ['الاسم', 'النوع', 'القيم', 'قابلة للتصفية', 'الحالة', 'إجراءات'];
    $typeLabels = [
        'text' => ['label' => 'نص', 'icon' => 'fa-font', 'color' => 'slate'],
        'number' => ['label' => 'رقم', 'icon' => 'fa-hashtag', 'color' => 'blue'],
        'boolean' => ['label' => 'نعم/لا', 'icon' => 'fa-toggle-on', 'color' => 'violet'],
        'select' => ['label' => 'قائمة منسدلة', 'icon' => 'fa-list', 'color' => 'indigo'],
        'multi_select' => ['label' => 'متعدد الاختيار', 'icon' => 'fa-list-check', 'color' => 'cyan'],
        'color' => ['label' => 'لون', 'icon' => 'fa-palette', 'color' => 'amber'],
        'image' => ['label' => 'صورة', 'icon' => 'fa-image', 'color' => 'emerald'],
        'date' => ['label' => 'تاريخ', 'icon' => 'fa-calendar', 'color' => 'orange'],
    ];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد خصائص مطابقة">
    @foreach($attributes as $attribute)
        @php
            $type = $typeLabels[$attribute->type] ?? ['label' => $attribute->type, 'icon' => 'fa-circle', 'color' => 'slate'];
            $valuesText = $attribute->values->pluck('value')->join('، ');
        @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            <td class="px-5 py-3.5">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                        <i class="fas fa-tag text-indigo-600 text-xs"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-sm truncate">{{ $attribute->name }}</span>
                </div>
            </td>
            <td class="px-5 py-3.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-{{ $type['color'] }}-50 border border-{{ $type['color'] }}-200/60 text-{{ $type['color'] }}-700 rounded-full text-[11px] font-bold">
                    <i class="fas {{ $type['icon'] }} text-[9px]"></i> {{ $type['label'] }}
                </span>
            </td>
            <td class="px-5 py-3.5">
                @if($valuesText)
                    <span class="text-[11px] text-slate-700 truncate block max-w-[220px]" title="{{ $valuesText }}">{{ $valuesText }}</span>
                @else
                    <span class="text-[10px] text-slate-400 italic">— لا توجد قيم —</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($attribute->is_filterable)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                        <i class="fas fa-check text-[9px]"></i> نعم
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold">
                        <i class="fas fa-times text-[9px]"></i> لا
                    </span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-center">
                @if($attribute->is_active)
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
                    <a href="{{ route('admin.attributes.show', $attribute) }}" class="inline-flex items-center justify-center w-9 h-9 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-100 rounded-lg" title="عرض">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>
                    <a href="{{ route('admin.attributes.edit', $attribute) }}" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-lg" title="تعديل">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>
                    <button type="button" onclick="event.preventDefault(); AttributeActions.destroy({{ $attribute->id }}, @js(route('admin.attributes.destroy', $attribute)))" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg" title="حذف">
                        <i class="fas fa-trash text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($attributes as $attribute)
            @php
                $type = $typeLabels[$attribute->type] ?? ['label' => $attribute->type, 'icon' => 'fa-circle', 'color' => 'slate'];
                $valuesText = $attribute->values->pluck('value')->join('، ');
            @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($attribute->name) . '&background=6366f1&color=fff'"
                :title="$attribute->name"
                :subtitle="$type['label']"
                :status-color="$attribute->is_active ? 'emerald' : 'rose'"
                :status-label="$attribute->is_active ? 'نشط' : 'غير نشط'"
                :type-color="$type['color']"
                :type-label="$type['label']"
                :url="route('admin.attributes.show', $attribute)"
            >
                <div class="bg-slate-50 rounded-lg p-2.5 mt-1">
                    <p class="text-[10px] text-slate-500 mb-0.5">القيم</p>
                    <p class="text-[11px] text-slate-700 truncate">{{ $valuesText ?: 'لا توجد قيم' }}</p>
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.attributes.show', $attribute) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px]"></i> عرض
                    </a>
                    <a href="{{ route('admin.attributes.edit', $attribute) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px]"></i> تعديل
                    </a>
                    <button type="button" onclick="AttributeActions.destroy({{ $attribute->id }}, @js(route('admin.attributes.destroy', $attribute)))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

@if($attributes->hasPages())
    <div class="pagination-container p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">{{ $attributes->links() }}</div>
@endif