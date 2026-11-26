@extends('layouts.app')
@section('title', 'تفاصيل المرتجع: ' . $returnRequest->return_number)

@php
    $statusMap = [
        'pending_review' => ['label' => 'قيد المراجعة', 'color' => 'amber', 'icon' => 'fa-clock'],
        'awaiting_return' => ['label' => 'بانتظار الإرجاع', 'color' => 'sky', 'icon' => 'fa-truck'],
        'item_shipped_back' => ['label' => 'تم الشحن', 'color' => 'indigo', 'icon' => 'fa-shipping-fast'],
        'item_received' => ['label' => 'تم الاستلام', 'color' => 'violet', 'icon' => 'fa-box-open'],
        'inspecting' => ['label' => 'جاري الفحص', 'color' => 'cyan', 'icon' => 'fa-search'],
        'approved' => ['label' => 'مقبول', 'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'rejected' => ['label' => 'مرفوض', 'color' => 'rose', 'icon' => 'fa-times-circle'],
        'refunded' => ['label' => 'تم الاسترداد', 'color' => 'emerald', 'icon' => 'fa-undo'],
        'replaced' => ['label' => 'تم الاستبدال', 'color' => 'teal', 'icon' => 'fa-exchange-alt'],
        'cancelled' => ['label' => 'ملغي', 'color' => 'slate', 'icon' => 'fa-ban'],
        'escalated' => ['label' => 'متصاعد', 'color' => 'orange', 'icon' => 'fa-exclamation-triangle'],
        'completed' => ['label' => 'مكتمل', 'color' => 'emerald', 'icon' => 'fa-check-double'],
    ];
    $st = $statusMap[$returnRequest->status] ?? ['label' => $returnRequest->status, 'color' => 'slate', 'icon' => 'fa-circle'];
    $typeMap = [
        'return' => ['label' => 'إرجاع', 'color' => 'blue'],
        'replacement' => ['label' => 'استبدال', 'color' => 'violet'],
        'refund_only' => ['label' => 'استرداد فقط', 'color' => 'orange'],
    ];
    $tp = $typeMap[$returnRequest->request_type] ?? ['label' => $returnRequest->request_type, 'color' => 'slate'];

    $statItems = [
        ['id' => 'stat-qty',      'title' => 'الكمية',            'value' => $returnRequest->quantity ?? 0,                'icon' => 'fa-cubes',       'color' => 'indigo'],
        ['id' => 'stat-refund',   'title' => 'مبلغ الاسترداد',   'value' => number_format($returnRequest->refund_amount ?? 0, 2), 'icon' => 'fa-money-bill-wave', 'color' => 'emerald'],
        ['id' => 'stat-days',     'title' => 'أيام منذ الإنشاء','value' => $returnRequest->created_at->diffInDays(now()), 'icon' => 'fa-calendar-day', 'color' => 'amber'],
        ['id' => 'stat-activity', 'title' => 'عدد الأحداث',       'value' => $returnRequest->activities->count(),          'icon' => 'fa-history',      'color' => 'violet'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Header --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.returns.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i> العودة للمرتجعات
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.returns.reports') }}" class="inline-flex items-center gap-2 min-h-[40px] px-4 bg-white border border-slate-200 hover:border-indigo-300 text-slate-700 hover:text-indigo-600 font-bold text-xs rounded-xl shadow-sm transition-all">
                    <i class="fas fa-chart-pie"></i> التقارير
                </a>
            </div>
        </div>

        {{-- Hero --}}
        <x-hero 
            title="{{ $returnRequest->return_number }}" 
            subtitle="تاريخ الطلب: {{ $returnRequest->created_at->format('Y-m-d H:i') }} · {{ $tp['label'] }}" 
            icon="fa-box-open" 
            color="{{ $st['color'] }}" 
        >
            <x-slot:actions>
                <span class="inline-flex items-center gap-2 px-4 py-2 bg-white/20 text-white rounded-xl text-sm font-bold border border-white/20 backdrop-blur-sm">
                    <i class="fas {{ $st['icon'] }}"></i> {{ $st['label'] }}
                </span>
            </x-slot:actions>
        </x-hero>

        {{-- Stats Grid --}}
        <x-stats-grid :items="$statItems" />

        {{-- Main Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- Left Column (2/3) --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">

                {{-- Product Card --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-box text-indigo-500"></i> المنتج المرتجع
                        </h3>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="flex items-start gap-4">
                            <div class="w-24 h-24 rounded-xl overflow-hidden bg-slate-100 border border-slate-200 shrink-0">
                                <img src="{{ $returnRequest->product->primary_image_url ?? '' }}" 
                                     alt="{{ $returnRequest->product->name }}" 
                                     class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-base">{{ $returnRequest->product->name ?? '—' }}</p>
                                <div class="flex items-center gap-3 mt-2 flex-wrap">
                                    <span class="text-xs text-slate-500 font-mono bg-slate-100 px-2 py-0.5 rounded">
                                        SKU: {{ $returnRequest->product->sku ?? '—' }}
                                    </span>
                                    @if($returnRequest->product->category)
                                        <span class="text-xs text-slate-500">
                                            <i class="fas fa-folder text-amber-500 text-[10px]"></i> {{ $returnRequest->product->category->name }}
                                        </span>
                                    @endif
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-4">
                                    <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
                                        <p class="text-[10px] text-slate-500 mb-0.5">الكمية</p>
                                        <p class="font-bold text-slate-800 text-sm">{{ $returnRequest->quantity ?? 0 }}</p>
                                    </div>
                                    <div class="bg-emerald-50 rounded-lg p-2.5 border border-emerald-100">
                                        <p class="text-[10px] text-emerald-700 mb-0.5">المبلغ المسترد</p>
                                        <p class="font-bold text-emerald-700 text-sm">{{ number_format($returnRequest->refund_amount ?? 0, 2) }} ر.س</p>
                                    </div>
                                    <div class="bg-{{ $tp['color'] }}-50 rounded-lg p-2.5 border border-{{ $tp['color'] }}-100">
                                        <p class="text-[10px] text-{{ $tp['color'] }}-700 mb-0.5">نوع الطلب</p>
                                        <p class="font-bold text-{{ $tp['color'] }}-700 text-sm">{{ $tp['label'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Reason Card --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-question-circle text-amber-500"></i> سبب الإرجاع
                        </h3>
                    </div>
                    <div class="p-4 sm:p-6 space-y-3">
                        <div class="p-4 bg-amber-50 rounded-xl border border-amber-100">
                            <p class="font-bold text-slate-800 text-sm">{{ $returnRequest->reason->reason_ar ?? 'غير محدد' }}</p>
                            @if($returnRequest->reason->reason_en ?? null)
                                <p class="text-xs text-slate-500 mt-1" dir="ltr">{{ $returnRequest->reason->reason_en }}</p>
                            @endif
                        </div>
                        @if($returnRequest->customer_notes)
                            <div class="pt-3 border-t border-slate-100">
                                <p class="text-xs font-bold text-slate-500 mb-1.5">
                                    <i class="fas fa-comment text-slate-400"></i> ملاحظات العميل:
                                </p>
                                <p class="text-sm text-slate-700 leading-relaxed bg-slate-50 p-3 rounded-lg">{{ $returnRequest->customer_notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Replacement Details (if replacement) --}}
                @if($returnRequest->request_type === 'replacement' && $returnRequest->replacementProduct)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-violet-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-exchange-alt text-violet-500"></i> المنتج البديل
                        </h3>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-lg overflow-hidden bg-slate-100 border border-slate-200">
                                <img src="{{ $returnRequest->replacementProduct->primary_image_url ?? '' }}" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <p class="font-bold text-slate-800 text-sm">{{ $returnRequest->replacementProduct->name }}</p>
                                @if($returnRequest->replacementVariant)
                                    <p class="text-xs text-slate-500 mt-1">
                                        <i class="fas fa-tags text-[10px]"></i> {{ $returnRequest->replacementVariant->option_summary ?? '' }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Refund Transaction (if refunded) --}}
                @if($returnRequest->refundTransaction)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-emerald-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-receipt text-emerald-500"></i> تفاصيل الاسترداد
                        </h3>
                    </div>
                    <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-slate-50 p-3 rounded-xl">
                            <p class="text-[10px] text-slate-500 mb-1">رقم العملية</p>
                            <p class="font-mono font-bold text-slate-800 text-xs">{{ $returnRequest->refundTransaction->transaction_id ?? '—' }}</p>
                        </div>
                        <div class="bg-emerald-50 p-3 rounded-xl border border-emerald-100">
                            <p class="text-[10px] text-emerald-700 mb-1">المبلغ</p>
                            <p class="font-bold text-emerald-700 text-sm">{{ number_format($returnRequest->refundTransaction->amount ?? 0, 2) }} ر.س</p>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl">
                            <p class="text-[10px] text-slate-500 mb-1">طريقة الدفع</p>
                            <p class="font-bold text-slate-800 text-xs">{{ $returnRequest->refundTransaction->payment_method ?? '—' }}</p>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl">
                            <p class="text-[10px] text-slate-500 mb-1">التاريخ</p>
                            <p class="font-bold text-slate-800 text-xs">{{ $returnRequest->refundTransaction->created_at?->format('Y-m-d H:i') ?? '—' }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Timeline --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-history text-slate-500"></i> سجل الأحداث ({{ $returnRequest->activities->count() }})
                        </h3>
                    </div>
                    <div class="p-4 sm:p-6">
                        <div class="relative space-y-4 before:absolute before:inset-0 before:ms-3.5 before:w-0.5 before:bg-slate-200">
                            @forelse($returnRequest->activities->sortByDesc('created_at') as $activity)
                                <div class="relative ps-8">
                                    <div class="absolute start-0 top-1 w-7 h-7 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center ring-4 ring-white">
                                        <i class="fas fa-circle text-[6px]"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap mb-1">
                                            <p class="text-sm font-bold text-slate-800">{{ $activity->action }}</p>
                                            @if($activity->old_status && $activity->new_status)
                                                <span class="text-[10px] text-slate-400">
                                                    {{ $this->getStatusLabel($activity->old_status) ?? '' }} → {{ $this->getStatusLabel($activity->new_status) ?? '' }}
                                                </span>
                                            @endif
                                            <span class="text-[10px] text-slate-400 font-mono">{{ $activity->created_at->format('Y-m-d H:i') }}</span>
                                        </div>
                                        @if($activity->comment)
                                            <p class="text-xs text-slate-600 bg-slate-50 p-2 rounded-lg mt-1 border border-slate-100">{{ $activity->comment }}</p>
                                        @endif
                                        <p class="text-[11px] text-slate-500 mt-1">
                                            <i class="fas fa-user text-[9px]"></i> بواسطة: {{ $activity->user?->full_name ?? 'النظام' }}
                                        </p>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500 text-center py-4">لا توجد أحداث مسجلة.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column (Sidebar) --}}
            <div class="lg:col-span-1 space-y-4 sm:space-y-6">

                {{-- Customer Info --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-user text-sky-500"></i> العميل
                        </h3>
                    </div>
                    <div class="p-4 space-y-2">
                        <p class="font-bold text-slate-800 text-sm">{{ $returnRequest->customer->user->full_name ?? '—' }}</p>
                        <p class="text-xs text-slate-500" dir="ltr">
                            <i class="fas fa-envelope text-[10px]"></i> {{ $returnRequest->customer->user->email ?? '—' }}
                        </p>
                        <p class="text-xs text-slate-500" dir="ltr">
                            <i class="fas fa-phone text-[10px]"></i> {{ $returnRequest->customer->user->phone ?? '—' }}
                        </p>
                    </div>
                </div>

                {{-- Branch Info --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-store text-emerald-500"></i> الفرع
                        </h3>
                    </div>
                    <div class="p-4 space-y-2">
                        <p class="font-bold text-slate-800 text-sm">{{ $returnRequest->branch->user->full_name ?? '—' }}</p>
                        <p class="text-xs text-slate-500">
                            <i class="fas fa-building text-[10px]"></i> {{ $returnRequest->branch->store?->name ?? '—' }}
                        </p>
                    </div>
                </div>

                {{-- Admin Decision Form --}}
                @if(in_array($returnRequest->status, ['pending_review', 'escalated']))
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-indigo-50 to-white">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-gavel text-indigo-500"></i> اتخاذ قرار إداري
                        </h3>
                    </div>
                    <form action="{{ route('admin.returns.decision', $returnRequest) }}" method="POST" class="p-4 space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">ملاحظة القرار (اختياري)</label>
                            <textarea name="note" rows="2" placeholder="أضف ملاحظة..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none resize-none"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            {{-- ✅ GlobalLoader --}}
                            <button type="submit" name="decision" value="approve" data-loading="true" data-loading-color="success" class="inline-flex items-center justify-center min-h-[44px] bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm rounded-xl shadow-md active:scale-95 transition-all">
                                <i class="fas fa-check me-1.5"></i> موافقة
                            </button>
                            <button type="submit" name="decision" value="reject" data-loading="true" data-loading-color="danger" class="inline-flex items-center justify-center min-h-[44px] bg-rose-500 hover:bg-rose-600 text-white font-bold text-sm rounded-xl shadow-md active:scale-95 transition-all">
                                <i class="fas fa-times me-1.5"></i> رفض
                            </button>
                        </div>
                    </form>
                </div>
                @endif

                {{-- Force Refund --}}
                @if($returnRequest->status === 'approved' && !$returnRequest->refund_transaction_id)
                <div class="bg-white rounded-2xl border border-rose-200 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-rose-100 bg-rose-50">
                        <h3 class="font-bold text-rose-700 text-sm flex items-center gap-2">
                            <i class="fas fa-undo"></i> فرض استرداد إلزامي
                        </h3>
                    </div>
                    <form action="{{ route('admin.returns.force-refund', $returnRequest) }}" method="POST" class="p-4" onsubmit="return confirm('هل أنت متأكد من فرض الاسترداد الإلزامي؟ لا يمكن التراجع.')">
                        @csrf
                        {{-- ✅ GlobalLoader --}}
                        <button type="submit" data-loading="true" data-loading-color="warning" class="w-full inline-flex items-center justify-center min-h-[44px] bg-amber-500 hover:bg-amber-600 text-white font-bold text-sm rounded-xl shadow-md active:scale-95 transition-all">
                            <i class="fas fa-undo me-1.5"></i> تنفيذ الاسترداد
                        </button>
                    </form>
                </div>
                @endif

                {{-- Meta Info --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fas fa-info-circle text-slate-400"></i> معلومات إضافية
                        </h3>
                    </div>
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">تاريخ الإنشاء</span>
                            <span class="font-bold text-slate-800">{{ $returnRequest->created_at->format('Y-m-d') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">آخر تحديث</span>
                            <span class="font-bold text-slate-800">{{ $returnRequest->updated_at->format('Y-m-d') }}</span>
                        </div>
                        @if($returnRequest->admin_notes)
                            <div class="pt-3 border-t border-slate-100">
                                <p class="text-slate-500 mb-1">ملاحظات الإدارة:</p>
                                <p class="font-bold text-slate-800 text-xs bg-slate-50 p-2 rounded">{{ $returnRequest->admin_notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection