@extends('license.layout')

@section('title', 'إدارة الترخيص')

@section('content')
<div class="space-y-4 sm:space-y-5">

    {{-- Flash: Error --}}
    @if(session('error'))
    <div class="relative overflow-hidden rounded-xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
        <div class="relative flex items-start gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-times text-white text-xs"></i>
            </div>
            <span class="text-xs sm:text-sm text-rose-900 font-bold pt-1">{{ session('error') }}</span>
        </div>
    </div>
    @endif

    {{-- Flash: Success --}}
    @if(session('success'))
    <div class="relative overflow-hidden rounded-xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
        <div class="relative flex items-start gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-check text-white text-xs"></i>
            </div>
            <span class="text-xs sm:text-sm text-emerald-900 font-bold pt-1">{{ session('success') }}</span>
        </div>
    </div>
    @endif

    {{-- Current License Status --}}
    <div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">
        @php
            $status = $currentInfo['status'] ?? 'unknown';
            $statusConfig = match($status) {
                'active' => ['bg' => 'from-emerald-500 via-teal-500 to-emerald-600', 'icon' => 'fa-check-circle', 'title' => 'الترخيص نشط'],
                'grace' => ['bg' => 'from-amber-500 via-orange-500 to-orange-600', 'icon' => 'fa-exclamation-triangle', 'title' => 'فترة السماح'],
                'missing_key' => ['bg' => 'from-cyan-500 via-blue-500 to-indigo-600', 'icon' => 'fa-key', 'title' => 'الترخيص مفقود'],
                'expired' => ['bg' => 'from-amber-500 via-orange-500 to-rose-600', 'icon' => 'fa-clock', 'title' => 'منتهي'],
                'invalid_signature', 'invalid_key' => ['bg' => 'from-rose-500 via-red-500 to-red-700', 'icon' => 'fa-times-circle', 'title' => 'غير صالح'],
                'domain_mismatch' => ['bg' => 'from-violet-500 via-purple-500 to-fuchsia-600', 'icon' => 'fa-globe', 'title' => 'نطاق غير مطابق'],
                default => ['bg' => 'from-slate-500 via-slate-600 to-slate-700', 'icon' => 'fa-info-circle', 'title' => 'غير معروف'],
            };
        @endphp

        {{-- Hero --}}
        <div class="hero-gradient bg-gradient-to-br {{ $statusConfig['bg'] }} p-5 sm:p-6 text-white">
            <div class="relative flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-2xl flex items-center justify-center shrink-0">
                        <i class="fas {{ $statusConfig['icon'] }} text-xl sm:text-2xl"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] sm:text-xs text-white/80 font-bold">الحالة الحالية</p>
                        <h2 class="text-base sm:text-lg md:text-xl font-bold truncate">{{ $statusConfig['title'] }}</h2>
                    </div>
                </div>

                @if(($currentInfo['valid'] ?? false) && isset($currentInfo['days_until_expiry']))
                <div class="text-end shrink-0">
                    <p class="text-[10px] sm:text-xs text-white/80 font-bold">متبقٍ</p>
                    <p class="text-base sm:text-lg font-bold tabular-nums">{{ $currentInfo['days_until_expiry'] }} يوم</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Info Grid --}}
        @if($currentInfo['valid'] ?? false)
        <div class="p-4 sm:p-5 md:p-6">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3">
                @if(!empty($currentInfo['customer']))
                <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                    <dt class="text-[10px] text-slate-500 font-bold mb-1">الشركة</dt>
                    <dd class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $currentInfo['customer'] }}</dd>
                </div>
                @endif

                @if(!empty($currentInfo['domain']))
                <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                    <dt class="text-[10px] text-slate-500 font-bold mb-1">النطاق</dt>
                    <dd class="font-bold text-slate-900 text-xs sm:text-sm font-mono break-all" dir="ltr">{{ $currentInfo['domain'] }}</dd>
                </div>
                @endif

                @if(!empty($currentInfo['expires_at']))
                <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                    <dt class="text-[10px] text-slate-500 font-bold mb-1">ينتهي في</dt>
                    <dd class="font-bold text-slate-900 text-xs sm:text-sm tabular-nums" dir="ltr">{{ $currentInfo['expires_at'] }}</dd>
                </div>
                @endif

                @if(!empty($currentInfo['license_id']))
                <div class="bg-gradient-to-br from-slate-50 to-slate-100 rounded-xl p-3 border border-slate-200/60">
                    <dt class="text-[10px] text-slate-500 font-bold mb-1">المعرّف</dt>
                    <dd class="font-bold text-slate-900 text-xs sm:text-sm font-mono break-all" dir="ltr">{{ $currentInfo['license_id'] }}</dd>
                </div>
                @endif
            </dl>
        </div>
        @endif
    </div>

    {{-- Update Form --}}
    <div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50">
            <h3 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-key text-white text-[10px]"></i>
                </span>
                {{ ($currentInfo['valid'] ?? false) ? 'تحديث مفتاح الترخيص' : 'تفعيل الترخيص' }}
            </h3>
            <p class="text-[10px] sm:text-xs text-slate-500 mt-1.5 font-bold">
                {{ ($currentInfo['valid'] ?? false) ? 'يمكنك إدخال مفتاح جديد لاستبدال الحالي' : 'أدخل مفتاح الترخيص لتفعيل المنصة' }}
            </p>
        </div>

        <div class="p-4 sm:p-5 md:p-6">
            <form method="POST" action="{{ route('license.setup.update') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-2">
                        مفتاح الترخيص
                    </label>
                    <textarea name="license_key" rows="5" required
                              placeholder="الصق المفتاح هنا (يبدأ بـ eyJ...)"
                              class="w-full px-3.5 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-[11px] sm:text-xs text-slate-900 placeholder:text-slate-400 font-mono leading-relaxed focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none @error('license_key') border-rose-300 focus:border-rose-400 focus:ring-rose-500/10 @enderror"
                              dir="ltr">{{ old('license_key') }}</textarea>
                    @error('license_key')
                    <p class="text-rose-500 text-[10px] sm:text-xs mt-1.5 flex items-center gap-1">
                        <i class="fas fa-exclamation-circle text-[9px]"></i>
                        {{ $message }}
                    </p>
                    @enderror
                    <p class="text-[10px] text-slate-500 mt-2 font-bold flex items-center gap-1">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        تأكد من نسخ المفتاح كاملاً — بدون مسافات أو أسطر إضافية.
                    </p>
                </div>

                <button type="submit"
                        class="w-full min-h-[52px] py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i>
                    حفظ وتفعيل
                </button>
            </form>

            {{-- Delete Key --}}
            @if($currentInfo['valid'] ?? false)
            <form method="POST" action="{{ route('license.setup.clear') }}"
                  onsubmit="return confirm('هل تريد حذف المفتاح الحالي؟ ستنفصل المنصة نهائياً حتى تُدخل مفتاحاً جديداً.')"
                  class="mt-4 pt-4 border-t border-slate-100">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full min-h-[44px] py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/60 font-bold text-xs sm:text-sm rounded-xl transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                    <i class="fas fa-trash text-[10px]"></i>
                    حذف المفتاح الحالي
                </button>
            </form>
            @endif
        </div>
    </div>

    {{-- Notes --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-50 to-purple-50 border border-indigo-200/60 p-4 sm:p-5">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-shield-alt text-white text-xs"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-bold text-indigo-900 mb-2 text-xs sm:text-sm">ملاحظات مهمة:</p>
                <ul class="list-disc ps-4 space-y-1 text-[10px] sm:text-xs text-indigo-800 leading-relaxed">
                    <li>يُحفظ المفتاح في قاعدة البيانات مباشرة.</li>
                    <li>يُطبَّق التغيير فوراً بعد الحفظ.</li>
                    <li>لا حاجة لإعادة تشغيل السيرفر.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Logout --}}
    <div class="text-center pt-2">
        <form method="POST" action="{{ route('license.setup.logout') }}" class="inline-block">
            @csrf
            <button type="submit" class="inline-flex items-center gap-1.5 min-h-[44px] px-4 text-[10px] sm:text-xs text-slate-500 hover:text-rose-600 font-bold transition-colors">
                <i class="fas fa-sign-out-alt text-[10px] rtl:rotate-180"></i>
                تسجيل الخروج من صفحة الإعداد
            </button>
        </form>
    </div>

</div>
@endsection