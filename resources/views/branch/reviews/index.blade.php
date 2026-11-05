@extends('layouts.app')
@section('title', 'مراجعات المنتجات')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-star text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">مراجعات منتجاتي</h1>
                    <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>آراء العملاء وردودك على منتجاتك</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center"><i class="fas fa-star text-white text-[10px]"></i></div>
                    <span class="text-[10px] text-slate-500 font-bold">متوسط التقييم</span>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-amber-600 tabular-nums">{{ number_format($stats['average'], 1) }} <span class="text-sm text-slate-400 font-normal">/ 5</span></p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center"><i class="fas fa-comments text-white text-[10px]"></i></div>
                    <span class="text-[10px] text-slate-500 font-bold">إجمالي المراجعات</span>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-indigo-600 tabular-nums">{{ $stats['total'] }}</p>
            </div>
        </div>

        {{-- Reviews List --}}
        <div class="space-y-3 sm:space-y-4">
            @forelse($reviews as $review)
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold shrink-0">
                                {{ mb_substr($review->customer->user->full_name ?? '?', 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $review->customer->user->full_name }}</p>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <div class="flex gap-0.5">
                                        @for($i=1;$i<=5;$i++)
                                        <i class="fas fa-star text-[9px] {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-300' }}"></i>
                                        @endfor
                                    </div>
                                    <span class="text-[10px] text-slate-400">•</span>
                                    <span class="text-[10px] text-slate-500 tabular-nums">{{ $review->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="text-sm text-slate-700 leading-relaxed bg-slate-50 rounded-xl p-3 border border-slate-200/60">{{ $review->content }}</p>

                    <p class="text-[11px] text-slate-500 mt-2 inline-flex items-center gap-1 font-bold">
                        <i class="fas fa-box text-[9px] text-slate-400"></i>
                        <span>المنتج: <strong class="text-slate-700">{{ $review->product->name }}</strong></span>
                    </p>

                    @if($review->replies->count() > 0)
                    <div class="mt-3 bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 rounded-xl p-3">
                        <p class="text-[11px] font-bold text-emerald-800 mb-1.5 flex items-center gap-1.5">
                            <i class="fas fa-reply text-[9px]"></i>
                            <span>ردك:</span>
                        </p>
                        @foreach($review->replies as $reply)
                        <p class="text-sm text-emerald-900 leading-relaxed">{{ $reply->content }}</p>
                        @endforeach
                    </div>
                    @else
                    <form action="{{ route('branch.reviews.reply', $review) }}" method="POST" class="mt-3 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input type="text" name="content" placeholder="اكتب رداً..." class="flex-1 min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/30 active:scale-95 transition-all shrink-0">
                            <i class="fas fa-paper-plane text-[10px]"></i>
                            <span>رد</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-12 text-center">
                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-star text-slate-400 text-2xl"></i></div>
                <p class="text-slate-700 font-bold text-sm">لا توجد مراجعات</p>
                <p class="text-slate-500 text-xs mt-1">ستظهر هنا مراجعات العملاء على منتجاتك</p>
            </div>
            @endforelse
        </div>

        @if($reviews->hasPages())
        <div class="mt-4">{{ $reviews->links() }}</div>
        @endif
    </div>
</div>
@endsection