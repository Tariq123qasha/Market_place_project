@extends('layouts.app')

@section('title', 'إدارة الطلبات')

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
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-shopping-cart text-white text-base sm:text-xl"></i></div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة الطلبات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap"><i class="fas fa-info-circle text-[9px]"></i> <span>متابعة وإدارة كافة طلبات المنصة</span></p>
                    </div>
                </div>
                <a href="{{ route('admin.orders.export', request()->query()) }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-slate-50 text-slate-900 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 transition-all">
                    <i class="fas fa-file-export text-xs text-indigo-600 group-hover:translate-x-1 transition-transform"></i> تصدير CSV
                </a>
            </div>
        </div>

        {{-- ═══ Stats ═══ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-1.5"><div class="w-6 h-6 rounded-md bg-slate-100 flex items-center justify-center"><i class="fas fa-layer-group text-slate-500 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">إجمالي الطلبات</p></div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-1.5"><div class="w-6 h-6 rounded-md bg-amber-100 flex items-center justify-center"><i class="fas fa-clock text-amber-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">بانتظار الدفع</p></div>
                <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ $stats['pending_payment'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-1.5"><div class="w-6 h-6 rounded-md bg-sky-100 flex items-center justify-center"><i class="fas fa-box-open text-sky-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">قيد التجهيز</p></div>
                <p class="text-xl sm:text-2xl font-bold text-sky-600 tabular-nums">{{ $stats['processing'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-1.5"><div class="w-6 h-6 rounded-md bg-emerald-100 flex items-center justify-center"><i class="fas fa-check-circle text-emerald-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">تم التسليم</p></div>
                <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ $stats['delivered'] ?? 0 }}</p>
            </div>
        </div>

        {{-- ═══ Filters ═══ --}}
        <form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 sm:gap-4 items-end">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
                    <select name="status" class="w-full min-h-[40px] px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل الحالات</option>
                        @foreach(['pending_payment' => 'بانتظار الدفع', 'confirmed' => 'مؤكد', 'processing' => 'قيد التجهيز', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'cancelled' => 'ملغي'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">حالة الدفع</label>
                    <select name="payment_status" class="w-full min-h-[40px] px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                        <option value="">كل حالات الدفع</option>
                        <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>مدفوع</option>
                        <option value="pending" {{ request('payment_status') == 'pending' ? 'selected' : '' }}>معلق</option>
                        <option value="failed" {{ request('payment_status') == 'failed' ? 'selected' : '' }}>فاشل</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">من تاريخ</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full min-h-[40px] px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none" dir="ltr">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">إلى تاريخ</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full min-h-[40px] px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none" dir="ltr">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">بحث</label>
                    <input type="text" name="search" placeholder="رقم الطلب أو البريد" value="{{ request('search') }}" class="w-full min-h-[40px] px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                </div>
                <button type="submit" class="w-full min-h-[40px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-md shadow-indigo-500/30 active:scale-95 transition-all"><i class="fas fa-filter me-1 text-xs"></i> تصفية</button>
            </div>
        </form>

        {{-- ═══ Table ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            
            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">رقم الطلب</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">حالة الدفع</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($orders as $order)
                        <tr class="hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5"><span class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg">{{ $order->order_number }}</span></td>
                            <td class="px-5 py-3.5 text-sm font-bold text-slate-800">{{ $order->customer->user->full_name ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-end font-bold text-emerald-700 tabular-nums text-sm">{{ number_format($order->grand_total, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></td>
                            <td class="px-5 py-3.5 text-center">
                                @if($order->payment_status === 'paid')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> مدفوع</span>
                                @elseif($order->payment_status === 'failed')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> فاشل</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> معلق</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">@include('partials.order-status-badge', ['status' => $order->status])</td>
                            <td class="px-5 py-3.5 text-center text-xs text-slate-600 tabular-nums">{{ $order->created_at->format('Y-m-d') }}</td>
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-50 text-indigo-700 border border-indigo-100 hover:bg-indigo-100 font-bold text-xs rounded-lg transition-all"><i class="fas fa-eye text-[10px]"></i> عرض</a>
                                    @if(!in_array($order->status, ['delivered', 'cancelled']))
                                    <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء الطلب؟')" class="inline-flex">
                                        @csrf
                                        <input type="hidden" name="reason" value="إلغاء إداري">
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-rose-50 text-rose-700 border border-rose-100 hover:bg-rose-100 font-bold text-xs rounded-lg transition-all"><i class="fas fa-ban text-[10px]"></i> إلغاء</button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="p-12 text-center"><div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-shopping-bag text-slate-400 text-2xl"></i></div><p class="text-slate-700 font-bold text-sm">لا توجد طلبات</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($orders as $order)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg inline-block mb-1">{{ $order->order_number }}</span>
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $order->customer->user->full_name ?? '—' }}</p>
                            <p class="text-[10px] text-slate-500 tabular-nums mt-0.5">{{ $order->created_at->format('Y-m-d') }}</p>
                        </div>
                        <div class="shrink-0 text-end">
                            @include('partials.order-status-badge', ['status' => $order->status])
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-emerald-50 rounded-lg border border-emerald-200/60 p-2.5">
                            <p class="text-[10px] text-emerald-700 mb-0.5">المبلغ</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs">{{ number_format($order->grand_total, 2) }} <span class="text-[9px] font-normal">ر.س</span></p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">حالة الدفع</p>
                            <p class="font-bold text-xs {{ $order->payment_status === 'paid' ? 'text-emerald-700' : ($order->payment_status === 'failed' ? 'text-rose-700' : 'text-amber-700') }}">
                                {{ $order->payment_status === 'paid' ? 'مدفوع' : ($order->payment_status === 'failed' ? 'فاشل' : 'معلق') }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 pt-1">
                        <a href="{{ route('admin.orders.show', $order) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all"><i class="fas fa-eye text-[10px]"></i> عرض</a>
                        @if(!in_array($order->status, ['delivered', 'cancelled']))
                        <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء الطلب؟')" class="flex-1 inline-flex">
                            @csrf
                            <input type="hidden" name="reason" value="إلغاء إداري">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-rose-50 text-rose-700 font-bold text-xs rounded-xl active:scale-95 transition-all"><i class="fas fa-ban text-[10px]"></i> إلغاء</button>
                        </form>
                        @endif
                    </div>
                </div>
                @empty
                <div class="p-8 text-center"><div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-shopping-bag text-slate-400 text-xl"></i></div><p class="text-slate-700 font-bold text-sm">لا توجد طلبات</p></div>
                @endforelse
            </div>

            @if($orders->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection