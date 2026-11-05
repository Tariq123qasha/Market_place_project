@extends('layouts.app')

@section('title', 'البنرات الإعلانية')

@php
    $placementLabels = [
        'home_hero'      => ['label' => 'البنر الرئيسي',  'icon' => 'fa-home',      'color' => 'indigo'],
        'home_secondary' => ['label' => 'بنر ثانوي',    'icon' => 'fa-columns',   'color' => 'violet'],
        'sidebar'        => ['label' => 'الشريط الجانبي','icon' => 'fa-columns',   'color' => 'cyan'],
        'footer'         => ['label' => 'أسفل الصفحة',  'icon' => 'fa-arrow-down','color' => 'amber'],
    ];

    $totalCount = method_exists($banners, 'total') ? $banners->total() : $banners->count();
    $hasActiveFilters = request()->hasAny(['placement', 'is_active']);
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
                            <i class="fas fa-image text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            البنرات الإعلانية
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة البنرات الإعلانية في المنصة</span>
                            @if($totalCount > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($totalCount) }} بنر</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.banners.create') }}"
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
                    <span>إضافة بنر</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             FILTERS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">

            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                    <i class="fas fa-sliders-h text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">تصفية البنرات</h2>
                @if($hasActiveFilters)
                <span class="relative flex w-2 h-2">
                    <span class="absolute inline-flex w-full h-full rounded-full bg-indigo-400 opacity-75 animate-ping"></span>
                    <span class="relative inline-flex rounded-full w-2 h-2 bg-indigo-400"></span>
                </span>
                @endif
            </div>

            <form action="{{ route('admin.banners.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">

                {{-- Placement --}}
                <div>
                    <label for="placement" class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-map-marker-alt text-slate-400 text-[10px] me-1"></i>
                        الموضع
                    </label>
                    <div class="relative">
                        <select name="placement" id="placement"
                                class="w-full ps-3 pe-10 py-3
                                       min-h-[44px]
                                       appearance-none
                                       text-xs sm:text-sm
                                       border border-slate-200 rounded-xl
                                       bg-slate-50
                                       focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                       outline-none transition-all duration-200">
                            <option value="">كل المواضع</option>
                            @foreach(['home_hero','home_secondary','sidebar','footer'] as $p)
                            <option value="{{ $p }}" {{ request('placement') == $p ? 'selected' : '' }}>
                                {{ $placementLabels[$p]['label'] ?? $p }}
                            </option>
                            @endforeach
                        </select>
                        <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                  text-slate-400 text-xs pointer-events-none"></i>
                    </div>
                </div>

                {{-- Status --}}
                <div>
                    <label for="is_active" class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-toggle-on text-slate-400 text-[10px] me-1"></i>
                        الحالة
                    </label>
                    <div class="relative">
                        <select name="is_active" id="is_active"
                                class="w-full ps-3 pe-10 py-3
                                       min-h-[44px]
                                       appearance-none
                                       text-xs sm:text-sm
                                       border border-slate-200 rounded-xl
                                       bg-slate-50
                                       focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                       outline-none transition-all duration-200">
                            <option value="">كل الحالات</option>
                            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>نشط</option>
                            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>معطل</option>
                        </select>
                        <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                  text-slate-400 text-xs pointer-events-none"></i>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit"
                            class="group flex-1 inline-flex items-center justify-center gap-2
                                   min-h-[44px] px-4
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white font-bold text-xs sm:text-sm rounded-xl
                                   shadow-md shadow-indigo-500/30 hover:shadow-lg
                                   active:scale-95 transition-all duration-200">
                        <i class="fas fa-filter text-xs
                                  group-hover:rotate-12 transition-transform duration-300"></i>
                        <span>تصفية</span>
                    </button>

                    @if($hasActiveFilters)
                    <a href="{{ route('admin.banners.index') }}"
                       title="مسح الفلاتر"
                       aria-label="مسح الفلاتر"
                       class="inline-flex items-center justify-center w-11 h-11
                              bg-slate-100 hover:bg-rose-50
                              border border-slate-200 hover:border-rose-200
                              text-slate-600 hover:text-rose-600
                              rounded-xl active:scale-95
                              transition-all duration-200">
                        <i class="fas fa-times text-xs"></i>
                    </a>
                    @endif
                </div>
            </form>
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
             BANNERS LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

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
                            قائمة البنرات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $banners->count() }} من {{ number_format($totalCount) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العنوان</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الموضع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">البداية</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النهاية</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الظهور</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النقرات</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($banners as $banner)
                        @php
                            $placement = $placementLabels[$banner->placement] ?? ['label' => $banner->placement, 'icon' => 'fa-circle', 'color' => 'slate'];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            {{-- Title + Image --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($banner->image_url_desktop)
                                    <div class="w-14 h-10 shrink-0
                                                rounded-lg overflow-hidden
                                                bg-slate-100
                                                ring-1 ring-slate-200/50">
                                        <img src="{{ asset('uploads/' . $banner->image_url_desktop) }}"
                                             alt="{{ $banner->title }}"
                                             class="w-full h-full object-cover">
                                    </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-sm truncate tracking-tight">
                                            {{ $banner->title }}
                                        </p>
                                        @if($banner->subtitle)
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                            {{ $banner->subtitle }}
                                        </p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Placement --}}
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-{{ $placement['color'] }}-50
                                             border border-{{ $placement['color'] }}-200/60
                                             text-{{ $placement['color'] }}-700
                                             rounded-full
                                             text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $placement['icon'] }} text-[9px]"></i>
                                    <span>{{ $placement['label'] }}</span>
                                </span>
                            </td>

                            {{-- Starts --}}
                            <td class="px-5 py-3.5">
                                <span class="text-[11px] text-slate-600 tabular-nums">
                                    <i class="far fa-calendar text-slate-400 text-[10px] me-1"></i>
                                    {{ $banner->starts_at ? $banner->starts_at->format('Y-m-d') : 'فوري' }}
                                </span>
                            </td>

                            {{-- Expires --}}
                            <td class="px-5 py-3.5">
                                <span class="text-[11px] text-slate-600 tabular-nums">
                                    <i class="far fa-calendar-check text-slate-400 text-[10px] me-1"></i>
                                    {{ $banner->expires_at ? $banner->expires_at->format('Y-m-d') : 'بدون' }}
                                </span>
                            </td>

                            {{-- Impressions --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[50px] px-2.5 py-1
                                             bg-indigo-50 border border-indigo-100
                                             rounded-lg
                                             font-bold text-indigo-700 tabular-nums text-xs">
                                    <i class="fas fa-eye text-[9px] me-1"></i>
                                    {{ number_format($banner->impressions_count) }}
                                </span>
                            </td>

                            {{-- Clicks --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[50px] px-2.5 py-1
                                             bg-emerald-50 border border-emerald-100
                                             rounded-lg
                                             font-bold text-emerald-700 tabular-nums text-xs">
                                    <i class="fas fa-mouse-pointer text-[9px] me-1"></i>
                                    {{ number_format($banner->clicks_count) }}
                                </span>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($banner->is_active)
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
                                    <span>معطل</span>
                                </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.banners.stats', $banner) }}"
                                       title="إحصائيات"
                                       aria-label="إحصائيات"
                                       class="group/btn inline-flex items-center justify-center
                                              w-9 h-9
                                              bg-cyan-50 hover:bg-cyan-100
                                              text-cyan-700
                                              border border-cyan-100 hover:border-cyan-200
                                              rounded-lg
                                              active:scale-95
                                              transition-all duration-200">
                                        <i class="fas fa-chart-bar text-[10px]
                                                  group-hover/btn:scale-110 transition-transform duration-300"></i>
                                    </a>

                                    <a href="{{ route('admin.banners.edit', $banner) }}"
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

                                    <form action="{{ route('admin.banners.toggle', $banner) }}" method="POST" class="inline-flex">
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

                                    <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST"
                                          class="inline-flex"
                                          onsubmit="return confirm('حذف البنر؟')">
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
                                    <i class="fas fa-image text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد بنرات</p>
                                <p class="text-slate-500 text-xs mt-1">ابدأ بإضافة أول بنر إعلاني</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($banners as $banner)
                @php
                    $placement = $placementLabels[$banner->placement] ?? ['label' => $banner->placement, 'icon' => 'fa-circle', 'color' => 'slate'];
                @endphp
                <div class="p-3.5 sm:p-4 space-y-3">

                    {{-- Header --}}
                    <div class="flex items-start gap-3">
                        @if($banner->image_url_desktop)
                        <div class="w-16 h-16 shrink-0
                                    rounded-lg overflow-hidden
                                    bg-slate-100
                                    ring-1 ring-slate-200/50">
                            <img src="{{ asset('uploads/' . $banner->image_url_desktop) }}"
                                 alt="{{ $banner->title }}"
                                 class="w-full h-full object-cover">
                        </div>
                        @else
                        <div class="w-16 h-16 shrink-0 rounded-lg bg-slate-100 flex items-center justify-center">
                            <i class="fas fa-image text-slate-400"></i>
                        </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate tracking-tight">
                                    {{ $banner->title }}
                                </p>
                                @if($banner->is_active)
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
                                    <span>معطل</span>
                                </span>
                                @endif
                            </div>

                            @if($banner->subtitle)
                            <p class="text-[10px] text-slate-500 truncate mb-1">{{ $banner->subtitle }}</p>
                            @endif

                            <span class="inline-flex items-center gap-1
                                         px-2 py-0.5
                                         bg-{{ $placement['color'] }}-50
                                         border border-{{ $placement['color'] }}-200/60
                                         text-{{ $placement['color'] }}-700
                                         rounded-full
                                         text-[9px] font-bold">
                                <i class="fas {{ $placement['icon'] }} text-[8px]"></i>
                                <span>{{ $placement['label'] }}</span>
                            </span>
                        </div>
                    </div>

                    {{-- Stats --}}
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-indigo-50 rounded-lg border border-indigo-100 p-2 text-center">
                            <p class="text-[9px] text-indigo-700 mb-0.5">ظهور</p>
                            <p class="font-bold text-indigo-700 tabular-nums text-xs">
                                {{ number_format($banner->impressions_count) }}
                            </p>
                        </div>
                        <div class="bg-emerald-50 rounded-lg border border-emerald-100 p-2 text-center">
                            <p class="text-[9px] text-emerald-700 mb-0.5">نقرات</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs">
                                {{ number_format($banner->clicks_count) }}
                            </p>
                        </div>
                    </div>

                    {{-- Dates --}}
                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2">
                            <p class="text-slate-500 mb-0.5">البداية</p>
                            <p class="font-bold text-slate-700 tabular-nums">
                                {{ $banner->starts_at ? $banner->starts_at->format('Y-m-d') : 'فوري' }}
                            </p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2">
                            <p class="text-slate-500 mb-0.5">النهاية</p>
                            <p class="font-bold text-slate-700 tabular-nums">
                                {{ $banner->expires_at ? $banner->expires_at->format('Y-m-d') : 'بدون' }}
                            </p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="grid grid-cols-4 gap-1.5">
                        <a href="{{ route('admin.banners.stats', $banner) }}"
                           title="إحصائيات"
                           class="inline-flex items-center justify-center
                                  min-h-[44px]
                                  bg-cyan-50 hover:bg-cyan-100
                                  text-cyan-700
                                  border border-cyan-100 hover:border-cyan-200
                                  rounded-lg
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-chart-bar text-xs"></i>
                        </a>

                        <a href="{{ route('admin.banners.edit', $banner) }}"
                           title="تعديل"
                           class="inline-flex items-center justify-center
                                  min-h-[44px]
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  rounded-lg
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-edit text-xs"></i>
                        </a>

                        <form action="{{ route('admin.banners.toggle', $banner) }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit"
                                    title="تبديل الحالة"
                                    class="inline-flex items-center justify-center
                                           w-full min-h-[44px]
                                           bg-amber-50 hover:bg-amber-100
                                           text-amber-700
                                           border border-amber-100 hover:border-amber-200
                                           rounded-lg
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-power-off text-xs"></i>
                            </button>
                        </form>

                        <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST"
                              class="inline-flex"
                              onsubmit="return confirm('حذف البنر؟')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    title="حذف"
                                    class="inline-flex items-center justify-center
                                           w-full min-h-[44px]
                                           bg-rose-50 hover:bg-rose-100
                                           text-rose-700
                                           border border-rose-100 hover:border-rose-200
                                           rounded-lg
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
                        <i class="fas fa-image text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد بنرات</p>
                    <p class="text-slate-500 text-xs mt-1">ابدأ بإضافة أول بنر إعلاني</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $banners->links() }}
            </div>
        </div>
    </div>
</div>
@endsection