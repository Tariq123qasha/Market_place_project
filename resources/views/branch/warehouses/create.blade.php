@extends('layouts.app')
@section('title', 'إضافة مستودع جديد')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8 max-w-2xl">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-warehouse text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إضافة مستودع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>أنشئ مستودعاً جديداً لتخزين منتجاتك</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('branch.warehouses.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs rounded-xl backdrop-blur-sm transition-all">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>العودة للقائمة</span>
                </a>
            </div>
        </div>

        {{-- Form --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <form action="{{ route('branch.warehouses.store') }}" method="POST">
                @csrf
                <div class="p-4 sm:p-5 md:p-6 space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">اسم المستودع <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: المستودع الرئيسي"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('name') border-rose-300 @enderror">
                        @error('name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">المدينة <span class="text-rose-500">*</span></label>
                        <input type="text" name="city" value="{{ old('city') }}" required placeholder="الرياض"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('city') border-rose-300 @enderror">
                        @error('city')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">العنوان</label>
                        <textarea name="address" rows="2" placeholder="العنوان التفصيلي"
                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ old('address') }}</textarea>
                    </div>
                </div>

                <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                    <button type="submit"
                            class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                        <i class="fas fa-save text-xs"></i>
                        <span>حفظ المستودع</span>
                    </button>
                    <a href="{{ route('branch.warehouses.index') }}"
                       class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">
                        إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection