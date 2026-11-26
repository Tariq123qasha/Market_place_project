@extends('layouts.app')

@section('title', 'تفاصيل العميل')

@section('content')

@php
/*
|--------------------------------------------------------------------------

تجهيز بيانات العميل
*/

$profile = $customerProfile ?? $customer->customer;

$stats = array_merge([
'orders' => 0,
'total_spent' => 0,
'average_order_value' => 0,
'loyalty_points' => 0,
'addresses' => 0,
'referrals' => 0,
], $stats ?? []);

$fullName = $customer->full_name ?: 'عميل بدون اسم';
$avatar = $customer->avatar_url;
$email = $customer->email ?: 'غير متوفر';

$phone = trim(
($customer->phone_country_code ?? '') . ' ' .
($customer->phone ?? '')
);

/*
|--------------------------------------------------------------------------

حالة الحساب
حالة الدخول الأساسية موجودة في users.status.
حالة ملف العميل موجودة في customers.status.
*/

$status = $customer->status ?? $profile?->status ?? 'unknown';

$statusLabels = [
'active' => 'نشط',
'suspended' => 'موقوف',
'inactive' => 'غير نشط',
'pending' => 'قيد الانتظار',
];

$statusClasses = [
'active' => [
'badge' => 'bg-emerald-500/20 text-emerald-300 ring-emerald-400/30',
'dot' => 'bg-emerald-400',
'avatar' => 'bg-emerald-500',
],
'suspended' => [
'badge' => 'bg-orange-500/20 text-orange-300 ring-orange-400/30',
'dot' => 'bg-orange-400',
'avatar' => 'bg-orange-500',
],
'inactive' => [
'badge' => 'bg-slate-500/20 text-slate-300 ring-slate-400/30',
'dot' => 'bg-slate-400',
'avatar' => 'bg-slate-500',
],
'pending' => [
'badge' => 'bg-amber-500/20 text-amber-300 ring-amber-400/30',
'dot' => 'bg-amber-400',
'avatar' => 'bg-amber-500',
],
];

$statusLabel = $statusLabels[$status] ?? 'غير محدد';
$statusStyle = $statusClasses[$status] ?? $statusClasses['inactive'];

$genderLabels = [
'male' => 'ذكر',
'female' => 'أنثى',
'other' => 'آخر',
];

$tierLabels = [
'bronze' => 'برونزي',
'silver' => 'فضي',
'gold' => 'ذهبي',
'platinum' => 'بلاتيني',
];

$segmentLabels = [
'new' => 'عميل جديد',
'regular' => 'عميل منتظم',
'vip' => 'عميل مميز',
'high_value' => 'عالي القيمة',
'inactive' => 'غير نشط',
'at_risk' => 'معرض للفقدان',
];

$formatDate = fn ($date, $format = 'Y-m-d H:i') =>
$date
? \Illuminate\Support\Carbon::parse($date)->format($format)
: '—';

$formatMoney = fn ($value) => number_format((float) $value, 2);

$currency = $profile?->preferred_currency
?: $customer->preferred_currency
?: 'SAR';

$currencyLabels = [
'SAR' => 'ر.س',
'YER' => 'ر.ي',
'AED' => 'د.إ',
'USD' => '$',
'EGP' => 'ج.م',
];

$currencyLabel = $currencyLabels[$currency] ?? $currency;

$orderStatusLabels = [
'pending' => 'قيد الانتظار',
'awaiting_payment' => 'بانتظار الدفع',
'confirmed' => 'مؤكد',
'processing' => 'قيد المعالجة',
'preparing' => 'قيد التجهيز',
'ready' => 'جاهز',
'shipped' => 'تم الشحن',
'out_for_delivery' => 'قيد التوصيل',
'delivering' => 'قيد التوصيل',
'delivered' => 'تم التسليم',
'completed' => 'مكتمل',
'cancelled' => 'ملغي',
'canceled' => 'ملغي',
'returned' => 'مرتجع',
'refunded' => 'مسترجع',
'failed' => 'فشل',
];

$paymentStatusLabels = [
'paid' => 'مدفوع',
'pending' => 'بانتظار الدفع',
'unpaid' => 'غير مدفوع',
'failed' => 'فشل الدفع',
'refunded' => 'مسترد',
'partially_refunded' => 'مسترد جزئياً',
];

$paymentMethodLabels = [
'cash_on_delivery' => 'الدفع عند الاستلام',
'cod' => 'الدفع عند الاستلام',
'card' => 'بطاقة بنكية',
'credit_card' => 'بطاقة ائتمانية',
'bank_transfer' => 'تحويل بنكي',
'wallet' => 'المحفظة',
];

/*
|--------------------------------------------------------------------------

الطلبات والعناوين والإحالات
*/

$orders = $profile?->orders ?? collect();
$addresses = $profile?->addresses ?? collect();
$referrer = $profile?->referrer;
$referrals = $profile?->referrals ?? collect();

/*
|--------------------------------------------------------------------------

التواريخ الفعلية للطلبات
نعطي الأولوية للمتغيرات التي يحسبها Controller.
إذا لم تكن موجودة، نستخرج التواريخ من الطلبات المحملة.
*/

$sortedOrders = $orders->sortByDesc('created_at');

$firstOrderAt = $firstOrderAt
?? $orders->min('created_at')
?? $profile?->first_order_at;

$lastOrderAt = $lastOrderAt
?? $orders->max('created_at')
?? $profile?->last_order_at;

/*
|--------------------------------------------------------------------------

آخر عملية شراء
نبحث عن أحدث طلب مدفوع.
يمكن للـ Controller تمرير lastPurchaseAt محسوباً من قاعدة البيانات.
*/

$paidStatuses = ['paid'];

$lastPaidOrder = $orders
->filter(fn ($order) => in_array($order->payment_status, $paidStatuses, true))
->sortByDesc('created_at')
->first();

$lastPurchaseAt = $lastPurchaseAt
?? $lastPaidOrder?->created_at
?? $profile?->last_purchase_at;

/*
|--------------------------------------------------------------------------

آخر نشاط
*/

$lastActiveAt = $profile?->last_active_at;

/*
|--------------------------------------------------------------------------

الوسوم
*/

$tags = $profile?->tags ?? [];

if (is_string($tags)) {
$tags = json_decode($tags, true) ?? [];
}

if (!is_array($tags)) {
$tags = [];
}

$loyaltyExpiring = $profile?->loyalty_points_expiring_next ?? [];

@endphp

<div class="min-h-screen bg-slate-50/70" dir="rtl"><div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-5 sm:space-y-7">

    {{-- =====================================================
         HERO
    ====================================================== --}}

    <section class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-950 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10 p-5 sm:p-7">

        <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>

        <div class="absolute inset-0 opacity-[0.035]"
             style="background-image:radial-gradient(circle at 1px 1px,white 1px,transparent 0);background-size:24px 24px">
        </div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">

            <div class="flex items-center gap-4 min-w-0">

                <div class="relative shrink-0">

                    <img
                        src="{{ $avatar }}"
                        alt="{{ $fullName }}"
                        class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-2 ring-white/20 shadow-xl"
                        loading="eager"
                        decoding="async"
                        fetchpriority="high"
                        onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($fullName) }}&background=6366f1&color=fff&size=200';">

                    <span class="absolute -bottom-1 -end-1 w-5 h-5 rounded-full {{ $statusStyle['avatar'] }} border-[3px] border-slate-900"></span>

                </div>

                <div class="min-w-0 flex-1">

                    <div class="flex items-center gap-2 flex-wrap">

                        <h1 class="text-lg sm:text-2xl font-bold text-white truncate">
                            {{ $fullName }}
                        </h1>

                        @if($profile?->isVip())
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-400/20 text-amber-300 ring-1 ring-amber-300/30 text-[10px] font-bold">
                                <i class="fas fa-crown"></i>
                                VIP
                            </span>
                        @endif

                    </div>

                    <p class="text-xs sm:text-sm text-indigo-200 mt-1 truncate" dir="ltr">
                        {{ $email }}
                    </p>

                    <div class="flex items-center flex-wrap gap-2 mt-3">

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full {{ $statusStyle['badge'] }} ring-1 text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full {{ $statusStyle['dot'] }}"></span>
                            {{ $statusLabel }}
                        </span>

                        @if($profile?->loyalty_tier)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/10 text-white ring-1 ring-white/20 text-[10px] font-bold">
                                <i class="fas fa-medal text-amber-300"></i>
                                {{ $tierLabels[$profile->loyalty_tier] ?? $profile->loyalty_tier }}
                            </span>
                        @endif

                        <span class="text-[10px] text-indigo-200">
                            رقم المستخدم: #{{ $customer->id }}
                        </span>

                        @if($profile)
                            <span class="text-[10px] text-indigo-200">
                                رقم العميل: #{{ $profile->id }}
                            </span>
                        @endif

                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">

                <a href="{{ route('admin.customers.index') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 text-xs font-bold transition">
                    <i class="fas fa-arrow-right"></i>
                    العودة للعملاء
                </a>

                @if(Route::has('admin.customers.edit'))
                    <a href="{{ route('admin.customers.edit', $customer) }}"
                       class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-bold transition">
                        <i class="fas fa-edit"></i>
                        تعديل العميل
                    </a>
                @endif

            </div>
        </div>
    </section>

    {{-- =====================================================
         CUSTOMER STATS
    ====================================================== --}}

    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">

        @php
            $statCards = [
                [
                    'label' => 'إجمالي الطلبات',
                    'value' => number_format($stats['orders']),
                    'icon' => 'fa-shopping-bag',
                    'iconClass' => 'bg-blue-50 text-blue-600',
                ],
                [
                    'label' => 'إجمالي المشتريات',
                    'value' => $formatMoney($stats['total_spent']),
                    'suffix' => $currencyLabel,
                    'icon' => 'fa-wallet',
                    'iconClass' => 'bg-emerald-50 text-emerald-600',
                ],
                [
                    'label' => 'متوسط الطلب',
                    'value' => $formatMoney($stats['average_order_value']),
                    'suffix' => $currencyLabel,
                    'icon' => 'fa-chart-line',
                    'iconClass' => 'bg-violet-50 text-violet-600',
                ],
                [
                    'label' => 'نقاط الولاء',
                    'value' => number_format($stats['loyalty_points']),
                    'icon' => 'fa-star',
                    'iconClass' => 'bg-amber-50 text-amber-600',
                ],
                [
                    'label' => 'العناوين',
                    'value' => number_format($stats['addresses']),
                    'icon' => 'fa-map-marker-alt',
                    'iconClass' => 'bg-indigo-50 text-indigo-600',
                ],
                [
                    'label' => 'الإحالات',
                    'value' => number_format($stats['referrals']),
                    'icon' => 'fa-user-friends',
                    'iconClass' => 'bg-rose-50 text-rose-600',
                ],
            ];
        @endphp

        @foreach($statCards as $stat)

            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition">

                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="w-9 h-9 rounded-xl {{ $stat['iconClass'] }} flex items-center justify-center">
                        <i class="fas {{ $stat['icon'] }} text-sm"></i>
                    </div>
                </div>

                <p class="text-lg sm:text-xl font-bold text-slate-900 tabular-nums">
                    {{ $stat['value'] }}

                    @if(!empty($stat['suffix']))
                        <span class="text-[10px] text-slate-500 font-medium">
                            {{ $stat['suffix'] }}
                        </span>
                    @endif
                </p>

                <p class="text-[10px] sm:text-xs text-slate-500 mt-1">
                    {{ $stat['label'] }}
                </p>

            </div>

        @endforeach

    </section>

    {{-- =====================================================
         PERSONAL INFORMATION
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center">
                <i class="fas fa-user text-indigo-600"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    المعلومات الشخصية
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    البيانات الأساسية وحساب العميل
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

            @php
                $personalInfo = [
                    ['الاسم الكامل', $fullName, 'fa-user'],
                    ['البريد الإلكتروني', $email, 'fa-envelope'],
                    ['رقم الهاتف', $phone ?: 'غير متوفر', 'fa-phone'],
                    ['الجنس', $genderLabels[$profile?->gender ?? ''] ?? 'غير محدد', 'fa-venus-mars'],
                    ['تاريخ الميلاد', $formatDate($profile?->date_of_birth, 'Y-m-d'), 'fa-birthday-cake'],
                    ['اللغة المفضلة', $profile?->preferred_language ?? $customer->preferred_language ?? 'ar', 'fa-language'],
                    ['العملة المفضلة', $currency, 'fa-coins'],
                    ['تاريخ التسجيل', $formatDate($customer->created_at), 'fa-calendar-plus'],
                    ['آخر تسجيل دخول', $formatDate($customer->last_login_at), 'fa-sign-in-alt'],
                ];
            @endphp

            @foreach($personalInfo as [$label, $value, $icon])

                <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50/80">

                    <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0">
                        <i class="fas {{ $icon }} text-slate-500 text-xs"></i>
                    </div>

                    <div class="min-w-0">
                        <p class="text-[10px] text-slate-500 mb-1">
                            {{ $label }}
                        </p>

                        <p class="text-xs font-bold text-slate-800 break-words"
                           @if($label === 'البريد الإلكتروني' || $label === 'رقم الهاتف') dir="ltr" @endif>
                            {{ $value }}
                        </p>
                    </div>

                </div>

            @endforeach

        </div>
    </section>

    {{-- =====================================================
         ORDERS
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-blue-600"></i>
                </div>

                <div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                        سجل الطلبات
                    </h2>
                    <p class="text-[10px] text-slate-500 mt-0.5">
                        أحدث طلبات العميل
                    </p>
                </div>

            </div>

            <span class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-bold">
                {{ number_format($stats['orders']) }} طلب
            </span>

        </div>

        @if($orders->count())

            <div class="overflow-x-auto">

                <table class="w-full min-w-[750px] text-right">

                    <thead class="bg-slate-50 text-slate-500 text-[11px]">
                        <tr>
                            <th class="px-5 py-3 font-bold">رقم الطلب</th>
                            <th class="px-5 py-3 font-bold">التاريخ</th>
                            <th class="px-5 py-3 font-bold">الإجمالي</th>
                            <th class="px-5 py-3 font-bold">حالة الطلب</th>
                            <th class="px-5 py-3 font-bold">حالة الدفع</th>
                            <th class="px-5 py-3 font-bold">طريقة الدفع</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @foreach($sortedOrders->take(10) as $order)

                            <tr class="hover:bg-slate-50/80 transition">

                                <td class="px-5 py-4">
                                    <span class="font-bold text-indigo-600 text-xs">
                                        {{ $order->order_number }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-xs text-slate-600">
                                    {{ $formatDate($order->created_at, 'Y-m-d') }}
                                </td>

                                <td class="px-5 py-4">
                                    <span class="font-bold text-slate-900 text-xs">
                                        {{ $formatMoney($order->grand_total) }}
                                    </span>
                                    <span class="text-[10px] text-slate-500">
                                        {{ $order->currency ?? $currencyLabel }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold">
                                        {{ $orderStatusLabels[$order->status] ?? $order->status }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                        {{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-xs text-slate-600">
                                    {{ $paymentMethodLabels[$order->payment_method] ?? $order->payment_method ?? 'غير محدد' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="text-center py-12 px-4">

                <div class="w-16 h-16 rounded-2xl bg-blue-50 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-shopping-bag text-blue-400 text-2xl"></i>
                </div>

                <h3 class="font-bold text-slate-700 text-sm">
                    لا توجد طلبات مسجلة
                </h3>

                <p class="text-xs text-slate-500 mt-1">
                    لم يتم العثور على طلبات مرتبطة بسجل هذا العميل.
                </p>

                @if($profile)
                    <p class="text-[10px] text-slate-400 mt-2">
                        Customer ID: {{ $profile->id }}
                    </p>
                @else
                    <p class="text-[10px] text-orange-500 mt-2">
                        لا يوجد سجل Customer مرتبط بهذا المستخدم.
                    </p>
                @endif

            </div>

        @endif

    </section>

    {{-- =====================================================
         ADDRESSES
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center">
                <i class="fas fa-map-marked-alt text-indigo-600"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    عناوين العميل
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    عناوين الشحن والفوترة المسجلة
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6">

            @if($addresses->count())

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    @foreach($addresses as $address)

                        <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50">

                            <div class="flex items-center justify-between gap-2 mb-3">

                                <div class="flex items-center gap-2">
                                    <i class="fas fa-map-marker-alt text-indigo-500"></i>

                                    <h3 class="font-bold text-slate-800 text-sm">
                                        {{ $address->label ?? $address->type ?? 'عنوان العميل' }}
                                    </h3>
                                </div>

                                @if($address->is_default_shipping ?? false)
                                    <span class="text-[10px] px-2 py-1 rounded-full bg-blue-50 text-blue-700 font-bold">
                                        عنوان الشحن الافتراضي
                                    </span>
                                @endif

                            </div>

                            <div class="space-y-2 text-xs text-slate-600">

                                @foreach([
                                    'recipient_name' => 'اسم المستلم',
                                    'phone' => 'الهاتف',
                                    'country' => 'الدولة',
                                    'city' => 'المدينة',
                                    'state' => 'المنطقة',
                                    'district' => 'الحي',
                                    'street' => 'الشارع',
                                    'address_line' => 'العنوان',
                                    'postal_code' => 'الرمز البريدي',
                                ] as $field => $label)

                                    @if($address->getAttribute($field))
                                        <p>
                                            <span class="text-slate-400">{{ $label }}:</span>
                                            <strong class="text-slate-700">
                                                {{ $address->getAttribute($field) }}
                                            </strong>
                                        </p>
                                    @endif

                                @endforeach

                                @if($address->is_default_billing ?? false)
                                    <span class="inline-flex mt-1 px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                        عنوان الفوترة الافتراضي
                                    </span>
                                @endif

                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="text-center py-8">
                    <i class="fas fa-map-marker-alt text-slate-300 text-3xl mb-3"></i>
                    <p class="text-sm text-slate-500">
                        لا توجد عناوين مسجلة لهذا العميل.
                    </p>
                </div>

            @endif

        </div>
    </section>

    {{-- =====================================================
         LOYALTY
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center">
                <i class="fas fa-award text-amber-500"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    الولاء والمكافآت
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    مستوى العميل ونقاط المكافآت
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">

            <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-100">
                <p class="text-[10px] text-amber-700">نقاط الولاء</p>
                <p class="text-2xl font-bold text-amber-800 mt-2">
                    {{ number_format($profile?->loyalty_points ?? 0) }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-violet-50/70 border border-violet-100">
                <p class="text-[10px] text-violet-700">مستوى الولاء</p>
                <p class="text-lg font-bold text-violet-800 mt-2">
                    {{ $tierLabels[$profile?->loyalty_tier ?? ''] ?? 'غير محدد' }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-100">
                <p class="text-[10px] text-blue-700">تحديث المستوى</p>
                <p class="text-sm font-bold text-blue-800 mt-2">
                    {{ $formatDate($profile?->loyalty_tier_updated_at, 'Y-m-d') }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-100">
                <p class="text-[10px] text-emerald-700">نقاط تنتهي قريباً</p>
                <p class="text-sm font-bold text-emerald-800 mt-2">

                    @if(is_array($loyaltyExpiring))
                        {{ count($loyaltyExpiring) ? count($loyaltyExpiring) . ' سجلات' : 'لا توجد بيانات' }}
                    @else
                        —
                    @endif

                </p>
            </div>

        </div>
    </section>

    {{-- =====================================================
         PREFERENCES
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center">
                <i class="fas fa-sliders-h text-purple-600"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    تفضيلات وإعدادات العميل
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    الاشتراكات والإشعارات والخصوصية
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

            @php
                $preferences = [
                    ['النشرة البريدية', 'newsletter_subscribed', 'fa-newspaper'],
                    ['رسائل التسويق', 'marketing_emails', 'fa-envelope-open-text'],
                    ['إشعارات SMS', 'sms_notifications', 'fa-sms'],
                    ['الإشعارات الفورية', 'push_notifications', 'fa-bell'],
                    ['إظهار الاسم الحقيقي في التقييمات', 'show_real_name_in_reviews', 'fa-user'],
                    ['مشاركة النشاط للتوصيات', 'share_activity_for_recommendations', 'fa-share-alt'],
                ];
            @endphp

            @foreach($preferences as [$label, $field, $icon])

                @php
                    $enabled = (bool) ($profile?->{$field} ?? false);
                @endphp

                <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/70">

                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas {{ $icon }} text-slate-400 text-sm"></i>
                        <span class="text-xs font-medium text-slate-700">
                            {{ $label }}
                        </span>
                    </div>

                    <span class="shrink-0 inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold {{ $enabled ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $enabled ? 'مفعل' : 'غير مفعل' }}
                    </span>

                </div>

            @endforeach

        </div>
    </section>

    {{-- =====================================================
         SEGMENT AND TAGS
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-rose-50 flex items-center justify-center">
                <i class="fas fa-tags text-rose-500"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    تصنيف العميل ووسومه
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    بيانات تقسيم العملاء
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6 space-y-4">

            <div>
                <p class="text-xs text-slate-500 mb-2">
                    شريحة العميل
                </p>

                <span class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">
                    {{ $segmentLabels[$profile?->customer_segment ?? ''] ?? ($profile?->customer_segment ?? 'غير مصنف') }}
                </span>
            </div>

            <div>
                <p class="text-xs text-slate-500 mb-2">
                    الوسوم
                </p>

                @if(count($tags))

                    <div class="flex flex-wrap gap-2">

                        @foreach($tags as $tag)

                            <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium">
                                {{ is_array($tag) ? ($tag['name'] ?? 'وسم') : $tag }}
                            </span>

                        @endforeach

                    </div>

                @else

                    <p class="text-xs text-slate-400">
                        لا توجد وسوم مضافة.
                    </p>

                @endif
            </div>

        </div>
    </section>

    {{-- =====================================================
         REFERRALS
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center">
                <i class="fas fa-user-friends text-emerald-600"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    الإحالات والدعوات
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    رمز الإحالة والعملاء الذين تمت دعوتهم
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6 space-y-4">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] text-slate-500">
                        رمز الإحالة
                    </p>

                    <p class="text-lg font-bold text-slate-900 mt-2" dir="ltr">
                        {{ $profile?->referral_code ?? '—' }}
                    </p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] text-slate-500">
                        تمت الإحالة بواسطة
                    </p>

                    <p class="text-sm font-bold text-slate-900 mt-2">
                        {{ $referrer?->user?->full_name ?? 'لم تتم إحالته بواسطة عميل آخر' }}
                    </p>
                </div>

            </div>

            @if($referrals->count())

                <div>

                    <p class="text-xs font-bold text-slate-700 mb-3">
                        العملاء المحالون ({{ $referrals->count() }})
                    </p>

                    <div class="space-y-2">

                        @foreach($referrals as $referral)

                            <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50">

                                <img
                                    src="{{ $referral->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=Customer&background=6366f1&color=fff' }}"
                                    class="w-9 h-9 rounded-full object-cover"
                                    alt="">

                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800">
                                        {{ $referral->user?->full_name ?? 'عميل' }}
                                    </p>

                                    <p class="text-[10px] text-slate-500" dir="ltr">
                                        {{ $referral->user?->email ?? '' }}
                                    </p>
                                </div>

                            </div>

                        @endforeach

                    </div>
                </div>

            @else

                <p class="text-xs text-slate-400">
                    لم يقم هذا العميل بإحالة عملاء آخرين حتى الآن.
                </p>

            @endif

        </div>
    </section>

    {{-- =====================================================
         ACTIVITY
    ====================================================== --}}

    <section class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-cyan-50 flex items-center justify-center">
                <i class="fas fa-history text-cyan-600"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    نشاط العميل
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    آخر نشاط وآخر عملية شراء وتواريخ الطلبات
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-[10px] text-slate-500">
                    آخر نشاط
                </p>
                <p class="text-sm font-bold text-slate-800 mt-2">
                    {{ $formatDate($lastActiveAt) }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-[10px] text-slate-500">
                    آخر عملية شراء
                </p>
                <p class="text-sm font-bold text-slate-800 mt-2">
                    {{ $formatDate($lastPurchaseAt) }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-[10px] text-slate-500">
                    آخر طلب
                </p>
                <p class="text-sm font-bold text-slate-800 mt-2">
                    {{ $formatDate($lastOrderAt) }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-[10px] text-slate-500">
                    أول طلب
                </p>
                <p class="text-sm font-bold text-slate-800 mt-2">
                    {{ $formatDate($firstOrderAt) }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-[10px] text-slate-500">
                    عدد الطلبات المسجل في الملف
                </p>
                <p class="text-sm font-bold text-slate-800 mt-2">
                    {{ number_format($profile?->total_orders ?? $stats['orders']) }}
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50">
                <p class="text-[10px] text-slate-500">
                    إجمالي الإنفاق المسجل في الملف
                </p>
                <p class="text-sm font-bold text-slate-800 mt-2">
                    {{ $formatMoney($profile?->total_spent ?? $stats['total_spent']) }}
                    {{ $currencyLabel }}
                </p>
            </div>

        </div>
    </section>

    {{-- =====================================================
         ACCOUNT MANAGEMENT
    ====================================================== --}}

    <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-3">

            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-md">
                <i class="fas fa-shield-alt text-white"></i>
            </div>

            <div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                    إدارة حساب العميل
                </h2>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    تعليق الحساب أو إعادة تنشيطه
                </p>
            </div>

        </div>

        <div class="p-4 sm:p-6">

            @if($status === 'active')

                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                    <p class="text-xs text-emerald-800 font-medium">
                        حساب العميل نشط حالياً ويمكنه استخدام المنصة.
                    </p>
                </div>

                <form
                    action="{{ route('admin.customers.suspend', $customer) }}"
                    method="POST"
                    class="space-y-3"
                    onsubmit="return confirm('هل أنت متأكد من تعطيل حساب هذا العميل؟');">

                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">
                            سبب تعطيل الحساب
                        </label>

                        <textarea
                            name="reason"
                            rows="3"
                            required
                            maxlength="500"
                            placeholder="اكتب سبب تعطيل حساب العميل..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm outline-none focus:border-orange-400 focus:ring-4 focus:ring-orange-50 transition">{{ old('reason') }}</textarea>

                        @error('reason')
                            <p class="text-xs text-red-600 mt-1">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold shadow-lg shadow-orange-500/20 transition">

                        <i class="fas fa-user-slash"></i>
                        تعطيل حساب العميل

                    </button>

                </form>

            @elseif($status === 'suspended')

                <div class="mb-4 p-3 rounded-xl bg-orange-50 border border-orange-100">

                    <p class="text-xs text-orange-800 font-medium">
                        حساب العميل موقوف حالياً.
                    </p>

                    @if($profile?->suspended_reason)
                        <p class="text-xs text-orange-700 mt-2">
                            سبب الإيقاف: {{ $profile->suspended_reason }}
                        </p>
                    @endif

                    @if($profile?->suspended_at)
                        <p class="text-[10px] text-orange-600 mt-1">
                            تاريخ الإيقاف: {{ $formatDate($profile->suspended_at) }}
                        </p>
                    @endif

                </div>

                <form
                    action="{{ route('admin.customers.reactivate', $customer) }}"
                    method="POST"
                    onsubmit="return confirm('هل تريد إعادة تنشيط حساب العميل؟');">

                    @csrf

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 rounded-xl bg-gradient-to-l from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-sm font-bold shadow-lg shadow-emerald-500/20 transition">

                        <i class="fas fa-user-check"></i>
                        إعادة تنشيط حساب العميل

                    </button>

                </form>

            @else

                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">

                    <p class="text-xs font-bold text-amber-800">
                        حالة الحساب غير معروفة: {{ $status }}
                    </p>

                    <p class="text-[11px] text-amber-700 mt-1">
                        تحقق من قيمة users.status قبل إجراء عملية التفعيل أو التعطيل.
                    </p>

                </div>

            @endif

        </div>
    </section>

</div>

</div>@endsection

@push('styles')

<style>
    [x-cloak] {
        display: none !important;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }
</style>@endpush