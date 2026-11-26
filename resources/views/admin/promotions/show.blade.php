@extends('layouts.app')
@section('title', 'تفاصيل العرض: ' . $promotion->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6">

        {{-- Header --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.promotions.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i> العودة للعروض
            </a>
            <a href="{{ route('admin.promotions.edit', $promotion) }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition-all">
                <i class="fas fa-edit"></i> تعديل العرض
            </a>
        </div>

        {{-- Hero --}}
        <x-hero 
            title="{{ $promotion->name }}" 
            subtitle="{{ $promotion->description ?? 'لا يوجد وصف' }}" 
            icon="fa-ticket-alt" 
            color="{{ $promotion->is_active ? 'emerald' : 'slate' }}" 
        >
            <x-slot:actions>
                <div class="inline-flex flex-col items-end gap-1">
                    <span class="inline-flex items-center gap-1 px-3 py-1 bg-white/20 text-white rounded-lg text-xs font-bold border border-white/20">
                        {{ $promotion->is_active ? 'نشط' : 'معطل' }}
                    </span>
                    @if($promotion->code)
                        <span class="font-mono text-lg font-bold text-white tracking-widest">{{ $promotion->code }}</span>
                    @endif
                </div>
            </x-slot:actions>
        </x-hero>

        {{-- Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            
            {{-- Main Details --}}
            <div class="md:col-span-2 space-y-4 sm:space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5 sm:p-6 space-y-5">
                    <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3">تفاصيل الخصم</h3>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <p class="text-[10px] text-slate-500 mb-1">نوع العرض</p>
                            <p class="font-bold text-slate-800 text-sm">{{ $promotion->type }}</p>
                        </div>
                        <div class="bg-emerald-50 p-3 rounded-xl border border-emerald-200/60">
                            <p class="text-[10px] text-emerald-600 mb-1">قيمة الخصم</p>
                            <p class="font-bold text-emerald-700 text-lg">
                                {{ $promotion->discount_type === 'percentage' ? $promotion->discount_value . '%' : number_format($promotion->discount_value, 2) . ' ر.س' }}
                            </p>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <p class="text-[10px] text-slate-500 mb-1">النطاق</p>
                            <p class="font-bold text-slate-800 text-sm">{{ $promotion->scope_type }}</p>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <p class="text-[10px] text-slate-500 mb-1">الأولوية</p>
                            <p class="font-bold text-slate-800 text-sm">{{ $promotion->priority }}</p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">تاريخ البدء:</span>
                        <span class="font-bold text-slate-800">{{ $promotion->starts_at?->format('Y-m-d H:i') ?? 'فوري' }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">تاريخ الانتهاء:</span>
                        <span class="font-bold text-slate-800">{{ $promotion->expires_at?->format('Y-m-d H:i') ?? 'بدون' }}</span>
                    </div>
                </div>

                {{-- Conditions / Rules --}}
                @if($promotion->rules->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
                    <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3 mb-4">شروط العرض (Rules)</h3>
                    <div class="space-y-2">
                        @foreach($promotion->rules as $rule)
                            <div class="bg-slate-50 p-3 rounded-lg border border-slate-200 flex items-center justify-between">
                                <span class="font-bold text-slate-700 text-xs">{{ $rule->type }}</span>
                                <span class="text-slate-600 text-xs">{{ $rule->operator }} {{ $rule->value }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            {{-- Sidebar Stats --}}
            <div class="space-y-4 sm:space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
                    <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3 mb-4">الاستخدام (Usage)</h3>
                    
                    <div class="flex items-end justify-between mb-2">
                        <span class="text-2xl font-bold text-indigo-600 tabular-nums">{{ number_format($usageCount) }}</span>
                        <span class="text-xs text-slate-500 mb-1">/ {{ $promotion->usage_limit_total ?? '∞' }}</span>
                    </div>
                    
                    @if($promotion->usage_limit_total)
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-500 rounded-full" style="width: {{ $usagePercentage }}%"></div>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1 text-end">{{ $usagePercentage }}% من الحد الأقصى</p>
                    @endif
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5 sm:p-6 space-y-3">
                    <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3 mb-2">معلومات إضافية</h3>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">الفرع:</span>
                        <span class="font-bold text-slate-800">{{ $promotion->branch?->store?->name ?? 'كل المنصة' }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">بواسطة:</span>
                        <span class="font-bold text-slate-800">{{ $promotion->createdBy?->full_name ?? 'النظام' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection