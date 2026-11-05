@extends('layouts.app')
@section('title', 'أسباب الإرجاع')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-list-ul text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">أسباب الإرجاع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة أسباب الإرجاع المتاحة للعملاء</span>
                            @if($reasons->total() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($reasons->total()) }} سبب</span>
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.returns.reasons.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> إضافة سبب
                </a>
            </div>
        </div>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">السبب</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفئة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($reasons as $reason)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900 text-sm">{{ $reason->reason_ar }}</p>
                                @if($reason->reason_en)
                                    <p class="text-[11px] text-slate-500 mt-0.5" dir="ltr">{{ $reason->reason_en }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @php
                                    $catLabels = ['defective'=>'معيب','wrong_item'=>'منتج خاطئ','not_as_described'=>'لا يطابق الوصف','changed_mind'=>'تغيير رأي','late_delivery'=>'تأخر التسليم','other'=>'أخرى'];
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200/50 rounded-full text-[11px] font-bold">{{ $catLabels[$reason->category] ?? $reason->category }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($reason->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.returns.reasons.edit', $reason) }}" title="تعديل"
                                       class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-edit text-[10px]"></i>
                                    </a>
                                    <form action="{{ route('admin.returns.reasons.toggle', $reason) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit" title="{{ $reason->is_active ? 'تعطيل' : 'تفعيل' }}"
                                                class="inline-flex items-center justify-center w-9 h-9 border rounded-lg active:scale-95 transition-all {{ $reason->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-100 hover:border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-100 hover:border-emerald-200' }}">
                                            <i class="fas fa-power-off text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($reasons as $reason)
                @php
                    $catLabels = ['defective'=>'معيب','wrong_item'=>'منتج خاطئ','not_as_described'=>'لا يطابق الوصف','changed_mind'=>'تغيير رأي','late_delivery'=>'تأخر التسليم','other'=>'أخرى'];
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $reason->reason_ar }}</p>
                            @if($reason->reason_en)
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate" dir="ltr">{{ $reason->reason_en }}</p>
                            @endif
                        </div>
                        @if($reason->is_active)
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> نشط</span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-slate-400"></span> معطل</span>
                        @endif
                    </div>
                    <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center">
                        <span class="text-[10px] text-slate-500">الفئة</span>
                        <span class="text-[11px] font-bold text-indigo-700">{{ $catLabels[$reason->category] ?? $reason->category }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.returns.reasons.edit', $reason) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all"><i class="fas fa-edit text-[10px]"></i> تعديل</a>
                        <form action="{{ route('admin.returns.reasons.toggle', $reason) }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-amber-50 text-amber-700 rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-power-off text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-list text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد أسباب</p>
                </div>
                @endforelse
            </div>

            @if($reasons->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $reasons->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection