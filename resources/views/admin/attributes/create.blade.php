@extends('layouts.app')

@section('title', 'إضافة خاصية جديدة')

@php
    $typeOptions = [
        'text'         => ['label' => 'نص',              'icon' => 'fa-font',      'desc' => 'قيمة نصية حرة'],
        'number'       => ['label' => 'رقم',             'icon' => 'fa-hashtag',   'desc' => 'قيمة رقمية'],
        'boolean'      => ['label' => 'نعم/لا',          'icon' => 'fa-toggle-on', 'desc' => 'صح أو خطأ'],
        'select'       => ['label' => 'قائمة منسدلة',    'icon' => 'fa-list',      'desc' => 'خيار واحد من قائمة'],
        'multi_select' => ['label' => 'متعدد الاختيار',   'icon' => 'fa-list-check','desc' => 'عدة خيارات'],
        'color'        => ['label' => 'لون',             'icon' => 'fa-palette',   'desc' => 'لون من لوحة'],
        'image'        => ['label' => 'صورة',            'icon' => 'fa-image',     'desc' => 'رفع صورة'],
        'date'         => ['label' => 'تاريخ',           'icon' => 'fa-calendar',  'desc' => 'تاريخ'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ route('admin.attributes.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للقائمة</span>
            </a>

            <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                        shadow-xl shadow-indigo-950/10
                        p-5 sm:p-6">
                <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.03]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

                <div class="relative flex items-center gap-3 sm:gap-4">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-plus text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            إضافة خاصية جديدة
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            الاسم والنوع وخيارات التصفية
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             FORM
        ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ route('admin.attributes.store') }}" method="POST" class="space-y-4 sm:space-y-5">
            @csrf

            {{-- ═══ 1. المعلومات الأساسية ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-tag text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            المعلومات الأساسية
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            الاسم والنوع
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- Name --}}
                    <div>
                        <label for="name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-font text-indigo-500 text-[10px] me-1"></i>
                            اسم الخاصية <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative group">
                            <i class="fas fa-tag absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-300 group-focus-within:text-indigo-500
                                      text-[11px] transition-colors pointer-events-none"></i>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   required
                                   placeholder="مثال: اللون، المقاس"
                                   class="w-full pe-10 ps-3 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400
                                          focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                          outline-none transition-all duration-200
                                          @error('name') border-rose-300 bg-rose-50 @enderror">
                        </div>
                        @error('name')
                        <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    {{-- Type --}}
                    <div>
                        <label for="type" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-th text-indigo-500 text-[10px] me-1"></i>
                            النوع <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select name="type"
                                    id="type"
                                    required
                                    class="w-full ps-3 pe-10 py-3
                                           min-h-[48px]
                                           appearance-none
                                           text-xs sm:text-sm
                                           bg-slate-50 hover:bg-slate-100
                                           border-2 border-slate-200
                                           rounded-xl
                                           text-slate-900
                                           focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                           outline-none transition-all duration-200
                                           @error('type') border-rose-300 bg-rose-50 @enderror">
                                @foreach($typeOptions as $key => $opt)
                                <option value="{{ $key }}" @selected(old('type') === $key)>
                                    {{ $opt['label'] }} — {{ $opt['desc'] }}
                                </option>
                                @endforeach
                            </select>
                            <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                        @error('type')
                        <p class="text-rose-500 text-[10px] mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- ═══ 2. الخيارات ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-sliders-h text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            الخيارات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            التصفية والإلزام
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5">

                    {{-- is_filterable --}}
                    <label class="group flex items-start gap-3
                                  p-3.5 sm:p-4
                                  min-h-[52px]
                                  bg-gradient-to-l from-emerald-50/50 via-teal-50/30 to-emerald-50/50
                                  border-2 border-slate-200/70 hover:border-emerald-300
                                  rounded-xl
                                  cursor-pointer
                                  transition-all duration-200">
                        <input type="checkbox"
                               id="is_filterable"
                               name="is_filterable"
                               value="1"
                               checked
                               class="custom-checkbox shrink-0 mt-0.5">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm flex items-center gap-1.5">
                                <i class="fas fa-filter text-emerald-500 text-[10px]"></i>
                                قابلة للتصفية
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
                                ستظهر في فلاتر البحث بالمنتجات
                            </p>
                        </div>
                    </label>

                    {{-- is_required --}}
                    <label class="group flex items-start gap-3
                                  p-3.5 sm:p-4
                                  min-h-[52px]
                                  bg-gradient-to-l from-amber-50/50 via-orange-50/30 to-amber-50/50
                                  border-2 border-slate-200/70 hover:border-amber-300
                                  rounded-xl
                                  cursor-pointer
                                  transition-all duration-200">
                        <input type="checkbox"
                               id="is_required"
                               name="is_required"
                               value="1"
                               {{ old('is_required') ? 'checked' : '' }}
                               class="custom-checkbox shrink-0 mt-0.5">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm flex items-center gap-1.5">
                                <i class="fas fa-asterisk text-amber-500 text-[10px]"></i>
                                إلزامية
                            </p>
                            <p class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
                                يجب إدخالها عند إضافة منتج
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- ═══ Submit ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5
                        flex flex-col sm:flex-row gap-2 sm:gap-3">

                <button type="submit"
                        class="group flex-1 inline-flex items-center justify-center gap-2
                               min-h-[52px] px-6
                               bg-gradient-to-l from-indigo-600 to-purple-600
                               hover:from-indigo-700 hover:to-purple-700
                               text-white font-bold text-xs sm:text-sm
                               rounded-xl
                               shadow-lg shadow-indigo-500/30
                               hover:shadow-xl hover:shadow-indigo-500/40
                               hover:-translate-y-0.5
                               active:scale-[0.98]
                               transition-all duration-300">
                    <i class="fas fa-save text-xs
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span>حفظ الخاصية</span>
                </button>

                <a href="{{ route('admin.attributes.index') }}"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[52px] px-6
                          bg-white hover:bg-slate-50
                          border-2 border-slate-200 hover:border-slate-300
                          text-slate-700 font-bold text-xs sm:text-sm
                          rounded-xl
                          active:scale-[0.98]
                          transition-all duration-200">
                    <i class="fas fa-times text-xs
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إلغاء</span>
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .custom-checkbox {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        width: 20px;
        height: 20px;
        border: 2px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        cursor: pointer;
        position: relative;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .custom-checkbox:hover {
        border-color: #94a3b8;
    }
    .custom-checkbox:checked {
        background: linear-gradient(to bottom right, #10b981, #0d9488);
        border-color: #10b981;
        box-shadow: 0 2px 8px -2px rgba(16, 185, 129, 0.4);
    }
    .custom-checkbox:checked::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 5px;
        height: 10px;
        border: solid white;
        border-width: 0 2px 2px 0;
        transform: translate(-50%, -60%) rotate(45deg);
    }
    .custom-checkbox:focus-visible {
        outline: 2px solid #6366f1;
        outline-offset: 2px;
    }
</style>
@endpush