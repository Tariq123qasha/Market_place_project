@php
    $headers = ['العرض', 'النوع', 'النطاق', 'القيمة', 'الاستخدام', 'الحالة', 'إجراءات'];

    $typeConfig = [
        'percentage_discount'  => ['label' => 'خصم نسبي',      'color' => 'emerald', 'icon' => '%'],
        'fixed_discount'       => ['label' => 'خصم ثابت',      'color' => 'blue',    'icon' => 'ر.س'],
        'buy_x_get_y'          => ['label' => 'اشترِ X احصل Y', 'color' => 'purple',  'icon' => '🎁'],
        'free_shipping'        => ['label' => 'شحن مجاني',     'color' => 'cyan',    'icon' => '🚚'],
        'bundle_discount'      => ['label' => 'خصم حزمة',      'color' => 'indigo',  'icon' => '📦'],
        'tiered_discount'      => ['label' => 'خصم متدرج',     'color' => 'amber',   'icon' => '📊'],
        'second_item_discount' => ['label' => 'القطعة الثانية','color' => 'pink',    'icon' => '2️⃣'],
        'volume_discount'      => ['label' => 'خصم الكمية',    'color' => 'teal',    'icon' => '📈'],
        'cross_sell_discount'  => ['label' => 'بيع متقاطع',   'color' => 'orange',  'icon' => '🔗'],
        'cheapest_free'        => ['label' => 'أرخص مجاناً',   'color' => 'rose',    'icon' => '💎'],
    ];

    $scopeConfig = [
        'platform' => ['label' => '🌐 المنصة', 'color' => 'purple'],
        'branch'   => ['label' => '🏪 الفرع', 'color' => 'indigo'],
        'category' => ['label' => '📂 تصنيف',  'color' => 'amber'],
        'brand'    => ['label' => '🏷️ ماركة', 'color' => 'emerald'],
        'products' => ['label' => '📦 منتجات', 'color' => 'blue'],
        'rules'    => ['label' => '⚙️ قواعد',  'color' => 'slate'],
    ];
@endphp

<x-desktop-table :headers="$headers" empty-message="لا توجد عروض مطابقة">

    @foreach($promotions as $promotion)
        @php
            $t = $typeConfig[$promotion->type] ?? ['label' => $promotion->type, 'color' => 'slate', 'icon' => '?'];
            $s = $scopeConfig[$promotion->scope_type] ?? ['label' => $promotion->scope_type, 'color' => 'slate'];

            $usagePercentage = $promotion->usage_limit_total
                ? min(100, round(($promotion->used_count / $promotion->usage_limit_total) * 100))
                : 0;
        @endphp

        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

            {{-- العرض --}}
            <td class="px-4 py-4">
                <div class="font-bold text-slate-900 text-sm truncate max-w-[220px]">
                    {{ $promotion->name }}
                </div>

                <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                    @if($promotion->code)
                        <span class="font-mono text-[10px] bg-slate-900 text-white px-1.5 py-0.5 rounded font-bold" dir="ltr">
                            {{ $promotion->code }}
                        </span>
                    @else
                        <span class="text-[10px] text-slate-400 italic">تلقائي</span>
                    @endif

                    @if($promotion->branch_id)
                        <span class="text-[10px] text-purple-700 bg-purple-50 px-1.5 py-0.5 rounded font-bold">
                            🏪 {{ $promotion->branch?->store?->name ?? '—' }}
                        </span>
                    @else
                        <span class="text-[10px] text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded font-bold">
                            🌐 المنصة
                        </span>
                    @endif
                </div>
            </td>

            {{-- النوع --}}
            <td class="px-4 py-4 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-{{ $t['color'] }}-50 text-{{ $t['color'] }}-700 border border-{{ $t['color'] }}-200/60">
                    <span>{{ $t['icon'] }}</span>
                    {{ $t['label'] }}
                </span>
            </td>

            {{-- النطاق --}}
            <td class="px-4 py-4 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-{{ $s['color'] }}-50 text-{{ $s['color'] }}-700">
                    {{ $s['label'] }}

                    @if($promotion->uses_explicit_scope && count($promotion->scope_ids ?? []) > 0)
                        <span class="text-[10px] opacity-75">
                            ({{ count($promotion->scope_ids) }})
                        </span>
                    @endif
                </span>
            </td>

            {{-- القيمة --}}
            <td class="px-4 py-4 text-center">
                <span class="font-bold tabular-nums text-slate-900 text-sm">
                    @if($promotion->type === 'buy_x_get_y')
                        {{ $promotion->buy_quantity }}+{{ $promotion->get_quantity }}
                    @elseif(in_array($promotion->type, ['second_item_discount', 'volume_discount']))
                        {{ $promotion->discount_value }}%
                    @elseif($promotion->type === 'cheapest_free')
                        {{ $promotion->buy_quantity }}+
                    @else
                        {{ number_format($promotion->discount_value, 0) }}{{ $promotion->discount_type === 'percentage' ? '%' : '' }}
                    @endif
                </span>
            </td>

            {{-- الاستخدام --}}
            <td class="px-4 py-4 text-center">
                <div class="flex items-center justify-center gap-2">
                    <span class="text-xs text-slate-700 font-bold tabular-nums">
                        {{ number_format($promotion->used_count) }}
                    </span>

                    <span class="text-[10px] text-slate-400">
                        / {{ $promotion->usage_limit_total ?? '∞' }}
                    </span>
                </div>

                @if($promotion->usage_limit_total)
                    <div class="w-16 h-1 bg-slate-200 rounded-full mt-1 overflow-hidden mx-auto">
                        <div class="h-full bg-indigo-500 rounded-full" style="width: {{ $usagePercentage }}%"></div>
                    </div>
                @endif
            </td>

            {{-- الحالة --}}
            <td class="px-4 py-4 text-center">
                <div class="flex flex-col items-center gap-1">

                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $promotion->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $promotion->is_active ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                        {{ $promotion->is_active ? 'نشط' : 'معطل' }}
                    </span>

                    @if($promotion->is_auto_apply)
                        <span class="text-[10px] text-sky-600 font-bold">⚡ تلقائي</span>
                    @endif

                    @if($promotion->exclusive)
                        <span class="text-[10px] text-rose-600 font-bold">🔒 حصري</span>
                    @endif

                </div>
            </td>

            {{-- إجراءات --}}
            <td class="px-4 py-4 text-end">
                <div class="inline-flex items-center gap-1.5">

                    {{-- عرض --}}
                    <a href="{{ route('admin.promotions.show', $promotion) }}"
                       title="عرض التفاصيل"
                       class="inline-flex items-center justify-center w-8 h-8 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i>
                    </a>

                    {{-- تعديل --}}
                    <a href="{{ route('admin.promotions.edit', $promotion) }}"
                       title="تعديل"
                       class="inline-flex items-center justify-center w-8 h-8 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 rounded-lg active:scale-95 transition-all">
                        <i class="fas fa-edit text-[10px]"></i>
                    </a>

                    {{-- تفعيل / تعطيل --}}
                    <button
                        type="button"
                        data-loading-color="warning"
                        data-loading-text=".."
                        onclick="event.preventDefault(); PromotionActions.toggle(this, {{ $promotion->id }}, @js(route('admin.promotions.toggle', $promotion)))"
                        title="{{ $promotion->is_active ? 'تعطيل' : 'تفعيل' }}"
                        class="inline-flex items-center justify-center w-8 h-8 border rounded-lg active:scale-95 transition-all {{ $promotion->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-100' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-100' }}">

                        <i class="fas fa-exchange-alt text-[10px]"></i>
                    </button>

                    {{-- حذف --}}
                    <button
                        type="button"
                        data-loading-color="danger"
                        data-loading-text=" "
                        onclick="event.preventDefault(); PromotionActions.destroy(this, {{ $promotion->id }}, @js(route('admin.promotions.destroy', $promotion)))"
                        title="حذف"
                        class="inline-flex items-center justify-center w-8 h-8 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 rounded-lg active:scale-95 transition-all">

                        <i class="fas fa-trash text-[10px]"></i>
                    </button>

                </div>
            </td>

        </tr>
    @endforeach

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Mobile Cards --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}

    <x-slot:mobile>

        @foreach($promotions as $promotion)
            @php
                $t = $typeConfig[$promotion->type] ?? ['label' => $promotion->type, 'color' => 'slate', 'icon' => '?'];
                $s = $scopeConfig[$promotion->scope_type] ?? ['label' => $promotion->scope_type, 'color' => 'slate'];
            @endphp

            <x-mobile-card
                :image="'https://ui-avatars.com/api/?name=' . urlencode($promotion->name) . '&background=e0e7ff&color=4f46e5'"
                :title="$promotion->name"
                :subtitle="$promotion->code ? 'كود: ' . $promotion->code : 'تلقائي'"
                :status-color="$promotion->is_active ? 'emerald' : 'slate'"
                :status-label="$promotion->is_active ? 'نشط' : 'معطل'"
                :type-color="$t['color']"
                :type-label="$t['label']"
                :url="route('admin.promotions.edit', $promotion)"
            >

                <div class="grid grid-cols-2 gap-2 mt-1">

                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">النطاق</p>
                        <p class="font-bold text-slate-800 text-xs truncate">
                            {{ $s['label'] }}
                        </p>
                    </div>

                    <div class="bg-slate-50 rounded-lg p-2.5">
                        <p class="text-[10px] text-slate-500 mb-0.5">القيمة</p>
                        <p class="font-bold text-slate-800 text-xs">

                            @if($promotion->type === 'buy_x_get_y')
                                {{ $promotion->buy_quantity }}+{{ $promotion->get_quantity }}
                            @elseif(in_array($promotion->type, ['second_item_discount', 'volume_discount']))
                                {{ $promotion->discount_value }}%
                            @elseif($promotion->type === 'cheapest_free')
                                {{ $promotion->buy_quantity }}+
                            @else
                                {{ number_format($promotion->discount_value, 0) }}{{ $promotion->discount_type === 'percentage' ? '%' : '' }}
                            @endif

                        </p>
                    </div>

                    <div class="col-span-2 bg-indigo-50/50 rounded-lg p-2 border border-indigo-100 text-[10px] text-indigo-700 flex justify-between">

                        <span>
                            الاستخدام:
                            <strong>{{ number_format($promotion->used_count) }}</strong>
                            / {{ $promotion->usage_limit_total ?? '∞' }}
                        </span>

                        @if($promotion->branch_id)
                            <span class="truncate">
                                🏪 {{ $promotion->branch?->store?->name }}
                            </span>
                        @endif

                    </div>

                </div>

                <x-slot:actions>

                    {{-- عرض --}}
                    <a href="{{ route('admin.promotions.show', $promotion) }}"
                       class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-cyan-50 text-cyan-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-eye text-[10px] me-1"></i>
                        عرض
                    </a>

                    {{-- تعديل --}}
                    <a href="{{ route('admin.promotions.edit', $promotion) }}"
                       class="flex-1 inline-flex items-center justify-center min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl">
                        <i class="fas fa-edit text-[10px] me-1"></i>
                        تعديل
                    </a>

                    {{-- تفعيل / تعطيل --}}
                    <button
                        type="button"
                        data-loading-color="warning"
                        data-loading-text=""
                        onclick="PromotionActions.toggle(this, {{ $promotion->id }}, @js(route('admin.promotions.toggle', $promotion)))"
                        class="inline-flex items-center justify-center w-11 h-11 rounded-xl active:scale-95 transition-all {{ $promotion->is_active ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">

                        <i class="fas fa-exchange-alt text-xs"></i>
                    </button>

                    {{-- حذف --}}
                    <button
                        type="button"
                        data-loading-color="danger"
                        data-loading-text=" "
                        onclick="PromotionActions.destroy(this, {{ $promotion->id }}, @js(route('admin.promotions.destroy', $promotion)))"
                        class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all">

                        <i class="fas fa-trash text-xs"></i>
                    </button>

                </x-slot:actions>

            </x-mobile-card>
        @endforeach

    </x-slot:mobile>

</x-desktop-table>

<x-pagination :paginator="$promotions" />