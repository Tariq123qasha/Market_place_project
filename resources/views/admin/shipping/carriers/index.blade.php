@extends('layouts.app')
@section('title', 'شركات الشحن')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-sky-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-sky-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-shipping-fast text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">شركات الشحن</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة شركات الشحن والبوابات اللوجستية</span>
                            @if($carriers->total() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($carriers->total()) }} شركة</span>
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.shipping.carriers.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> إضافة شركة
                </a>
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الشعار</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الكود</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">تتبع</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">بوليصة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">أقصى وزن</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">افتراضية</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($carriers as $carrier)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3.5">
                                @if($carrier->logo_url)
                                    <div class="w-10 h-10 rounded-xl bg-white border border-slate-200/70 p-1 shadow-sm shrink-0">
                                        <img src="{{ asset('storage/' . $carrier->logo_url) }}" alt="logo"
                                             class="w-full h-full object-contain"
                                             decoding="async" fetchpriority="high"
                                             onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-slate-100 rounded-lg text-slate-400 text-xs\'><i class=\'fas fa-truck\'></i></div>';">
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400">
                                        <i class="fas fa-truck text-xs"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-900 text-sm">{{ $carrier->display_name }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg" dir="ltr">{{ $carrier->code }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($carrier->supports_tracking)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-50 text-emerald-600"><i class="fas fa-check text-[10px]"></i></span>
                                @else
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-400"><i class="fas fa-times text-[10px]"></i></span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($carrier->supports_label_generation)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-50 text-emerald-600"><i class="fas fa-check text-[10px]"></i></span>
                                @else
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-400"><i class="fas fa-times text-[10px]"></i></span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="text-sm font-bold text-slate-700 tabular-nums">{{ $carrier->max_weight_kg ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($carrier->is_default)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-full text-[10px] font-bold"><i class="fas fa-star text-[9px]"></i> افتراضية</span>
                                @else
                                    <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($carrier->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.shipping.carriers.edit', $carrier) }}" title="تعديل"
                                       class="inline-flex items-center justify-center w-9 h-9 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-100 hover:border-sky-200 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-edit text-[10px]"></i>
                                    </a>
                                    <form action="{{ route('admin.shipping.carriers.toggle', $carrier) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit" title="تفعيل/تعطيل"
                                                class="inline-flex items-center justify-center w-9 h-9 border rounded-lg active:scale-95 transition-all {{ $carrier->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-100 hover:border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-100 hover:border-emerald-200' }}">
                                            <i class="fas fa-power-off text-[10px]"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.shipping.carriers.destroy', $carrier) }}" method="POST" class="inline-flex"
                                          onsubmit="return confirm('هل أنت متأكد من حذف هذه الشركة؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="حذف"
                                                class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-shipping-fast text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد شركات شحن</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($carriers as $carrier)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            @if($carrier->logo_url)
                                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/70 p-1 shadow-sm shrink-0">
                                    <img src="{{ asset('storage/' . $carrier->logo_url) }}" alt="logo"
                                         class="w-full h-full object-contain"
                                         decoding="async"
                                         onerror="this.onerror=null;this.outerHTML='<div class=\'w-full h-full flex items-center justify-center bg-slate-100 rounded text-slate-400 text-xs\'><i class=\'fas fa-truck\'></i></div>';">
                                </div>
                            @else
                                <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 shrink-0">
                                    <i class="fas fa-truck text-xs"></i>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $carrier->display_name }}</p>
                                <span class="font-mono text-[10px] text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded inline-block mt-0.5" dir="ltr">{{ $carrier->code }}</span>
                            </div>
                        </div>
                        @if($carrier->is_active)
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> نشط</span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-slate-400"></span> معطل</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex items-center justify-between">
                            <span class="text-[10px] text-slate-500">يدعم التتبع</span>
                            @if($carrier->supports_tracking)
                                <span class="text-emerald-600"><i class="fas fa-check-circle text-xs"></i></span>
                            @else
                                <span class="text-slate-400"><i class="fas fa-times-circle text-xs"></i></span>
                            @endif
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex items-center justify-between">
                            <span class="text-[10px] text-slate-500">بوليصة</span>
                            @if($carrier->supports_label_generation)
                                <span class="text-emerald-600"><i class="fas fa-check-circle text-xs"></i></span>
                            @else
                                <span class="text-slate-400"><i class="fas fa-times-circle text-xs"></i></span>
                            @endif
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">أقصى وزن</p>
                            <p class="font-bold text-slate-800 text-xs tabular-nums">{{ $carrier->max_weight_kg ?? '—' }} كجم</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">افتراضية</p>
                            <p class="font-bold text-xs">
                                @if($carrier->is_default)
                                    <span class="text-indigo-700"><i class="fas fa-star text-[10px]"></i> نعم</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="{{ route('admin.shipping.carriers.edit', $carrier) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px]"></i> تعديل
                        </a>
                        <form action="{{ route('admin.shipping.carriers.toggle', $carrier) }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-amber-50 text-amber-700 rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-power-off text-xs"></i>
                            </button>
                        </form>
                        <form action="{{ route('admin.shipping.carriers.destroy', $carrier) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف هذه الشركة؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-shipping-fast text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد شركات شحن</p>
                </div>
                @endforelse
            </div>

            @if($carriers->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $carriers->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection