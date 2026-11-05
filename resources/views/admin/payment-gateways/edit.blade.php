@extends('layouts.app')

@section('title', 'تعديل بوابة دفع — ' . $paymentGateway->display_name)

@section('content')
<div class="bg-slate-50/70 min-h-screen"
     x-data="gatewayEditForm()"
     x-init="init()"
     x-cloak>

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 shadow-xl shadow-amber-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-orange-500/15 rounded-full blur-3xl"></div>
            
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas text-white text-base sm:text-xl" :class="currentGateway?.icon || 'fa-credit-card'"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل بوابة الدفع</h1>
                        <p class="text-[10px] sm:text-xs text-amber-200 mt-0.5 font-mono flex items-center gap-2">
                            <i class="fas fa-tag text-[9px]"></i> {{ $paymentGateway->code }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $paymentGateway->is_active ? 'bg-emerald-500/20 text-emerald-300 ring-1 ring-emerald-400/30' : 'bg-slate-500/20 text-slate-300 ring-1 ring-slate-400/30' }}">
                        {{ $paymentGateway->is_active ? '✅ نشطة' : '⏸️ معطلة' }}
                    </span>
                    @if($paymentGateway->code !== 'cod')
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $paymentGateway->is_sandbox ? 'bg-amber-500/20 text-amber-300 ring-1 ring-amber-400/30' : 'bg-blue-500/20 text-blue-300 ring-1 ring-blue-400/30' }}">
                            {{ $paymentGateway->is_sandbox ? '🧪 تجريبي' : '🚀 إنتاجي' }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ═══ Breadcrumbs ═══ --}}
        <nav class="flex items-center gap-2 text-[11px] sm:text-xs text-slate-500 flex-wrap px-1">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600 transition">الرئيسية</a>
            <i class="fas fa-chevron-left text-[9px]"></i>
            <a href="{{ route('admin.payment-gateways.index') }}" class="hover:text-indigo-600 transition">بوابات الدفع</a>
            <i class="fas fa-chevron-left text-[9px]"></i>
            <span class="text-slate-800 font-bold">تعديل: {{ $paymentGateway->display_name }}</span>
        </nav>

        {{-- ═══ Errors ═══ --}}
        @if($errors->any())
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
                <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5"><i class="fas fa-exclamation-triangle text-white text-sm"></i></div>
                    <div class="flex-1">
                        <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء التالية:</p>
                        <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden max-w-4xl mx-auto w-full">
            <form action="{{ route('admin.payment-gateways.update', $paymentGateway) }}" method="POST">
                @csrf @method('PUT')

                {{-- 1) Gateway Info (Read-Only) --}}
                <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100" :class="currentGateway?.infoBg || 'bg-slate-50'">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" :class="currentGateway?.infoIconBg || 'bg-slate-500'">
                            <i class="fas fa-info-circle text-white text-xs"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <p class="font-bold text-slate-900 text-sm" x-text="currentGateway?.name"></p>
                                <span class="text-xs text-slate-500" x-text="currentGateway?.subtitle"></span>
                                <span class="px-2 py-0.5 bg-white/50 border border-slate-200 text-slate-600 rounded-full text-[10px] font-mono">{{ $paymentGateway->code }}</span>
                            </div>
                            <p class="text-xs text-slate-700 mt-1 leading-relaxed" x-text="currentGateway?.description"></p>
                            @if($paymentGateway->code !== 'cod')
                            <a x-show="currentGateway?.docsUrl" :href="currentGateway?.docsUrl" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 hover:text-indigo-700 mt-2 underline">
                                <i class="fas fa-external-link-alt text-[9px]"></i> عرض الوثائق الرسمية
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-5 md:p-6 space-y-6">
                    {{-- 2) Basic Info --}}
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">اسم البوابة (داخلي) <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" value="{{ old('name', $paymentGateway->name) }}" placeholder="مثال: Moyasar Production"
                                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('name') border-rose-300 @enderror" required>
                                @error('name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الاسم الظاهر للعملاء <span class="text-rose-500">*</span></label>
                                <input type="text" name="display_name" value="{{ old('display_name', $paymentGateway->display_name) }}" placeholder="مثال: بطاقة ائتمانية"
                                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all @error('display_name') border-rose-300 @enderror" required>
                                @error('display_name')<p class="text-rose-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الوصف</label>
                            <input type="text" name="description" value="{{ old('description', $paymentGateway->description) }}" placeholder="ادفع ببطاقتك الائتمانية"
                                   class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                        </div>
                    </div>

                    {{-- 3) API Credentials --}}
                    @if($paymentGateway->code !== 'cod')
                    <div x-show="true" class="pt-6 border-t border-slate-100 space-y-4">
                        <div class="flex items-center justify-between mb-2 flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-key text-indigo-500"></i>
                                <h3 class="font-bold text-slate-900 text-sm">مفاتيح الوصول (API Credentials)</h3>
                            </div>
                            @if(!$paymentGateway->api_key)
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-amber-50 border border-amber-200 text-amber-700 rounded-lg text-[10px] font-bold">
                                    <i class="fas fa-exclamation-triangle"></i> لا يوجد مفتاح — وضع Simulation
                                </span>
                            @endif
                        </div>

                        <div class="bg-sky-50 border border-sky-200/60 rounded-xl p-3 flex items-start gap-2">
                            <i class="fas fa-info-circle text-sky-500 mt-0.5 flex-shrink-0"></i>
                            <p class="text-[11px] sm:text-xs text-sky-800 leading-relaxed"><strong>ملاحظة:</strong> الحقول أدناه فارغة عمداً لحماية بياناتك. املأ فقط الحقل الذي تريد <strong>تغييره</strong> — الحقول الفارغة ستبقى كما هي.</p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs sm:text-sm font-bold text-slate-700"><span x-text="currentGateway?.apiKeyLabel || 'API Key'"></span></label>
                                @if($paymentGateway->api_key)
                                    <span class="inline-flex items-center gap-1 text-[10px] text-emerald-600 font-bold"><i class="fas fa-check-circle"></i> مُعد مسبقاً</span>
                                @endif
                            </div>
                            <input type="text" name="api_key" placeholder="{{ $paymentGateway->api_key ? '•••••••••• (اتركه فارغاً للإبقاء على الحالي)' : 'sk_test_xxxxxxxxxxxxx' }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                            <p class="text-[11px] text-slate-500 mt-1.5 flex items-start gap-1.5" x-show="currentGateway?.apiKeyHint"><i class="fas fa-lightbulb text-amber-500 mt-0.5 flex-shrink-0"></i> <span x-text="currentGateway?.apiKeyHint"></span></p>
                        </div>

                        <div x-show="currentGateway?.needsApiSecret">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs sm:text-sm font-bold text-slate-700"><span x-text="currentGateway?.apiSecretLabel || 'API Secret'"></span></label>
                                @if($paymentGateway->api_secret)
                                    <span class="inline-flex items-center gap-1 text-[10px] text-emerald-600 font-bold"><i class="fas fa-check-circle"></i> مُعد مسبقاً</span>
                                @endif
                            </div>
                            <input type="password" name="api_secret" placeholder="{{ $paymentGateway->api_secret ? '•••••••••• (اتركه فارغاً للإبقاء على الحالي)' : '••••••••••••' }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                            <p class="text-[11px] text-slate-500 mt-1.5 flex items-start gap-1.5" x-show="currentGateway?.apiSecretHint"><i class="fas fa-lightbulb text-amber-500 mt-0.5 flex-shrink-0"></i> <span x-text="currentGateway?.apiSecretHint"></span></p>
                        </div>

                        <div x-show="currentGateway?.hasWebhook">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs sm:text-sm font-bold text-slate-700">Webhook Secret <span class="text-slate-400 text-[10px] font-normal">(اختياري)</span></label>
                                @if($paymentGateway->webhook_secret)
                                    <span class="inline-flex items-center gap-1 text-[10px] text-emerald-600 font-bold"><i class="fas fa-check-circle"></i> مُعد مسبقاً</span>
                                @endif
                            </div>
                            <input type="password" name="webhook_secret" placeholder="{{ $paymentGateway->webhook_secret ? '•••••••••• (اتركه فارغاً للإبقاء على الحالي)' : 'whsec_xxxxxxxxxxxxx' }}" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                            <p class="text-[11px] text-slate-500 mt-1.5 flex items-start gap-1.5"><i class="fas fa-shield-alt text-emerald-500 mt-0.5 flex-shrink-0"></i> <span>يُستخدم للتحقق من صحة إشعارات Webhook الواردة من البوابة.</span></p>
                        </div>
                    </div>
                    @endif

                    {{-- 4) Fees & Position --}}
                    <div class="pt-6 border-t border-slate-100">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="fas fa-percentage text-indigo-500"></i>
                            <h3 class="font-bold text-slate-900 text-sm">الرسوم والإعدادات</h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الرسوم النسبية (%)</label>
                                <input type="number" name="percentage_fee" value="{{ old('percentage_fee', $paymentGateway->percentage_fee ?? 0) }}" step="0.01" min="0" max="100" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الرسوم الثابتة (ر.س)</label>
                                <input type="number" name="fixed_fee" value="{{ old('fixed_fee', $paymentGateway->fixed_fee ?? 0) }}" step="0.01" min="0" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">الترتيب</label>
                                <input type="number" name="position" value="{{ old('position', $paymentGateway->position ?? 0) }}" min="0" max="999" class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
                            </div>
                        </div>
                    </div>

                    {{-- 5) Status Toggles --}}
                    <div class="pt-6 border-t border-slate-100">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="fas fa-toggle-on text-indigo-500"></i>
                            <h3 class="font-bold text-slate-900 text-sm">حالة البوابة</h3>
                        </div>
                        <div class="space-y-3">
                            <label class="flex items-start gap-3 p-4 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-indigo-50/50 transition">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $paymentGateway->is_active) ? 'checked' : '' }} class="mt-0.5 w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                <div>
                                    <p class="font-bold text-slate-900 text-sm">تفعيل البوابة</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">عند التفعيل، ستظهر هذه البوابة للعملاء عند الدفع.</p>
                                </div>
                            </label>

                            @if($paymentGateway->code !== 'cod')
                            <label class="flex items-start gap-3 p-4 rounded-xl cursor-pointer transition border {{ $paymentGateway->is_sandbox ? 'bg-amber-50 hover:bg-amber-100 border-amber-200' : 'bg-sky-50 hover:bg-sky-100 border-sky-200' }}">
                                <input type="checkbox" name="is_sandbox" value="1" {{ old('is_sandbox', $paymentGateway->is_sandbox) ? 'checked' : '' }} x-model="isSandbox" class="mt-0.5 w-5 h-5 rounded border-slate-300 {{ $paymentGateway->is_sandbox ? 'text-amber-600 focus:ring-amber-500' : 'text-sky-600 focus:ring-sky-500' }} cursor-pointer">
                                <div class="flex-1">
                                    <p class="font-bold text-sm flex items-center gap-1.5" :class="isSandbox ? 'text-amber-900' : 'text-sky-900'">
                                        <i class="fas text-xs" :class="isSandbox ? 'fa-flask' : 'fa-rocket'"></i>
                                        <span x-text="isSandbox ? 'وضع تجريبي (Sandbox)' : 'الوضع الإنتاجي (Live)'"></span>
                                    </p>
                                    <p class="text-[11px] mt-0.5" :class="isSandbox ? 'text-amber-700' : 'text-sky-700'">
                                        <span x-show="isSandbox">يستخدم مفاتيح الاختبار. لا تُخصم أموال حقيقية.</span>
                                        <span x-show="!isSandbox">⚠️ يستخدم مفاتيح حقيقية. تُخصم أموال حقيقية من العملاء.</span>
                                    </p>
                                </div>
                            </label>
                            @endif
                        </div>
                    </div>

                    {{-- 6) Metadata --}}
                    <div class="pt-6 border-t border-slate-100">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                                <p class="text-slate-500 mb-0.5">تاريخ الإنشاء</p>
                                <p class="font-bold text-slate-900 tabular-nums">{{ $paymentGateway->created_at?->format('Y-m-d') }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                                <p class="text-slate-500 mb-0.5">آخر تحديث</p>
                                <p class="font-bold text-slate-900">{{ $paymentGateway->updated_at?->diffForHumans() }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                                <p class="text-slate-500 mb-0.5">عدد المعاملات</p>
                                <p class="font-bold text-slate-900 tabular-nums">{{ $paymentGateway->transactions()->count() ?? 0 }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="p-4 sm:p-5 md:p-6 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center gap-3">
                    <button type="submit" class="w-full sm:w-auto min-h-[52px] px-8 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                        <i class="fas fa-save me-2"></i> حفظ التعديلات
                    </button>
                    <a href="{{ route('admin.payment-gateways.index') }}" class="w-full sm:w-auto min-h-[52px] px-8 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all text-center">إلغاء</a>

                    @if($paymentGateway->code !== 'cod')
                    <form action="{{ route('admin.payment-gateways.destroy', $paymentGateway) }}" method="POST" class="w-full sm:w-auto sm:ms-auto" onsubmit="return confirm('هل أنت متأكد من حذف هذه البوابة؟ لا يمكن التراجع.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full min-h-[52px] px-6 py-3 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-sm rounded-xl active:scale-95 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-trash text-xs"></i> حذف البوابة
                        </button>
                    </form>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function gatewayEditForm() {
    return {
        selectedCode: '{{ $paymentGateway->code }}',
        isSandbox: {{ old('is_sandbox', $paymentGateway->is_sandbox) ? 'true' : 'false' }},
        gateways: [
            { code: 'moyasar', name: 'Moyasar', subtitle: 'ميسر 🇸🇦', icon: 'fa-credit-card', colorClass: 'bg-gradient-to-br from-blue-500 to-blue-600', infoBg: 'bg-blue-50', infoIconBg: 'bg-blue-500', description: 'بوابة دفع سعودية مرخصة من البنك المركزي. تدعم بطاقات مدى، فيزا، ماستركارد، Apple Pay.', apiKeyLabel: 'API Key (Secret Key)', apiKeyHint: 'من لوحة Moyasar → API Keys. يبدأ بـ sk_test_ أو sk_live_.', needsApiSecret: false, hasWebhook: true, docsUrl: 'https://docs.moyasar.com/' },
            { code: 'hyperpay', name: 'HyperPay', subtitle: 'هايبر باي', icon: 'fa-shield-alt', colorClass: 'bg-gradient-to-br from-red-500 to-rose-600', infoBg: 'bg-rose-50', infoIconBg: 'bg-red-500', description: 'بوابة دفع متقدمة تدعم بطاقات مدى و 3D Secure. مناسبة للشركات المتوسطة والكبيرة.', apiKeyLabel: 'Access Token (Bearer)', apiKeyHint: 'من لوحة HyperPay → Credentials. يُستخدم في رأس Authorization.', needsApiSecret: true, apiSecretLabel: 'Entity ID', apiSecretHint: 'معرّف الكيان (مثل: 8ac7a4c86...). يُحدَّد حسب طريقة الدفع.', hasWebhook: true, docsUrl: 'https://hyperpay.docs.oppwa.com/' },
            { code: 'tap', name: 'Tap Payments', subtitle: 'تاب — MENA', icon: 'fa-hand-pointer', colorClass: 'bg-gradient-to-br from-cyan-500 to-blue-500', infoBg: 'bg-cyan-50', infoIconBg: 'bg-cyan-500', description: 'بوابة دفع إقليمية. تدعم بطاقات مدى و KNET وبنفت (البحرين). مناسبة للتوسع الإقليمي.', apiKeyLabel: 'Secret Key', apiKeyHint: 'من لوحة Tap → Developers → API Keys. يبدأ بـ sk_test_ أو sk_live_.', needsApiSecret: false, hasWebhook: true, docsUrl: 'https://developers.tap.company/' },
            { code: 'paytabs', name: 'PayTabs', subtitle: 'باي تابس 🇸🇦', icon: 'fa-tags', colorClass: 'bg-gradient-to-br from-emerald-500 to-teal-600', infoBg: 'bg-emerald-50', infoIconBg: 'bg-emerald-500', description: 'بوابة دفع إقليمية تدعم السعودية والإمارات والأردن ومصر. تدعم بطاقات مدى.', apiKeyLabel: 'Server Key', apiKeyHint: 'من لوحة PayTabs → Developers → Server Key. مفتاح طويل (40+ حرف).', needsApiSecret: true, apiSecretLabel: 'Profile ID', apiSecretHint: 'من لوحة PayTabs → Developers → Profile ID. رقم صحيح.', hasWebhook: true, docsUrl: 'https://support.paytabs.com/en/support/solutions' },
            { code: 'cod', name: 'الدفع عند الاستلام', subtitle: 'COD 💵', icon: 'fa-money-bill-wave', colorClass: 'bg-gradient-to-br from-amber-500 to-orange-600', infoBg: 'bg-amber-50', infoIconBg: 'bg-amber-500', description: 'الدفع نقداً عند تسليم الطلب. لا يحتاج مفاتيح API. تُدار عبر إعدادات الدفع العامة.', apiKeyLabel: null, apiKeyHint: null, needsApiSecret: false, hasWebhook: false, docsUrl: null },
        ],
        get currentGateway() { return this.gateways.find(g => g.code === this.selectedCode) || null; },
        init() {}
    };
}
</script>
<style>[x-cloak] { display: none !important; }</style>
@endsection