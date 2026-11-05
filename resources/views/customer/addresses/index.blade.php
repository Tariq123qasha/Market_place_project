{{-- resources/views/customer/addresses/index.blade.php --}}
@extends('layouts.app')
@section('title', 'عناويني')

@php
    $addressTypeConfig = [
        'home'  => ['label' => 'منزل', 'icon' => 'fa-home',   'color' => 'indigo'],
        'work'  => ['label' => 'عمل',  'icon' => 'fa-briefcase','color' => 'violet'],
        'other' => ['label' => 'آخر',  'icon' => 'fa-map-pin','color' => 'slate'],
    ];

    $totalAddresses = $addresses->count();
    $defaultAddress = $addresses->firstWhere('is_default_shipping', true);
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-map-marker-alt text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        عناويني
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-shipping-fast text-slate-400 text-[10px]"></i>
                        <span>إدارة عناوين الشحن الخاصة بك</span>
                        @if($totalAddresses > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ $totalAddresses }} عنوان</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('customer.addresses.create') }}"
               class="group shrink-0 inline-flex items-center justify-center gap-2
                      px-4 sm:px-5
                      min-h-[44px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white
                      font-bold text-xs sm:text-sm
                      rounded-xl
                      shadow-md shadow-indigo-500/30
                      hover:shadow-lg hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-plus text-xs
                          group-hover:rotate-90 transition-transform duration-300"></i>
                <span>إضافة عنوان جديد</span>
            </a>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. MESSAGES
        ═══════════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-emerald-900">
                    {{ session('success') }}
                </p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-rose-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             3. ADDRESSES LIST
        ═══════════════════════════════════════════════════════════════ --}}
        @if($addresses->count() > 0)
        <div class="space-y-3 sm:space-y-4">
            @foreach($addresses as $address)
            @php
                $typeCfg = $addressTypeConfig[$address->type ?? 'other'] ?? $addressTypeConfig['other'];
                $isDefault = (bool) $address->is_default_shipping;
            @endphp

            <div class="group relative
                        bg-white rounded-2xl md:rounded-3xl
                        border {{ $isDefault ? 'border-indigo-300 ring-1 ring-indigo-100' : 'border-slate-200/70' }}
                        shadow-sm
                        hover:border-slate-300 hover:shadow-lg hover:shadow-slate-500/5
                        transition-all duration-300
                        overflow-hidden">

                {{-- Default Indicator Bar --}}
                @if($isDefault)
                <div class="absolute top-0 start-0 end-0 h-1
                            bg-gradient-to-r from-indigo-500 via-purple-500 to-indigo-500"></div>
                @endif

                <div class="p-3.5 sm:p-4 md:p-5
                            flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">

                    {{-- ═══ Main Info ═══ --}}
                    <div class="flex-1 min-w-0">

                        {{-- Type + Default Badges --}}
                        <div class="flex items-center gap-1.5 sm:gap-2 mb-2.5 flex-wrap">

                            {{-- Type Badge --}}
                            <span class="inline-flex items-center gap-1.5
                                         px-2.5 py-1
                                         bg-{{ $typeCfg['color'] }}-50
                                         border border-{{ $typeCfg['color'] }}-100
                                         text-{{ $typeCfg['color'] }}-700
                                         rounded-full
                                         text-[10px] sm:text-xs font-bold">
                                <i class="fas {{ $typeCfg['icon'] }} text-[9px]"></i>
                                <span>{{ $typeCfg['label'] }}</span>
                            </span>

                            {{-- Label (Optional) --}}
                            @if($address->label)
                            <span class="inline-flex items-center gap-1
                                         px-2.5 py-1
                                         bg-slate-50 border border-slate-200/70
                                         text-slate-600
                                         rounded-full
                                         text-[10px] sm:text-xs font-medium">
                                <i class="fas fa-bookmark text-slate-400 text-[9px]"></i>
                                <span class="truncate max-w-[140px]">{{ $address->label }}</span>
                            </span>
                            @endif

                            {{-- Default Badge --}}
                            @if($isDefault)
                            <span class="inline-flex items-center gap-1.5
                                         px-2.5 py-1
                                         bg-gradient-to-br from-indigo-500 to-purple-600
                                         text-white
                                         rounded-full
                                         text-[10px] sm:text-xs font-bold
                                         shadow-md shadow-indigo-500/30">
                                <i class="fas fa-star text-[9px]"></i>
                                <span>افتراضي</span>
                            </span>
                            @endif
                        </div>

                        {{-- Full Name --}}
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base
                                   tracking-tight truncate">
                            {{ $address->full_name }}
                        </h3>

                        {{-- Full Address --}}
                        <p class="text-[11px] sm:text-xs md:text-sm text-slate-700 mt-1
                                  leading-relaxed flex items-start gap-1.5">
                            <i class="fas fa-map-marker-alt text-slate-400 text-[10px] mt-1 shrink-0"></i>
                            <span class="line-clamp-2">{{ $address->full_address }}</span>
                        </p>

                        {{-- Phone --}}
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-1.5
                                  inline-flex items-center gap-1.5 tabular-nums"
                           dir="ltr">
                            <i class="fas fa-phone text-slate-400 text-[10px]"></i>
                            <span>{{ $address->phone }}</span>
                        </p>
                    </div>

                    {{-- ═══ Actions ═══ --}}
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap
                                sm:flex-col sm:items-end sm:shrink-0">

                        {{-- Edit --}}
                        <a href="{{ route('customer.addresses.edit', $address) }}"
                           class="group/btn inline-flex items-center justify-center gap-1.5
                                  min-h-[40px] sm:min-h-[44px]
                                  px-3
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-[10px] sm:text-xs
                                  rounded-lg sm:rounded-xl
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-edit text-[10px]
                                      group-hover/btn:rotate-12 transition-transform duration-300"></i>
                            <span>تعديل</span>
                        </a>

                        {{-- Set Default (if not default) --}}
                        @if(!$isDefault)
                        <form action="{{ route('customer.addresses.default', $address) }}"
                              method="POST" class="inline-flex">
                            @csrf
                            @method('PUT')
                            <button type="submit"
                                    class="group/btn inline-flex items-center justify-center gap-1.5
                                           min-h-[40px] sm:min-h-[44px]
                                           px-3
                                           bg-emerald-50 hover:bg-emerald-100
                                           text-emerald-700
                                           border border-emerald-100 hover:border-emerald-200
                                           font-bold text-[10px] sm:text-xs
                                           rounded-lg sm:rounded-xl
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-check text-[10px]
                                          group-hover/btn:scale-110 transition-transform duration-300"></i>
                                <span>تعيين كافتراضي</span>
                            </button>
                        </form>
                        @endif

                        {{-- Delete --}}
                        <form action="{{ route('customer.addresses.destroy', $address) }}"
                              method="POST"
                              onsubmit="return confirm('هل أنت متأكد من حذف هذا العنوان؟')"
                              class="inline-flex">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    title="حذف العنوان"
                                    aria-label="حذف العنوان"
                                    class="group/btn inline-flex items-center justify-center gap-1.5
                                           min-h-[40px] sm:min-h-[44px]
                                           px-3
                                           bg-rose-50 hover:bg-rose-100
                                           text-rose-700
                                           border border-rose-100 hover:border-rose-200
                                           font-bold text-[10px] sm:text-xs
                                           rounded-lg sm:rounded-xl
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-trash text-[10px]
                                          group-hover/btn:scale-110 transition-transform duration-200"></i>
                                <span>حذف</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @else
        {{-- ═══════════════════════════════════════════════════════════════
             4. EMPTY STATE
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm
                    p-8 sm:p-12 md:p-16 text-center">

            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

            <div class="relative">
                <div class="relative inline-block mb-5 sm:mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-2xl shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-map-marker-alt text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>

                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    لا توجد عناوين محفوظة
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    أضف عنوان الشحن الخاص بك لتتمكن من إتمام الطلبات بسهولة
                </p>

                <a href="{{ route('customer.addresses.create') }}"
                   class="group inline-flex items-center gap-2
                          px-5 sm:px-6 py-3
                          min-h-[48px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          shadow-lg shadow-indigo-500/30
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-plus text-sm
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة عنوان جديد</span>
                </a>

                {{-- Hint --}}
                <div class="mt-8 sm:mt-10 pt-6 border-t border-slate-100">
                    <p class="text-[11px] sm:text-xs text-slate-400 inline-flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-[10px]"></i>
                        <span>سيُستخدم العنوان الافتراضي تلقائياً عند إتمام الطلبات</span>
                    </p>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection