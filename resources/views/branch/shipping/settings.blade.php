@extends('layouts.app')
@section('title', 'إعدادات الشحن')
@section('content')

@php

    // ═══════════════════════════════════════════════════════════
    // مصادر الإعدادات:
    //   1) $settings       = إعدادات الفرع (BranchShippingSettings)
    //   2) $appSettings    = الإعدادات العامة (Global)
    //   3) old(...)        = عند إعادة تحميل النموذج بعد خطأ
    // ═══════════════════════════════════════════════════════════
    $appShip    = $appSettings['shipping'] ?? [];
    $appPayment = $appSettings['payment']  ?? [];
    $appStore   = $appSettings['store']    ?? [];

    /**
     * دالة مساعدة: استرجاع قيمة بحسب الأولوية
     *  old('name') → $settings->name → $appSettings[group][key] → $default
     */
    $val = function (string $field, $default = null, ?string $group = 'shipping', ?string $globalKey = null) use ($settings, $appShip, $appPayment, $appStore) {
        // 1) old input (بعد خطأ في النموذج)
        if (old($field) !== null) {
            return old($field);
        }

        // 2) قيمة الفرع (إن وُجدت)
        if ($settings && isset($settings->{$field}) && $settings->{$field} !== null) {
            return $settings->{$field};
        }

        // 3) القيمة العامة (appSettings)
        $key = $globalKey ?? $field;
        $source = match ($group) {
            'shipping' => $appShip,
            'payment'  => $appPayment,
            'store'    => $appStore,
            default    => [],
        };

        return $source[$key] ?? $default;
    };

    /**
     * دالة مساعدة للـ checkbox
     */
    $valBool = function (string $field, bool $default = false, ?string $group = 'shipping', ?string $globalKey = null) use ($settings, $appShip, $appPayment, $appStore) {
        if (old($field) !== null) {
            return (bool) old($field);
        }

        if ($settings && isset($settings->{$field}) && $settings->{$field} !== null) {
            return (bool) $settings->{$field};
        }

        $key = $globalKey ?? $field;
        $source = match ($group) {
            'shipping' => $appShip,
            'payment'  => $appPayment,
            'store'    => $appStore,
            default    => [],
        };

        return array_key_exists($key, $source) ? (bool) $source[$key] : $default;
    };

    /**
     * دالة مساعدة: ترجّع القيمة كـ CSV string آمنة (حتى لو كانت array)
     *  تستخدم للحقول اللي بتتعامل مع مصفوفات (زي international_countries)
     */
    $valCsv = function (string $field, $default = [], ?string $group = 'shipping', ?string $globalKey = null) use ($val) {
        $value = $val($field, $default, $group, $globalKey);

        if (is_array($value)) {
            return implode(',', array_filter($value, fn($v) => $v !== null && $v !== ''));
        }

        return $value === null ? '' : (string) $value;
    };
    // تطبيع cut_off_time إلى HH:MM (24 ساعة)
$rawCutOff = $val('cut_off_time', '');
$cutOffTime = '';
if ($rawCutOff !== '' && $rawCutOff !== null) {
    $s     = trim((string) $rawCutOff);
    $isPM  = (bool) preg_match('/م|PM|pm|مساء/u', $s);
    $isAM  = (bool) preg_match('/ص|AM|am|صباح/u', $s);

    if (preg_match('/(\d{1,2}):(\d{2})/', $s, $m)) {
        $h   = (int) $m[1];
        $min = $m[2];

        if ($isPM && $h < 12)  $h += 12;   // 03:30 م → 15:30
        if ($isAM && $h === 12) $h = 0;    // 12:00 ص → 00:00

        if ($h >= 0 && $h <= 23) {
            $cutOffTime = sprintf('%02d:%s', $h, $min);
        }
    }
}
@endphp


<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8 max-w-5xl">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-cog text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إعدادات الشحن</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                        <i class="fas fa-info-circle text-[9px]"></i> إدارة سياسات وإعدادات الشحن
                    </p>
                </div>
            </div>
        </div>

        {{-- Flash --}}
        @if(session('success'))
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
                <div class="relative flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-check text-white text-sm"></i>
                    </div>
                    <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        {{-- Errors --}}
        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-rose-500 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                    </div>
                    <ul class="flex-1 text-sm text-rose-900 space-y-1 list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form action="{{ route('branch.shipping.settings.update') }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf @method('PUT')

            {{-- ───────── Handling Time ───────── --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-clock text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">مدة التجهيز</h2>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الحد الأدنى (أيام)</label>
                        <input type="number" name="handling_days_min"
                               value="{{ $val('handling_days_min', 1) }}"
                               min="0" max="30" required
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الحد الأقصى (أيام)</label>
                        <input type="number" name="handling_days_max"
                               value="{{ $val('handling_days_max', 2) }}"
                               min="0" max="30" required
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">آخر وقت لاستلام الطلب</label>
                   <input type="time" name="cut_off_time"
      value="{{ $cutOffTime }}"
                               dir="ltr"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                        <p class="text-[10px] text-slate-500 mt-1.5 font-bold">
                            <i class="fas fa-info-circle text-sky-500 text-[9px]"></i> الطلبات بعد هذا الوقت تبدأ التجهيز في اليوم التالي
                        </p>
                    </div>
                </div>
            </div>

            {{-- ───────── Packaging ───────── --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-box text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">وزن وأبعاد التغليف</h2>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">وزن التغليف (جرام)</label>
                        <input type="number" name="packaging_weight_grams"
                               value="{{ $val('packaging_weight_grams', 0) }}"
                               min="0"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الطول (سم)</label>
                        <input type="number" step="0.01" name="default_box_length_cm"
                               value="{{ $val('default_box_length_cm', $appShip['default_box_length_cm'] ?? '') }}"
                               placeholder="{{ $appShip['default_box_length_cm'] ?? 30 }}"
                               min="0"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">العرض (سم)</label>
                        <input type="number" step="0.01" name="default_box_width_cm"
                               value="{{ $val('default_box_width_cm', $appShip['default_box_width_cm'] ?? '') }}"
                               placeholder="{{ $appShip['default_box_width_cm'] ?? 20 }}"
                               min="0"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الارتفاع (سم)</label>
                        <input type="number" step="0.01" name="default_box_height_cm"
                               value="{{ $val('default_box_height_cm', $appShip['default_box_height_cm'] ?? '') }}"
                               placeholder="{{ $appShip['default_box_height_cm'] ?? 15 }}"
                               min="0"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                </div>
            </div>

            {{-- ───────── International ───────── --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-globe text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الشحن الدولي</h2>
                </div>
                <div class="p-4 sm:p-5 space-y-4">
               <label class="flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-emerald-50/50 transition min-h-[52px]">
    <input type="hidden" name="international_shipping_enabled" value="0">
    <input type="checkbox" name="international_shipping_enabled" value="1"
           {{ $valBool('international_shipping_enabled', $appShip['international_shipping'] ?? true, 'shipping', 'international_shipping') ? 'checked' : '' }}
           class="w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
    <span class="font-bold text-slate-700 text-sm">تفعيل الشحن الدولي</span>
</label>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            الدول المسموحة <span class="text-slate-400 font-normal">(افصل بفاصلة)</span>
                        </label>
                        <input type="text" name="international_countries"
                               value="{{ $valCsv('international_countries', $appShip['allowed_countries'] ?? []) }}"
                               placeholder="{{ implode(',', (array) ($appShip['allowed_countries'] ?? ['SA', 'AE', 'KW'])) }}"
                               dir="ltr"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                </div>
            </div>

            {{-- ───────── COD ───────── --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-money-bill-wave text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الدفع عند الاستلام (COD)</h2>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
               <label class="flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200 rounded-xl cursor-pointer hover:bg-violet-50/50 transition min-h-[52px]">
    <input type="hidden" name="cod_enabled" value="0">
    <input type="checkbox" name="cod_enabled" value="1"
           {{ $valBool('cod_enabled', $appPayment['cod_enabled'] ?? true, 'payment', 'cod_enabled') ? 'checked' : '' }}
           class="w-5 h-5 rounded border-slate-300 text-violet-600 focus:ring-violet-500 cursor-pointer">
    <span class="font-bold text-slate-700 text-sm">تفعيل الدفع عند الاستلام</span>
</label>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رسوم COD (ريال)</label>
                        <input type="number" step="0.01" name="cod_fee"
                               value="{{ $val('cod_fee', $appPayment['cod_fee'] ?? 0, 'payment', 'cod_fee') }}"
                               placeholder="{{ $appPayment['cod_fee'] ?? '0.00' }}"
                               min="0"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm tabular-nums focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                </div>
            </div>

            {{-- ───────── Policy ───────── --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-file-alt text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">سياسة الشحن</h2>
                </div>
                <div class="p-4 sm:p-5">
                    <textarea name="shipping_policy" rows="4"
                              placeholder="{{ $appShip['policy_text'] ?? 'اكتب سياسة الشحن الخاصة بمتجرك' }}"
                              class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none resize-none">{{ $val('shipping_policy', $appShip['policy_text'] ?? '', 'shipping', 'policy_text') }}</textarea>
                </div>
            </div>

            <div>
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-save text-xs"></i>
                    <span>حفظ الإعدادات</span>
                </button>
            </div>
        </form>

        {{-- Quick Links --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <a href="{{ route('branch.shipping.zones.index') }}"
               class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-md hover:-translate-y-0.5 p-4 flex items-center gap-3 active:scale-95 transition-all">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-map-marked-alt text-white"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-slate-900 text-sm">إدارة مناطق الشحن</p>
                    <p class="text-[10px] text-slate-500 font-bold mt-0.5">إضافة وتعديل المناطق</p>
                </div>
                <i class="fas fa-chevron-left rtl:rotate-180 text-slate-300 group-hover:text-emerald-500 transition-colors"></i>
            </a>

            <a href="{{ route('branch.shipments.index') }}"
               class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-md hover:-translate-y-0.5 p-4 flex items-center gap-3 active:scale-95 transition-all">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-box text-white"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-slate-900 text-sm">عرض الشحنات</p>
                    <p class="text-[10px] text-slate-500 font-bold mt-0.5">تتبع الشحنات النشطة</p>
                </div>
                <i class="fas fa-chevron-left rtl:rotate-180 text-slate-300 group-hover:text-indigo-500 transition-colors"></i>
            </a>
        </div>
    </div>
</div>
@endsection