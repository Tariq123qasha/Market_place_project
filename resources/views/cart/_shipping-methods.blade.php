@if(isset($shippingGroups['_error']))
    <div class="relative overflow-hidden rounded-2xl
                bg-gradient-to-l from-red-50 to-rose-50
                border border-red-200/60 p-4 sm:p-5">
        <div class="relative flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-red-500 to-rose-600
                        shadow-md shadow-red-500/30
                        flex items-center justify-center shrink-0">
                <i class="fas fa-exclamation-triangle text-white"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-bold text-red-900 text-xs sm:text-sm mb-1">تعذّر حساب الشحن</p>
                <p class="text-red-700 text-xs sm:text-sm leading-relaxed">{{ $shippingGroups['_error'] }}</p>
            </div>
        </div>
    </div>
@elseif(!empty($shippingGroups) && is_array($shippingGroups) && count($shippingGroups) > 0)
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5"
         data-shipping-wrapper>

        {{-- Header --}}
        <div class="flex items-center justify-between gap-2.5 mb-4 flex-wrap">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-truck text-indigo-600 text-xs"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-xs sm:text-sm">اختر طريقة الشحن</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5 tabular-nums">
                        {{ count($shippingGroups) }} فرع · اختر طريقة لكل فرع
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1
                         px-2 py-1
                         bg-indigo-50 text-indigo-700
                         text-[10px] font-bold rounded-lg
                         ring-1 ring-indigo-100">
                <i class="fas fa-info-circle text-[9px]"></i>
                مطلوب
            </span>
        </div>

        @foreach($shippingGroups as $branchId => $shipping)
            @php
                if (!is_array($shipping)) continue;
                $methods = $shipping['methods'] ?? collect();
                if (!$methods instanceof \Illuminate\Support\Collection) {
                    $methods = collect($methods);
                }
                $isAvailable = !empty($shipping['available']) && $methods->isNotEmpty();
                $branchName = $shipping['branch_name'] ?? 'الفرع';
            @endphp

            <div class="mb-4 last:mb-0"
                 data-shipping-branch-group="{{ $branchId }}">

                {{-- Branch Name — متوافق مع لون المتجر الجديد --}}
                <p class="text-[11px] sm:text-xs font-bold mb-2 flex items-center gap-1.5
                          bg-gradient-to-l from-emerald-600 via-teal-600 to-cyan-600
                          bg-clip-text text-transparent">
                    <i class="fas fa-store text-emerald-500 text-[10px]"></i>
                    <span class="truncate">{{ $branchName }}</span>
                </p>

                @if($isAvailable)
                    <div class="space-y-2">
                        @foreach($methods as $method)
                        @php
                            $isSelected = isset($selectedShippingMethods[$branchId])
                                && $selectedShippingMethods[$branchId] == $method['id'];
                        @endphp
                        <label class="flex items-center gap-3
                                      p-3
                                      min-h-[60px]
                                      border-2 rounded-xl
                                      cursor-pointer
                                      transition-all duration-200
                                      {{ $isSelected
                                          ? 'border-indigo-500 bg-indigo-50/50 shadow-sm shadow-indigo-500/10'
                                          : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50/50' }}">
                            <input type="radio"
                                   form="shipping-form"
                                   name="shipping_methods[{{ $branchId }}]"
                                   value="{{ $method['id'] }}"
                                   @checked($isSelected)
                                   data-shipping-method-radio
                                   data-branch-id="{{ $branchId }}"
                                   class="w-4 h-4 text-indigo-600 shrink-0
                                          focus:ring-2 focus:ring-indigo-500/30">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs sm:text-sm font-semibold text-slate-800 truncate">
                                    {{ $method['name'] }}
                                    @if(!empty($method['carrier']))
                                        <span class="text-[10px] text-slate-500 font-normal">({{ $method['carrier'] }})</span>
                                    @endif
                                </p>
                                @if(!empty($method['estimated_days_min']) && !empty($method['estimated_days_max']))
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                    <i class="far fa-clock text-[9px]"></i>
                                    {{ $method['estimated_days_min'] }}-{{ $method['estimated_days_max'] }} يوم
                                </p>
                                @endif
                            </div>
                            <div class="text-end shrink-0">
                                @if(!empty($method['is_free']))
                                    <span class="inline-flex items-center gap-1
                                                 px-2 py-1
                                                 bg-emerald-50 text-emerald-700
                                                 rounded-lg
                                                 text-[10px] sm:text-xs font-bold
                                                 ring-1 ring-emerald-100">
                                        <i class="fas fa-gift text-[9px]"></i>
                                        مجاني
                                    </span>
                                @else
                                    <span class="font-bold text-slate-900 tabular-nums text-xs sm:text-sm">
                                        {{ number_format($method['cost'] ?? 0, 2) }}
                                        <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                                    </span>
                                @endif
                            </div>
                        </label>
                        @endforeach
                    </div>
                @else
                    <div class="p-3 bg-red-50/70 border border-red-200/60 rounded-xl
                                text-[11px] sm:text-xs text-red-700
                                flex items-start gap-2">
                        <i class="fas fa-info-circle mt-0.5 text-red-500 shrink-0"></i>
                        <span class="flex-1">
                            {{ $shipping['message'] ?? 'لا تتوفر طرق شحن لهذا الفرع' }}
                        </span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@else
    <div class="relative overflow-hidden rounded-2xl
                bg-gradient-to-l from-blue-50 to-indigo-50
                border border-blue-200/60 p-4">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600
                        shadow-md shadow-blue-500/30
                        flex items-center justify-center shrink-0">
                <i class="fas fa-info text-white text-sm"></i>
            </div>
            <p class="text-xs sm:text-sm text-blue-900 font-medium">
                اختر عنوان الشحن لعرض طرق الشحن المتاحة
            </p>
        </div>
    </div>
@endif