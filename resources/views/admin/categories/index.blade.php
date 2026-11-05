@extends('layouts.app')

@section('title', 'إدارة التصنيفات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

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
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">التصنيفات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة شجرة التصنيفات بصورها وخصائصها</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.categories.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> إضافة تصنيف جديد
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

        {{-- ═══ Table ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            
            {{-- Desktop Header --}}
            <div class="hidden lg:block bg-slate-50 border-b border-slate-200">
                <div class="flex w-full px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <div class="flex-1 text-start">التصنيف</div>
                    <div class="w-48 text-start">الرابط</div>
                    <div class="w-32 text-start">المنتجات</div>
                    <div class="w-32 text-start">الحالة</div>
                    <div class="w-[280px] text-end">إجراءات</div>
                </div>
            </div>

            {{-- Rows (Table on Desktop, Cards on Mobile) --}}
            <div class="divide-y divide-slate-100">
                @forelse($categories as $category)
                    @include('admin.categories.partials.category-row', ['category' => $category, 'depth' => 0])
                @empty
                    <div class="p-12 text-center">
                        <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-folder-open text-slate-400 text-3xl"></i></div>
                        <p class="text-slate-700 font-bold text-sm mb-4">لا توجد تصنيفات بعد</p>
                        <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 text-white rounded-xl shadow-lg font-bold text-sm hover:bg-indigo-700 transition">
                            <i class="fas fa-plus"></i> إضافة تصنيف أول
                        </a>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection