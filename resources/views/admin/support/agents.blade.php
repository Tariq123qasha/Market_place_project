@extends('layouts.app')
@section('title', 'موظفو الدعم')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-teal-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-user-tie text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">موظفو الدعم</h1>
                        <p class="text-[10px] sm:text-xs text-emerald-200 mt-0.5"><i class="fas fa-info-circle text-[9px]"></i> إدارة فريق الدعم الفني</p>
                    </div>
                </div>
                <a href="{{ route('admin.support.dashboard') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة للوحة
                </a>
            </div>
        </div>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-5xl mx-auto w-full">
            
            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التقييم</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($agents as $agent)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center shrink-0 text-slate-500">
                                        <i class="fas fa-user text-xs"></i>
                                    </div>
                                    <span class="font-bold text-slate-900 text-sm truncate">{{ $agent->user->full_name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($agent->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> معطل</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1 text-amber-500 text-sm font-bold tabular-nums">
                                    <i class="fas fa-star text-xs"></i> {{ $agent->average_rating }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <form action="{{ route('admin.support.agents.toggle', $agent) }}" method="POST" class="inline-flex">
                                    @csrf
                                    <button type="submit" title="{{ $agent->is_active ? 'تعطيل' : 'تفعيل' }}"
                                            class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 border rounded-lg active:scale-95 transition-all
                                                   {{ $agent->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-100 hover:border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-100 hover:border-emerald-200' }}">
                                        <i class="fas fa-power-off text-[10px]"></i>
                                        {{ $agent->is_active ? 'تعطيل' : 'تفعيل' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($agents as $agent)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center shrink-0 text-slate-500">
                                <i class="fas fa-user text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $agent->user->full_name }}</p>
                                <p class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1"><i class="fas fa-star text-amber-500"></i> {{ $agent->average_rating }}</p>
                            </div>
                        </div>
                        @if($agent->is_active)
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> نشط</span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-slate-400"></span> معطل</span>
                        @endif
                    </div>
                    <form action="{{ route('admin.support.agents.toggle', $agent) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] rounded-xl font-bold text-xs active:scale-95 transition-all {{ $agent->is_active ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                            <i class="fas fa-power-off text-[10px]"></i>
                            {{ $agent->is_active ? 'تعطيل' : 'تفعيل' }}
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection