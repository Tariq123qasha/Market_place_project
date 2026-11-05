@extends('layouts.app')

@section('title', 'إدارة الخصائص')

@php
    $typeLabels = [
        'text'         => ['label' => 'نص',              'icon' => 'fa-font',       'color' => 'slate'],
        'number'       => ['label' => 'رقم',             'icon' => 'fa-hashtag',    'color' => 'blue'],
        'boolean'      => ['label' => 'نعم/لا',          'icon' => 'fa-toggle-on',  'color' => 'violet'],
        'select'       => ['label' => 'قائمة منسدلة',    'icon' => 'fa-list',       'color' => 'indigo'],
        'multi_select' => ['label' => 'متعدد الاختيار',   'icon' => 'fa-list-check', 'color' => 'cyan'],
        'color'        => ['label' => 'لون',             'icon' => 'fa-palette',    'color' => 'amber'],
        'image'        => ['label' => 'صورة',            'icon' => 'fa-image',      'color' => 'emerald'],
        'date'         => ['label' => 'تاريخ',           'icon' => 'fa-calendar',   'color' => 'orange'],
    ];

    $totalCount = method_exists($attributes, 'total') ? $attributes->total() : $attributes->count();
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-list text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            الخصائص
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>خصائص المنتجات القابلة للتصفية</span>
                            @if($totalCount > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($totalCount) }} خاصية</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.attributes.create') }}"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-white hover:bg-indigo-50
                          text-indigo-700
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          shadow-md shadow-white/10
                          hover:shadow-lg hover:-translate-y-0.5
                          active:scale-95
                          transition-all duration-300">
                    <i class="fas fa-plus text-xs
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة خاصية جديدة</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             ATTRIBUTES LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- List Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-th-list text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            قائمة الخصائص
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $attributes->count() }} من {{ number_format($totalCount) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">القيم</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">قابلة للتصفية</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attributes as $attribute)
                        @php
                            $type = $typeLabels[$attribute->type] ?? ['label' => $attribute->type, 'icon' => 'fa-circle', 'color' => 'slate'];
                            $valuesText = $attribute->values->pluck('value')->join('، ');
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            {{-- Name --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-lg
                                                bg-gradient-to-br from-indigo-50 to-indigo-100
                                                ring-1 ring-indigo-200/50
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas fa-tag text-indigo-600 text-xs"></i>
                                    </div>
                                    <span class="font-bold text-slate-900 text-sm truncate tracking-tight">
                                        {{ $attribute->name }}
                                    </span>
                                </div>
                            </td>

                            {{-- Type --}}
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-{{ $type['color'] }}-50
                                             border border-{{ $type['color'] }}-200/60
                                             text-{{ $type['color'] }}-700
                                             rounded-full
                                             text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $type['icon'] }} text-[9px]"></i>
                                    <span>{{ $type['label'] }}</span>
                                </span>
                            </td>

                            {{-- Values --}}
                            <td class="px-5 py-3.5">
                                @if($valuesText)
                                <span class="text-[11px] text-slate-700 truncate block max-w-[220px]" title="{{ $valuesText }}">
                                    {{ $valuesText }}
                                </span>
                                @else
                                <span class="text-[10px] text-slate-400 italic">— لا توجد قيم —</span>
                                @endif
                            </td>

                            {{-- Filterable --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($attribute->is_filterable)
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-emerald-100 text-emerald-700
                                             rounded-full
                                             text-[11px] font-bold">
                                    <i class="fas fa-check text-[9px]"></i>
                                    <span>نعم</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-slate-100 text-slate-600
                                             rounded-full
                                             text-[11px] font-bold">
                                    <i class="fas fa-times text-[9px]"></i>
                                    <span>لا</span>
                                </span>
                                @endif
                            </td>

                            {{-- Active --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($attribute->is_active)
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-emerald-100 text-emerald-700
                                             rounded-full
                                             text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-rose-100 text-rose-700
                                             rounded-full
                                             text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>غير نشط</span>
                                </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.attributes.edit', $attribute) }}"
                                       title="تعديل"
                                       aria-label="تعديل"
                                       class="group/btn inline-flex items-center justify-center gap-1.5
                                              min-h-[36px] px-3
                                              bg-indigo-50 hover:bg-indigo-100
                                              text-indigo-700
                                              border border-indigo-100 hover:border-indigo-200
                                              font-bold text-[11px]
                                              rounded-lg
                                              active:scale-95
                                              transition-all duration-200">
                                        <i class="fas fa-edit text-[10px]
                                                  group-hover/btn:rotate-12 transition-transform duration-300"></i>
                                        <span>تعديل</span>
                                    </a>

                                    <form action="{{ route('admin.attributes.destroy', $attribute) }}" method="POST"
                                          class="inline-flex"
                                          onsubmit="return confirm('هل أنت متأكد؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                title="حذف"
                                                aria-label="حذف"
                                                class="group/btn inline-flex items-center justify-center gap-1.5
                                                       min-h-[36px] px-3
                                                       bg-rose-50 hover:bg-rose-100
                                                       text-rose-700
                                                       border border-rose-100 hover:border-rose-200
                                                       font-bold text-[11px]
                                                       rounded-lg
                                                       active:scale-95
                                                       transition-all duration-200">
                                            <i class="fas fa-trash text-[10px]
                                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                                            <span>حذف</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-tags text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد خصائص</p>
                                <p class="text-slate-500 text-xs mt-1">ابدأ بإضافة أول خاصية للمنتجات</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($attributes as $attribute)
                @php
                    $type = $typeLabels[$attribute->type] ?? ['label' => $attribute->type, 'icon' => 'fa-circle', 'color' => 'slate'];
                    $valuesText = $attribute->values->pluck('value')->join('، ');
                @endphp
                <div class="p-3.5 sm:p-4 space-y-3">

                    {{-- Header --}}
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 shrink-0
                                    rounded-lg
                                    bg-gradient-to-br from-indigo-50 to-indigo-100
                                    ring-1 ring-indigo-200/50
                                    flex items-center justify-center">
                            <i class="fas {{ $type['icon'] }} text-indigo-600 text-sm"></i>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate tracking-tight">
                                    {{ $attribute->name }}
                                </p>

                                @if($attribute->is_active)
                                <span class="shrink-0 inline-flex items-center gap-1
                                             px-1.5 py-0.5
                                             bg-emerald-100 text-emerald-700
                                             rounded-full
                                             text-[9px] font-bold">
                                    <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="shrink-0 inline-flex items-center gap-1
                                             px-1.5 py-0.5
                                             bg-rose-100 text-rose-700
                                             rounded-full
                                             text-[9px] font-bold">
                                    <span class="w-1 h-1 rounded-full bg-rose-500"></span>
                                    <span>غير نشط</span>
                                </span>
                                @endif
                            </div>

                            {{-- Type Tag --}}
                            <span class="inline-flex items-center gap-1
                                         px-2 py-0.5
                                         bg-{{ $type['color'] }}-50
                                         border border-{{ $type['color'] }}-200/60
                                         text-{{ $type['color'] }}-700
                                         rounded-full
                                         text-[9px] font-bold mb-1.5">
                                <i class="fas {{ $type['icon'] }} text-[8px]"></i>
                                <span>{{ $type['label'] }}</span>
                            </span>

                            {{-- Values --}}
                            @if($valuesText)
                            <p class="text-[10px] text-slate-600 truncate">
                                <i class="fas fa-list-ul text-slate-400 text-[9px] me-0.5"></i>
                                {{ $valuesText }}
                            </p>
                            @else
                            <p class="text-[10px] text-slate-400 italic">لا توجد قيم</p>
                            @endif
                        </div>
                    </div>

                    {{-- Filterable Chip --}}
                    <div class="flex items-center gap-2 flex-wrap">
                        @if($attribute->is_filterable)
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-emerald-50 text-emerald-700
                                     border border-emerald-200/60
                                     rounded-md
                                     text-[9px] font-bold">
                            <i class="fas fa-filter text-[8px]"></i>
                            <span>قابلة للتصفية</span>
                        </span>
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.attributes.edit', $attribute) }}"
                           class="group/btn flex-1 inline-flex items-center justify-center gap-1.5
                                  min-h-[44px]
                                  px-3 py-2.5
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-xs
                                  rounded-xl
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-edit text-[10px]
                                      group-hover/btn:rotate-12 transition-transform duration-300"></i>
                            <span>تعديل</span>
                        </a>

                        <form action="{{ route('admin.attributes.destroy', $attribute) }}" method="POST"
                              class="flex-1 inline-flex"
                              onsubmit="return confirm('هل أنت متأكد؟')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    title="حذف"
                                    aria-label="حذف"
                                    class="group/btn w-full inline-flex items-center justify-center gap-1.5
                                           min-h-[44px]
                                           px-3 py-2.5
                                           bg-rose-50 hover:bg-rose-100
                                           text-rose-700
                                           border border-rose-100 hover:border-rose-200
                                           font-bold text-xs
                                           rounded-xl
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-trash text-[10px]
                                          group-hover/btn:scale-110 transition-transform duration-200"></i>
                                <span>حذف</span>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3
                                bg-gradient-to-br from-slate-100 to-slate-200
                                rounded-2xl ring-1 ring-slate-200/50
                                flex items-center justify-center">
                        <i class="fas fa-tags text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد خصائص</p>
                    <p class="text-slate-500 text-xs mt-1">ابدأ بإضافة أول خاصية للمنتجات</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if(method_exists($attributes, 'hasPages') && $attributes->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $attributes->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection