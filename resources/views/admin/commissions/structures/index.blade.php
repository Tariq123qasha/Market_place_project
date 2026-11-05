@extends('layouts.app')
@section('title', 'هياكل العمولات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-layer-group text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">هياكل العمولات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة قواعد ونسب العمولات</span>
                            @if($structures->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($structures->total()) }} هيكل</span>
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.commissions.structures.create') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                          bg-white hover:bg-slate-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl
                          shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>هيكل جديد</span>
                </a>
            </div>
        </div>

        {{-- ═══ Table ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النطاق</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">القيمة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الأولوية</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($structures as $structure)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5 font-bold text-slate-900 text-sm">{{ $structure->name }}</td>
                            <td class="px-5 py-3.5">
                                @switch($structure->scope_type)
                                    @case('platform') <span class="inline-flex items-center px-2 py-1 rounded-md bg-slate-100 text-slate-700 text-[11px] font-bold">عام</span> @break
                                    @case('category') <span class="inline-flex items-center px-2 py-1 rounded-md bg-cyan-50 text-cyan-700 border border-cyan-200/50 text-[11px] font-bold">تصنيف</span> @break
                                    @case('branch') <span class="inline-flex items-center px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/50 text-[11px] font-bold">فرع</span> @break
                                    @case('product') <span class="inline-flex items-center px-2 py-1 rounded-md bg-violet-50 text-violet-700 border border-violet-200/50 text-[11px] font-bold">منتج</span> @break
                                @endswitch
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700 font-medium">
                                @switch($structure->type)
                                    @case('percentage') نسبة مئوية @break
                                    @case('fixed') مبلغ ثابت @break
                                    @case('mixed') مختلط @break
                                    @case('tiered') متدرج @break
                                @endswitch
                            </td>
                            <td class="px-5 py-3.5 text-sm font-bold text-slate-900">
                                @if($structure->type === 'percentage')
                                    {{ $structure->percentage_rate }}%
                                @elseif($structure->type === 'fixed')
                                    {{ number_format($structure->fixed_amount, 2) }} ر.س
                                @elseif($structure->type === 'mixed')
                                    {{ $structure->percentage_rate }}% + {{ number_format($structure->fixed_amount, 2) }} ر.س
                                @else
                                    <span class="text-indigo-600">مُتدرج (شرائح)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center tabular-nums text-sm text-slate-600">{{ $structure->priority }}</td>
                            <td class="px-5 py-3.5 text-center">
                                @if($structure->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> نشط</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.commissions.structures.edit', $structure) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all duration-200">
                                        <i class="fas fa-edit text-[10px]"></i>
                                    </a>
                                    <form action="{{ route('admin.commissions.structures.destroy', $structure) }}" method="POST" onsubmit="return confirm('حذف هذا الهيكل؟')" class="inline-flex">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="حذف" class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all duration-200">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-layer-group text-slate-400 text-xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد هياكل عمولات</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($structures as $structure)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-900 text-sm">{{ $structure->name }}</p>
                            <div class="flex items-center gap-2 mt-1">
                                @switch($structure->scope_type)
                                    @case('platform') <span class="text-[10px] bg-slate-100 px-1.5 py-0.5 rounded text-slate-600">عام</span> @break
                                    @case('category') <span class="text-[10px] bg-cyan-50 px-1.5 py-0.5 rounded text-cyan-700">تصنيف</span> @break
                                    @case('branch') <span class="text-[10px] bg-emerald-50 px-1.5 py-0.5 rounded text-emerald-700">فرع</span> @break
                                    @case('product') <span class="text-[10px] bg-violet-50 px-1.5 py-0.5 rounded text-violet-700">منتج</span> @break
                                @endswitch
                            </div>
                        </div>
                        @if($structure->is_active)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> نشط</span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-slate-400"></span> معطل</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">القيمة</p>
                            <p class="font-bold text-slate-800 text-xs">
                                @if($structure->type === 'percentage') {{ $structure->percentage_rate }}%
                                @elseif($structure->type === 'fixed') {{ number_format($structure->fixed_amount, 2) }} ر.س
                                @elseif($structure->type === 'mixed') {{ $structure->percentage_rate }}% + {{ number_format($structure->fixed_amount, 2) }}
                                @else متدرج @endif
                            </p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">الأولوية</p>
                            <p class="font-bold text-slate-800 text-xs">{{ $structure->priority }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="{{ route('admin.commissions.structures.edit', $structure) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px]"></i> تعديل
                        </a>
                        <form action="{{ route('admin.commissions.structures.destroy', $structure) }}" method="POST" onsubmit="return confirm('حذف هذا الهيكل؟')" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center text-slate-500 font-bold text-sm">لا توجد هياكل عمولات</div>
                @endforelse
            </div>

            @if($structures->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $structures->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection