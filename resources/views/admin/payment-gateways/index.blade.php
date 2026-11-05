@extends('layouts.app')

@section('title', 'بوابات الدفع')

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="gatewaysIndex()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-credit-card text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">بوابات الدفع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة جميع بوابات الدفع المتاحة في المنصة</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.payment-gateways.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-slate-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i> إضافة بوابة جديدة
                </a>
            </div>
        </div>

        {{-- ═══ Flash Messages ═══ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- ═══ Stats ═══ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2"><div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fas fa-credit-card text-blue-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">إجمالي البوابات</p></div>
                <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $gateways->total() }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2"><div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-check-circle text-emerald-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">بوابات نشطة</p></div>
                <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ $gateways->where('is_active', true)->count() }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2"><div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center"><i class="fas fa-flask text-amber-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">وضع تجريبي</p></div>
                <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ $gateways->where('is_sandbox', true)->count() }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2"><div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center"><i class="fas fa-times-circle text-rose-600 text-[10px]"></i></div><p class="text-[11px] text-slate-500 font-bold">بوابات معطلة</p></div>
                <p class="text-xl sm:text-2xl font-bold text-rose-600 tabular-nums">{{ $gateways->where('is_active', false)->count() }}</p>
            </div>
        </div>

        {{-- ═══ Quick Info Banner ═══ --}}
        <div class="bg-gradient-to-br from-indigo-50 to-purple-50 border border-indigo-100 rounded-2xl p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-indigo-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-info-circle text-indigo-600 text-sm"></i></div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-slate-900 mb-1 text-sm">البوابات المدعومة في النظام</h3>
                    <p class="text-[11px] sm:text-xs text-slate-600 mb-3">جميع هذه البوابات تدعم بطاقات مدى وتعمل مع لوحة التحكم:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shrink-0"><i class="fas fa-credit-card text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">Moyasar</p><p class="text-[9px] text-slate-500 truncate">ميسر 🇸🇦</p></div></div>
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-red-500 to-rose-600 flex items-center justify-center shrink-0"><i class="fas fa-shield-alt text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">HyperPay</p><p class="text-[9px] text-slate-500 truncate">هايبر باي</p></div></div>
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-500 flex items-center justify-center shrink-0"><i class="fas fa-hand-pointer text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">Tap</p><p class="text-[9px] text-slate-500 truncate">تاب MENA</p></div></div>
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0"><i class="fas fa-tags text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">PayTabs</p><p class="text-[9px] text-slate-500 truncate">باي تابس</p></div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ Gateways Grid ═══ --}}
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
                    @endphp

                    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all duration-300 flex flex-col">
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

                                @if($gateway->is_sandbox)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-700 rounded-full text-[10px] font-bold"><i class="fas fa-flask text-[8px]"></i> تجريبي</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-sky-100 text-sky-700 rounded-full text-[10px] font-bold"><i class="fas fa-rocket text-[8px]"></i> إنتاجي</span>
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
                                @if($gateway->api_key)
                                    <span class="inline-flex items-center gap-1 text-emerald-600 font-bold"><i class="fas fa-check-circle text-[10px]"></i> مُعد</span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-amber-600 font-bold"><i class="fas fa-exclamation-triangle text-[10px]"></i> فارغ</span>
                                @endif
                            </div>
                        </div>

                        {{-- Footer Actions --}}
                        <div class="px-4 sm:px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
                            <form action="{{ route('admin.payment-gateways.toggle', $gateway) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $gateway->is_active ? 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' : 'bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100' }}">
                                    <i class="fas {{ $gateway->is_active ? 'fa-pause' : 'fa-play' }} text-[9px]"></i>
                                    {{ $gateway->is_active ? 'تعطيل' : 'تفعيل' }}
                                </button>
                            </form>

                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.payment-gateways.edit', $gateway) }}" title="تعديل" class="inline-flex items-center justify-center w-9 h-9 bg-white border border-slate-200 text-slate-600 hover:bg-sky-50 hover:border-sky-200 hover:text-sky-700 rounded-lg active:scale-95 transition-all">
                                    <i class="fas fa-edit text-[10px]"></i>
                                </a>
                                <form action="{{ route('admin.payment-gateways.destroy', $gateway) }}" method="POST" class="inline-flex" onsubmit="return confirm('هل أنت متأكد من حذف هذه البوابة؟');">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="حذف" class="inline-flex items-center justify-center w-9 h-9 bg-white border border-slate-200 text-slate-600 hover:bg-rose-50 hover:border-rose-200 hover:text-rose-700 rounded-lg active:scale-95 transition-all">
                                        <i class="fas fa-trash text-[10px]"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($gateways->hasPages())
                <div class="mt-6">{{ $gateways->links() }}</div>
            @endif

        @else
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm text-center py-16 sm:py-20">
                <div class="w-20 h-20 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-credit-card text-slate-400 text-3xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 mb-2 text-lg">لا توجد بوابات دفع</h3>
                <p class="text-slate-500 mb-6 max-w-md mx-auto text-sm">ابدأ بإضافة بوابة دفع لتتمكن من استقبال المدفوعات من عملائك.</p>
                <a href="{{ route('admin.payment-gateways.create') }}" class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-500/30 transition-all active:scale-95">
                    <i class="fas fa-plus"></i> إضافة بوابة جديدة
                </a>
            </div>
        @endif

    </div>
</div>

@push('scripts')
<script>
function gatewaysIndex() {
    return {};
}
</script>
@endpush
@endsection