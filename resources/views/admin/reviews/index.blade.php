@extends('layouts.app')

@section('title', 'إدارة المراجعات')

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
                            <i class="fas fa-star text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة المراجعات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>مراجعة وإدارة جميع تقييمات المنتجات</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.reviews.reports') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-rose-500/20 hover:bg-rose-500/30 text-rose-100 hover:text-white ring-1 ring-rose-400/30 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-flag text-xs"></i> البلاغات
                    @if(isset($pendingReportsCount) && $pendingReportsCount > 0)
                        <span class="ms-1 inline-flex items-center justify-center min-w-[24px] h-6 px-2 bg-rose-500 text-white rounded-full tabular-nums text-[11px]">{{ $pendingReportsCount }}</span>
                    @endif
                </a>
            </div>
        </div>

        {{-- ═══ Alerts ═══ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- ═══ Stats ═══ --}}
        @php
            $totalReviews = \App\Models\Review::count();
            $pendingReviews = \App\Models\Review::where('status', 'pending')->count();
            $hiddenReviews = \App\Models\Review::where('status', 'hidden')->count();
            $rejectedReviews = \App\Models\Review::where('status', 'rejected')->count();
            $flaggedReviews = \App\Models\Review::where('status', 'flagged')->count();
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center"><i class="fas fa-comments text-slate-500 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">الإجمالي</span></div>
                <p class="text-xl font-bold text-slate-900 tabular-nums">{{ $totalReviews }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-amber-100 flex items-center justify-center"><i class="fas fa-clock text-amber-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">قيد المراجعة</span></div>
                <p class="text-xl font-bold text-amber-600 tabular-nums">{{ $pendingReviews }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-orange-100 flex items-center justify-center"><i class="fas fa-eye-slash text-orange-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">مخفية</span></div>
                <p class="text-xl font-bold text-orange-600 tabular-nums">{{ $hiddenReviews }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-rose-100 flex items-center justify-center"><i class="fas fa-times-circle text-rose-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">مرفوضة</span></div>
                <p class="text-xl font-bold text-rose-600 tabular-nums">{{ $rejectedReviews }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-violet-100 flex items-center justify-center"><i class="fas fa-flag text-violet-600 text-[10px]"></i></div><span class="text-[10px] text-slate-500 font-bold">مُبلّغ عنها</span></div>
                <p class="text-xl font-bold text-violet-600 tabular-nums">{{ $flaggedReviews }}</p>
            </div>
        </div>

        {{-- ═══ Filters ═══ --}}
        <form action="{{ route('admin.reviews.index') }}" method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-end">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">بحث</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="اسم العميل أو نص المراجعة..."
                           class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
                    <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">جميع الحالات</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>قيد المراجعة</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>منشور</option>
                        <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>مخفي</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>مرفوض</option>
                        <option value="flagged" {{ request('status') === 'flagged' ? 'selected' : '' }}>مُبلّغ</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">التقييم</label>
                    <select name="rating" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل التقييمات</option>
                        @for($i=5;$i>=1;$i--)
                        <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} نجوم</option>
                        @endfor
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                    </button>
                    @if(request()->hasAny(['search','status','rating']))
                        <a href="{{ route('admin.reviews.index') }}" class="min-h-[44px] px-4 py-2 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-xl text-sm font-bold flex items-center justify-center transition-all">
                            إلغاء
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- ═══ Table ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتج</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التقييم</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">شراء موثوق</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($reviews as $review)
                        @php
                            $statusClasses = [
                                'approved' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
                                'pending' => 'bg-amber-100 text-amber-700 ring-amber-200/50',
                                'hidden' => 'bg-orange-100 text-orange-700 ring-orange-200/50',
                                'rejected' => 'bg-rose-100 text-rose-700 ring-rose-200/50',
                                'flagged' => 'bg-violet-100 text-violet-700 ring-violet-200/50',
                            ];
                            $statusLabels = [
                                'approved' => 'منشور', 'pending' => 'قيد المراجعة', 'hidden' => 'مخفي', 'rejected' => 'مرفوض', 'flagged' => 'مُبلّغ'
                            ];
                            $badgeClass = $statusClasses[$review->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $review->customer->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($review->customer->user->full_name) }}"
                                         class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0"
                                         decoding="async"
                                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($review->customer->user->full_name ?? 'User') }}&background=6366f1&color=fff';">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-sm truncate">{{ $review->customer->user->full_name }}</p>
                                        <p class="text-[11px] text-slate-500 tabular-nums mt-0.5">{{ $review->created_at->format('Y-m-d') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-900 text-sm line-clamp-1 max-w-[200px]">{{ $review->product->name }}</p>
                                <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ Str::limit($review->content, 50) }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="text-amber-500 text-sm">{{ str_repeat('⭐', $review->rating) }}</span>
                                <p class="text-[10px] text-slate-500 tabular-nums mt-1">{{ $review->rating }} / 5</p>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ring-1 {{ $badgeClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span> {{ $statusLabels[$review->status] ?? $review->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($review->is_verified_purchase)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-50 text-emerald-600"><i class="fas fa-check-circle text-xs"></i></span>
                                @else
                                    <span class="text-slate-300 text-sm">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($review->status !== 'approved')
                                    <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit" title="قبول" class="inline-flex items-center justify-center w-9 h-9 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-100 hover:border-emerald-200 rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-check text-[10px]"></i>
                                        </button>
                                    </form>
                                    @endif

                                    @if($review->status !== 'hidden')
                                    <form action="{{ route('admin.reviews.hide', $review) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit" title="إخفاء" class="inline-flex items-center justify-center w-9 h-9 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-100 hover:border-amber-200 rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-eye-slash text-[10px]"></i>
                                        </button>
                                    </form>
                                    @endif

                                    <button type="button" onclick="openRejectModal({{ $review->id }})" title="رفض" class="inline-flex items-center justify-center w-9 h-9 bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-100 hover:border-orange-200 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-times text-[10px]"></i>
                                    </button>

                                    <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف هذه المراجعة نهائياً؟')">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="حذف" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-100 hover:border-rose-200 rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-comments text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد مراجعات</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($reviews as $review)
                @php
                    $statusClasses = [
                        'approved' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
                        'pending' => 'bg-amber-100 text-amber-700 ring-amber-200/50',
                        'hidden' => 'bg-orange-100 text-orange-700 ring-orange-200/50',
                        'rejected' => 'bg-rose-100 text-rose-700 ring-rose-200/50',
                        'flagged' => 'bg-violet-100 text-violet-700 ring-violet-200/50',
                    ];
                    $statusLabels = ['approved' => 'منشور', 'pending' => 'قيد المراجعة', 'hidden' => 'مخفي', 'rejected' => 'مرفوض', 'flagged' => 'مُبلّغ'];
                    $badgeClass = $statusClasses[$review->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50';
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <img src="{{ $review->customer->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($review->customer->user->full_name) }}"
                                 class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($review->customer->user->full_name ?? 'User') }}&background=6366f1&color=fff';">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $review->customer->user->full_name }}</p>
                                <p class="text-[10px] text-slate-500 tabular-nums mt-0.5">{{ $review->created_at->format('Y-m-d') }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ring-1 {{ $badgeClass }}">
                            {{ $statusLabels[$review->status] ?? $review->status }}
                        </span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 space-y-1">
                        <p class="font-bold text-slate-800 text-xs truncate">{{ $review->product->name }}</p>
                        <p class="text-[11px] text-slate-500 line-clamp-2">{{ $review->content }}</p>
                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60">
                            <span class="text-[10px] text-amber-500">{{ str_repeat('⭐', $review->rating) }}</span>
                            @if($review->is_verified_purchase)
                                <span class="text-[10px] text-emerald-600 font-bold"><i class="fas fa-check-circle"></i> موثوق</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 pt-1">
                        @if($review->status !== 'approved')
                        <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" class="flex-1 inline-flex">
                            @csrf
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-emerald-50 text-emerald-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> قبول
                            </button>
                        </form>
                        @endif
                        @if($review->status !== 'hidden')
                        <form action="{{ route('admin.reviews.hide', $review) }}" method="POST" class="flex-1 inline-flex">
                            @csrf
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-amber-50 text-amber-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-eye-slash text-[10px]"></i> إخفاء
                            </button>
                        </form>
                        @endif
                        <button type="button" onclick="openRejectModal({{ $review->id }})" class="inline-flex items-center justify-center w-11 h-11 bg-orange-50 text-orange-700 rounded-xl active:scale-95 transition-all" title="رفض">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                        <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف هذه المراجعة نهائياً؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-11 h-11 bg-rose-50 text-rose-700 rounded-xl active:scale-95 transition-all" title="حذف">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-comments text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد مراجعات</p>
                </div>
                @endforelse
            </div>

            @if($reviews->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $reviews->links() }}</div>
            @endif
        </div>
    </div>
</div>

{{-- ═══ Modal ═══ --}}
<div id="rejectModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeRejectModal()"></div>
        <div class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-200/50">
            <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0"><i class="fas fa-times"></i></div>
                <h3 class="text-lg font-bold text-slate-900">رفض المراجعة</h3>
            </div>
            <form id="rejectForm" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">سبب الرفض</label>
                    <textarea name="reason" rows="3" placeholder="اكتب سبب الرفض هنا..." class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50 outline-none transition-all resize-none"></textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 min-h-[44px] px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all">تأكيد الرفض</button>
                    <button type="button" onclick="closeRejectModal()" class="px-5 py-2 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openRejectModal(reviewId) {
        document.getElementById('rejectModal').classList.remove('hidden');
        document.getElementById('rejectForm').action = "{{ route('admin.reviews.reject', ['review' => ':id']) }}".replace(':id', reviewId);
    }

    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
    }
</script>
@endpush