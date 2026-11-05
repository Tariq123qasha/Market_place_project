@extends('layouts.app')
@section('title', 'إدارة العلامات التجارية')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-pink-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-rose-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-pink-400 to-rose-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-tags text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            العلامات التجارية
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة الماركات بشعاراتها</span>
                            @if($brands->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($brands->total()) }} ماركة</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.brands.create') }}"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-white hover:bg-pink-50 text-pink-700
                          font-bold text-xs sm:text-sm rounded-xl
                          shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5
                          active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة علامة جديدة</span>
                </a>
            </div>
        </div>

        {{-- ═══ Flash ═══ --}}
        @if (session('success'))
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

        {{-- ═══ Table Card ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600
                                shadow-md shadow-pink-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">قائمة العلامات</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $brands->count() }} من {{ number_format($brands->total()) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الشعار</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتجات</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التمييز</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($brands as $brand)
                        <tr class="group hover:bg-pink-50/30 transition-colors duration-200">

                            {{-- الشعار --}}
                            <td class="px-5 py-3.5">
                                @if($brand->logo_url)
                                <div class="relative w-14 h-14 rounded-xl bg-white border border-slate-200/70 p-1.5 shadow-sm hover:scale-105 transition-transform overflow-hidden">
                                    <img src="{{ $brand->logo_url }}"
                                         alt="{{ $brand->name }}"
                                         class="w-full h-full object-contain"
                                         decoding="async"
                                         fetchpriority="high"
                                         onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg\'><i class=\'fas fa-tag text-slate-400\'></i></div>';">
                                </div>
                                @else
                                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center border border-slate-200/70">
                                    <i class="fas fa-tag text-slate-400"></i>
                                </div>
                                @endif
                            </td>

                            {{-- الاسم --}}
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900 text-sm">{{ $brand->name }}</p>
                                @if($brand->website)
                                <a href="{{ $brand->website }}" target="_blank" rel="noopener"
                                   class="text-[11px] text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 mt-0.5"
                                   dir="ltr">
                                    <i class="fas fa-external-link-alt text-[10px]"></i>
                                    {{ parse_url($brand->website, PHP_URL_HOST) }}
                                </a>
                                @endif
                            </td>

                            {{-- المنتجات --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1
                                             bg-indigo-50 border border-indigo-200/60 text-indigo-700
                                             rounded-full text-[11px] font-bold tabular-nums">
                                    <i class="fas fa-box text-[9px]"></i>
                                    {{ $brand->products_count ?? 0 }}
                                </span>
                            </td>

                            {{-- التمييز --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($brand->is_featured)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1
                                             bg-amber-100 border border-amber-200/60 text-amber-700
                                             rounded-full text-[11px] font-bold">
                                    <i class="fas fa-crown text-[9px]"></i>
                                    مميزة
                                </span>
                                @else
                                <span class="text-slate-400 text-xs">—</span>
                                @endif
                            </td>

                            {{-- الحالة --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($brand->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                             bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                             bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>غير نشط</span>
                                </span>
                                @endif
                            </td>

                            {{-- إجراءات --}}
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.brands.edit', $brand) }}"
                                       title="تعديل" aria-label="تعديل"
                                       class="group/btn inline-flex items-center justify-center
                                              w-9 h-9 sm:w-10 sm:h-10
                                              bg-indigo-50 hover:bg-indigo-100
                                              text-indigo-700
                                              border border-indigo-100 hover:border-indigo-200
                                              rounded-lg active:scale-95 transition-all duration-200">
                                        <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                                    </a>

                                    <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                                          class="inline-flex"
                                          onsubmit="return confirm('هل أنت متأكد من حذف «{{ $brand->name }}»؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                title="حذف" aria-label="حذف"
                                                class="group/btn inline-flex items-center justify-center
                                                       w-9 h-9 sm:w-10 sm:h-10
                                                       bg-rose-50 hover:bg-rose-100
                                                       text-rose-700
                                                       border border-rose-100 hover:border-rose-200
                                                       rounded-lg active:scale-95 transition-all duration-200">
                                            <i class="fas fa-trash text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center">
                                <div class="w-20 h-20 mx-auto mb-4
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-tags text-slate-400 text-3xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm mb-1">لا توجد علامات تجارية بعد</p>
                                <p class="text-slate-500 text-xs mb-4">ابدأ بإضافة أول علامة</p>
                                <a href="{{ route('admin.brands.create') }}"
                                   class="group inline-flex items-center gap-2
                                          min-h-[44px] px-5 py-2.5
                                          bg-gradient-to-l from-pink-500 to-rose-600
                                          hover:from-pink-600 hover:to-rose-700
                                          text-white font-bold text-xs sm:text-sm rounded-xl
                                          shadow-lg shadow-pink-500/30
                                          active:scale-95 transition-all duration-300">
                                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                                    <span>إضافة علامة أولى</span>
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($brands as $brand)
                <div class="p-3.5 sm:p-4 space-y-3">

                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            @if($brand->logo_url)
                            <div class="relative w-11 h-11 rounded-lg bg-white border border-slate-200/70 p-1 shrink-0 shadow-sm overflow-hidden">
                                <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}"
                                     class="w-full h-full object-contain"
                                     decoding="async"
                                     fetchpriority="high"
                                     onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded\'><i class=\'fas fa-tag text-slate-400 text-xs\'></i></div>';">
                            </div>
                            @else
                            <div class="w-11 h-11 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center border border-slate-200/70 shrink-0">
                                <i class="fas fa-tag text-slate-400 text-xs"></i>
                            </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $brand->name }}</p>
                                @if($brand->website)
                                <a href="{{ $brand->website }}" target="_blank" rel="noopener"
                                   class="text-[10px] text-indigo-600 inline-flex items-center gap-1 mt-0.5 truncate max-w-full" dir="ltr">
                                    <i class="fas fa-external-link-alt text-[9px]"></i>
                                    {{ parse_url($brand->website, PHP_URL_HOST) }}
                                </a>
                                @endif
                            </div>
                        </div>

                        @if($brand->is_active)
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5
                                     bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5
                                     bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-rose-500"></span>
                            <span>غير نشط</span>
                        </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">المنتجات</p>
                            <p class="font-bold text-slate-800 tabular-nums text-xs">
                                {{ $brand->products_count ?? 0 }}
                            </p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">التمييز</p>
                            <p class="font-bold text-xs">
                                @if($brand->is_featured)
                                <span class="text-amber-700 inline-flex items-center gap-1">
                                    <i class="fas fa-crown text-[10px]"></i>
                                    مميزة
                                </span>
                                @else
                                <span class="text-slate-400">—</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.brands.edit', $brand) }}"
                           class="group/btn flex-1 inline-flex items-center justify-center gap-1.5
                                  min-h-[44px] px-3 py-2.5
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-xs rounded-xl active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                            <span>تعديل</span>
                        </a>

                        <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                              class="inline-flex"
                              onsubmit="return confirm('هل أنت متأكد من حذف «{{ $brand->name }}»؟')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    title="حذف" aria-label="حذف"
                                    class="group/btn inline-flex items-center justify-center
                                           w-11 h-11
                                           bg-rose-50 hover:bg-rose-100
                                           text-rose-700
                                           border border-rose-100 hover:border-rose-200
                                           rounded-xl active:scale-95 transition-all duration-200">
                                <i class="fas fa-trash text-xs group-hover/btn:scale-110 transition-transform"></i>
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
                    <p class="text-slate-700 font-bold text-sm">لا توجد علامات تجارية بعد</p>
                    <p class="text-slate-500 text-xs mt-1 mb-4">ابدأ بإضافة أول علامة</p>
                    <a href="{{ route('admin.brands.create') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2.5
                              bg-gradient-to-l from-pink-500 to-rose-600 text-white
                              font-bold text-xs rounded-xl shadow-lg shadow-pink-500/30
                              active:scale-95 transition-all duration-300">
                        <i class="fas fa-plus text-xs"></i>
                        <span>إضافة علامة أولى</span>
                    </a>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($brands->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $brands->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection@extends('layouts.app')

@section('title', 'إدارة العلامات التجارية')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-pink-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-rose-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-pink-400 to-rose-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-tags text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            العلامات التجارية
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة الماركات بشعاراتها</span>
                            @if($brands->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($brands->total()) }} ماركة</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('admin.brands.create') }}"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-white hover:bg-pink-50 text-pink-700
                          font-bold text-xs sm:text-sm rounded-xl
                          shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5
                          active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة علامة جديدة</span>
                </a>
            </div>
        </div>

        {{-- ═══ Flash ═══ --}}
        @if (session('success'))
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

        {{-- ═══ Table Card ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600
                                shadow-md shadow-pink-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">قائمة العلامات</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $brands->count() }} من {{ number_format($brands->total()) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الشعار</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتجات</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التمييز</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($brands as $brand)
                        <tr class="group hover:bg-pink-50/30 transition-colors duration-200">

                            {{-- الشعار --}}
                            <td class="px-5 py-3.5">
                                @if($brand->logo_url)
                                <div class="relative w-14 h-14 rounded-xl bg-white border border-slate-200/70 p-1.5 shadow-sm hover:scale-105 transition-transform overflow-hidden">
                                    <img src="{{ $brand->logo_url }}"
                                         alt="{{ $brand->name }}"
                                         class="w-full h-full object-contain"
                                         decoding="async"
                                         fetchpriority="high"
                                         onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg\'><i class=\'fas fa-tag text-slate-400\'></i></div>';">
                                </div>
                                @else
                                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center border border-slate-200/70">
                                    <i class="fas fa-tag text-slate-400"></i>
                                </div>
                                @endif
                            </td>

                            {{-- الاسم --}}
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900 text-sm">{{ $brand->name }}</p>
                                @if($brand->website)
                                <a href="{{ $brand->website }}" target="_blank" rel="noopener"
                                   class="text-[11px] text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 mt-0.5"
                                   dir="ltr">
                                    <i class="fas fa-external-link-alt text-[10px]"></i>
                                    {{ parse_url($brand->website, PHP_URL_HOST) }}
                                </a>
                                @endif
                            </td>

                            {{-- المنتجات --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1
                                             bg-indigo-50 border border-indigo-200/60 text-indigo-700
                                             rounded-full text-[11px] font-bold tabular-nums">
                                    <i class="fas fa-box text-[9px]"></i>
                                    {{ $brand->products_count ?? 0 }}
                                </span>
                            </td>

                            {{-- التمييز --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($brand->is_featured)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1
                                             bg-amber-100 border border-amber-200/60 text-amber-700
                                             rounded-full text-[11px] font-bold">
                                    <i class="fas fa-crown text-[9px]"></i>
                                    مميزة
                                </span>
                                @else
                                <span class="text-slate-400 text-xs">—</span>
                                @endif
                            </td>

                            {{-- الحالة --}}
                            <td class="px-5 py-3.5 text-center">
                                @if($brand->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                             bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                             bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>غير نشط</span>
                                </span>
                                @endif
                            </td>

                            {{-- إجراءات --}}
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.brands.edit', $brand) }}"
                                       title="تعديل" aria-label="تعديل"
                                       class="group/btn inline-flex items-center justify-center
                                              w-9 h-9 sm:w-10 sm:h-10
                                              bg-indigo-50 hover:bg-indigo-100
                                              text-indigo-700
                                              border border-indigo-100 hover:border-indigo-200
                                              rounded-lg active:scale-95 transition-all duration-200">
                                        <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                                    </a>

                                    <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                                          class="inline-flex"
                                          onsubmit="return confirm('هل أنت متأكد من حذف «{{ $brand->name }}»؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                title="حذف" aria-label="حذف"
                                                class="group/btn inline-flex items-center justify-center
                                                       w-9 h-9 sm:w-10 sm:h-10
                                                       bg-rose-50 hover:bg-rose-100
                                                       text-rose-700
                                                       border border-rose-100 hover:border-rose-200
                                                       rounded-lg active:scale-95 transition-all duration-200">
                                            <i class="fas fa-trash text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center">
                                <div class="w-20 h-20 mx-auto mb-4
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-tags text-slate-400 text-3xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm mb-1">لا توجد علامات تجارية بعد</p>
                                <p class="text-slate-500 text-xs mb-4">ابدأ بإضافة أول علامة</p>
                                <a href="{{ route('admin.brands.create') }}"
                                   class="group inline-flex items-center gap-2
                                          min-h-[44px] px-5 py-2.5
                                          bg-gradient-to-l from-pink-500 to-rose-600
                                          hover:from-pink-600 hover:to-rose-700
                                          text-white font-bold text-xs sm:text-sm rounded-xl
                                          shadow-lg shadow-pink-500/30
                                          active:scale-95 transition-all duration-300">
                                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                                    <span>إضافة علامة أولى</span>
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($brands as $brand)
                <div class="p-3.5 sm:p-4 space-y-3">

                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            @if($brand->logo_url)
                            <div class="relative w-11 h-11 rounded-lg bg-white border border-slate-200/70 p-1 shrink-0 shadow-sm overflow-hidden">
                                <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}"
                                     class="w-full h-full object-contain"
                                     decoding="async"
                                     fetchpriority="high"
                                     onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 rounded\'><i class=\'fas fa-tag text-slate-400 text-xs\'></i></div>';">
                            </div>
                            @else
                            <div class="w-11 h-11 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center border border-slate-200/70 shrink-0">
                                <i class="fas fa-tag text-slate-400 text-xs"></i>
                            </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $brand->name }}</p>
                                @if($brand->website)
                                <a href="{{ $brand->website }}" target="_blank" rel="noopener"
                                   class="text-[10px] text-indigo-600 inline-flex items-center gap-1 mt-0.5 truncate max-w-full" dir="ltr">
                                    <i class="fas fa-external-link-alt text-[9px]"></i>
                                    {{ parse_url($brand->website, PHP_URL_HOST) }}
                                </a>
                                @endif
                            </div>
                        </div>

                        @if($brand->is_active)
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5
                                     bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5
                                     bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-rose-500"></span>
                            <span>غير نشط</span>
                        </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">المنتجات</p>
                            <p class="font-bold text-slate-800 tabular-nums text-xs">
                                {{ $brand->products_count ?? 0 }}
                            </p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">التمييز</p>
                            <p class="font-bold text-xs">
                                @if($brand->is_featured)
                                <span class="text-amber-700 inline-flex items-center gap-1">
                                    <i class="fas fa-crown text-[10px]"></i>
                                    مميزة
                                </span>
                                @else
                                <span class="text-slate-400">—</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.brands.edit', $brand) }}"
                           class="group/btn flex-1 inline-flex items-center justify-center gap-1.5
                                  min-h-[44px] px-3 py-2.5
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-xs rounded-xl active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                            <span>تعديل</span>
                        </a>

                        <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                              class="inline-flex"
                              onsubmit="return confirm('هل أنت متأكد من حذف «{{ $brand->name }}»؟')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    title="حذف" aria-label="حذف"
                                    class="group/btn inline-flex items-center justify-center
                                           w-11 h-11
                                           bg-rose-50 hover:bg-rose-100
                                           text-rose-700
                                           border border-rose-100 hover:border-rose-200
                                           rounded-xl active:scale-95 transition-all duration-200">
                                <i class="fas fa-trash text-xs group-hover/btn:scale-110 transition-transform"></i>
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
                    <p class="text-slate-700 font-bold text-sm">لا توجد علامات تجارية بعد</p>
                    <p class="text-slate-500 text-xs mt-1 mb-4">ابدأ بإضافة أول علامة</p>
                    <a href="{{ route('admin.brands.create') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2.5
                              bg-gradient-to-l from-pink-500 to-rose-600 text-white
                              font-bold text-xs rounded-xl shadow-lg shadow-pink-500/30
                              active:scale-95 transition-all duration-300">
                        <i class="fas fa-plus text-xs"></i>
                        <span>إضافة علامة أولى</span>
                    </a>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($brands->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $brands->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection