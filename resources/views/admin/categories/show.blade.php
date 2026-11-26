@extends('layouts.app')
@section('title', 'تفاصيل التصنيف: ' . $category->name)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ 1. Header & Actions ═══ --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.categories.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i> 
                العودة للتصنيفات
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.categories.attributes', $category) }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white border border-slate-200 text-violet-700 font-bold text-sm rounded-xl shadow-sm hover:bg-violet-50 transition-all">
                    <i class="fas fa-list"></i> إدارة الخصائص
                </a>
                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition-all">
                    <i class="fas fa-edit"></i> تعديل التصنيف
                </a>
            </div>
        </div>

        {{-- ═══ 2. Hero Section ═══ --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            {{-- الصورة والاسم --}}
            <div class="md:col-span-2">
                <x-hero 
                    title="{{ $category->name }}" 
                    subtitle="{{ $category->description ?? 'لا يوجد وصف مسجل لهذا التصنيف.' }}" 
                    icon="fa-folder" 
                    color="indigo" 
                    :count="$category->products_count" 
                    count-label="منتج مباشر" 
                />
            </div>
            
            {{-- صورة التصنيف --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-2 overflow-hidden flex items-center justify-center relative group">
                @if($category->image_url)
                    <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-full h-full min-h-[160px] object-cover rounded-xl transition-transform duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center pointer-events-none">
                        <i class="fas fa-image text-white text-3xl"></i>
                    </div>
                @else
                    <div class="w-full h-full min-h-[160px] bg-slate-50 rounded-xl border-2 border-dashed border-slate-200 flex flex-col items-center justify-center text-slate-400">
                        <i class="fas fa-image text-3xl mb-2"></i>
                        <span class="text-xs font-bold">لا توجد صورة</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- ═══ 3. Stats & Info Grid ═══ --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] text-slate-500 font-bold mb-1">الرابط (Slug)</p>
                <p class="font-bold text-slate-800 text-xs sm:text-sm font-mono truncate" dir="ltr">{{ $category->slug }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] text-slate-500 font-bold mb-1">التصنيف الأب</p>
                <p class="font-bold text-slate-800 text-xs sm:text-sm">
                    @if($category->parent)
                        <a href="{{ route('admin.categories.show', $category->parent) }}" class="text-indigo-600 hover:underline">{{ $category->parent->name }}</a>
                    @else
                        <span class="text-slate-400">— تصنيف رئيسي —</span>
                    @endif
                </p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] text-slate-500 font-bold mb-1">الحالة</p>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 {{ $category->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }} rounded-full text-[10px] font-bold">
                    <span class="w-1.5 h-1.5 rounded-full {{ $category->is_active ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                    {{ $category->is_active ? 'نشط' : 'غير نشط' }}
                </span>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
                <p class="text-[11px] text-slate-500 font-bold mb-1">عمولة التصنيف</p>
                <p class="font-bold text-emerald-600 text-xs sm:text-sm">{{ $category->commission_rate ?? 0 }}%</p>
            </div>
        </div>

        {{-- ═══ 4. Attributes Section ═══ --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5 sm:p-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fas fa-tags text-violet-500"></i> الخصائص المرتبطة
                </h2>
                <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2 py-1 rounded-lg">{{ $category->attributes->count() }} خاصية</span>
            </div>
            
            @if($category->attributes->count() > 0)
                <div class="flex flex-wrap gap-2">
                    @foreach($category->attributes as $attr)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-700">
                            <i class="fas fa-check-circle text-emerald-500 text-[10px]"></i>
                            {{ $attr->name }}
                        </span>
                    @endforeach
                </div>
            @else
                <div class="text-center py-4 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    <p class="text-xs text-slate-500">لا توجد خصائص مرتبطة بهذا التصنيف.</p>
                </div>
            @endif
        </div>

        {{-- ═══ 5. Subcategories Table ═══ --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fas fa-sitemap text-indigo-500"></i> التصنيفات الفرعية
                </h2>
                <span class="text-xs font-bold text-slate-500">{{ $category->children_count }} تصنيف فرعي</span>
            </div>
            
            <x-desktop-table :headers="['الاسم', 'الرابط', 'المنتجات', 'الحالة', 'إجراءات']" empty-message="لا توجد تصنيفات فرعية.">
                @foreach($children as $child)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-slate-800 text-sm">{{ $child->name }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-500 font-mono" dir="ltr">{{ $child->slug }}</td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-[11px] font-bold">
                                {{ $child->products_count ?? 0 }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($child->is_active)
                                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">نشط</span>
                            @else
                                <span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold">غير نشط</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-end">
                            <a href="{{ route('admin.categories.show', $child) }}" class="inline-flex items-center justify-center w-8 h-8 bg-cyan-50 text-cyan-700 rounded-lg" title="عرض">
                                <i class="fas fa-eye text-[10px]"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
                
                <x-slot:mobile>
                    @foreach($children as $child)
                        <x-mobile-card
                            :image="'https://ui-avatars.com/api/?name=' . urlencode($child->name) . '&background=e0e7ff&color=4f46e5'"
                            :title="$child->name"
                            :subtitle="$child->slug"
                            :status-color="$child->is_active ? 'emerald' : 'rose'"
                            :status-label="$child->is_active ? 'نشط' : 'غير نشط'"
                            type-color="indigo"
                            type-label="فرعي"
                            :url="route('admin.categories.show', $child)"
                        >
                            <div class="bg-slate-50 rounded-lg p-2.5 mt-1 flex justify-between">
                                <span class="text-[10px] text-slate-500">المنتجات</span>
                                <span class="font-bold text-slate-800 text-xs">{{ $child->products_count ?? 0 }}</span>
                            </div>
                        </x-mobile-card>
                    @endforeach
                </x-slot:mobile>
            </x-desktop-table>
            @if($children->hasPages())
                <div class="p-3 border-t border-slate-100 bg-slate-50/50">{{ $children->links() }}</div>
            @endif
        </div>

        {{-- ═══ 6. Products Table ═══ --}}
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fas fa-box text-emerald-500"></i> المنتجات في هذا التصنيف
                </h2>
                <span class="text-xs font-bold text-slate-500">{{ $category->products_count }} منتج</span>
            </div>
            
            <x-desktop-table :headers="['المنتج', 'السعر', 'المخزون', 'الحالة', 'إجراءات']" empty-message="لا توجد منتجات في هذا التصنيف حتى الآن.">
                @foreach($products as $product)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-100 overflow-hidden shrink-0">
                                    <img src="{{ $product->primary_image ?? 'https://ui-avatars.com/api/?name='.urlencode($product->name) }}" class="w-full h-full object-cover">
                                </div>
                                <span class="font-bold text-slate-800 text-sm truncate max-w-[200px]">{{ $product->name }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-sm font-bold text-emerald-600">
                            {{ number_format($product->price, 2) }} ر.س
                        </td>
                        <td class="px-5 py-3.5 text-center text-sm text-slate-600">
                            {{ $product->stock_quantity ?? '—' }}
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($product->status === 'active' || $product->is_active)
                                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">نشط</span>
                            @else
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">مسودة</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-end">
                            {{-- افترض أن لديك مسار المنتجات --}}
                            <a href="{{ route('admin.products.show', $product) ?? '#' }}" class="inline-flex items-center justify-center w-8 h-8 bg-cyan-50 text-cyan-700 rounded-lg" title="عرض المنتج">
                                <i class="fas fa-eye text-[10px]"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
                
                <x-slot:mobile>
                    @foreach($products as $product)
                        <x-mobile-card
                            :image="$product->primary_image ?? 'https://ui-avatars.com/api/?name=' . urlencode($product->name)"
                            :title="$product->name"
                            :subtitle="number_format($product->price, 2) . ' ر.س'"
                            status-color="emerald"
                            status-label="متوفر"
                            type-color="slate"
                            type-label="منتج"
                            :url="route('admin.products.show', $product) ?? '#'"
                        >
                        </x-mobile-card>
                    @endforeach
                </x-slot:mobile>
            </x-desktop-table>
            @if($products->hasPages())
                <div class="p-3 border-t border-slate-100 bg-slate-50/50">{{ $products->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection