@php
    $headers = ['السبب', 'الفئة', 'الشحن المدفوع', 'أقصى أيام', 'المتطلبات', 'الحالة', 'إجراءات'];

    $categoryMap = [
        'defective' => ['label' => 'معيب', 'color' => 'rose'],
        'wrong_item' => ['label' => 'منتج خاطئ', 'color' => 'amber'],
        'not_as_described' => ['label' => 'لا يطابق الوصف', 'color' => 'orange'],
        'changed_mind' => ['label' => 'تغيير رأي', 'color' => 'slate'],
        'late_delivery' => ['label' => 'تأخر التسليم', 'color' => 'cyan'],
        'other' => ['label' => 'أخرى', 'color' => 'indigo'],
    ];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا توجد أسباب إرجاع مطابقة">
    @foreach($reasons as $reason)
        @php
            $cat = $categoryMap[$reason->category] ?? ['label' => $reason->category, 'color' => 'slate'];
        @endphp
        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
            
            {{-- السبب --}}
            <td class="px-4 py-3.5">
                <p class="font-bold text-slate-900 text-sm">{{ $reason->reason_ar }}</p>
                @if($reason->reason_en)
                    <p class="text-[10px] text-slate-500 font-mono mt-0.5" dir="ltr">{{ $reason->reason_en }}</p>
                @endif
            </td>

            {{-- الفئة --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-{{ $cat['color'] }}-50 text-{{ $cat['color'] }}-700 border border-{{ $cat['color'] }}-200/60">
                    {{ $cat['label'] }}
                </span>
            </td>

            {{-- الشحن --}}
            <td class="px-4 py-3.5 text-center text-xs text-slate-700">
                @if($reason->return_shipping_paid_by === 'branch') <span class="text-sky-600 font-bold">الفرع</span>
                @elseif($reason->return_shipping_paid_by === 'customer') <span class="text-amber-600 font-bold">العميل</span>
                @else <span class="text-indigo-600 font-bold">المنصة</span> @endif
            </td>

            {{-- أقصى أيام --}}
            <td class="px-4 py-3.5 text-center text-sm font-bold text-slate-800 tabular-nums">
                {{ $reason->max_days_from_delivery ? $reason->max_days_from_delivery . ' يوم' : '—' }}
            </td>

            {{-- المتطلبات --}}
            <td class="px-4 py-3.5 text-center">
                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                    @if($reason->requires_images)
                        <span class="inline-flex px-2 py-0.5 bg-sky-50 text-sky-700 text-[10px] font-bold rounded-md border border-sky-100" title="يتطلب صور"><i class="fas fa-image text-[9px]"></i> صور</span>
                    @endif
                    @if($reason->requires_inspection)
                        <span class="inline-flex px-2 py-0.5 bg-violet-50 text-violet-700 text-[10px] font-bold rounded-md border border-violet-100" title="يتطلب فحص"><i class="fas fa-search text-[9px]"></i> فحص</span>
                    @endif
                    @if($reason->refund_shipping)
                        <span class="inline-flex px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-md border border-emerald-100" title="استرداد الشحن"><i class="fas fa-truck text-[9px]"></i> شحن</span>
                    @endif
                    @if(!$reason->requires_images && !$reason->requires_inspection && !$reason->refund_shipping)
                        <span class="text-[10px] text-slate-400">—</span>
                    @endif
                </div>
            </td>

            {{-- الحالة --}}
            <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-{{ $reason->is_active ? 'emerald' : 'slate' }}-100 text-{{ $reason->is_active ? 'emerald' : 'slate' }}-700 rounded-full text-[10px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full bg-{{ $reason->is_active ? 'emerald' : 'slate' }}-500 {{ $reason->is_active ? 'animate-pulse' : '' }}"></span>
                    {{ $reason->is_active ? 'نشط' : 'معطل' }}
                </span>
            </td>

            {{-- إجراءات --}}
            <td class="px-4 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <button type="button" onclick='openEditModal(@json($reason))' title="تعديل" class="inline-flex items-center justify-center w-8 h-8 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-edit text-[10px]"></i>
                    </button>
                    <button type="button" onclick="event.preventDefault(); ReasonActions.toggle({{ $reason->id }}, @js(route('admin.returns.reasons.toggle', $reason)), this)" title="{{ $reason->is_active ? 'تعطيل' : 'تفعيل' }}" class="inline-flex items-center justify-center w-8 h-8 border rounded-lg active:scale-95 transition-all {{ $reason->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-100' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-100' }}">
                        <i class="fas fa-exchange-alt text-[10px]"></i>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($reasons as $reason)
            @php
                $cat = $categoryMap[$reason->category] ?? ['label' => $reason->category, 'color' => 'slate'];
            @endphp
            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($reason->reason_ar) . '&background=e0e7ff&color=4f46e5'"
                :title="$reason->reason_ar"
                :subtitle="$reason->reason_en ?: 'بدون ترجمة'"
                :status-color="$reason->is_active ? 'emerald' : 'slate'"
                :status-label="$reason->is_active ? 'نشط' : 'معطل'"
                :type-color="$cat['color']"
                :type-label="$cat['label']"
                :url="'#'"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/60">
                        <p class="text-[10px] text-slate-500 mb-0.5">أقصى أيام</p>
                        <p class="font-bold text-slate-800 text-xs">{{ $reason->max_days_from_delivery ? $reason->max_days_from_delivery . ' يوم' : '—' }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200/60">
                        <p class="text-[10px] text-slate-500 mb-0.5">تحمل الشحن</p>
                        <p class="font-bold text-slate-800 text-xs">
                            @if($reason->return_shipping_paid_by === 'branch') الفرع
                            @elseif($reason->return_shipping_paid_by === 'customer') العميل
                            @else المنصة @endif
                        </p>
                    </div>
                </div>
                <x-slot:actions>
                    <button type="button" onclick='openEditModal(@json($reason))' class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px] me-1"></i> تعديل
                    </button>
                    <button type="button" onclick="ReasonActions.toggle({{ $reason->id }}, @js(route('admin.returns.reasons.toggle', $reason)), this)" class="inline-flex items-center justify-center w-11 h-11 rounded-xl active:scale-95 transition-all {{ $reason->is_active ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                        <i class="fas fa-exchange-alt text-xs"></i>
                    </button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

<x-pagination :paginator="$reasons" />