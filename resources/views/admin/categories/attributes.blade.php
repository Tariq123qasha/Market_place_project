@extends('layouts.app')

@section('title', 'خصائص التصنيف: ' . $category->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 shadow-xl shadow-teal-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-teal-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-cyan-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-teal-400 to-cyan-500 blur-md opacity-60"></div>
                        @if($category->image_url)
                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover ring-2 ring-white/20 shadow-lg">
                        @else
                            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                                <i class="fas fa-cubes text-white text-base sm:text-xl"></i>
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">خصائص التصنيف</h1>
                        <p class="text-[10px] sm:text-xs text-teal-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-folder text-[9px]"></i>
                            <span>{{ $category->name }}</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.categories.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>العودة للتصنيفات</span>
                </a>
            </div>
        </div>

        {{-- ═══ Flash ═══ --}}
        @if (session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        {{-- ═══ Info Card ═══ --}}
        <div class="bg-sky-50 border border-sky-200/60 rounded-2xl p-4 flex items-start gap-3">
            <i class="fas fa-info-circle text-sky-500 mt-0.5"></i>
            <div class="text-xs sm:text-sm text-sky-800">
                <p class="font-bold mb-1">كيف تعمل الخصائص؟</p>
                <p class="text-sky-700">عند إضافة منتج في هذا التصنيف، ستظهر الخصائص المُحدَّدة هنا تلقائياً في نموذج الإضافة.</p>
            </div>
        </div>

        {{-- ═══ Form ═══ --}}
        <form action="{{ route('admin.categories.attributes.update', $category) }}" method="POST"
              class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @csrf @method('PUT')

            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50">
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">اختر الخصائص المرتبطة</h2>
                <p class="text-[10px] sm:text-xs text-slate-500 mt-1">حدد الخصائص التي تريد إلزامها أو ربطها بهذا التصنيف</p>
            </div>

            @if($allAttributes->count() > 0)
                <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto">
                    @foreach($allAttributes as $attribute)
                        @php
                            $isAttached = $category->attributes->contains($attribute->id);
                            $pivot = $isAttached ? $category->attributes->find($attribute->id)->pivot : null;
                        @endphp

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between p-4 sm:p-5 hover:bg-indigo-50/30 transition-colors gap-4"
                             x-data="{ checked: {{ $isAttached ? 'true' : 'false' }} }">

                            {{-- Left: checkbox + name --}}
                            <div class="flex items-start sm:items-center gap-3 flex-1">
                                <input type="checkbox" name="attributes[]" value="{{ $attribute->id }}" id="attr_{{ $attribute->id }}" x-model="checked"
                                       class="w-5 h-5 mt-0.5 sm:mt-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                <label for="attr_{{ $attribute->id }}" class="cursor-pointer flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-slate-800 text-sm">{{ $attribute->name }}</span>
                                        <span class="text-[10px] px-2 py-0.5 bg-slate-100 text-slate-500 rounded-md uppercase font-bold tracking-wider">{{ $attribute->type }}</span>
                                        @if($attribute->is_filterable)
                                            <span class="text-[10px] px-2 py-0.5 bg-sky-100 text-sky-700 rounded-md font-bold">
                                                <i class="fas fa-filter text-[8px]"></i> فلترة
                                            </span>
                                        @endif
                                    </div>
                                    @if($attribute->values->count() > 0)
                                        <div class="flex flex-wrap gap-1 mt-2">
                                            @foreach($attribute->values->take(6) as $val)
                                                <span class="text-[10px] px-2 py-0.5 bg-indigo-50 border border-indigo-100 text-indigo-600 rounded-md">{{ $val->value }}</span>
                                            @endforeach
                                            @if($attribute->values->count() > 6)
                                                <span class="text-[10px] px-2 py-0.5 bg-slate-100 text-slate-500 rounded-md">+{{ $attribute->values->count() - 6 }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </label>
                            </div>

                            {{-- Right: is_required + position --}}
                            <div class="flex items-center gap-4 ps-8 sm:ps-0" :class="!checked && 'opacity-40 pointer-events-none'">
                                <label class="flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="is_required[]" value="{{ $attribute->id }}"
                                           class="w-4 h-4 rounded border-slate-300 text-indigo-600 cursor-pointer"
                                           {{ $pivot && $pivot->is_required_override ? 'checked' : '' }}>
                                    <span>إلزامية</span>
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[11px] text-slate-400 font-bold">ترتيب</span>
                                    <input type="number" name="position[{{ $attribute->id }}]" value="{{ $pivot->position ?? 0 }}" min="0"
                                           class="w-16 min-h-[36px] px-2 py-1 bg-slate-50 border border-slate-200 rounded-lg text-sm text-center focus:border-indigo-400 focus:ring-2 focus:ring-indigo-50 outline-none transition-all tabular-nums">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Actions --}}
                <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row gap-3">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-teal-500 to-cyan-600 hover:from-teal-600 hover:to-cyan-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-teal-500/30 hover:shadow-xl active:scale-[0.98] transition-all">
                        <i class="fas fa-save text-xs"></i>
                        <span>حفظ الربط</span>
                    </button>
                    <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</a>
                </div>
            @else
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-cubes text-slate-400 text-2xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm mb-4">لا توجد خصائص معرفة بعد</p>
                    <a href="{{ route('admin.attributes.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 hover:bg-indigo-700 transition">
                        <i class="fas fa-plus"></i> إضافة خاصية أولى
                    </a>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection