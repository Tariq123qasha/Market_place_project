@extends('layouts.app')
@section('title', 'تفاصيل طلب الإرجاع')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Alerts --}}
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

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-undo text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $returnRequest->product->name ?? '—' }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 font-mono flex items-center gap-2 flex-wrap">
                            <i class="fas fa-tag text-[9px]"></i>
                            <span>{{ $returnRequest->return_number }}</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums">{{ $returnRequest->created_at->format('Y-m-d H:i') }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    @include('admin.returns.partials.status-badge', ['status' => $returnRequest->status])
                    <a href="{{ route('admin.returns.index') }}" class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                        <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> العودة
                    </a>
                </div>
            </div>
        </div>

        {{-- Details Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 md:p-6 space-y-5 sm:space-y-6">

                {{-- Info Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                    <div class="space-y-3">
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">العميل</span>
                            <span class="font-bold text-slate-900 text-end">{{ $returnRequest->customer->user->full_name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">الفرع</span>
                            <span class="font-bold text-slate-900 text-end">{{ $returnRequest->branch->user->full_name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">السبب</span>
                            <span class="font-bold text-slate-900 text-end">{{ $returnRequest->reason->reason_ar ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">النوع</span>
                            <span class="font-bold text-end">
                                @switch($returnRequest->request_type)
                                    @case('return') <span class="text-sky-700">إرجاع</span> @break
                                    @case('replacement') <span class="text-violet-700">استبدال</span> @break
                                    @case('refund_only') <span class="text-orange-700">استرداد فقط</span> @break
                                @endswitch
                            </span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">الكمية</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $returnRequest->quantity }}</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">مبلغ الاسترداد</span>
                            <span class="font-bold text-emerald-700 tabular-nums text-base">{{ number_format($returnRequest->refund_amount ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">طريقة الاسترداد</span>
                            <span class="font-bold text-slate-900 text-end">
                                @switch($returnRequest->refund_method)
                                    @case('original') نفس طريقة الدفع @break
                                    @case('wallet') محفظة إلكترونية @break
                                    @case('bank_transfer') تحويل بنكي @break
                                @endswitch
                            </span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">تاريخ الطلب</span>
                            <span class="font-bold text-slate-900 tabular-nums text-xs">{{ $returnRequest->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        @if($returnRequest->completed_at)
                        <div class="flex justify-between items-start gap-2 text-sm">
                            <span class="text-slate-500 font-medium">تاريخ الإكمال</span>
                            <span class="font-bold text-emerald-700 tabular-nums text-xs">{{ $returnRequest->completed_at->format('Y-m-d H:i') }}</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Description --}}
                @if($returnRequest->description)
                <div class="p-4 bg-slate-50 border border-slate-200/60 rounded-xl">
                    <h3 class="font-bold text-slate-800 mb-2 text-sm">وصف المشكلة:</h3>
                    <p class="text-slate-700 text-sm leading-relaxed">{{ $returnRequest->description }}</p>
                </div>
                @endif

                {{-- Images --}}
                @if($returnRequest->images && is_array($returnRequest->images) && count($returnRequest->images) > 0)
                <div>
                    <h3 class="font-bold text-slate-800 mb-3 text-sm">صور الإثبات:</h3>
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 sm:gap-3">
                        @foreach($returnRequest->images as $image)
                            @if(is_string($image))
                            <a href="{{ asset('storage/' . $image) }}" target="_blank" class="group relative block aspect-square rounded-xl overflow-hidden bg-slate-100 border border-slate-200 hover:ring-2 hover:ring-indigo-400 transition-all">
                                <img src="{{ asset('storage/' . $image) }}" alt="صورة إثبات" loading="lazy"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                <div class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/30 transition-colors flex items-center justify-center">
                                    <i class="fas fa-expand text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                </div>
                            </a>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Tracking --}}
                @if($returnRequest->return_tracking_number)
                <div class="p-4 bg-sky-50 border border-sky-200/60 rounded-xl">
                    <h3 class="font-bold text-sky-800 mb-2 text-sm flex items-center gap-2"><i class="fas fa-truck"></i> معلومات شحن الإرجاع</h3>
                    <div class="space-y-1 text-sm">
                        <p class="text-sky-700">رقم التتبع: <span class="font-mono font-bold" dir="ltr">{{ $returnRequest->return_tracking_number }}</span></p>
                        @if($returnRequest->return_carrier)
                            <p class="text-sky-700">شركة الشحن: <span class="font-bold">{{ $returnRequest->return_carrier }}</span></p>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Replacement --}}
                @if($returnRequest->request_type === 'replacement' && $returnRequest->replacementProduct)
                <div class="p-4 bg-violet-50 border border-violet-200/60 rounded-xl">
                    <h3 class="font-bold text-violet-800 mb-2 text-sm flex items-center gap-2"><i class="fas fa-exchange-alt"></i> المنتج البديل</h3>
                    <p class="text-violet-700 text-sm font-bold">{{ $returnRequest->replacementProduct->name }}</p>
                    @if($returnRequest->replacementVariant)
                        <p class="text-violet-600 text-xs mt-0.5">{{ $returnRequest->replacementVariant->getOptionSummaryAttribute() }}</p>
                    @endif
                </div>
                @endif

                {{-- Escalation Decision --}}
                @if($returnRequest->status === 'escalated')
                <div class="p-4 bg-orange-50 border border-orange-200/60 rounded-xl">
                    <h3 class="font-bold text-orange-800 mb-3 text-sm flex items-center gap-2"><i class="fas fa-gavel"></i> قرار المشرف</h3>
                    <form action="{{ route('admin.returns.decision', $returnRequest) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">القرار</label>
                            <select name="decision" class="w-full min-h-[44px] px-3 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-orange-400 outline-none">
                                <option value="approve">قبول</option>
                                <option value="reject">رفض</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">ملاحظة (اختياري)</label>
                            <textarea name="note" rows="2" class="w-full px-3 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-orange-400 outline-none resize-none"></textarea>
                        </div>
                        <button type="submit" class="w-full min-h-[48px] py-2 bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-orange-500/30 active:scale-95 transition-all">
                            <i class="fas fa-gavel me-1"></i> تنفيذ القرار
                        </button>
                    </form>
                </div>
                @endif

                {{-- Force Refund --}}
                @if(!in_array($returnRequest->status, ['refunded', 'replaced', 'completed', 'cancelled']))
                <form action="{{ route('admin.returns.force-refund', $returnRequest) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all"
                            onclick="return confirm('هل أنت متأكد من فرض استرداد إلزامي؟')">
                        <i class="fas fa-exclamation-triangle text-xs"></i> فرض استرداد إلزامي
                    </button>
                </form>
                @endif
            </div>
        </div>

        {{-- Activity Log --}}
        @if($returnRequest->activities && $returnRequest->activities->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-history text-white text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">سجل النشاط</h2>
            </div>
            <div class="p-4 sm:p-5">
                @php
                    $actionLabels = [
                        'created' => 'تم إنشاء الطلب',
                        'branch_approved' => 'موافقة الفرع',
                        'branch_rejected' => 'رفض الفرع',
                        'customer_shipped' => 'شحن العميل للمنتج',
                        'branch_received' => 'استلام الفرع للمنتج',
                        'inspection_failed' => 'فشل الفحص',
                        'refunded' => 'تم الاسترداد',
                        'replaced' => 'تم الاستبدال',
                        'cancelled' => 'إلغاء الطلب',
                        'escalated' => 'تصعيد للمشرف',
                        'admin_approved' => 'موافقة المشرف',
                        'admin_rejected' => 'رفض المشرف',
                        'auto_cancelled' => 'إلغاء تلقائي',
                    ];
                @endphp
                <div class="relative border-s-2 border-slate-200 ms-3 space-y-5">
                    @foreach($returnRequest->activities as $activity)
                        @php $actionLabel = $actionLabels[$activity->action] ?? $activity->action; @endphp
                        <div class="relative ps-5">
                            <span class="absolute -start-[7px] top-1.5 w-3 h-3 rounded-full bg-indigo-500 ring-4 ring-white"></span>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $actionLabel }}</span>
                                <span class="text-slate-500 tabular-nums">{{ $activity->created_at->format('Y-m-d H:i') }}</span>
                            </div>
                            @if($activity->comment)
                                <p class="text-xs text-slate-600 mt-1.5 bg-slate-50 p-2 rounded-lg leading-relaxed">{{ $activity->comment }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection