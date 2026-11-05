@extends('layouts.app')
@section('title', 'المستودعات')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-warehouse text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">المستودعات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة مستودعات متجرك</span>
                            @if($warehouses->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($warehouses->total()) }} مستودع</span>
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('branch.warehouses.create') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة مستودع جديد</span>
                </a>
            </div>
        </div>

        {{-- Flash --}}
        @if (session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif

        {{-- Table Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المدينة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">افتراضي</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($warehouses as $warehouse)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-100 to-purple-100 flex items-center justify-center shrink-0 text-indigo-600">
                                        <i class="fas fa-warehouse text-xs"></i>
                                    </div>
                                    <span class="font-bold text-slate-900 text-sm truncate">{{ $warehouse->name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm text-slate-700">{{ $warehouse->city }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($warehouse->is_default)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-full text-[10px] font-bold">
                                    <i class="fas fa-star text-[8px]"></i>
                                    <span>نعم</span>
                                </span>
                                @else
                                <span class="text-slate-400 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($warehouse->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>غير نشط</span>
                                </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('branch.warehouses.edit', $warehouse) }}"
                                       class="group/btn inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                                        <span>تعديل</span>
                                    </a>
                                    <form action="{{ route('branch.warehouses.destroy', $warehouse) }}" method="POST" onsubmit="return confirm('هل أنت متأكد؟')" class="inline-flex">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="group/btn inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-trash text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                                            <span>حذف</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                                    <i class="fas fa-warehouse text-slate-400 text-2xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد مستودعات</p>
                                <p class="text-slate-500 text-xs mt-1">ابدأ بإضافة أول مستودع</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($warehouses as $warehouse)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-100 to-purple-100 flex items-center justify-center shrink-0 text-indigo-600">
                                <i class="fas fa-warehouse text-xs"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $warehouse->name }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                    <i class="fas fa-map-marker-alt text-[9px] text-rose-400"></i>
                                    <span>{{ $warehouse->city }}</span>
                                </p>
                            </div>
                        </div>
                        @if($warehouse->is_active)
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-rose-500"></span>
                            <span>غير نشط</span>
                        </span>
                        @endif
                    </div>

                    @if($warehouse->is_default)
                    <div class="bg-indigo-50 border border-indigo-200/60 rounded-lg p-2 flex items-center gap-1.5">
                        <i class="fas fa-star text-indigo-600 text-[10px]"></i>
                        <span class="text-[10px] font-bold text-indigo-700">المستودع الافتراضي</span>
                    </div>
                    @endif

                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="{{ route('branch.warehouses.edit', $warehouse) }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px]"></i>
                            <span>تعديل</span>
                        </a>
                        <form action="{{ route('branch.warehouses.destroy', $warehouse) }}" method="POST" onsubmit="return confirm('هل أنت متأكد؟')" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-warehouse text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد مستودعات</p>
                    <p class="text-slate-500 text-xs mt-1 mb-4">ابدأ بإضافة أول مستودع</p>
                    <a href="{{ route('branch.warehouses.create') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 text-white font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        <span>إضافة مستودع</span>
                    </a>
                </div>
                @endforelse
            </div>

            @if($warehouses->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $warehouses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection