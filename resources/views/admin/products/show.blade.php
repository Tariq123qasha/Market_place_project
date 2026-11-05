{{-- resources/views/admin/products/show.blade.php --}}
@extends('layouts.app')

@section('title', 'تفاصيل المنتج')

@php
    $statusConfig = [
        'active'         => ['label' => 'نشط',              'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'draft'          => ['label' => 'مسودة',            'color' => 'slate',   'icon' => 'fa-pen'],
        'pending_review' => ['label' => 'بانتظار المراجعة', 'color' => 'amber',   'icon' => 'fa-clock'],
        'rejected'       => ['label' => 'مرفوض',            'color' => 'rose',    'icon' => 'fa-times-circle'],
        'inactive'       => ['label' => 'غير نشط',          'color' => 'slate',   'icon' => 'fa-circle'],
    ];
    $status = $statusConfig[$product->status] ?? [
        'label' => $product->status,
        'color' => 'slate',
        'icon'  => 'fa-circle',
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- HEADER --}}
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ route('admin.products.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للقائمة</span>
            </a>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0 flex-1">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                        <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                    rounded-xl md:rounded-2xl
                                    bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-lg shadow-indigo-500/30
                                    flex items-center justify-center">
                            <i class="fas fa-box text-white text-base sm:text-lg md:text-xl"></i>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold text-slate-900 tracking-tight
                                   line-clamp-2">
                            {{ $product->name }}
                        </h1>
                    </div>
                </div>

                <div class="shrink-0">
                    <span class="inline-flex items-center gap-1.5
                                 px-3 sm:px-4 py-1.5 sm:py-2
                                 bg-{{ $status['color'] }}-100 text-{{ $status['color'] }}-700
                                 border border-{{ $status['color'] }}-200/70
                                 rounded-xl
                                 text-[11px] sm:text-xs md:text-sm font-bold
                                 shadow-sm">
                        <i class="fas {{ $status['icon'] }} text-[10px]"></i>
                        <span>{{ $status['label'] }}</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- MAIN GRID --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 md:gap-6">

            {{-- ═══ Images Panel ═══ --}}
            <aside class="lg:col-span-1">
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                            overflow-hidden lg:sticky lg:top-20">

                    <div class="p-4 sm:p-5 border-b border-slate-100
                                bg-gradient-to-l from-slate-50 via-white to-slate-50
                                flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-images text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                الصور
                            </h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                {{ $product->images->count() }} صورة
                            </p>
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 md:p-5">
                        @if($product->images->count() > 0)

                        {{-- ✅ الصورة الرئيسية (الأولى) — محدودة الحجم على الجوال --}}
                        <img src="{{ $product->images->first()->large_url }}"
                             class="w-full max-w-[240px] sm:max-w-full mx-auto rounded-xl
                                    mb-3 sm:mb-4">

                        {{-- ✅ الصور الأخرى — شبكة صغيرة --}}
                        @if($product->images->count() > 1)
                        <div class="grid grid-cols-3 gap-2">
                            @foreach($product->images->skip(1) as $image)
                            <img src="{{ $image->large_url }}"
                                 class="w-full h-20 sm:h-24 object-cover rounded-lg
                                        ring-1 ring-slate-200/50">
                            @endforeach
                        </div>
                        @endif

                        @else
                        <div class="aspect-square
                                    bg-gradient-to-br from-slate-100 to-slate-200
                                    rounded-xl
                                    flex items-center justify-center
                                    ring-1 ring-slate-200/50">
                            <i class="fas fa-image text-4xl text-slate-400"></i>
                        </div>
                        @endif
                    </div>
                </div>
            </aside>

            {{-- ═══ Main Content ═══ --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-5 md:space-y-6">

                {{-- Product Info --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100
                                bg-gradient-to-l from-slate-50 via-white to-slate-50
                                flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-violet-500 to-purple-600
                                    shadow-md shadow-violet-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-info-circle text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                معلومات المنتج
                            </h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                التفاصيل الأساسية
                            </p>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 md:p-6">
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">

                            {{-- Price --}}
                            <div class="sm:col-span-2 relative overflow-hidden rounded-xl
                                        bg-gradient-to-br from-emerald-500 to-teal-600
                                        shadow-lg shadow-emerald-500/30 p-4 sm:p-5">
                                <div class="absolute -top-8 -end-8 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
                                <div class="relative flex items-center justify-between gap-3">
                                    <div>
                                        <dt class="text-[10px] sm:text-xs font-bold text-emerald-100 uppercase tracking-wider mb-1">
                                            السعر
                                        </dt>
                                        <dd class="text-2xl sm:text-3xl md:text-4xl font-bold text-white tabular-nums tracking-tight">
                                            {{ number_format($product->price, 2) }} ر.س
                                        </dd>
                                    </div>
                                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl
                                                bg-white/20 backdrop-blur-sm ring-1 ring-white/20
                                                flex items-center justify-center shrink-0">
                                        <i class="fas fa-coins text-white text-lg sm:text-xl"></i>
                                    </div>
                                </div>
                            </div>

                            {{-- Status --}}
                            <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3.5 sm:p-4">
                                <dt class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5
                                           flex items-center gap-1.5">
                                    <i class="fas fa-tag text-{{ $status['color'] }}-500 text-[10px]"></i>
                                    <span>الحالة</span>
                                </dt>
                                <dd>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                                 bg-{{ $status['color'] }}-100 text-{{ $status['color'] }}-700
                                                 rounded-full text-[11px] sm:text-xs font-bold">
                                        <i class="fas {{ $status['icon'] }} text-[9px]"></i>
                                        <span>{{ $product->status }}</span>
                                    </span>
                                </dd>
                            </div>

                            {{-- Views --}}
                            <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3.5 sm:p-4">
                                <dt class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5
                                           flex items-center gap-1.5">
                                    <i class="fas fa-eye text-indigo-500 text-[10px]"></i>
                                    <span>المشاهدات</span>
                                </dt>
                                <dd class="font-bold text-slate-900 text-sm sm:text-base tabular-nums">
                                    {{ $product->views_count }}
                                </dd>
                            </div>

                            {{-- Branch --}}
                            <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3.5 sm:p-4">
                                <dt class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5
                                           flex items-center gap-1.5">
                                    <i class="fas fa-store text-indigo-500 text-[10px]"></i>
                                    <span>الفرع</span>
                                </dt>
                                <dd class="flex items-center gap-2 min-w-0">
                                    <div class="w-7 h-7 rounded-lg
                                                bg-gradient-to-br from-indigo-50 to-indigo-100
                                                ring-1 ring-indigo-200/50
                                                flex items-center justify-center shrink-0">
                                        <i class="fas fa-user text-indigo-600 text-[10px]"></i>
                                    </div>
                                    <span class="font-bold text-slate-800 text-xs sm:text-sm truncate">
                                        {{ $product->branch?->user?->full_name }}
                                    </span>
                                </dd>
                            </div>

                            {{-- Category --}}
                            <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3.5 sm:p-4">
                                <dt class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5
                                           flex items-center gap-1.5">
                                    <i class="fas fa-folder text-violet-500 text-[10px]"></i>
                                    <span>التصنيف</span>
                                </dt>
                                <dd class="font-bold text-slate-800 text-xs sm:text-sm truncate">
                                    {{ $product->category?->name ?? '-' }}
                                </dd>
                            </div>

                            {{-- Created At --}}
                            <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3.5 sm:p-4">
                                <dt class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5
                                           flex items-center gap-1.5">
                                    <i class="far fa-calendar text-slate-500 text-[10px]"></i>
                                    <span>تاريخ الإنشاء</span>
                                </dt>
                                <dd class="font-bold text-slate-800 text-xs sm:text-sm tabular-nums">
                                    {{ $product->created_at->format('Y-m-d') }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Actions --}}
                @if($product->status === 'pending_review')
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100
                                bg-gradient-to-l from-amber-50 via-white to-slate-50
                                flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-amber-400 to-orange-500
                                    shadow-md shadow-amber-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-gavel text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                إجراءات
                            </h2>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 md:p-6 space-y-3">
                        <form action="{{ route('admin.products.approve', $product) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="group relative w-full py-3.5 sm:py-4 min-h-[52px]
                                           bg-gradient-to-br from-emerald-500 to-teal-600
                                           hover:from-emerald-600 hover:to-teal-700
                                           text-white font-bold text-sm rounded-xl
                                           shadow-lg shadow-emerald-500/30
                                           hover:shadow-xl hover:shadow-emerald-500/40
                                           hover:-translate-y-0.5 active:scale-[0.98]
                                           flex items-center justify-center gap-2.5
                                           transition-all duration-300">
                                <i class="fas fa-check-circle text-sm
                                          group-hover:scale-110 transition-transform duration-300"></i>
                                <span>موافقة</span>
                            </button>
                        </form>

                        <form action="{{ route('admin.products.reject', $product) }}" method="POST"
                              class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                            @csrf
                            <input type="text" name="reason" placeholder="سبب الرفض" required
                                   class="flex-1 px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm
                                          bg-slate-50 hover:bg-slate-100
                                          border-2 border-slate-200 rounded-xl
                                          text-slate-800 placeholder:text-slate-400
                                          focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 focus:bg-white
                                          outline-none transition-all duration-200">
                            <button type="submit"
                                    class="group inline-flex items-center justify-center gap-2
                                           min-h-[48px] px-6
                                           bg-gradient-to-br from-rose-500 to-red-600
                                           hover:from-rose-600 hover:to-red-700
                                           text-white font-bold text-xs sm:text-sm rounded-xl
                                           shadow-md shadow-rose-500/30 hover:shadow-lg
                                           hover:-translate-y-0.5 active:scale-[0.98]
                                           transition-all duration-300 shrink-0">
                                <i class="fas fa-ban text-xs
                                          group-hover:scale-110 transition-transform duration-300"></i>
                                <span>رفض</span>
                            </button>
                        </form>
                    </div>
                </div>
                @endif

                {{-- Audit Log --}}
                @if($product->auditLogs->count() > 0)
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-slate-100
                                bg-gradient-to-l from-slate-50 via-white to-slate-50
                                flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-slate-500 to-slate-700
                                    shadow-md shadow-slate-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-history text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                سجل التعديلات
                            </h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                {{ $product->auditLogs->count() }} عملية
                            </p>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 md:p-6">
                        <div class="relative space-y-3.5 sm:space-y-4">
                            <div class="absolute top-2 bottom-2 start-[7px] w-0.5
                                        bg-gradient-to-b from-slate-300 via-slate-200 to-transparent"></div>

                            @foreach($product->auditLogs as $log)
                            <div class="relative flex items-start gap-3 sm:gap-4 ps-6 sm:ps-7">
                                <div class="absolute start-0 top-1.5
                                            w-4 h-4 rounded-full
                                            bg-white border-2 border-slate-400
                                            flex items-center justify-center shadow-sm">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex items-baseline justify-between gap-2 flex-wrap">
                                        <span class="font-bold text-slate-900 text-xs sm:text-sm">
                                            {{ $log->action }}
                                        </span>
                                        <span class="text-[10px] sm:text-[11px] text-slate-500 tabular-nums shrink-0">
                                            <i class="far fa-clock text-[9px] me-0.5"></i>
                                            {{ $log->created_at->diffForHumans() }}
                                        </span>
                                    </div>
                                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1
                                              flex items-center gap-1.5">
                                        <i class="fas fa-user text-slate-400 text-[9px]"></i>
                                        <span>{{ $log->user?->full_name ?? 'النظام' }}</span>
                                    </p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>
@endsection