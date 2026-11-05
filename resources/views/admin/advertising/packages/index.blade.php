@extends('layouts.app')

@section('title', 'الباقات الإعلانية')

@php
    $typeConfig = [
        'featured_products' => ['label' => 'منتجات',      'icon' => 'fa-box',      'color' => 'indigo'],
        'featured_store'    => ['label' => 'متجر',        'icon' => 'fa-store',    'color' => 'violet'],
        'banner'            => ['label' => 'بنر',         'icon' => 'fa-image',    'color' => 'amber'],
        'search_priority'   => ['label' => 'أولوية بحث',  'icon' => 'fa-search',   'color' => 'cyan'],
    ];

    $totalCount = method_exists($packages, 'total') ? $packages->total() : $packages->count();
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
                            <i class="fas fa-ad text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            الباقات الإعلانية
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة الباقات الإعلانية والمشتريات</span>
                            @if($totalCount > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($totalCount) }} باقة</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.advertising.packages.create') }}"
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
                    <span>باقة جديدة</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             MESSAGES
        ═══════════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">
                    {{ session('success') }}
                </p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             PACKAGES LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            قائمة الباقات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $packages->count() }} من {{ number_format($totalCount) }}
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
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">السعر</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">المدة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">المشتريات</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">الإيرادات</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($packages as $package)
                        @php
                            $type = $typeConfig[$package->type] ?? ['label' => $package->type, 'icon' => 'fa-circle', 'color' => 'slate'];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.advertising.packages.show', $package) }}"
                                   class="font-bold text-slate-900 hover:text-indigo-600
                                          text-sm truncate tracking-tight transition-colors">
                                    {{ $package->name }}
                                </a>
                            </td>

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

                            <td class="px-5 py-3.5 text-end">
                                <span class="inline-flex items-center gap-1
                                             px-2.5 py-1
                                             bg-gradient-to-br from-emerald-50 to-white
                                             border border-emerald-200/60
                                             rounded-lg
                                             font-bold text-emerald-700 tabular-nums text-sm">
                                    {{ number_format($package->price, 2) }}
                                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-center">
                                <span class="text-slate-700 font-bold tabular-nums text-sm">
                                    {{ $package->duration_days }}
                                    <span class="text-[10px] text-slate-500 font-normal">يوم</span>
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[40px] px-2.5 py-1
                                             bg-slate-50 border border-slate-200/70
                                             rounded-lg
                                             font-bold text-slate-800 tabular-nums text-sm">
                                    {{ number_format($package->purchases_count) }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-end">
                                <span class="font-bold text-emerald-700 tabular-nums text-sm">
                                    {{ number_format($package->purchases_sum_amount ?? 0, 2) }}
                                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-center">
                                @if($package->is_active)
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-emerald-100 text-emerald-700
                                             rounded-full
                                             text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-slate-100 text-slate-600
                                             rounded-full
                                             text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    <span>معطل</span>
                                </span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.advertising.packages.edit', $package) }}"
                                       title="تعديل"
                                       aria-label="تعديل"
                                       class="group/btn inline-flex items-center justify-center
                                              w-9 h-9
                                              bg-indigo-50 hover:bg-indigo-100
                                              text-indigo-700
                                              border border-indigo-100 hover:border-indigo-200
                                              rounded-lg
                                              active:scale-95
                                              transition-all duration-200">
                                        <i class="fas fa-edit text-[10px]
                                                  group-hover/btn:rotate-12 transition-transform duration-300"></i>
                                    </a>

                                    <form action="{{ route('admin.advertising.packages.toggle', $package) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit"
                                                title="تبديل الحالة"
                                                aria-label="تبديل الحالة"
                                                class="group/btn inline-flex items-center justify-center
                                                       w-9 h-9
                                                       bg-amber-50 hover:bg-amber-100
                                                       text-amber-700
                                                       border border-amber-100 hover:border-amber-200
                                                       rounded-lg
                                                       active:scale-95
                                                       transition-all duration-200">
                                            <i class="fas fa-power-off text-[10px]
                                                      group-hover/btn:scale-110 transition-transform duration-300"></i>
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.advertising.packages.destroy', $package) }}" method="POST"
                                          class="inline-flex"
                                          onsubmit="return confirm('حذف الباقة؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                title="حذف"
                                                aria-label="حذف"
                                                class="group/btn inline-flex items-center justify-center
                                                       w-9 h-9
                                                       bg-rose-50 hover:bg-rose-100
                                                       text-rose-700
                                                       border border-rose-100 hover:border-rose-200
                                                       rounded-lg
                                                       active:scale-95
                                                       transition-all duration-200">
                                            <i class="fas fa-trash text-[10px]
                                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-ad text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد باقات إعلانية</p>
                                <p class="text-slate-500 text-xs mt-1">ابدأ بإنشاء أول باقة</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($packages as $package)
                @php
                    $type = $typeConfig[$package->type] ?? ['label' => $package->type, 'icon' => 'fa-circle', 'color' => 'slate'];
                @endphp
                <div class="p-3.5 sm:p-4 space-y-3">

                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-lg
                                        bg-gradient-to-br from-{{ $type['color'] }}-50 to-{{ $type['color'] }}-100
                                        ring-1 ring-{{ $type['color'] }}-200/50
                                        flex items-center justify-center shrink-0">
                                <i class="fas {{ $type['icon'] }} text-{{ $type['color'] }}-600 text-xs"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.advertising.packages.show', $package) }}"
                                   class="font-bold text-slate-900 hover:text-indigo-600
                                          text-xs sm:text-sm truncate tracking-tight transition-colors block">
                                    {{ $package->name }}
                                </a>
                                <p class="text-[9px] text-slate-500 mt-0.5">{{ $type['label'] }}</p>
                            </div>
                        </div>

                        @if($package->is_active)
                        <span class="shrink-0 inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-emerald-100 text-emerald-700
                                     rounded-full
                                     text-[9px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="shrink-0 inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-slate-100 text-slate-600
                                     rounded-full
                                     text-[9px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-slate-400"></span>
                            <span>معطل</span>
                        </span>
                        @endif
                    </div>

                    {{-- Stats Grid --}}
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-gradient-to-br from-emerald-50/70 to-white
                                    rounded-lg border border-emerald-200/60
                                    p-2.5">
                            <p class="text-[9px] text-emerald-700 mb-0.5">السعر</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs">
                                {{ number_format($package->price, 2) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[9px] text-slate-500 mb-0.5">المدة</p>
                            <p class="font-bold text-slate-800 tabular-nums text-xs">
                                {{ $package->duration_days }} <span class="text-[9px] text-slate-500 font-normal">يوم</span>
                            </p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[9px] text-slate-500 mb-0.5">المشتريات</p>
                            <p class="font-bold text-slate-800 tabular-nums text-xs">
                                {{ number_format($package->purchases_count) }}
                            </p>
                        </div>
                        <div class="bg-gradient-to-br from-indigo-50/70 to-white
                                    rounded-lg border border-indigo-200/60
                                    p-2.5">
                            <p class="text-[9px] text-indigo-700 mb-0.5">الإيرادات</p>
                            <p class="font-bold text-indigo-700 tabular-nums text-xs">
                                {{ number_format($package->purchases_sum_amount ?? 0, 0) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.advertising.packages.edit', $package) }}"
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

                        <form action="{{ route('admin.advertising.packages.toggle', $package) }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit"
                                    title="تبديل الحالة"
                                    aria-label="تبديل الحالة"
                                    class="inline-flex items-center justify-center
                                           w-11 h-11
                                           bg-amber-50 hover:bg-amber-100
                                           text-amber-700
                                           border border-amber-100 hover:border-amber-200
                                           rounded-xl
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-power-off text-xs"></i>
                            </button>
                        </form>

                        <form action="{{ route('admin.advertising.packages.destroy', $package) }}" method="POST"
                              class="inline-flex"
                              onsubmit="return confirm('حذف الباقة؟')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    title="حذف"
                                    aria-label="حذف"
                                    class="inline-flex items-center justify-center
                                           w-11 h-11
                                           bg-rose-50 hover:bg-rose-100
                                           text-rose-700
                                           border border-rose-100 hover:border-rose-200
                                           rounded-xl
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-trash text-xs"></i>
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
                        <i class="fas fa-ad text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد باقات إعلانية</p>
                    <p class="text-slate-500 text-xs mt-1">ابدأ بإنشاء أول باقة</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if(method_exists($packages, 'hasPages') && $packages->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $packages->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection