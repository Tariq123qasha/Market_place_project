@extends('layouts.app')
@section('title', 'تفاصيل العلامة التجارية')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 pb-32 space-y-4 sm:space-y-6">

        {{-- الهيدر --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.brands.index') }}" class="group inline-flex items-center gap-1.5 text-[11px] sm:text-sm font-semibold text-slate-500 hover:text-pink-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i>
                <span>العودة للعلامات التجارية</span>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.brands.edit', $brand) }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-pink-600 hover:bg-pink-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all">
                    <i class="fas fa-edit"></i> تعديل
                </a>
            </div>
        </div>

        {{-- Hero --}}
        <x-hero 
            title="{{ $brand->name }}"
            subtitle="{{ $brand->short_description ?? 'إدارة تفاصيل العلامة التجارية والمنتجات المرتبطة بها.' }}"
            icon="fa-tags"
            color="pink"
            :count="$brand->products_count"
            count-label="منتج"
        />

        {{-- كارت معلومات ماركة --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            
            {{-- الشعار والبانر --}}
            <div class="md:col-span-1 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 flex flex-col items-center justify-center text-center space-y-4">
                @if($brand->logo_url)
                    <div class="w-32 h-32 rounded-2xl bg-slate-50 border border-slate-200 p-2 shadow-sm overflow-hidden">
                        <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" class="w-full h-full object-contain">
                    </div>
                @else
                    <div class="w-32 h-32 rounded-2xl bg-slate-100 flex items-center justify-center border border-slate-200">
                        <i class="fas fa-tag text-slate-400 text-4xl"></i>
                    </div>
                @endif
                
                <div class="w-full pt-4 border-t border-slate-100 mt-2">
                    <p class="text-[11px] text-slate-500 mb-1">حالة العلامة</p>
                    @if($brand->is_active)
                        <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-xs font-bold inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> نشطة</span>
                    @else
                        <span class="px-3 py-1 bg-rose-100 text-rose-700 rounded-full text-xs font-bold inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> غير نشطة</span>
                    @endif
                </div>
            </div>

            {{-- التفاصيل --}}
            <div class="md:col-span-2 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-5 sm:p-6 space-y-6">
                <h2 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3">بيانات الاتصال والروابط</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">الموقع الإلكتروني</p>
                        @if($brand->website)
                            <a href="{{ $brand->website }}" target="_blank" class="font-bold text-indigo-600 hover:text-indigo-800 text-sm inline-flex items-center gap-1" dir="ltr">
                                <i class="fas fa-external-link-alt text-[10px]"></i> {{ $brand->website }}
                            </a>
                        @else
                            <p class="text-sm text-slate-400">—</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">البريد الإلكتروني</p>
                        <p class="font-bold text-slate-800 text-sm" dir="ltr">{{ $brand->email ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">رقم الهاتف</p>
                        <p class="font-bold text-slate-800 text-sm" dir="ltr">{{ $brand->phone ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 mb-1">العلامة مميزة؟</p>
                        <p class="font-bold text-sm {{ $brand->is_featured ? 'text-amber-600' : 'text-slate-400' }}">
                            {{ $brand->is_featured ? 'نعم، مميزة' : 'لا' }}
                        </p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <p class="text-[11px] text-slate-500 mb-2">الوصف</p>
                    <p class="text-sm text-slate-700 leading-relaxed">{{ $brand->description ?? 'لا يوجد وصف.' }}</p>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection