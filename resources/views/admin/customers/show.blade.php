@extends('layouts.app')

@section('title', 'تفاصيل العميل')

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
                    <img src="{{ $customer->avatar_url }}" 
                         class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover ring-2 ring-white/20 shadow-lg shrink-0"
                         decoding="async"
                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($customer->full_name) }}&background=6366f1&color=fff'">
                    
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $customer->full_name }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 truncate" dir="ltr">{{ $customer->email }}</p>
                        
                        <div class="mt-2">
                            @if($customer->status === 'active')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-400/30 rounded-full text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> نشط
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-orange-500/20 text-orange-300 ring-1 ring-orange-400/30 rounded-full text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span> موقوف
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <a href="{{ route('admin.customers.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                          bg-white/10 hover:bg-white/20 text-white
                          ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm
                          font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>العودة للقائمة</span>
                </a>
            </div>
        </div>

        {{-- ═══ Details Grid (Bento) ═══ --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 lg:gap-6">
            
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                        <i class="fas fa-calendar-plus text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-bold">تاريخ التسجيل</p>
                </div>
                <p class="font-bold text-slate-900 text-sm sm:text-base tabular-nums">{{ $customer->created_at->format('Y-m-d') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center">
                        <i class="fas fa-map-marker-alt text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-bold">عدد العناوين</p>
                </div>
                <p class="font-bold text-slate-900 text-sm sm:text-base tabular-nums">{{ $customer->customer?->addresses?->count() ?? 0 }}</p>
            </div>
        </div>

        {{-- ═══ Action Card ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-shield-alt text-white text-xs"></i>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">إدارة الحساب</h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">تعطيل أو إعادة تنشيط حساب العميل</p>
                </div>
            </div>

            <div class="p-4 sm:p-5">
                @if($customer->status === 'active')
                <form action="{{ route('admin.customers.suspend', $customer) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="reason" placeholder="سبب التعليق" required 
                           class="flex-1 min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-orange-400 focus:bg-white focus:ring-4 focus:ring-orange-50 outline-none transition-all">
                    <button type="submit" class="group inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-3 bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-orange-500/30 hover:shadow-xl hover:shadow-orange-500/40 active:scale-95 transition-all duration-300">
                        <i class="fas fa-ban text-xs group-hover:scale-110 transition-transform"></i>
                        <span>تعطيل</span>
                    </button>
                </form>
                @else
                <form action="{{ route('admin.customers.reactivate', $customer) }}" method="POST">
                    @csrf
                    <button type="submit" class="group w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 hover:shadow-xl hover:shadow-emerald-500/40 active:scale-[0.98] transition-all duration-300">
                        <i class="fas fa-check text-xs group-hover:scale-110 transition-transform"></i>
                        <span>إعادة تنشيط</span>
                    </button>
                </form>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection