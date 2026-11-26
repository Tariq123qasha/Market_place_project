@php
    $headers = ['اسم الخيار', 'طريقة العرض', 'القيم', 'إجراءات'];
    $typeLabels = [
        'dropdown' => ['label' => 'قائمة منسدلة', 'color' => 'amber'],
        'radio'    => ['label' => 'أزرار', 'color' => 'cyan'],
        'color'    => ['label' => 'ألوان', 'color' => 'rose'],
        'image'    => ['label' => 'صور', 'color' => 'violet'],
    ];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا توجد خيارات مضافة">
    @foreach($options as $opt)
        @php $t = $typeLabels[$opt->display_type] ?? ['label' => $opt->display_type, 'color' => 'slate']; @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors">
            <td class="px-5 py-3.5 font-bold text-slate-800 text-sm">{{ $opt->name }}</td>
            <td class="px-5 py-3.5">
                <span class="inline-flex px-2.5 py-1 bg-{{ $t['color'] }}-100 text-{{ $t['color'] }}-700 rounded-full text-[11px] font-bold">{{ $t['label'] }}</span>
            </td>
            <td class="px-5 py-3.5">
                <div class="flex flex-wrap gap-1.5">
                    @foreach($opt->values as $val)
                        <span class="inline-flex items-center gap-1.5 px-2 py-1 bg-slate-100 border border-slate-200 rounded-lg text-xs">
                            @if($opt->display_type === 'color')
                                <span class="w-3 h-3 rounded-full border border-slate-300" style="background-color: {{ $val->color_hex ?? '#ccc' }}"></span>
                            @endif
                            {{ $val->value }}
                        </span>
                    @endforeach
                </div>
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    {{-- ✅ زر العرض الجديد --}}
                    <a href="{{ route('admin.options.show', $opt->id) }}" class="w-8 h-8 inline-flex items-center justify-center bg-cyan-50 text-cyan-700 rounded-lg" title="عرض"><i class="fas fa-eye text-[10px]"></i></a>
                    <button type="button" onclick='editOption(@json($opt))' class="w-8 h-8 inline-flex items-center justify-center bg-indigo-50 text-indigo-700 rounded-lg" title="تعديل"><i class="fas fa-pen text-[10px]"></i></button>
                    <button type="button" onclick="event.preventDefault(); OptionActions.destroy({{ $opt->id }}, @js(route('admin.options.destroy', $opt->id)))" class="w-8 h-8 inline-flex items-center justify-center bg-rose-50 text-rose-700 rounded-lg" title="حذف"><i class="fas fa-trash text-[10px]"></i></button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($options as $opt)
            @php $t = $typeLabels[$opt->display_type] ?? ['label' => $opt->display_type, 'color' => 'slate']; @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($opt->name) . '&background=e0e7ff&color=4f46e5'"
                :title="$opt->name"
                :subtitle="'طريقة العرض: ' . $t['label']"
                type-color="$t['color']"
                type-label="$t['label']"
                status-color="slate"
                status-label="خيار"
                :url="route('admin.options.show', $opt->id)"
            >
                <div class="flex flex-wrap gap-1.5 mt-2">
                    @foreach($opt->values as $val)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 rounded text-[10px]">
                            @if($opt->display_type === 'color')
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $val->color_hex ?? '#ccc' }}"></span>
                            @endif
                            {{ $val->value }}
                        </span>
                    @endforeach
                </div>
                <x-slot:actions>
                    <a href="{{ route('admin.options.show', $opt->id) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl"><i class="fas fa-eye text-[10px] me-1"></i> عرض</a>
                    <button type="button" onclick='editOption(@json($opt))' class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl"><i class="fas fa-pen text-[10px] me-1"></i> تعديل</button>
                    <button type="button" onclick="OptionActions.destroy({{ $opt->id }}, @js(route('admin.options.destroy', $opt->id)))" class="w-11 h-11 inline-flex items-center justify-center bg-rose-50 text-rose-700 rounded-xl"><i class="fas fa-trash text-xs"></i></button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

<x-pagination :paginator="$options" />