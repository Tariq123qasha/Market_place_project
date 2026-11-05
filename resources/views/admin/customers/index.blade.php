@extends('layouts.app')

@section('title', 'إدارة العملاء')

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
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-users text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">العملاء</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>إدارة حسابات العملاء</span>
                            @if($customers->count() > 0)
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums font-bold text-white">{{ number_format($customers->total()) }} عميل</span>
                            @endif
                        </p>
                    </div>
                </div>

                <a href="?status=suspended"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                          bg-amber-500/15 hover:bg-amber-500/25 text-amber-100 hover:text-white
                          ring-1 ring-amber-400/30 hover:ring-amber-400/50 backdrop-blur-sm
                          font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                    <i class="fas fa-user-slash text-xs"></i>
                    <span>الموقوفون</span>
                    <span class="ms-1 inline-flex items-center justify-center min-w-[24px] h-6 px-2 bg-amber-400/30 rounded-full tabular-nums text-[11px]">
                        {{ \App\Models\User::where('user_type', 'customer')->where('status', 'suspended')->count() }}
                    </span>
                </a>
            </div>
        </div>

        {{-- ═══ Filters ═══ --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">بحث</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث عن عميل بالاسم أو البريد..."
                           class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">الحالة</label>
                    <select name="status" class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                        <option value="">كل الحالات</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>نشط</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>موقوف</option>
                    </select>
                </div>
                <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-indigo-500/30 active:scale-95 transition-all duration-200">
                    <i class="fas fa-search me-1.5 text-xs"></i> تصفية
                </button>
            </form>
        </div>

        {{-- ═══ Customers List ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            
            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">البريد الإلكتروني</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">تاريخ التسجيل</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($customers as $customer)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $customer->avatar_url }}" 
                                         class="w-10 h-10 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0" 
                                         decoding="async"
                                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($customer->full_name) }}&background=6366f1&color=fff'">
                                    <span class="font-bold text-slate-900 text-sm truncate">{{ $customer->full_name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-sm text-slate-600" dir="ltr">{{ $customer->email }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($customer->status === 'active')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> نشط
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-orange-100 text-orange-700 rounded-full text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> موقوف
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-sm text-slate-600 tabular-nums">{{ $customer->created_at->format('Y-m-d') }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.customers.show', $customer) }}" 
                                       class="group/btn inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-eye text-[10px]"></i> عرض
                                    </a>
                                    
                                    @if($customer->status === 'active')
                                    <form action="{{ route('admin.customers.suspend', $customer) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <input type="hidden" name="reason" value="تعطيل إداري">
                                        <button type="submit" class="group/btn inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-100 hover:border-orange-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-ban text-[10px]"></i> تعطيل
                                        </button>
                                    </form>
                                    @else
                                    <form action="{{ route('admin.customers.reactivate', $customer) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit" class="group/btn inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-100 hover:border-emerald-200 font-bold text-xs rounded-lg active:scale-95 transition-all">
                                            <i class="fas fa-check text-[10px]"></i> تنشيط
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-users-slash text-slate-400 text-2xl"></i></div>
                                <p class="text-slate-700 font-bold text-sm">لا يوجد عملاء</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($customers as $customer)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <img src="{{ $customer->avatar_url }}" 
                                 class="w-11 h-11 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0" 
                                 decoding="async"
                                 onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($customer->full_name) }}&background=6366f1&color=fff'">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $customer->full_name }}</p>
                                <p class="text-[11px] text-slate-500 truncate" dir="ltr">{{ $customer->email }}</p>
                            </div>
                        </div>
                        @if($customer->status === 'active')
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-emerald-500"></span> نشط</span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-orange-100 text-orange-700 rounded-full text-[10px] font-bold"><span class="w-1 h-1 rounded-full bg-orange-500"></span> موقوف</span>
                        @endif
                    </div>
                    
                    <div class="bg-slate-50 border border-slate-200/70 rounded-lg p-2.5 flex justify-between items-center text-xs">
                        <span class="text-slate-500">تاريخ التسجيل</span>
                        <span class="font-bold text-slate-800 tabular-nums">{{ $customer->created_at->format('Y-m-d') }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="{{ route('admin.customers.show', $customer) }}" 
                           class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                            <i class="fas fa-eye text-[10px]"></i> عرض
                        </a>
                        @if($customer->status === 'active')
                        <form action="{{ route('admin.customers.suspend', $customer) }}" method="POST" class="flex-1 inline-flex">
                            @csrf
                            <input type="hidden" name="reason" value="تعطيل إداري">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-orange-50 text-orange-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-ban text-[10px]"></i> تعطيل
                            </button>
                        </form>
                        @else
                        <form action="{{ route('admin.customers.reactivate', $customer) }}" method="POST" class="flex-1 inline-flex">
                            @csrf
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-emerald-50 text-emerald-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> تنشيط
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @empty
                <div class="p-8 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-users-slash text-slate-400 text-xl"></i></div>
                    <p class="text-slate-700 font-bold text-sm">لا يوجد عملاء</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($customers->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $customers->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection