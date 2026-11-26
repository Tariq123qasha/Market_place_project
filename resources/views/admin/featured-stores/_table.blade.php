@php
    $headers = ['المتجر', 'الفرع', 'الشارة', 'البداية', 'النهاية', 'الترتيب', 'الحالة', 'إجراءات'];
@endphp

<x-desktop-table :headers="$headers" loading-state="loadingTable" empty-message="لا توجد متاجر مميزة">
    @foreach($featured as $item)
        <tr class="group hover:bg-indigo-50/30 transition-colors duration-200">
            <td class="px-5 py-3.5">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-12 h-12 rounded-xl bg-white border border-slate-200/70 p-1 shadow-sm shrink-0 overflow-hidden">
                        @if($item->store->logo_url)
                            <img src="{{ $item->store->logo_url }}" class="w-full h-full object-cover rounded-lg" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($item->store->name) }}&background=e0e7ff&color=4f46e5';">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-slate-100 rounded-lg text-slate-400">
                                <i class="fas fa-store"></i>
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 text-sm truncate max-w-[180px]">{{ $item->store->name }}</p>
                        <p class="text-[10px] text-slate-500 font-mono mt-0.5">#{{ $item->store_id }}</p>
                    </div>
                </div>
            </td>
            <td class="px-5 py-3.5">
                <p class="text-sm font-bold text-slate-800 truncate max-w-[150px]">{{ $item->branch->user->full_name ?? '—' }}</p>
            </td>
            <td class="px-5 py-3.5 text-center text-sm text-slate-700">{{ $item->featured_label ?? '—' }}</td>
            <td class="px-5 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $item->starts_at ? $item->starts_at->format('Y-m-d') : 'فوري' }}</td>
            <td class="px-5 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $item->expires_at ? $item->expires_at->format('Y-m-d') : 'بدون' }}</td>
            <td class="px-5 py-3.5 text-center font-bold text-slate-700 tabular-nums">{{ $item->position }}</td>
            <td class="px-5 py-3.5 text-center">
                @if($item->is_active)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> نشط</span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> معطل</span>
                @endif
            </td>
            <td class="px-5 py-3.5 text-end">
                <div class="inline-flex items-center gap-1.5">
                    <button type="button" onclick="openEditModal({{ $item->id }})" class="inline-flex items-center justify-center w-8 h-8 bg-indigo-50 text-indigo-700 rounded-lg" title="تعديل"><i class="fas fa-edit text-[10px]"></i></button>
                    <button type="button" onclick="event.preventDefault(); FeaturedStoreActions.destroy({{ $item->id }}, @js(route('admin.featured-stores.destroy', $item)))" class="inline-flex items-center justify-center w-8 h-8 bg-rose-50 text-rose-700 rounded-lg" title="إلغاء التمييز"><i class="fas fa-trash text-[10px]"></i></button>
                </div>
            </td>
        </tr>
    @endforeach

    <x-slot:mobile>
        @foreach($featured as $item)
            <x-mobile-card
                :image="$item->store->logo_url ?: 'https://ui-avatars.com/api/?name=' . urlencode($item->store->name) . '&background=e0e7ff&color=4f46e5'"
                :title="$item->store->name"
                :subtitle="'#'.$item->store_id"
                :status-color="$item->is_active ? 'emerald' : 'rose'"
                :status-label="$item->is_active ? 'نشط' : 'معطل'"
                type-color="indigo"
                type-label="متجر مميز"
                :url="'#'"
            >
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الفرع</p>
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $item->branch->user->full_name ?? '—' }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">الشارة / الترتيب</p>
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $item->featured_label ?? '—' }} / {{ $item->position }}</p>
                    </div>
                    <div class="col-span-2 bg-indigo-50/50 rounded-lg p-2 border border-indigo-100 text-[10px] text-indigo-700 flex items-center justify-between">
                        <span>البداية: {{ $item->starts_at ? $item->starts_at->format('Y-m-d') : 'فوري' }}</span>
                        <span>النهاية: {{ $item->expires_at ? $item->expires_at->format('Y-m-d') : 'بدون' }}</span>
                    </div>
                </div>
                <x-slot:actions>
                    <button type="button" onclick="openEditModal({{ $item->id }})" class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl"><i class="fas fa-edit text-[10px]"></i> تعديل</button>
                    <button type="button" onclick="FeaturedStoreActions.destroy({{ $item->id }}, @js(route('admin.featured-stores.destroy', $item)))" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl"><i class="fas fa-trash text-xs"></i></button>
                </x-slot:actions>
            </x-mobile-card>
        @endforeach
    </x-slot:mobile>
</x-desktop-table>

{{-- ✅ تمت إزالة loading-state من هنا --}}
<x-pagination :paginator="$featured" />