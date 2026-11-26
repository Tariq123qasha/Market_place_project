@if($gateways->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        @foreach($gateways as $gateway)
            @php
                $gatewayMeta = [
                    'moyasar'  => ['icon' => 'fa-credit-card', 'gradient' => 'from-blue-500 to-blue-600',   'country' => '🇸🇦'],
                    'hyperpay' => ['icon' => 'fa-shield-alt',  'gradient' => 'from-red-500 to-rose-600',    'country' => '🇦🇪'],
                    'tap'      => ['icon' => 'fa-hand-pointer', 'gradient' => 'from-cyan-500 to-blue-500',   'country' => '🇰🇼'],
                    'paytabs'  => ['icon' => 'fa-tags',        'gradient' => 'from-emerald-500 to-teal-600','country' => '🇸🇦'],
                    'cod'      => ['icon' => 'fa-money-bill-wave','gradient' => 'from-amber-500 to-orange-600','country' => '💵'],
                ];
                $meta = $gatewayMeta[$gateway->code] ?? ['icon' => 'fa-credit-card', 'gradient' => 'from-gray-500 to-gray-600', 'country' => ''];
                $isCod = $gateway->code === 'cod';
            @endphp

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 overflow-hidden hover:shadow-lg transition-all duration-300 flex flex-col">
                {{-- Header --}}
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br {{ $meta['gradient'] }} flex items-center justify-center flex-shrink-0 shadow-md shadow-slate-500/20">
                            <i class="fas {{ $meta['icon'] }} text-white text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="font-bold text-slate-900 truncate text-sm">{{ $gateway->display_name }}</h3>
                                @if($meta['country']) <span class="text-xs">{{ $meta['country'] }}</span> @endif
                            </div>
                            <p class="text-[11px] text-slate-500 font-mono truncate">{{ $gateway->code }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5 items-end flex-shrink-0">
                        @if($gateway->is_active)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span> نشطة</span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold"><span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span> معطلة</span>
                        @endif

                        @if(!$isCod)
                            @if($gateway->is_sandbox)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fas fa-flask text-[8px]"></i> تجريبي</span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-sky-100 text-sky-700 rounded-full text-[10px] font-bold"><i class="fas fa-rocket text-[8px]"></i> إنتاجي</span>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-4 sm:p-5 space-y-3 flex-1 flex flex-col">
                    @if($gateway->description)
                        <p class="text-[11px] sm:text-xs text-slate-600 line-clamp-2 leading-relaxed">{{ $gateway->description }}</p>
                    @endif

                    <div class="grid grid-cols-2 gap-2 mt-auto">
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">الرسوم</p>
                            <p class="font-bold text-slate-900 text-xs truncate">
                                @if($gateway->percentage_fee > 0 && $gateway->fixed_fee > 0) {{ $gateway->percentage_fee }}% + {{ $gateway->fixed_fee }}
                                @elseif($gateway->percentage_fee > 0) {{ $gateway->percentage_fee }}%
                                @elseif($gateway->fixed_fee > 0) {{ $gateway->fixed_fee }} ر.س
                                @else <span class="text-emerald-600">مجاني</span> @endif
                            </p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5">
                            <p class="text-[10px] text-slate-500 mb-0.5">الترتيب</p>
                            <p class="font-bold text-slate-900 text-xs tabular-nums">#{{ $gateway->position }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[11px] border-t border-slate-100 pt-2 mt-2">
                        <span class="text-slate-500">مفتاح API:</span>
                        @if($isCod)
                            <span class="inline-flex items-center gap-1 text-slate-500 font-bold"><i class="fas fa-info-circle text-[10px]"></i> لا يحتاج</span>
                        @elseif($gateway->api_key)
                            <span class="inline-flex items-center gap-1 text-emerald-600 font-bold"><i class="fas fa-check-circle text-[10px]"></i> مُعد</span>
                        @else
                            <span class="inline-flex items-center gap-1 text-amber-600 font-bold"><i class="fas fa-exclamation-triangle text-[10px]"></i> فارغ</span>
                        @endif
                    </div>
                </div>

                {{-- Footer Actions --}}
                <div class="px-4 sm:px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
                    @if(!$isCod)
                        <button type="button" onclick="event.preventDefault(); GatewayActions.toggle({{ $gateway->id }}, @js(route('admin.payment-gateways.toggle', $gateway)), false)" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $gateway->is_active ? 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' : 'bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100' }}">
                            <i class="fas {{ $gateway->is_active ? 'fa-pause' : 'fa-play' }} text-[9px]"></i>
                            {{ $gateway->is_active ? 'تعطيل' : 'تفعيل' }}
                        </button>
                    @else
                        <span class="text-[11px] text-slate-500 font-bold italic"><i class="fas fa-lock text-[9px] me-1"></i> ثابتة</span>
                    @endif

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.payment-gateways.edit', $gateway) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 bg-white border border-slate-200 text-slate-600 hover:bg-sky-50 hover:border-sky-200 hover:text-sky-700 rounded-lg active:scale-95 transition-all">
                            <i class="fas fa-edit text-[10px]"></i>
                        </a>
                        @if(!$isCod)
                            <button type="button" onclick="event.preventDefault(); GatewayActions.destroy({{ $gateway->id }}, @js(route('admin.payment-gateways.destroy', $gateway)))" title="حذف" class="inline-flex items-center justify-center w-9 h-9 bg-white border border-slate-200 text-slate-600 hover:bg-rose-50 hover:border-rose-200 hover:text-rose-700 rounded-lg active:scale-95 transition-all">
                                <i class="fas fa-trash text-[10px]"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- الترقيم --}}
    <div class="mt-6">
        <x-pagination :paginator="$gateways" />
    </div>

@else
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm text-center py-16 sm:py-20">
        <div class="w-20 h-20 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-credit-card text-slate-400 text-3xl"></i>
        </div>
        <h3 class="font-bold text-slate-800 mb-2 text-lg">لا توجد بوابات دفع مطابقة</h3>
        <p class="text-slate-500 mb-6 max-w-md mx-auto text-sm">لم يتم العثور على أي بوابات دفع بناءً على معايير البحث الحالية.</p>
        <a href="{{ route('admin.payment-gateways.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 transition-all active:scale-95">
            <i class="fas fa-plus"></i> إضافة بوابة جديدة
        </a>
    </div>
@endif