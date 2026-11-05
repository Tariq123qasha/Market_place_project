@extends('layouts.app')
@section('title', 'اشتراكات الفروع')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-sky-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-sky-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-store-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">اشتراكات الفروع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>متابعة وإدارة اشتراكات الفروع في الخطط</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 items-end">
                <div class="flex-1 w-full max-w-xs">
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
                    <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل الحالات</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>نشط</option>
                        <option value="past_due" {{ request('status') === 'past_due' ? 'selected' : '' }}>متأخر</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>منتهي</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>ملغي</option>
                    </select>
                </div>
                <button type="submit" class="min-h-[44px] px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الخطة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">البداية</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النهاية</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الدفع التالي</th>
                            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($subscriptions as $subscription)
                        @php
                            $statusClasses = [
                                'active' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
                                'past_due' => 'bg-amber-100 text-amber-700 ring-amber-200/50',
                                'expired' => 'bg-slate-100 text-slate-600 ring-slate-200/50',
                                'cancelled' => 'bg-rose-100 text-rose-700 ring-rose-200/50',
                            ];
                            $badgeClass = $statusClasses[$subscription->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $subscription->branch->user->avatar_url }}" 
                                         alt="{{ $subscription->branch->user->full_name }}"
                                         class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0"
                                         decoding="async"
                                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($subscription->branch->user->full_name) }}&background=6366f1&color=fff';">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-sm truncate">{{ $subscription->branch->user->full_name }}</p>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $subscription->branch->store->name ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200/50 rounded-lg text-xs font-bold">{{ $subscription->plan->name }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ring-1 {{ $badgeClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                                    {{ $subscription->status === 'active' ? 'نشط' : ($subscription->status === 'past_due' ? 'متأخر' : ($subscription->status === 'expired' ? 'منتهي' : 'ملغي')) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $subscription->starts_at?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $subscription->ends_at?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $subscription->next_payment_at?->format('Y-m-d') ?? '—' }}</td>
                            <td class="px-4 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($subscription->status === 'active')
                                    <form action="{{ route('admin.subscriptions.cancel', $subscription) }}" method="POST" class="inline-flex" onsubmit="return confirm('إلغاء هذا الاشتراك؟')">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-100 hover:bg-rose-100 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-ban text-[10px]"></i> إلغاء
                                        </button>
                                    </form>
                                    @endif
                                    @if($subscription->status === 'past_due')
                                    <form action="{{ route('admin.subscriptions.retry', $subscription) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-sky-50 text-sky-700 border border-sky-100 hover:bg-sky-100 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-redo text-[10px]"></i> إعادة المحاولة
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-store-slash text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد اشتراكات</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($subscriptions as $subscription)
                @php
                    $statusClasses = [
                        'active' => 'bg-emerald-100 text-emerald-700 ring-emerald-200/50',
                        'past_due' => 'bg-amber-100 text-amber-700 ring-amber-200/50',
                        'expired' => 'bg-slate-100 text-slate-600 ring-slate-200/50',
                        'cancelled' => 'bg-rose-100 text-rose-700 ring-rose-200/50',
                    ];
                    $badgeClass = $statusClasses[$subscription->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200/50';
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <img src="{{ $subscription->branch->user->avatar_url }}" 
                                 alt="{{ $subscription->branch->user->full_name }}"
                                 class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($subscription->branch->user->full_name) }}&background=6366f1&color=fff';">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $subscription->branch->user->full_name }}</p>
                                <p class="text-[10px] text-slate-500 truncate mt-0.5">{{ $subscription->branch->store->name ?? '—' }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold ring-1 {{ $badgeClass }}">
                            {{ $subscription->status === 'active' ? 'نشط' : ($subscription->status === 'past_due' ? 'متأخر' : ($subscription->status === 'expired' ? 'منتهي' : 'ملغي')) }}
                        </span>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200/50 rounded-lg text-xs font-bold">{{ $subscription->plan->name }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">البداية</p>
                            <p class="font-bold text-slate-800 text-xs tabular-nums">{{ $subscription->starts_at?->format('Y-m-d') }}</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">النهاية</p>
                            <p class="font-bold text-slate-800 text-xs tabular-nums">{{ $subscription->ends_at?->format('Y-m-d') }}</p>
                        </div>
                        <div class="col-span-2 bg-indigo-50/50 border border-indigo-100 rounded-lg p-2.5 flex justify-between items-center">
                            <p class="text-[10px] text-indigo-700">الدفع التالي</p>
                            <p class="font-bold text-indigo-800 text-xs tabular-nums">{{ $subscription->next_payment_at?->format('Y-m-d') ?? '—' }}</p>
                        </div>
                    </div>

                    @if(in_array($subscription->status, ['active', 'past_due']))
                    <div class="flex items-center gap-1.5 pt-1">
                        @if($subscription->status === 'active')
                        <form action="{{ route('admin.subscriptions.cancel', $subscription) }}" method="POST" class="flex-1 inline-flex" onsubmit="return confirm('إلغاء هذا الاشتراك؟')">
                            @csrf
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-rose-50 text-rose-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-ban text-[10px]"></i> إلغاء الاشتراك
                            </button>
                        </form>
                        @endif
                        @if($subscription->status === 'past_due')
                        <form action="{{ route('admin.subscriptions.retry', $subscription) }}" method="POST" class="flex-1 inline-flex">
                            @csrf
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-sky-50 text-sky-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-redo text-[10px]"></i> إعادة المحاولة
                            </button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-store-slash text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد اشتراكات</p>
                </div>
                @endforelse
            </div>

            @if($subscriptions->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $subscriptions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection