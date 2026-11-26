@extends('layouts.app')
@section('title', 'تفاصيل المنتج: ' . $product->name)

@php
    $statusConfig = [
        'active'         => ['label' => 'نشط', 'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'draft'          => ['label' => 'مسودة', 'color' => 'slate', 'icon' => 'fa-pen'],
        'pending_review' => ['label' => 'بانتظار المراجعة', 'color' => 'amber', 'icon' => 'fa-clock'],
        'rejected'       => ['label' => 'مرفوض', 'color' => 'rose', 'icon' => 'fa-times-circle'],
        'inactive'       => ['label' => 'غير نشط', 'color' => 'slate', 'icon' => 'fa-circle'],
    ];
    $status = $statusConfig[$product->status] ?? ['label' => $product->status, 'color' => 'slate', 'icon' => 'fa-circle'];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. Header --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.products.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i> 
                العودة للقائمة
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition-all">
                    <i class="fas fa-edit"></i> تعديل المنتج
                </a>
            </div>
        </div>

        {{-- 2. Hero --}}
        <x-hero 
            title="{{ $product->name }}" 
            subtitle="{{ $product->short_description ?? 'لا يوجد وصف قصير.' }}" 
            icon="fa-box" 
            color="{{ $status['color'] }}" 
        >
            <x-slot:actions>
                <div class="inline-flex flex-col items-end gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/20 text-white rounded-xl text-xs font-bold backdrop-blur-sm border border-white/20">
                        <i class="fas {{ $status['icon'] }}"></i> {{ $status['label'] }}
                    </span>
                    <span class="text-2xl font-bold text-white tabular-nums">{{ number_format($product->price, 2) }} ر.س</span>
                </div>
            </x-slot:actions>
        </x-hero>

        {{-- 3. Stats Grid --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] font-bold text-slate-500 mb-1">المبيعات (المسلّمة)</p>
                <p class="text-xl font-bold text-indigo-600 tabular-nums">{{ number_format($stats['total_sold']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] font-bold text-slate-500 mb-1">المخزون الحالي</p>
                <p class="text-xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['current_stock']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] font-bold text-slate-500 mb-1">التقييم ({{ $product->total_reviews }} مراجعة)</p>
                <div class="flex items-center gap-1">
                    <p class="text-xl font-bold text-amber-500 tabular-nums">{{ number_format($stats['average_rating'], 1) }}</p>
                    <i class="fas fa-star text-amber-400 text-xs"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] font-bold text-slate-500 mb-1">المشاهدات</p>
                <p class="text-xl font-bold text-slate-800 tabular-nums">{{ number_format($stats['views_count']) }}</p>
            </div>
        </div>

        {{-- 4. Main Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
            
            {{-- Right Column (Sidebar) --}}
            <div class="space-y-4 sm:space-y-6">
                
                {{-- Images --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden p-4">
                    <h3 class="font-bold text-slate-900 text-sm mb-3">معرض الصور ({{ $product->images->count() }})</h3>
                    @if($product->images->count() > 0)
                        <div class="space-y-2">
                            <img src="{{ $product->images->first()->large_url }}" class="w-full h-48 object-cover rounded-xl border border-slate-200">
                            @if($product->images->count() > 1)
                                <div class="grid grid-cols-4 gap-2">
                                    @foreach($product->images->skip(1)->take(4) as $img)
                                        <img src="{{ $img->thumbnail_url }}" class="w-full h-12 object-cover rounded-lg border border-slate-200">
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="h-48 bg-slate-50 rounded-xl border border-dashed border-slate-300 flex items-center justify-center text-slate-400">
                            <i class="fas fa-image text-3xl"></i>
                        </div>
                    @endif
                </div>

                {{-- Basic Info --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm">بيانات المنتج</h3>
                    </div>
                    <div class="p-4 space-y-3 text-sm">
                        <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                            <span class="text-slate-500">SKU</span>
                            <span class="font-mono text-xs font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded">{{ $product->sku ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                            <span class="text-slate-500">الفرع</span>
                            <span class="font-bold text-slate-800 text-xs">{{ $product->branch?->store?->name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                            <span class="text-slate-500">التصنيف</span>
                            <span class="font-bold text-slate-800 text-xs">{{ $product->category?->name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                            <span class="text-slate-500">العلامة التجارية</span>
                            <span class="font-bold text-slate-800 text-xs">{{ $product->brand?->name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500">تاريخ الإنشاء</span>
                            <span class="font-bold text-slate-800 text-xs tabular-nums">{{ $product->created_at->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Left Column (Main Content) --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                
                {{-- Description --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5">
                    <h3 class="font-bold text-slate-900 text-sm mb-3">وصف المنتج</h3>
                    <div class="prose prose-sm max-w-none text-slate-700 leading-relaxed">
                        {!! $product->safe_description ?: '<p class="text-slate-400 italic">لا يوجد وصف تفصيلي.</p>' !!}
                    </div>
                </div>

                {{-- Variants --}}
                @if($product->variants->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <h3 class="font-bold text-slate-900 text-sm">التنويعات (Variants)</h3>
                        <span class="text-xs font-bold bg-indigo-100 text-indigo-700 px-2 py-1 rounded-lg">{{ $product->variants->count() }} تنويعة</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-start">
                            <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2 text-start">الخصائص</th>
                                    <th class="px-4 py-2 text-center">السعر</th>
                                    <th class="px-4 py-2 text-center">المخزون</th>
                                    <th class="px-4 py-2 text-center">الحالة</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($product->variants as $variant)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($variant->optionValues as $val)
                                                <span class="text-[10px] bg-slate-100 text-slate-700 border border-slate-200 px-2 py-0.5 rounded-md font-bold">
                                                    {{ $val->option->name }}: {{ $val->value }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold text-emerald-600">{{ number_format($variant->price, 2) }} ر.س</td>
                                    <td class="px-4 py-3 text-center font-bold {{ $variant->quantity > 0 ? 'text-indigo-600' : 'text-rose-600' }}">{{ $variant->quantity }}</td>
                                    <td class="px-4 py-3 text-center">
                                        @if($variant->is_active)
                                            <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold">نشط</span>
                                        @else
                                            <span class="text-[10px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full font-bold">معطل</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Attributes --}}
                @if($product->attributes->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5">
                    <h3 class="font-bold text-slate-900 text-sm mb-3">الخصائص (Attributes)</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($product->attributes as $attr)
                            <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                                <p class="text-[10px] text-slate-500 mb-0.5">{{ $attr->name }}</p>
                                <p class="font-bold text-slate-800 text-xs">{{ $attr->pivot->custom_value ?? $attr->values->first()?->value ?? '—' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Audit Logs --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5">
                    <h3 class="font-bold text-slate-900 text-sm mb-4">سجل التعديلات (Audit Logs)</h3>
                    @if($product->auditLogs->count() > 0)
                        <div class="relative space-y-4 before:absolute before:inset-0 before:ms-3.5 before:w-0.5 before:bg-slate-200">
                            @foreach($product->auditLogs as $log)
                            <div class="relative ps-8">
                                <div class="absolute start-0 top-1 w-7 h-7 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center ring-4 ring-white">
                                    <i class="fas fa-history text-[10px]"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">{{ $log->action }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        بواسطة {{ $log->user?->full_name ?? 'النظام' }} · {{ $log->created_at->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500 italic text-center py-4">لا توجد تعديلات مسجلة.</p>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>
@endsection