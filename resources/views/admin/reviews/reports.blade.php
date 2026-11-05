@extends('layouts.app')
@section('title', 'بلاغات المراجعات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-rose-950 to-slate-900 shadow-xl shadow-rose-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-rose-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-red-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-rose-400 to-red-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-flag text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">بلاغات المراجعات</h1>
                        <p class="text-[10px] sm:text-xs text-rose-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>مراجعة وإدارة البلاغات المقدمة ضد التقييمات</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.reviews.index') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة للمراجعات
                </a>
            </div>
        </div>

        {{-- ═══ Reports List ═══ --}}
        <div class="max-w-4xl mx-auto w-full space-y-4">
            @forelse($reports as $report)
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 space-y-4">
                    
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center shrink-0 text-slate-500">
                                <i class="fas fa-user text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $report->review->customer->user->full_name }}</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">مُبلِّغ عن المراجعة</p>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">
                            <i class="fas fa-exclamation-triangle text-[9px]"></i> بلاغ
                        </span>
                    </div>

                    {{-- Review Content --}}
                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3 sm:p-4">
                        <p class="text-sm text-slate-700 leading-relaxed">{{ $report->review->content }}</p>
                    </div>

                    {{-- Report Details --}}
                    <div class="space-y-2">
                        <div class="flex items-start gap-2">
                            <span class="text-[11px] font-bold text-slate-500 w-20 shrink-0 mt-0.5">سبب البلاغ:</span>
                            <span class="text-xs font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded">{{ $report->reason }}</span>
                        </div>
                        @if($report->reason_details)
                        <div class="flex items-start gap-2">
                            <span class="text-[11px] font-bold text-slate-500 w-20 shrink-0 mt-0.5">تفاصيل:</span>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ $report->reason_details }}</span>
                        </div>
                        @endif
                    </div>

                    {{-- Action Form --}}
                    <form action="{{ route('admin.reviews.handle-report', $report) }}" method="POST" class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row gap-2 sm:gap-3">
                        @csrf
                        <select name="action" class="w-full sm:flex-1 min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none transition-all">
                            <option value="review_hidden">إخفاء المراجعة</option>
                            <option value="review_deleted">حذف المراجعة</option>
                            <option value="warning_sent">إرسال تحذير</option>
                            <option value="dismissed">تجاهل البلاغ</option>
                        </select>
                        <button type="submit" class="w-full sm:w-auto min-h-[44px] px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md shadow-indigo-500/30 active:scale-95 transition-all">
                            تنفيذ
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-12 text-center">
                <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-flag text-slate-300 text-3xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 mb-2 text-lg">لا توجد بلاغات</h3>
                <p class="text-slate-500 text-sm">لم يتم الإبلاغ عن أي مراجعة حتى الآن.</p>
            </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($reports->hasPages())
        <div class="max-w-4xl mx-auto w-full mt-4">
            {{ $reports->links() }}
        </div>
        @endif
    </div>
</div>
@endsection