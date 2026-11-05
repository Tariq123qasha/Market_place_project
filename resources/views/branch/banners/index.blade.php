@extends('layouts.app')

@section('title', 'بانراتي الإعلانية')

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
                            <i class="fas fa-image text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">بانراتي الإعلانية</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة البانرات الخاصة بك</span>
                            @if($banners->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($banners->total()) }} بانر</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="{{ route('branch.banners.create') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إنشاء بانر</span>
                </a>
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- Banners Grid --}}
        @if($banners->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            @foreach($banners as $banner)
            <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-xl hover:-translate-y-1 hover:border-indigo-200 transition-all duration-300 overflow-hidden flex flex-col">

                {{-- Image --}}
                <div class="relative aspect-video bg-slate-100 overflow-hidden">
                    @if($banner->image_url_desktop)
                    <img src="{{ asset('uploads/' . $banner->image_url_desktop) }}"
                         alt="{{ $banner->title }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                         decoding="async"
                         fetchpriority="high"
                         onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                    <div style="display:none;" class="w-full h-full flex items-center justify-center bg-gradient-to-br from-indigo-500 to-purple-500">
                        <i class="fas fa-image text-white text-4xl opacity-50"></i>
                    </div>
                    @else
                    <div class="w-full h-full bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center">
                        <i class="fas fa-image text-white text-4xl opacity-50"></i>
                    </div>
                    @endif

                    {{-- Status Badge Overlay --}}
                    <div class="absolute top-3 end-3">
                        @if($banner->is_active)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500 text-white rounded-full text-[10px] font-bold shadow-lg backdrop-blur-sm">
                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-700/90 text-white rounded-full text-[10px] font-bold shadow-lg backdrop-blur-sm">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                            <span>معطل</span>
                        </span>
                        @endif
                    </div>

                    {{-- Placement Overlay --}}
                    <div class="absolute top-3 start-3">
                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-slate-900/60 text-white backdrop-blur-sm rounded-full text-[10px] font-bold">
                            <i class="fas fa-map-marker-alt text-[8px]"></i>
                            <span>{{ $banner->placement }}</span>
                        </span>
                    </div>
                </div>

                {{-- Content --}}
                <div class="p-4 sm:p-5 flex-1 flex flex-col">
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base truncate mb-2">{{ $banner->title }}</h3>
                    @if($banner->subtitle)
                    <p class="text-[11px] text-slate-500 truncate mb-3">{{ $banner->subtitle }}</p>
                    @endif

                    {{-- Actions --}}
                    <div class="mt-auto pt-3 border-t border-slate-100 flex items-center gap-1.5">
                        <a href="{{ route('branch.banners.edit', $banner) }}"
                           class="group/btn flex-1 inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px] group-hover/btn:rotate-12 transition-transform"></i>
                            <span>تعديل</span>
                        </a>
                        <form action="{{ route('branch.banners.destroy', $banner) }}" method="POST"
                              class="inline-flex" onsubmit="return confirm('حذف البانر؟')">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="group/btn inline-flex items-center justify-center w-10 h-10 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all"
                                    title="حذف">
                                <i class="fas fa-trash text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($banners->hasPages())
        <div class="mt-4 sm:mt-6">
            {{ $banners->links() }}
        </div>
        @endif

        @else
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
            <div class="w-20 h-20 sm:w-24 sm:h-24 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
                <i class="fas fa-image text-slate-400 text-3xl sm:text-4xl"></i>
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-800 mb-1">لا توجد بانرات بعد</h2>
            <p class="text-slate-500 text-xs sm:text-sm mb-6">ابدأ بإنشاء بانر إعلاني لجذب انتباه عملائك</p>
            <a href="{{ route('branch.banners.create') }}"
               class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                <i class="fas fa-plus text-xs"></i>
                <span>إنشاء بانر جديد</span>
            </a>
        </div>
        @endif
    </div>
</div>
@endsection