{{-- resources/views/admin/branches/show.blade.php --}}
@extends('layouts.app')
@section('title', 'تفاصيل الفرع')

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="branchShow()" x-init="init()">

    {{-- ═══════════════════════════════════════════════════════════════
         شاشة التحميل (تظهر أثناء تنفيذ إجراء)
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="loadingAction" x-transition.opacity class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[9999] flex items-center justify-center" style="display: none;">
        <div class="bg-white p-6 rounded-2xl shadow-2xl flex flex-col items-center gap-3">
            <div class="w-12 h-12 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
            <p class="font-bold text-slate-700 text-sm">جارٍ تنفيذ الإجراء...</p>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         Toast Notification
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="toast.show" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-10"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         class="fixed bottom-24 inset-x-0 z-[9999] flex justify-center pointer-events-none" style="display: none;">
        <div class="px-6 py-3 rounded-xl shadow-xl font-bold text-white flex items-center gap-2 pointer-events-auto"
             :class="toast.type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'">
            <i class="fas" :class="toast.type === 'success' ? 'fa-check-circle' : 'fa-times-circle'"></i>
            <span x-text="toast.message"></span>
        </div>
    </div>

    {{-- ✅ إضافة pb-32 لمنع تداخل المحتوى مع شريط التنقل السفلي في الجوال --}}
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             1. Header & Actions
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            
            <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <img src="{{ $branch->user->avatar_url ?? 'https://ui-avatars.com/api/?name='.urlencode($branch->user->full_name ?? 'B').'&background=6366f1&color=fff' }}" 
                             alt="{{ $branch->user->full_name ?? '' }}" 
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-4 ring-slate-900 shadow-lg">
                        
                        {{-- شارة الحالة الديناميكية --}}
                        <span class="absolute -bottom-1 -end-1 px-2 py-0.5 rounded-lg text-[9px] font-bold ring-2 ring-slate-900 shadow-sm
                              transition-colors duration-300"
                              :class="{
                                  'bg-emerald-500 text-white': currentStatus === 'active',
                                  'bg-amber-500 text-white': currentStatus === 'pending',
                                  'bg-rose-500 text-white': currentStatus === 'banned',
                                  'bg-orange-500 text-white': currentStatus === 'suspended',
                                  'bg-slate-500 text-white': !['active','pending','banned','suspended'].includes(currentStatus)
                              }"
                              x-text="currentStatus === 'active' ? 'نشط' : (currentStatus === 'pending' ? 'معلق' : (currentStatus === 'banned' ? 'محظور' : (currentStatus === 'suspended' ? 'معلق مؤقتاً' : currentStatus)))">
                        </span>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-xl sm:text-2xl font-bold text-white truncate">{{ $branch->store->name ?? 'متجر غير مسمى' }}</h1>
                        <p class="text-sm text-indigo-200 mt-1 flex items-center gap-2 flex-wrap">
                            <span><i class="fas fa-user me-1"></i> {{ $branch->user->full_name ?? '-' }}</span>
                            <span class="text-indigo-400">|</span> 
                            <span dir="ltr"><i class="fas fa-envelope me-1"></i> {{ $branch->user->email ?? '-' }}</span>
                        </p>
                        <div class="flex items-center gap-3 mt-2 text-[11px] text-slate-300 flex-wrap">
                            <span><i class="far fa-calendar-alt me-1"></i> انضم: {{ $branch->created_at->format('Y-m-d') }}</span>
                            @if($branch->approved_at)
                            <span><i class="fas fa-check-circle text-emerald-400 me-1"></i> تمت الموافقة: {{ $branch->approved_at->format('Y-m-d') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Action Buttons (متجاوبة مع الجوال) --}}
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0 w-full md:w-auto mt-3 md:mt-0">
                    <a href="{{ route('admin.branches.index') }}" class="col-span-2 sm:col-span-1 inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl transition-all">
                        <i class="fas fa-arrow-right"></i> عودة
                    </a>
                    
                    <template x-if="currentStatus === 'pending'">
                        <div class="col-span-2 sm:col-span-1 flex gap-2 w-full">
                            <button @click="changeStatus('approve')" class="flex-1 inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
                                <i class="fas fa-check"></i> موافقة
                            </button>
                            <button @click="changeStatus('reject', 'سبب الرفض')" class="flex-1 inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
                                <i class="fas fa-times"></i> رفض
                            </button>
                        </div>
                    </template>

                    <template x-if="currentStatus === 'active'">
                        <div class="col-span-2 sm:col-span-1 flex gap-2 w-full">
                            <button @click="changeStatus('suspend', 'سبب التعليق')" class="flex-1 inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
                                <i class="fas fa-pause"></i> تعليق
                            </button>
                            <button @click="changeStatus('ban', 'سبب الحظر النهائي')" class="flex-1 inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
                                <i class="fas fa-ban"></i> حظر
                            </button>
                        </div>
                    </template>

                    <template x-if="['suspended', 'banned'].includes(currentStatus)">
                        <button @click="changeStatus('reactivate')" class="col-span-2 sm:col-span-1 inline-flex justify-center items-center gap-2 px-4 py-2.5 bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-bold rounded-xl shadow-lg transition-all">
                            <i class="fas fa-play"></i> تنشيط
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. Stats Cards (تصميم متجاوب لا ينكسر على الجوال)
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            {{-- إجمالي الطلبات --}}
            <div class="bg-white rounded-2xl p-4 border border-slate-200/60 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] sm:text-xs font-semibold text-slate-500">إجمالي الطلبات</p>
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 shrink-0">
                        <i class="fas fa-shopping-bag text-sm"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-slate-800 tabular-nums" id="stat-orders"></p>
            </div>

            {{-- إجمالي الإيرادات --}}
            <div class="bg-white rounded-2xl p-4 border border-slate-200/60 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] sm:text-xs font-semibold text-slate-500">إجمالي الإيرادات</p>
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600 shrink-0">
                        <i class="fas fa-wallet text-sm"></i>
                    </div>
                </div>
                <div class="flex items-baseline gap-1">
                    <p class="text-2xl sm:text-3xl font-black text-slate-800 tabular-nums" id="stat-revenue"></p>
                    <span class="text-[10px] font-bold text-slate-400">ر.س</span>
                </div>
            </div>

            {{-- المنتجات --}}
            <div class="bg-white rounded-2xl p-4 border border-slate-200/60 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] sm:text-xs font-semibold text-slate-500">المنتجات</p>
                    <div class="w-8 h-8 rounded-lg bg-amber-50 flex items-center justify-center text-amber-600 shrink-0">
                        <i class="fas fa-box text-sm"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-slate-800 tabular-nums" id="stat-products"></p>
            </div>

            {{-- متوسط التقييم --}}
            <div class="bg-white rounded-2xl p-4 border border-slate-200/60 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[11px] sm:text-xs font-semibold text-slate-500">متوسط التقييم</p>
                    <div class="w-8 h-8 rounded-lg bg-rose-50 flex items-center justify-center text-rose-600 shrink-0">
                        <i class="fas fa-star text-sm"></i>
                    </div>
                </div>
                <div class="flex items-baseline gap-1">
                    <p class="text-2xl sm:text-3xl font-black text-slate-800 tabular-nums" id="stat-rating"></p>
                    <span class="text-[10px] font-bold text-slate-400">/ 5</span>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. Tabs Navigation
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex border-b border-slate-200 overflow-x-auto hide-scrollbar bg-white rounded-t-2xl px-2">
            <button @click="tab = 'overview'" :class="tab === 'overview' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="px-4 sm:px-5 py-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap transition-colors">
                <i class="fas fa-chart-pie me-1 sm:me-2"></i> نظرة عامة
            </button>
            <button @click="tab = 'documents'" :class="tab === 'documents' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="px-4 sm:px-5 py-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap transition-colors">
                <i class="fas fa-file-alt me-1 sm:me-2"></i> المستندات ({{ $branch->documents->count() }})
            </button>
            <button @click="tab = 'warehouses'" :class="tab === 'warehouses' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="px-4 sm:px-5 py-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap transition-colors">
                <i class="fas fa-warehouse me-1 sm:me-2"></i> المستودعات
            </button>
            <button @click="tab = 'products'" :class="tab === 'products' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="px-4 sm:px-5 py-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap transition-colors">
                <i class="fas fa-box-open me-1 sm:me-2"></i> المنتجات
            </button>
            <button @click="tab = 'agents'" :class="tab === 'agents' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="px-4 sm:px-5 py-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap transition-colors">
                <i class="fas fa-motorcycle me-1 sm:me-2"></i> المندوبون ({{ $deliveryAgents->count() }})
            </button>
            <button @click="tab = 'logs'" :class="tab === 'logs' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="px-4 sm:px-5 py-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap transition-colors">
                <i class="fas fa-history me-1 sm:me-2"></i> سجل الأحداث
            </button>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             4. Tab Content Area
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-b-2xl border-x border-b border-slate-200 p-4 sm:p-6 shadow-sm min-h-[400px]">

            {{-- ═══ Tab 1: Overview ═══ --}}
            <div x-show="tab === 'overview'" x-transition.opacity class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-4">
                        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4">
                            <h3 class="text-sm font-bold text-slate-800 mb-4">نمو المبيعات والطلبات (آخر 6 أشهر)</h3>
                            <div id="revenueChart" class="w-full h-[280px]"></div>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 sm:p-5">
                            <h3 class="text-sm font-bold text-slate-800 mb-4 border-b pb-2">بيانات المتجر والمحفظة</h3>
                            <ul class="space-y-3 text-xs sm:text-sm">
                                <li class="flex justify-between"><span class="text-slate-500">اسم المتجر:</span> <span class="font-bold text-slate-800">{{ $branch->store->name ?? '-' }}</span></li>
                                <li class="flex justify-between"><span class="text-slate-500">الباقة الحالية:</span> <span class="font-bold text-indigo-600">{{ $branch->plan ?? 'الأساسية' }}</span></li>
                                <li class="flex justify-between"><span class="text-slate-500">الرصيد المتاح:</span> <span class="font-bold text-emerald-600">{{ number_format($branch->balance->available_balance ?? 0) }} ر.س</span></li>
                                <li class="flex justify-between"><span class="text-slate-500">الرصيد المعلق:</span> <span class="font-bold text-amber-600">{{ number_format($branch->balance->pending_balance ?? 0) }} ر.س</span></li>
                                <li class="flex justify-between"><span class="text-slate-500">عمولة المنصة:</span> <span class="font-bold">{{ $branch->commission_rate ?? 0 }}%</span></li>
                            </ul>
                        </div>
                        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4">
                            <h3 class="text-sm font-bold text-slate-800 mb-2 text-center">حالة الطلبات</h3>
                            <div id="orderStatusChart" class="w-full h-[200px]"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ Tab 2: Documents ═══ --}}
            <div x-show="tab === 'documents'" x-transition.opacity style="display: none;">
                <h3 class="text-lg font-bold text-slate-800 mb-4">المستندات المرفوعة</h3>
                @if($branch->documents->isEmpty())
                    <div class="text-center py-10 text-slate-500">لا توجد مستندات مرفوعة.</div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach($branch->documents as $doc)
                        <div class="border border-slate-200 rounded-xl overflow-hidden group">
                            <div class="h-40 bg-slate-100 flex items-center justify-center relative">
                                @if(Str::endsWith($doc->file_path, ['.jpg', '.jpeg', '.png']))
                                    <img src="{{ asset($doc->file_path) }}" class="w-full h-full object-cover">
                                @else
                                    <i class="fas fa-file-pdf text-4xl text-rose-500"></i>
                                @endif
                                <a href="{{ asset($doc->file_path) }}" target="_blank" class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="text-white font-bold text-sm"><i class="fas fa-eye me-1"></i> عرض</span>
                                </a>
                            </div>
                            <div class="p-3">
                                <p class="text-sm font-bold text-slate-800">{{ $doc->type ?? 'مستند' }}</p>
                                <p class="text-xs text-slate-500">{{ $doc->created_at->format('Y-m-d') }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ═══ Tab 3: Warehouses & Shipping ═══ --}}
            <div x-show="tab === 'warehouses'" x-transition.opacity style="display: none;">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-warehouse text-indigo-500"></i> المستودعات ({{ $branch->warehouses->count() }})</h3>
                        <div class="space-y-2">
                            @forelse($branch->warehouses as $warehouse)
                            <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                <div>
                                    <p class="font-bold text-sm text-slate-800">{{ $warehouse->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $warehouse->city }} - {{ $warehouse->address }}</p>
                                </div>
                                @if($branch->primary_warehouse_id == $warehouse->id)
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded">رئيسي</span>
                                @endif
                            </div>
                            @empty
                            <p class="text-slate-500 text-sm">لا توجد مستودعات.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-truck text-indigo-500"></i> مناطق الشحن ({{ $branch->shippingZones->count() }})</h3>
                        <div class="space-y-2">
                            @forelse($branch->shippingZones as $zone)
                            <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                <p class="font-bold text-sm text-slate-800">{{ $zone->name }}</p>
                                <span class="text-xs text-slate-600">{{ count((array) $zone->cities) }} مدن</span>
                            </div>
                            @empty
                            <p class="text-slate-500 text-sm">لا توجد مناطق شحن.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ Tab 4: Products ═══ --}}
            <div x-show="tab === 'products'" x-transition.opacity style="display: none;">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-slate-800">أحدث المنتجات</h3>
                    <a href="{{ route('admin.products.index', ['branch_id' => $branch->id]) }}" class="text-sm text-indigo-600 hover:underline">عرض الكل</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    @forelse($recentProducts as $product)
                    <div class="border border-slate-200 rounded-xl p-2 bg-white shadow-sm">
                        <div class="aspect-square rounded-lg overflow-hidden bg-slate-100 mb-2">
                            <img src="{{ $product->primary_image_url }}" class="w-full h-full object-cover">
                        </div>
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $product->name }}</p>
                        <p class="text-[10px] text-slate-500">{{ number_format($product->price, 2) }} ر.س</p>
                    </div>
                    @empty
                    <div class="col-span-full text-center py-10 text-slate-500">لا توجد منتجات.</div>
                    @endforelse
                </div>
            </div>

            {{-- ═══ Tab 5: Delivery Agents ═══ --}}
            <div x-show="tab === 'agents'" x-transition.opacity style="display: none;">
                <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-motorcycle text-indigo-500"></i> فريق التوصيل
                </h3>
                
                @if($deliveryAgents->isEmpty())
                    <div class="text-center py-12 bg-slate-50 rounded-xl border border-slate-200">
                        <i class="fas fa-users-slash text-4xl text-slate-300 mb-3"></i>
                        <p class="text-slate-500 font-semibold">لا يوجد مندوبين مسجلين لهذا الفرع حتى الآن.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($deliveryAgents as $agent)
                        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden">
                            <div class="absolute top-0 inset-x-0 h-1 {{ $agent->status->value === 'active' ? 'bg-emerald-500' : 'bg-slate-300' }}"></div>
                            
                            <div class="flex items-start gap-3 mt-1">
                                <img src="{{ $agent->avatar_url ?? 'https://ui-avatars.com/api/?name='.urlencode($agent->full_name).'&background=6366f1&color=fff' }}" 
                                     class="w-12 h-12 rounded-xl object-cover ring-2 ring-white shadow-sm shrink-0">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <h4 class="font-bold text-slate-900 text-sm truncate">{{ $agent->full_name }}</h4>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold {{ $agent->status->value === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $agent->status->value === 'active' ? 'نشط' : 'غير نشط' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 font-mono mt-0.5">{{ $agent->employee_number ?? 'بدون رقم وظيفي' }}</p>
                                    
                                    <div class="flex items-center gap-3 mt-2">
                                        <div class="flex items-center gap-1 text-amber-500 text-xs font-bold">
                                            <i class="fas fa-star"></i> {{ number_format($agent->rating_avg, 1) }}
                                        </div>
                                        <span class="text-slate-300">|</span>
                                        <div class="text-xs text-slate-600">
                                            <i class="fas fa-motorcycle text-slate-400"></i> {{ is_array($agent->vehicle) ? ($agent->vehicle['type'] ?? 'دراجة') : 'دراجة' }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-slate-100">
                                <div class="bg-slate-50 rounded-lg p-2 text-center">
                                    <p class="text-[10px] text-slate-500 mb-0.5">التوصيلات</p>
                                    <p class="font-bold text-indigo-600 text-sm tabular-nums">{{ $agent->total_deliveries }}</p>
                                </div>
                                <div class="bg-slate-50 rounded-lg p-2 text-center">
                                    <p class="text-[10px] text-slate-500 mb-0.5">الفشل</p>
                                    <p class="font-bold text-rose-600 text-sm tabular-nums">{{ $agent->total_failures }}</p>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ═══ Tab 6: Audit Logs ═══ --}}
            <div x-show="tab === 'logs'" x-transition.opacity style="display: none;">
                <h3 class="text-lg font-bold text-slate-800 mb-4">سجل الأحداث</h3>
                
                <template x-if="logs.length === 0">
                    <div class="text-center py-12 bg-slate-50 rounded-xl border border-slate-200">
                        <i class="fas fa-history text-4xl text-slate-300 mb-3"></i>
                        <p class="text-slate-500 font-semibold">لا توجد سجلات أحداث لهذا الفرع حتى الآن.</p>
                    </div>
                </template>
                
                <div class="relative border-s-2 border-slate-200 ms-4 space-y-6" x-show="logs.length > 0">
                    <template x-for="log in logs" :key="log.id">
                        <div class="relative ps-6">
                            <div class="absolute -start-[9px] top-1 w-4 h-4 rounded-full bg-indigo-100 border-2 border-indigo-500"></div>
                            <div class="bg-slate-50 border border-slate-200 p-3 rounded-xl">
                                <p class="text-sm font-bold text-slate-800" x-text="log.action"></p>
                                <p class="text-xs text-slate-600 mt-1" x-text="log.reason || 'لا يوجد سبب مسجل'"></p>
                                <div class="flex items-center gap-3 mt-2 text-[10px] text-slate-500">
                                    <span><i class="far fa-clock me-1"></i> <span x-text="new Date(log.created_at).toLocaleString('ar-EG')"></span></span>
                                    <span><i class="fas fa-user me-1"></i> <span x-text="log.user ? log.user.full_name : 'نظام'"></span></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
function branchShow() {
    return {
        tab: 'overview',
        loadingAction: false,
        currentStatus: '{{ $branch->status }}',
        stats: {
            total_orders: {{ (int) $stats['total_orders'] }},
            total_revenue: {{ (int) $stats['total_revenue'] }},
            total_products: {{ (int) $stats['total_products'] }},
            rating: {{ (float) $stats['rating'] }}
        },
        logs: @json($branch->auditLogs->sortByDesc('created_at')->values()),
        toast: { show: false, message: '', type: 'success' },
        revenueChart: null,
        orderStatusChart: null,

        init() {
            // 1. تهيئة الرسوم البيانية
            this.revenueChart = echarts.init(document.getElementById('revenueChart'));
            this.orderStatusChart = echarts.init(document.getElementById('orderStatusChart'));
            this.renderCharts(@json($chartData));

            // 2. تشغيل حركة الأرقام السريعة عند التحميل
            setTimeout(() => {
                this.animateValue('stat-orders', 0, this.stats.total_orders, 600);
                this.animateValue('stat-revenue', 0, this.stats.total_revenue, 600);
                this.animateValue('stat-products', 0, this.stats.total_products, 600);
                this.animateValue('stat-rating', 0, this.stats.rating, 600);
            }, 100);

            // جعل المخططات متجاوبة
            window.addEventListener('resize', () => {
                if (this.revenueChart) this.revenueChart.resize();
                if (this.orderStatusChart) this.orderStatusChart.resize();
            });
        },

        // ✅ دالة موحدة لرسم المخططات بأمان (تستدعى عند التحميل وعند التحديث)
        renderCharts(chartData) {
            this.revenueChart.setOption({
                tooltip: { trigger: 'axis', axisPointer: { type: 'cross' } },
                legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma' } },
                grid: { left: '3%', right: '4%', bottom: '12%', top: '10%', containLabel: true },
                xAxis: { type: 'category', data: chartData.orders_growth.categories, axisLabel: { fontFamily: 'Tahoma', fontSize: 10 } },
                yAxis: [
                    { type: 'value', name: 'الطلبات', axisLabel: { fontFamily: 'Tahoma' }, splitLine: { lineStyle: { color: '#f1f5f9' } } },
                    { type: 'value', name: 'الإيرادات', axisLabel: { fontFamily: 'Tahoma' }, splitLine: { show: false } }
                ],
                series: [
                    {
                        name: 'الطلبات', type: 'bar', data: chartData.orders_growth.counts,
                        itemStyle: { color: '#818cf8', borderRadius: [4, 4, 0, 0] }, barWidth: '30%', 
                        animationDuration: 800, animationEasing: 'cubicOut'
                    },
                    {
                        name: 'الإيرادات', type: 'line', yAxisIndex: 1, data: chartData.orders_growth.revenues,
                        itemStyle: { color: '#10b981' }, lineStyle: { width: 3 }, smooth: true, 
                        animationDuration: 800, animationEasing: 'cubicInOut',
                        areaStyle: { color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [{ offset: 0, color: 'rgba(16, 185, 129, 0.3)' }, { offset: 1, color: 'rgba(16, 185, 129, 0)' }]) }
                    }
                ]
            }, true); 

            this.orderStatusChart.setOption({
                tooltip: { trigger: 'item' },
                legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma', fontSize: 10 } },
                series: [{
                    type: 'pie', radius: ['60%', '80%'], avoidLabelOverlap: false,
                    itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 },
                    label: { show: false },
                    data: chartData.order_status,
                    animationType: 'scale', animationEasing: 'elasticOut', animationDelay: (idx) => idx * 30
                }]
            }, true);
        },

        animateValue(id, start, end, duration) {
            const obj = document.getElementById(id);
            if (!obj) return;
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                obj.innerHTML = Math.floor(progress * (end - start) + start).toLocaleString();
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    obj.innerHTML = end.toLocaleString();
                }
            };
            window.requestAnimationFrame(step);
        },

        changeStatus(action, promptMsg = null) {
            let reason = null;
            if (promptMsg) {
                reason = prompt(promptMsg);
                if (reason === null) return;
                if (reason.trim() === '') { alert('يجب إدخال سبب'); return; }
            }

            if (!confirm('هل أنت متأكد من هذا الإجراء؟')) return;

            this.loadingAction = true;

            fetch(`/admin/branches/{{ $branch->id }}/${action}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ reason: reason })
            })
            .then(async res => {
                if (!res.ok) {
                    const text = await res.text();
                    throw new Error(text); 
                }
                return res.json();
            })
            .then(data => {
                this.loadingAction = false;
                
                if (data.success) {
                    this.toast = { show: true, message: data.message, type: 'success' };
                    setTimeout(() => this.toast.show = false, 3000);

                    this.currentStatus = data.new_status;

                    // تحديث الأرقام
                    const newStats = data.stats;
                    this.animateValue('stat-orders', this.stats.total_orders, newStats.total_orders, 400);
                    this.animateValue('stat-revenue', this.stats.total_revenue, newStats.total_revenue, 400);
                    this.animateValue('stat-products', this.stats.total_products, newStats.total_products, 400);
                    this.animateValue('stat-rating', this.stats.rating, newStats.rating, 400);

                    this.stats = newStats;

                    if(data.logs) {
                        this.logs = data.logs;
                    }

                    // استدعاء الدالة الموحدة لتحديث المخططات بأمان
                    if(data.chartData) {
                        this.renderCharts(data.chartData);
                    }

                } else {
                    this.toast = { show: true, message: data.message, type: 'error' };
                    setTimeout(() => this.toast.show = false, 3000);
                }
            })
            .catch((error) => {
                this.loadingAction = false;
                console.error('Fetch Error:', error);
                alert('حدث خطأ في معالجة البيانات. تفاصيل: \n' + error.message);
            });
        }
    }
}
</script>
@endpush

@push('styles')
<style>
    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
@endpush