@extends('layouts.app')

@section('title', 'تفاصيل الفرع')

@php
    $statusConfig = [
        'active'    => ['label' => 'نشط',        'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500'],
        'pending'   => ['label' => 'معلق',       'bg' => 'bg-amber-100',   'text' => 'text-amber-700',   'dot' => 'bg-amber-500'],
        'suspended' => ['label' => 'معلق مؤقتاً', 'bg' => 'bg-orange-100',  'text' => 'text-orange-700',  'dot' => 'bg-orange-500'],
    ];
    $st = $statusConfig[$branch->status] ?? ['label' => $branch->status, 'bg' => 'bg-rose-100', 'text' => 'text-rose-700', 'dot' => 'bg-rose-500'];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <img src="{{ $branch->user->avatar_url }}" alt="{{ $branch->user->full_name }}"
                         class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover ring-2 ring-white/20 shadow-lg shrink-0">
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            {{ $branch->user->full_name }}
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 truncate" dir="ltr">
                            {{ $branch->user->email }}
                        </p>
                        <div class="mt-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                         {{ $st['bg'] }} {{ $st['text'] }} rounded-full text-[10px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full {{ $st['dot'] }}"></span>
                                <span>{{ $st['label'] }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <a href="{{ route('admin.branches.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-white/10 hover:bg-white/20
                          text-white ring-1 ring-white/20 hover:ring-white/40
                          backdrop-blur-sm
                          font-bold text-xs sm:text-sm rounded-xl
                          transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>العودة للقائمة</span>
                </a>
            </div>
        </div>

        {{-- ═══ Stats Grid ═══ --}}
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-store text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-500 font-medium">المتجر</p>
                </div>
                <p class="font-bold text-slate-900 text-sm sm:text-base truncate">
                    {{ $branch->store->name ?? '-' }}
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30 flex items-center justify-center">
                        <i class="fas fa-calendar text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-500 font-medium">تاريخ التسجيل</p>
                </div>
                <p class="font-bold text-slate-900 tabular-nums text-sm sm:text-base">
                    {{ $branch->created_at->format('Y-m-d') }}
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                shadow-md shadow-violet-500/30 flex items-center justify-center">
                        <i class="fas fa-crown text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-500 font-medium">الخطة</p>
                </div>
                <p class="font-bold text-slate-900 text-sm sm:text-base truncate">
                    {{ $branch->plan }}
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600
                                shadow-md shadow-amber-500/30 flex items-center justify-center">
                        <i class="fas fa-star text-white text-[10px]"></i>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-500 font-medium">التقييم</p>
                </div>
                <p class="font-bold text-slate-900 tabular-nums text-sm sm:text-base">
                    ⭐ {{ $branch->average_rating }}
                </p>
            </div>
        </div>

        {{-- ═══ Actions Card ═══ --}}
        @if($branch->status === 'pending')
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600
                            shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-clipboard-check text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">مراجعة الفرع</h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">اتخذ قراراً بشأن هذا الفرع</p>
                </div>
            </div>

            <div class="p-4 sm:p-5 space-y-4">
                <form action="{{ route('admin.branches.approve', $branch) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="group w-full inline-flex items-center justify-center gap-2
                                   min-h-[52px] px-5 py-3
                                   bg-gradient-to-l from-emerald-500 to-teal-600
                                   hover:from-emerald-600 hover:to-teal-700
                                   text-white font-bold text-sm rounded-xl
                                   shadow-lg shadow-emerald-500/30 hover:shadow-xl hover:shadow-emerald-500/40
                                   active:scale-[0.98]
                                   transition-all duration-300">
                        <i class="fas fa-check text-xs group-hover:scale-110 transition-transform"></i>
                        <span>الموافقة على الفرع</span>
                    </button>
                </form>

                <form action="{{ route('admin.branches.reject', $branch) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="reason" placeholder="سبب الرفض" required
                           class="flex-1 min-h-[48px] px-4 py-3
                                  bg-slate-50 border-2 border-slate-200
                                  rounded-xl text-sm
                                  focus:border-rose-400 focus:bg-white focus:ring-4 focus:ring-rose-50
                                  outline-none transition-all">
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[48px] px-5 py-3
                                   bg-rose-600 hover:bg-rose-700
                                   text-white font-bold text-sm rounded-xl
                                   shadow-lg shadow-rose-500/30 hover:shadow-xl hover:shadow-rose-500/40
                                   active:scale-95
                                   transition-all duration-300">
                        <i class="fas fa-times text-xs group-hover:scale-110 transition-transform"></i>
                        <span>رفض</span>
                    </button>
                </form>
            </div>
        </div>
        @endif

        @if($branch->status === 'active')
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-orange-500 to-amber-600
                            shadow-md shadow-orange-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-pause text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">تعليق الفرع</h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">تعليق نشاط الفرع مؤقتاً</p>
                </div>
            </div>

            <div class="p-4 sm:p-5">
                <form action="{{ route('admin.branches.suspend', $branch) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="reason" placeholder="سبب التعليق" required
                           class="flex-1 min-h-[48px] px-4 py-3
                                  bg-slate-50 border-2 border-slate-200
                                  rounded-xl text-sm
                                  focus:border-orange-400 focus:bg-white focus:ring-4 focus:ring-orange-50
                                  outline-none transition-all">
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[48px] px-5 py-3
                                   bg-orange-600 hover:bg-orange-700
                                   text-white font-bold text-sm rounded-xl
                                   shadow-lg shadow-orange-500/30 hover:shadow-xl hover:shadow-orange-500/40
                                   active:scale-95 transition-all duration-300">
                        <i class="fas fa-pause text-xs group-hover:scale-110 transition-transform"></i>
                        <span>تعليق</span>
                    </button>
                </form>
            </div>
        </div>
        @endif

        @if($branch->status === 'suspended')
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-play text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">إعادة التنشيط</h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">إعادة تفعيل نشاط الفرع</p>
                </div>
            </div>

            <div class="p-4 sm:p-5">
                <form action="{{ route('admin.branches.reactivate', $branch) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="group w-full inline-flex items-center justify-center gap-2
                                   min-h-[52px] px-5 py-3
                                   bg-gradient-to-l from-emerald-500 to-teal-600
                                   hover:from-emerald-600 hover:to-teal-700
                                   text-white font-bold text-sm rounded-xl
                                   shadow-lg shadow-emerald-500/30 hover:shadow-xl hover:shadow-emerald-500/40
                                   active:scale-[0.98] transition-all duration-300">
                        <i class="fas fa-play text-xs group-hover:scale-110 transition-transform"></i>
                        <span>إعادة تنشيط الفرع</span>
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection