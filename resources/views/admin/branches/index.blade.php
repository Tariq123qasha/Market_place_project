@extends('layouts.app')

@section('title', 'إدارة الفروع')

@php
    $statusConfig = [
        'active'    => ['label' => 'نشط',        'bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500'],
        'pending'   => ['label' => 'معلق',       'bg' => 'bg-amber-100',   'text' => 'text-amber-700',   'dot' => 'bg-amber-500'],
        'suspended' => ['label' => 'معلق مؤقتاً', 'bg' => 'bg-orange-100',  'text' => 'text-orange-700',  'dot' => 'bg-orange-500'],
        'banned'    => ['label' => 'محظور',      'bg' => 'bg-rose-100',    'text' => 'text-rose-700',    'dot' => 'bg-rose-500'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-code-branch text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            الفروع
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة فروع المتاجر والموافقات</span>
                            @if($branches->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($branches->total()) }} فرع</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="?status=pending"
                   class="group shrink-0 inline-flex items-center gap-2
                          min-h-[44px] px-4 sm:px-5
                          bg-amber-500/15 hover:bg-amber-500/25
                          text-amber-100 hover:text-white
                          ring-1 ring-amber-400/30 hover:ring-amber-400/50
                          backdrop-blur-sm
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          transition-all duration-300">
                    <i class="fas fa-clock text-xs"></i>
                    <span>معلق</span>
                    <span class="ms-1 inline-flex items-center justify-center min-w-[24px] h-6 px-2
                                 bg-amber-400/30 rounded-full tabular-nums text-[11px]">
                        {{ \App\Models\Branch::pending()->count() }}
                    </span>
                </a>
            </div>
        </div>

        {{-- ═══ Table Card ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">قائمة الفروع</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $branches->count() }} من {{ number_format($branches->total()) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المتجر</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">تاريخ التسجيل</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($branches as $branch)
                        @php $st = $statusConfig[$branch->status] ?? ['label' => $branch->status, 'bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'dot' => 'bg-slate-400']; @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            {{-- الفرع --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $branch->user->avatar_url }}" alt="{{ $branch->user->full_name }}"
                                         class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.branches.show', $branch) }}"
                                           class="font-bold text-slate-900 hover:text-indigo-600 text-sm tracking-tight transition-colors block truncate">
                                            {{ $branch->user->full_name }}
                                        </a>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $branch->user->email }}</p>
                                    </div>
                                </div>
                            </td>

                            {{-- المتجر --}}
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-slate-800 font-medium text-sm">
                                    <i class="fas fa-store text-slate-400 text-[10px]"></i>
                                    <span>{{ $branch->store->name ?? '-' }}</span>
                                </span>
                            </td>

                            {{-- الحالة --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                             {{ $st['bg'] }} {{ $st['text'] }} rounded-full text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $st['dot'] }}"></span>
                                    <span>{{ $st['label'] }}</span>
                                </span>
                            </td>

                            {{-- التاريخ --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-slate-700 tabular-nums text-sm">
                                    {{ $branch->created_at->format('Y-m-d') }}
                                </span>
                            </td>

                            {{-- إجراءات --}}
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.branches.show', $branch) }}"
                                       title="عرض" aria-label="عرض"
                                       class="group/btn inline-flex items-center justify-center
                                              w-9 h-9 sm:w-10 sm:h-10
                                              bg-indigo-50 hover:bg-indigo-100
                                              text-indigo-700
                                              border border-indigo-100 hover:border-indigo-200
                                              rounded-lg active:scale-95
                                              transition-all duration-200">
                                        <i class="fas fa-eye text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                                    </a>

                                    @if($branch->status === 'pending')
                                    <form action="{{ route('admin.branches.approve', $branch) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit"
                                                title="موافقة" aria-label="موافقة"
                                                class="group/btn inline-flex items-center justify-center
                                                       w-9 h-9 sm:w-10 sm:h-10
                                                       bg-emerald-50 hover:bg-emerald-100
                                                       text-emerald-700
                                                       border border-emerald-100 hover:border-emerald-200
                                                       rounded-lg active:scale-95
                                                       transition-all duration-200">
                                            <i class="fas fa-check text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-code-branch text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا يوجد فروع</p>
                                <p class="text-slate-500 text-xs mt-1">لم يتم تسجيل أي فرع بعد</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($branches as $branch)
                @php $st = $statusConfig[$branch->status] ?? ['label' => $branch->status, 'bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'dot' => 'bg-slate-400']; @endphp
                <div class="p-3.5 sm:p-4 space-y-3">

                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <img src="{{ $branch->user->avatar_url }}" alt="{{ $branch->user->full_name }}"
                                 class="w-10 h-10 rounded-lg object-cover ring-2 ring-white shadow-sm shrink-0">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.branches.show', $branch) }}"
                                   class="font-bold text-slate-900 hover:text-indigo-600 text-xs sm:text-sm truncate block">
                                    {{ $branch->user->full_name }}
                                </a>
                                <p class="text-[10px] text-slate-500 mt-0.5 truncate" dir="ltr">{{ $branch->user->email }}</p>
                            </div>
                        </div>

                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5
                                     {{ $st['bg'] }} {{ $st['text'] }} rounded-full text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full {{ $st['dot'] }}"></span>
                            <span>{{ $st['label'] }}</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">المتجر</p>
                            <p class="font-bold text-slate-800 text-xs truncate">{{ $branch->store->name ?? '-' }}</p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">تاريخ التسجيل</p>
                            <p class="font-bold text-slate-800 tabular-nums text-xs">{{ $branch->created_at->format('Y-m-d') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.branches.show', $branch) }}"
                           class="group/btn flex-1 inline-flex items-center justify-center gap-1.5
                                  min-h-[44px] px-3 py-2.5
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-xs rounded-xl active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-eye text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                            <span>عرض</span>
                        </a>

                        @if($branch->status === 'pending')
                        <form action="{{ route('admin.branches.approve', $branch) }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit"
                                    title="موافقة" aria-label="موافقة"
                                    class="group/btn inline-flex items-center justify-center gap-1.5
                                           min-h-[44px] px-3 py-2.5
                                           bg-emerald-50 hover:bg-emerald-100
                                           text-emerald-700
                                           border border-emerald-100 hover:border-emerald-200
                                           font-bold text-xs rounded-xl active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-check text-[10px] group-hover/btn:scale-110 transition-transform"></i>
                                <span>موافقة</span>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3
                                bg-gradient-to-br from-slate-100 to-slate-200
                                rounded-2xl ring-1 ring-slate-200/50
                                flex items-center justify-center">
                        <i class="fas fa-code-branch text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا يوجد فروع</p>
                    <p class="text-slate-500 text-xs mt-1">لم يتم تسجيل أي فرع بعد</p>
                </div>
                @endforelse
            </div>

            @if($branches->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $branches->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection