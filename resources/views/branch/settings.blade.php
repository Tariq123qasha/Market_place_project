@extends('layouts.app')

@section('title', 'إعدادات المتجر')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Flash: Success --}}
        @if (session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        {{-- Flash: Error --}}
        @if (session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-store text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إعدادات المتجر</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>تحديث بيانات المتجر الأساسية ومعلومات التواصل</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @php $store = auth()->user()->branch->store; @endphp

            {{-- Card Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-cog text-white text-[10px]"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">البيانات الأساسية</h2>
            </div>

            <form action="{{ route('branch.settings.update') }}" method="POST" class="p-4 sm:p-6 space-y-4 sm:space-y-5">
                @csrf
                @method('PUT')

                {{-- Store Name --}}
                <div>
                    <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                        <i class="fas fa-tag me-1.5 text-slate-400 text-xs"></i>
                        اسم المتجر
                    </label>
                    <input type="text" name="name" value="{{ old('name', $store->name) }}"
                           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                </div>

                {{-- Store Description --}}
                <div>
                    <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                        <i class="fas fa-align-left me-1.5 text-slate-400 text-xs"></i>
                        وصف المتجر
                    </label>
                    <textarea name="description" rows="4"
                              class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none">{{ old('description', $store->description) }}</textarea>
                </div>

                {{-- Contact Info --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-phone me-1.5 text-slate-400 text-xs"></i>
                            رقم الهاتف
                        </label>
                        <input type="text" name="phone" value="{{ old('phone', $store->phone) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fab fa-whatsapp me-1.5 text-slate-400 text-xs"></i>
                            واتساب
                        </label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', $store->whatsapp) }}" dir="ltr"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    </div>
                </div>

                {{-- Location --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-globe me-1.5 text-slate-400 text-xs"></i>
                            الدولة
                        </label>
                        <input type="text" name="country" value="{{ old('country', $store->country) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                            <i class="fas fa-city me-1.5 text-slate-400 text-xs"></i>
                            المدينة
                        </label>
                        <input type="text" name="city" value="{{ old('city', $store->city) }}"
                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                    </div>
                </div>

                {{-- Address --}}
                <div>
                    <label class="block text-xs sm:text-sm font-medium text-slate-700 mb-2">
                        <i class="fas fa-map-marker-alt me-1.5 text-slate-400 text-xs"></i>
                        العنوان
                    </label>
                    <input type="text" name="address" value="{{ old('address', $store->address) }}"
                           class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                </div>

                {{-- Submit --}}
                <div class="pt-2">
                    <button type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[52px] px-6 sm:px-8 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-bold text-sm sm:text-base rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98]">
                        <i class="fas fa-save"></i>
                        حفظ التغييرات
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
@endsection