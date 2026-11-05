@extends('layouts.app')
@section('title', 'الشحنات')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-truck text-white text-base sm:text-xl"></i></div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">الشحنات</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>إدارة وتتبع شحناتك</span>
                        @if($shipments->total() > 0)
                        <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                        <span class="tabular-nums font-bold text-white">{{ number_format($shipments->total()) }} شحنة</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Flash --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- Filters --}}
        <form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 items-stretch sm:items-end">
                <div class="flex-1">
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
                    <select name="status" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                        <option value="">كل الحالات</option>
                        @foreach([
                            'pending' => 'قيد الانتظار',
                            'label_created' => 'تم إنشاء البوليصة',
                            'picked_up' => 'تم الاستلام',
                            'in_transit' => 'في الطريق',
                            'out_for_delivery' => 'جاري التوصيل',
                            'delivered' => 'تم التسليم',
                            'failed_delivery' => 'فشل التوصيل',
                            'returned' => 'مرتجع',
                            'cancelled' => 'ملغي',
                        ] as $value => $label)
                        <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2 shrink-0">
                    <button type="submit" class="min-h-[44px] px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
                    </button>
                    <a href="{{ route('branch.shipments.index') }}" class="min-h-[44px] px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold rounded-xl active:scale-95 transition-all inline-flex items-center justify-center">
                        <i class="fas fa-redo text-xs"></i>
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Desktop --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead><tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">رقم الشحنة</th>
                        <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الطلب</th>
                        <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">شركة الشحن</th>
                        <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">رقم التتبع</th>
                        <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                        <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">التكلفة</th>
                        <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                        <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراء</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3.5"><span class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg">{{ $shipment->shipment_number }}</span></td>
                            <td class="px-4 py-3.5"><span class="font-mono text-[11px] text-slate-600">{{ $shipment->subOrder->sub_order_number ?? '—' }}</span></td>
                            <td class="px-4 py-3.5 text-sm font-bold text-slate-800">{{ $shipment->carrier->display_name ?? 'شحن يدوي' }}</td>
                            <td class="px-4 py-3.5"><span class="font-mono text-[11px] text-slate-600" dir="ltr">{{ $shipment->tracking_number ?? '—' }}</span></td>
                            <td class="px-4 py-3.5 text-center">@include('branch.shipments.partials.status-badge', ['status' => $shipment->status])</td>
                            <td class="px-4 py-3.5 text-end font-bold text-emerald-600 tabular-nums text-sm">{{ number_format($shipment->shipping_cost, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></td>
                            <td class="px-4 py-3.5 text-center text-[11px] text-slate-500 tabular-nums">{{ $shipment->created_at->format('Y-m-d') }}</td>
                            <td class="px-4 py-3.5 text-end">
                                <a href="{{ route('branch.shipments.show', $shipment) }}" title="عرض" class="inline-flex items-center justify-center w-9 h-9 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-eye text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="p-12 text-center"><div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-truck text-slate-400 text-2xl"></i></div><p class="text-slate-700 font-bold text-sm">لا توجد شحنات</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($shipments as $shipment)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded inline-block mb-1">{{ $shipment->shipment_number }}</span>
                            <p class="text-sm font-bold text-slate-900">{{ $shipment->carrier->display_name ?? 'شحن يدوي' }}</p>
                            <p class="text-[10px] text-slate-500 font-mono mt-0.5">الطلب: {{ $shipment->subOrder->sub_order_number ?? '—' }}</p>
                        </div>
                        @include('branch.shipments.partials.status-badge', ['status' => $shipment->status])
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">التتبع</p>
                            <p class="font-mono font-bold text-slate-800 text-[11px] truncate" dir="ltr">{{ $shipment->tracking_number ?? '—' }}</p>
                        </div>
                        <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-emerald-700 mb-0.5">التكلفة</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs">{{ number_format($shipment->shipping_cost, 2) }} ر.س</p>
                        </div>
                    </div>
                    <a href="{{ route('branch.shipments.show', $shipment) }}" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] bg-indigo-50 text-indigo-700 font-bold text-xs rounded-xl active:scale-95 transition-all">
                        <i class="fas fa-eye text-[10px]"></i> عرض التفاصيل
                    </a>
                </div>
                @empty
                <div class="p-8 text-center"><div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-truck text-slate-400 text-xl"></i></div><p class="text-slate-700 font-bold text-sm">لا توجد شحنات</p></div>
                @endforelse
            </div>

            @if($shipments->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $shipments->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection