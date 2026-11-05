@extends('layouts.agent')
@section('title', 'الملف الشخصي')
@section('page-title', 'الملف الشخصي')

@section('content')
<div x-data="{ tab: 'info' }" class="max-w-3xl mx-auto space-y-4 sm:space-y-5">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Header Card --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl p-5 sm:p-6">
        <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>

        <div class="relative flex items-center gap-3 sm:gap-4">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                <img src="{{ auth()->user()->avatar_url }}"
                     class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover ring-2 ring-white/30 shadow-lg"
                     decoding="async"
                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($agent->full_name) }}&background=6366f1&color=fff';">
            </div>
            <div class="min-w-0 flex-1">
                <h2 class="text-base sm:text-lg md:text-xl font-bold text-white truncate">{{ $agent->full_name }}</h2>
                <p class="text-[11px] sm:text-xs text-indigo-200 mt-1 font-mono">{{ $agent->employee_number }}</p>
                <div class="flex items-center gap-2 mt-2 flex-wrap">
                    @if($agent->kyc_status === 'verified')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/20 ring-1 ring-emerald-400/30 rounded-full text-[10px] font-bold text-emerald-300">
                        <i class="fas fa-shield-alt text-[9px]"></i>
                        <span>موثّق</span>
                    </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-full text-[10px] font-bold text-white">
                        <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                        {{ $agent->status->label() }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Tabs Container --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

        {{-- Tab Navigation --}}
        <div class="flex border-b border-slate-200 overflow-x-auto bg-slate-50/50">
            <button @click="tab = 'info'"
                    :class="tab === 'info'
                        ? 'border-b-2 border-indigo-600 text-indigo-700 bg-white'
                        : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100/50 border-b-2 border-transparent'"
                    class="px-4 sm:px-5 py-3 sm:py-4 text-xs sm:text-sm font-bold whitespace-nowrap transition-all flex items-center gap-2">
                <i class="fas fa-user text-[10px] sm:text-xs"></i>
                <span>معلومات</span>
            </button>
            <button @click="tab = 'password'"
                    :class="tab === 'password'
                        ? 'border-b-2 border-indigo-600 text-indigo-700 bg-white'
                        : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100/50 border-b-2 border-transparent'"
                    class="px-4 sm:px-5 py-3 sm:py-4 text-xs sm:text-sm font-bold whitespace-nowrap transition-all flex items-center gap-2">
                <i class="fas fa-lock text-[10px] sm:text-xs"></i>
                <span>كلمة المرور</span>
            </button>
            <button @click="tab = 'documents'"
                    :class="tab === 'documents'
                        ? 'border-b-2 border-indigo-600 text-indigo-700 bg-white'
                        : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100/50 border-b-2 border-transparent'"
                    class="px-4 sm:px-5 py-3 sm:py-4 text-xs sm:text-sm font-bold whitespace-nowrap transition-all flex items-center gap-2">
                <i class="fas fa-file-alt text-[10px] sm:text-xs"></i>
                <span>الوثائق</span>
            </button>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Tab: Info --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <form x-show="tab === 'info'" x-cloak method="POST" action="{{ route('agent.profile.update') }}" enctype="multipart/form-data" class="p-4 sm:p-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- Contact Info --}}
            <div>
                <h4 class="font-bold text-slate-900 text-sm mb-3 flex items-center gap-2">
                    <i class="fas fa-phone text-indigo-500 text-xs"></i>
                    <span>معلومات الاتصال</span>
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">الجوال</label>
                        <input type="text" name="phone" value="{{ old('phone', $agent->phone) }}" dir="ltr"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">واتساب</label>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp', $agent->whatsapp) }}" dir="ltr"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">البريد الإلكتروني</label>
                        <input type="email" name="email" value="{{ old('email', $agent->email) }}" dir="ltr"
                               class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- Emergency Contact --}}
            <div class="pt-4 border-t border-slate-100">
                <h4 class="font-bold text-slate-900 text-sm mb-3 flex items-center gap-2">
                    <i class="fas fa-phone-volume text-rose-500 text-xs"></i>
                    <span>جهة الاتصال الطارئة</span>
                </h4>
                @php $ec = $agent->emergency_contact ?? []; @endphp
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
                    <input type="text" name="emergency_contact[name]" value="{{ $ec['name'] ?? '' }}" placeholder="الاسم"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <input type="text" name="emergency_contact[relation]" value="{{ $ec['relation'] ?? '' }}" placeholder="العلاقة"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <input type="text" name="emergency_contact[phone]" value="{{ $ec['phone'] ?? '' }}" placeholder="الجوال" dir="ltr"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>
            </div>

            {{-- Bank Info --}}
            <div class="pt-4 border-t border-slate-100">
                <h4 class="font-bold text-slate-900 text-sm mb-3 flex items-center gap-2">
                    <i class="fas fa-university text-sky-500 text-xs"></i>
                    <span>البيانات البنكية</span>
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
                    <input type="text" name="bank_name" value="{{ old('bank_name', $agent->bank_name) }}" placeholder="اسم البنك"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <input type="text" name="bank_iban" value="{{ old('bank_iban', $agent->bank_iban) }}" placeholder="IBAN" dir="ltr"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                    <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $agent->bank_account_name) }}" placeholder="اسم الحساب"
                           class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                </div>
            </div>

            <button type="submit"
                    class="w-full min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                <i class="fas fa-save text-xs"></i>
                <span>حفظ التغييرات</span>
            </button>
        </form>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Tab: Password --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <form x-show="tab === 'password'" x-cloak method="POST" action="{{ route('agent.profile.password') }}" class="p-4 sm:p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">كلمة المرور الحالية</label>
                <input type="password" name="current_password" required dir="ltr"
                       class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">كلمة المرور الجديدة</label>
                <input type="password" name="password" required dir="ltr"
                       class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">تأكيد كلمة المرور</label>
                <input type="password" name="password_confirmation" required dir="ltr"
                       class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-left focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            </div>

            <button type="submit"
                    class="w-full min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                <i class="fas fa-lock text-xs"></i>
                <span>تحديث كلمة المرور</span>
            </button>
        </form>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Tab: Documents --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div x-show="tab === 'documents'" x-cloak class="p-4 sm:p-6">
            <h4 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
                <i class="fas fa-upload text-indigo-500 text-xs"></i>
                <span>رفع وثيقة KYC</span>
            </h4>

            <form method="POST" action="{{ route('agent.profile.documents.upload') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع الوثيقة</label>
                    <select name="type" required
                            class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                        <option value="national_id_front">الهوية (أمامي)</option>
                        <option value="national_id_back">الهوية (خلفي)</option>
                        <option value="driver_license">رخصة القيادة</option>
                        <option value="vehicle_image">صورة المركبة</option>
                        <option value="vehicle_registration">استمارة المركبة</option>
                        <option value="insurance">التأمين</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الملف</label>
                    <input type="file" name="file" required accept="image/*,application/pdf"
                           class="w-full text-sm file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-all cursor-pointer">
                    <p class="text-[10px] text-slate-500 mt-1.5 font-bold">
                        <i class="fas fa-info-circle text-sky-500"></i>
                        الصيغ المدعومة: JPG, PNG, PDF — حد أقصى 5MB
                    </p>
                </div>

                <button type="submit"
                        class="w-full min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                    <i class="fas fa-upload text-xs"></i>
                    <span>رفع الوثيقة</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection