@php
    $customers = $customers ?? collect();

    $customerCount = method_exists($customers, 'total')
        ? $customers->total()
        : $customers->count();
@endphp

<div class="w-full">

    {{-- =========================================================
        Header
    ========================================================== --}}
    <div class="px-4 sm:px-6 py-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">

        <div>
            <h2 class="text-base sm:text-lg font-black text-slate-800">
                قائمة العملاء
            </h2>

            <p class="text-xs text-slate-400 mt-1">
                إدارة حسابات العملاء ومتابعة حالاتهم
            </p>
        </div>

        <div class="flex items-center gap-2">

            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">
                <i class="fas fa-users"></i>
                {{ number_format($customerCount) }} عميل
            </span>

        </div>

    </div>


    {{-- =========================================================
        Desktop Table
    ========================================================== --}}
    <div class="hidden md:block overflow-x-auto">

        <table class="w-full text-right">

            <thead class="bg-slate-50/80 border-b border-slate-100">

                <tr class="text-[11px] text-slate-500 font-black">

                    <th class="px-5 py-4 whitespace-nowrap">
                        العميل
                    </th>

                    <th class="px-5 py-4 whitespace-nowrap">
                        البريد الإلكتروني
                    </th>

                    <th class="px-5 py-4 whitespace-nowrap">
                        رقم الهاتف
                    </th>

                    <th class="px-5 py-4 whitespace-nowrap">
                        الحالة
                    </th>

                    <th class="px-5 py-4 whitespace-nowrap">
                        تاريخ التسجيل
                    </th>

                    <th class="px-5 py-4 text-center whitespace-nowrap">
                        الإجراءات
                    </th>

                </tr>

            </thead>


            <tbody class="divide-y divide-slate-100">

                @forelse($customers as $customer)

                    @php
                        $isActive = $customer->status === 'active';
                        $isSuspended = $customer->status === 'suspended';

                        $customerName = $customer->full_name
                            ?: $customer->email
                            ?: 'عميل بدون اسم';

                        $avatarUrl = $customer->avatar_url
                            ?: 'https://ui-avatars.com/api/?name=' . urlencode($customerName) . '&background=e0e7ff&color=4338ca';

                        $fallbackAvatar = 'https://ui-avatars.com/api/?name='
                            . urlencode($customerName)
                            . '&background=e0e7ff&color=4338ca';
                    @endphp

                    <tr
                        class="hover:bg-slate-50/70 transition-colors duration-200"
                        data-customer-row="{{ $customer->id }}"
                    >

                        {{-- Customer --}}
                        <td class="px-5 py-4">

                            <div class="flex items-center gap-3 min-w-[190px]">

                                <img
                                    src="{{ $avatarUrl }}"
                                    alt="{{ $customerName }}"
                                    class="w-10 h-10 rounded-xl object-cover border border-slate-200 bg-slate-100 shrink-0"
                                    loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                    decoding="async"
                                    @if($loop->first)
                                        fetchpriority="high"
                                    @endif
                                    onerror="this.onerror=null;this.src='{{ $fallbackAvatar }}';"
                                >

                                <div class="min-w-0">

                                    <p class="text-sm font-bold text-slate-800 truncate">
                                        {{ $customerName }}
                                    </p>

                                    <p class="text-[10px] text-slate-400 mt-1">
                                        #{{ $customer->id }}
                                    </p>

                                </div>

                            </div>

                        </td>


                        {{-- Email --}}
                        <td class="px-5 py-4">

                            <span class="text-xs text-slate-600 break-all">
                                {{ $customer->email ?: 'غير متوفر' }}
                            </span>

                        </td>


                        {{-- Phone --}}
                        <td class="px-5 py-4">

                            <span class="text-xs text-slate-600 whitespace-nowrap" dir="ltr">
                                {{ $customer->phone ?: 'غير متوفر' }}
                            </span>

                        </td>


                        {{-- Status --}}
                        <td class="px-5 py-4">

                            @if($isActive)

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-bold">

                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>

                                    نشط

                                </span>

                            @elseif($isSuspended)

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 text-[11px] font-bold">

                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>

                                    معلق

                                </span>

                            @else

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold">

                                    {{ $customer->status ?: 'غير محدد' }}

                                </span>

                            @endif

                        </td>


                        {{-- Registration --}}
                        <td class="px-5 py-4">

                            <span class="text-xs text-slate-500 whitespace-nowrap">
                                {{ $customer->created_at?->format('Y-m-d') ?? '—' }}
                            </span>

                        </td>


                        {{-- Actions --}}
                        <td class="px-5 py-4">

                            <div class="flex items-center justify-center gap-2">

                                {{-- View --}}
                                <a
                                    href="{{ route('admin.customers.show', $customer) }}"
                                    class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 hover:bg-indigo-100 flex items-center justify-center transition"
                                    title="عرض تفاصيل العميل"
                                    aria-label="عرض تفاصيل العميل"
                                >
                                    <i class="fas fa-eye text-xs"></i>
                                </a>


                                {{-- Suspend --}}
                                @if($isActive)

                                    <button
                                        type="button"
                                        class="customer-toggle-btn w-9 h-9 rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-100 flex items-center justify-center transition disabled:opacity-50 disabled:cursor-not-allowed"
                                        data-customer-toggle
                                        data-action="suspend"
                                        data-url="{{ route('admin.customers.suspend', $customer->id) }}"
                                        data-customer-name="{{ $customerName }}"
                                        title="تعطيل العميل"
                                        aria-label="تعطيل العميل"
                                    >
                                        <i class="fas fa-user-slash text-xs"></i>
                                    </button>

                                {{-- Reactivate --}}
                                @elseif($isSuspended)

                                    <button
                                        type="button"
                                        class="customer-toggle-btn w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-100 flex items-center justify-center transition disabled:opacity-50 disabled:cursor-not-allowed"
                                        data-customer-toggle
                                        data-action="reactivate"
                                        data-url="{{ route('admin.customers.reactivate', $customer->id) }}"
                                        data-customer-name="{{ $customerName }}"
                                        title="تفعيل العميل"
                                        aria-label="تفعيل العميل"
                                    >
                                        <i class="fas fa-user-check text-xs"></i>
                                    </button>

                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6" class="px-5 py-16 text-center">

                            <div class="flex flex-col items-center">

                                <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4">

                                    <i class="fas fa-users text-2xl text-slate-300"></i>

                                </div>

                                <h3 class="text-sm font-bold text-slate-700">
                                    لا يوجد عملاء
                                </h3>

                                <p class="text-xs text-slate-400 mt-2">
                                    لم يتم العثور على عملاء مطابقين للفلاتر المحددة.
                                </p>

                            </div>

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- =========================================================
        Mobile Cards
    ========================================================== --}}
    <div class="md:hidden divide-y divide-slate-100">

        @forelse($customers as $customer)

            @php
                $isActive = $customer->status === 'active';
                $isSuspended = $customer->status === 'suspended';

                $customerName = $customer->full_name
                    ?: $customer->email
                    ?: 'عميل بدون اسم';

                $avatarUrl = $customer->avatar_url
                    ?: 'https://ui-avatars.com/api/?name=' . urlencode($customerName) . '&background=e0e7ff&color=4338ca';

                $fallbackAvatar = 'https://ui-avatars.com/api/?name='
                    . urlencode($customerName)
                    . '&background=e0e7ff&color=4338ca';
            @endphp

            <div
                class="p-4 hover:bg-slate-50/50 transition-colors"
                data-customer-row="{{ $customer->id }}"
            >

                <div class="flex items-start gap-3">

                    {{-- Avatar --}}
                    <img
                        src="{{ $avatarUrl }}"
                        alt="{{ $customerName }}"
                        class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-slate-100 shrink-0"
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        decoding="async"
                        @if($loop->first)
                            fetchpriority="high"
                        @endif
                        onerror="this.onerror=null;this.src='{{ $fallbackAvatar }}';"
                    >


                    <div class="flex-1 min-w-0">

                        {{-- Name + Status --}}
                        <div class="flex items-start justify-between gap-2">

                            <div class="min-w-0">

                                <h3 class="text-sm font-black text-slate-800 truncate">
                                    {{ $customerName }}
                                </h3>

                                <p class="text-[10px] text-slate-400 mt-1">
                                    رقم العميل: #{{ $customer->id }}
                                </p>

                            </div>


                            {{-- Status --}}
                            @if($isActive)

                                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold">

                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>

                                    نشط

                                </span>

                            @elseif($isSuspended)

                                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-bold">

                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>

                                    معلق

                                </span>

                            @else

                                <span class="shrink-0 px-2 py-1 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-bold">
                                    {{ $customer->status ?: 'غير محدد' }}
                                </span>

                            @endif

                        </div>


                        {{-- Customer Information --}}
                        <div class="mt-3 space-y-2">

                            {{-- Email --}}
                            <div class="flex items-center gap-2 text-xs text-slate-500">

                                <i class="fas fa-envelope w-4 text-slate-400 shrink-0"></i>

                                <span class="truncate">
                                    {{ $customer->email ?: 'غير متوفر' }}
                                </span>

                            </div>


                            {{-- Phone --}}
                            <div class="flex items-center gap-2 text-xs text-slate-500">

                                <i class="fas fa-phone w-4 text-slate-400 shrink-0"></i>

                                <span dir="ltr">
                                    {{ $customer->phone ?: 'غير متوفر' }}
                                </span>

                            </div>


                            {{-- Registration --}}
                            <div class="flex items-center gap-2 text-xs text-slate-500">

                                <i class="fas fa-calendar w-4 text-slate-400 shrink-0"></i>

                                <span>
                                    التسجيل:
                                    {{ $customer->created_at?->format('Y-m-d') ?? '—' }}
                                </span>

                            </div>

                        </div>


                        {{-- Actions --}}
                        <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2">

                            {{-- View --}}
                            <a
                                href="{{ route('admin.customers.show', $customer) }}"
                                class="min-h-[40px] rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center gap-2 text-xs font-bold hover:bg-indigo-100 transition"
                            >

                                <i class="fas fa-eye"></i>

                                عرض التفاصيل

                            </a>


                            {{-- Suspend --}}
                            @if($isActive)

                                <button
                                    type="button"
                                    class="customer-toggle-btn min-h-[40px] rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center gap-2 text-xs font-bold hover:bg-amber-100 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                    data-customer-toggle
                                    data-action="suspend"
                                    data-url="{{ route('admin.customers.suspend', $customer->id) }}"
                                    data-customer-name="{{ $customerName }}"
                                    title="تعطيل العميل"
                                >

                                    <i class="fas fa-user-slash"></i>

                                    تعطيل العميل

                                </button>

                            {{-- Reactivate --}}
                            @elseif($isSuspended)

                                <button
                                    type="button"
                                    class="customer-toggle-btn min-h-[40px] rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center gap-2 text-xs font-bold hover:bg-emerald-100 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                    data-customer-toggle
                                    data-action="reactivate"
                                    data-url="{{ route('admin.customers.reactivate', $customer->id) }}"
                                    data-customer-name="{{ $customerName }}"
                                    title="تفعيل العميل"
                                >

                                    <i class="fas fa-user-check"></i>

                                    تفعيل العميل

                                </button>

                            @else

                                <span class="min-h-[40px] rounded-xl bg-slate-50 text-slate-400 flex items-center justify-center gap-2 text-xs font-bold">

                                    <i class="fas fa-lock"></i>

                                    لا توجد إجراءات

                                </span>

                            @endif

                        </div>

                    </div>

                </div>

            </div>

        @empty

            <div class="py-16 px-4 text-center">

                <div class="w-16 h-16 mx-auto rounded-2xl bg-slate-100 flex items-center justify-center">

                    <i class="fas fa-users text-3xl text-slate-300"></i>

                </div>

                <p class="text-sm font-bold text-slate-600 mt-3">
                    لا يوجد عملاء
                </p>

                <p class="text-xs text-slate-400 mt-2">
                    لا توجد نتائج مطابقة للبحث أو الفلاتر المحددة.
                </p>

            </div>

        @endforelse

    </div>


    {{-- =========================================================
        Pagination
    ========================================================== --}}
    @if(method_exists($customers, 'hasPages') && $customers->hasPages())

        <div class="pagination-container px-4 sm:px-6 py-4 border-t border-slate-100">

            {{ $customers->links() }}

        </div>

    @endif

</div>