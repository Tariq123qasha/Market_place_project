@extends('layouts.app')
@section('title', 'تفاصيل الخاصية')

@php
    $typeLabels = [
        'text' => 'نص', 'number' => 'رقم', 'boolean' => 'نعم/لا',
        'select' => 'قائمة منسدلة', 'multi_select' => 'متعدد الاختيار',
        'color' => 'لون', 'image' => 'صورة', 'date' => 'تاريخ',
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 pb-32 space-y-4 sm:space-y-6">

        {{-- الهيدر --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.attributes.index') }}" class="group inline-flex items-center gap-1.5 text-[11px] sm:text-sm font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i>
                <span>العودة للخصائص</span>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.attributes.edit', $attribute) }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all">
                    <i class="fas fa-edit"></i> تعديل
                </a>
            </div>
        </div>

        {{-- Hero --}}
        <x-hero 
            title="{{ $attribute->name }}"
            subtitle="{{ $attribute->description ?? 'لا يوجد وصف مسجل لهذه الخاصية.' }}"
            icon="fa-tag"
            color="indigo"
            :count="$attribute->values->count()"
            count-label="قيمة"
        />

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            {{-- التفاصيل الأساسية --}}
            <div class="md:col-span-2 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6 space-y-6">
                <h2 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3">المعلومات الأساسية</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">النوع (Type)</p>
                        <p class="font-bold text-slate-800 text-sm">{{ $typeLabels[$attribute->type] ?? $attribute->type }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">الرابط اللطيف (Slug)</p>
                        <p class="font-bold text-slate-800 text-sm font-mono" dir="ltr">{{ $attribute->slug }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">وحدة القياس</p>
                        <p class="font-bold text-slate-800 text-sm">{{ $attribute->measurement_unit ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">الترتيب</p>
                        <p class="font-bold text-slate-800 text-sm">{{ $attribute->position }}</p>
                    </div>
                </div>
            </div>

            {{-- خصائص التفعيل --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6 space-y-4">
                <h2 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3">الإعدادات</h2>
                
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">الحالة</span>
                    @if($attribute->is_active)
                        <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">نشط</span>
                    @else
                        <span class="px-2.5 py-1 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">غير نشط</span>
                    @endif
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">قابلة للتصفية</span>
                    <span class="px-2.5 py-1 {{ $attribute->is_filterable ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }} rounded-full text-[10px] font-bold">{{ $attribute->is_filterable ? 'نعم' : 'لا' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">إلزامية</span>
                    <span class="px-2.5 py-1 {{ $attribute->is_required ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600' }} rounded-full text-[10px] font-bold">{{ $attribute->is_required ? 'نعم' : 'لا' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600">للتنويعات</span>
                    <span class="px-2.5 py-1 {{ $attribute->is_variant ? 'bg-purple-100 text-purple-700' : 'bg-slate-100 text-slate-600' }} rounded-full text-[10px] font-bold">{{ $attribute->is_variant ? 'نعم' : 'لا' }}</span>
                </div>
            </div>
        </div>

        {{-- القيم المرتبطة --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
            <h2 class="font-bold text-slate-900 text-sm mb-4">القيم المتاحة ({{ $attribute->values->count() }})</h2>
            @if($attribute->values->count() > 0)
                <div class="flex flex-wrap gap-2">
                    @foreach($attribute->values as $val)
                        <span class="inline-flex items-center px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-700">
                            {{ $val->value }}
                        </span>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 italic">لا توجد قيم مسجلة لهذه الخاصية حتى الآن.</p>
            @endif
        </div>

    </div>
</div>
@endsection