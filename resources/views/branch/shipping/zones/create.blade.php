@extends('layouts.app')
@section('title', 'منطقة شحن جديدة')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8 max-w-3xl">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 shadow-xl shadow-emerald-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-map-marked-alt text-white text-base sm:text-xl"></i></div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">منطقة شحن جديدة</h1>
                    <p class="text-[10px] sm:text-xs text-emerald-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> أنشئ منطقة جغرافية لتغطية الشحن</p>
                </div>
            </div>
        </div>

        <form action="{{ route('branch.shipping.zones.store') }}" method="POST" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @csrf
            <div class="p-4 sm:p-5 md:p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم المنطقة <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="مثال: المدن الرئيسية" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الدول <span class="text-rose-500">*</span></label>
                    <input type="text" name="countries[]" value="SA" placeholder="SA" dir="ltr" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">المدن <span class="text-slate-400 font-normal">(افصل بفاصلة)</span></label>
                    <input type="text" name="cities[]" placeholder="الرياض, جدة, الدمام" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">المناطق <span class="text-slate-400 font-normal">(اختياري)</span></label>
                    <input type="text" name="regions[]" placeholder="مثال: المنطقة الوسطى" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                </div>
            </div>
            <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-save text-xs"></i>
                    <span>حفظ المنطقة</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection