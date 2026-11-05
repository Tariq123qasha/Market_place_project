@extends('layouts.agent')

@section('title', 'إثبات التسليم')
@section('page-title', 'إثبات التسليم (POD)')

@push('styles')
<style>
    [x-cloak] { display: none !important; }

    /* ✅ تحسينات الأداء */
    canvas { will-change: contents; touch-action: none; }
    .processing-pulse { will-change: box-shadow; }
    [data-progress-bar] { will-change: width; }

    /* ✅ Toast أسرع */
    .bottom-toast { animation: toastIn 0.12s ease-out forwards; }
    .bottom-toast.hiding { animation: toastOut 0.12s ease-in forwards; }
    @keyframes toastIn {
        from { opacity: 0; transform: translate(-50%, 15px); }
        to   { opacity: 1; transform: translate(-50%, 0); }
    }
    @keyframes toastOut {
        from { opacity: 1; transform: translate(-50%, 0); }
        to   { opacity: 0; transform: translate(-50%, 15px); }
    }

    /* ✅ Success overlay أسرع */
    .scale-in { animation: scaleIn 0.25s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; }
    @keyframes scaleIn {
        from { transform: scale(0.85); opacity: 0; }
        to   { transform: scale(1); opacity: 1; }
    }

    /* ✅ Pulse أسرع */
    .processing-pulse { animation: pulseBorder 1.2s ease-in-out infinite; }
    @keyframes pulseBorder {
        0%, 100% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4); }
        50%      { box-shadow: 0 0 0 8px rgba(99, 102, 241, 0); }
    }

    /* ✅ نبض عند ظهور الرمز */
    @keyframes pulseOnce {
        0%   { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(251, 191, 36, 0.7); }
        50%  { transform: scale(1);    box-shadow: 0 0 0 12px rgba(251, 191, 36, 0); }
        100% { transform: scale(1);    box-shadow: 0 0 0 0 rgba(251, 191, 36, 0); }
    }
    .animate-pulse-once { animation: pulseOnce 0.6s ease-out; }
</style>
@endpush

@section('content')
<div x-data="podPage()" x-init="init()" class="max-w-2xl mx-auto space-y-4 sm:space-y-5">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Task Header --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-lg p-4 sm:p-5">
        <div class="absolute -top-16 -end-16 w-40 h-40 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="relative flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center shrink-0">
                    <i class="fas fa-box text-white text-lg"></i>
                </div>
                <div class="min-w-0">
                    <p class="font-mono text-[10px] text-indigo-200 font-bold">{{ $task->task_number }}</p>
                    <p class="font-bold text-white text-sm truncate">{{ $task->customer->user->full_name ?? '—' }}</p>
                </div>
            </div>
            <div class="text-end shrink-0">
                <p class="text-[10px] text-indigo-200 font-bold">قيمة الطلب</p>
                <p class="font-bold text-emerald-300 tabular-nums text-sm">{{ number_format($task->task_value, 2) }} <span class="text-[10px] font-normal">ر.س</span></p>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Requirements --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden bg-gradient-to-l from-indigo-50 to-purple-50 border border-indigo-200/60 rounded-2xl p-4 shadow-sm">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-clipboard-check text-white text-sm"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-indigo-900 mb-2">المتطلبات</p>
                <ul class="text-[11px] text-indigo-800 space-y-1.5">
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-indigo-600 text-[10px]"></i>
                        <span>التوقيع الإلكتروني</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-indigo-600 text-[10px]"></i>
                        <span>صورة المنتج عند التسليم</span>
                    </li>
                    @if($type->value === 'otp')
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-indigo-600 text-[10px]"></i>
                        <span>رمز OTP عبر SMS (صالح {{ $settings['otp_ttl_minutes'] }} دقائق)</span>
                    </li>
                    @endif
                    @if($type->value === 'id_verification')
                    <li class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-indigo-600 text-[10px]"></i>
                        <span>تحقق من هوية المستلم + OTP</span>
                    </li>
                    @endif
                </ul>
                <p class="text-[10px] text-indigo-600 mt-3 flex items-center gap-1 font-bold">
                    <i class="fas fa-map-marker-alt"></i>
                    يجب أن تكون على بعد {{ $settings['max_distance_m'] }} متر كحد أقصى من العنوان
                </p>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Step 1: Signature --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden transition-all"
         :class="processing.signature ? 'processing-pulse' : ''">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0 text-white text-[11px] font-bold">1</div>
                <h3 class="font-bold text-slate-900 text-sm">توقيع المستلم</h3>
            </div>
            <span class="text-[10px] px-2 py-1 rounded-full font-bold ring-1"
                  :class="signatureSubmitted ? 'bg-emerald-100 text-emerald-700 ring-emerald-200/50' : 'bg-slate-100 text-slate-500 ring-slate-200/50'">
                <i class="fas text-[8px]" :class="signatureSubmitted ? 'fa-check' : 'fa-hourglass-half'"></i>
                <span x-text="signatureSubmitted ? 'محفوظ' : 'بانتظار'"></span>
            </span>
        </div>

        <div class="p-4 sm:p-5">
            <div class="relative bg-white border-2 border-dashed border-slate-300 rounded-2xl overflow-hidden">
                <canvas x-ref="signatureCanvas"
                        class="w-full touch-none block cursor-crosshair"
                        style="height: 200px;"
                        @mousedown="startDraw($event)"
                        @mousemove="draw($event)"
                        @mouseup="stopDraw"
                        @mouseleave="stopDraw"
                        @touchstart.prevent="startDraw($event.touches[0])"
                        @touchmove.prevent="draw($event.touches[0])"
                        @touchend="stopDraw"></canvas>

                <div x-show="isSignatureEmpty"
                     class="absolute inset-0 flex items-center justify-center pointer-events-none">
                    <div class="text-center">
                        <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-pen-fancy text-2xl text-slate-400"></i>
                        </div>
                        <p class="text-sm font-bold text-slate-500">وقّع هنا بإصبعك</p>
                    </div>
                </div>
            </div>

            <div class="flex gap-2 mt-3">
                <button type="button"
                        @click="clearSignature()"
                        :disabled="signatureSubmitted"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 py-2 bg-slate-100 hover:bg-slate-200 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed text-slate-700 text-xs font-bold rounded-xl transition-all">
                    <i class="fas fa-eraser text-[10px]"></i>
                    <span>مسح</span>
                </button>
                <button type="button"
                        @click="undoSignature()"
                        :disabled="signatureHistory.length === 0 || signatureSubmitted"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 py-2 bg-slate-100 hover:bg-slate-200 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed text-slate-700 text-xs font-bold rounded-xl transition-all">
                    <i class="fas fa-undo text-[10px]"></i>
                    <span>تراجع</span>
                </button>
                <button type="button"
                        @click="submitSignature()"
                        :disabled="signatureSubmitted || isSignatureEmpty || processing.signature"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 py-2 bg-indigo-600 hover:bg-indigo-700 active:scale-95 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-500/30 transition-all">
                    <i class="fas text-[10px]" :class="processing.signature ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                    <span x-text="processing.signature ? 'حفظ...' : 'حفظ'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Step 2: Photo --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden transition-all"
         :class="processing.photo ? 'processing-pulse' : ''">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0 text-white text-[11px] font-bold">2</div>
                <h3 class="font-bold text-slate-900 text-sm">صورة التسليم</h3>
            </div>
            <span class="text-[10px] px-2 py-1 rounded-full font-bold ring-1"
                  :class="photoSubmitted ? 'bg-emerald-100 text-emerald-700 ring-emerald-200/50' : 'bg-slate-100 text-slate-500 ring-slate-200/50'">
                <i class="fas text-[8px]" :class="photoSubmitted ? 'fa-check' : 'fa-hourglass-half'"></i>
                <span x-text="photoSubmitted ? 'محفوظة' : 'بانتظار'"></span>
            </span>
        </div>

        <div class="p-4 sm:p-5">
            <input type="file"
                   id="photoInput"
                   accept="image/*"
                   capture="environment"
                   class="hidden"
                   @change="uploadPhoto($event)">

            <label for="photoInput"
                   class="block w-full aspect-video bg-slate-50 border-2 border-dashed border-slate-300 rounded-2xl flex items-center justify-center cursor-pointer hover:border-indigo-400 hover:bg-indigo-50/30 transition-all overflow-hidden relative">
                <template x-if="!photoPreview">
                    <div class="text-center">
                        <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-camera text-2xl text-slate-400"></i>
                        </div>
                        <p class="text-sm font-bold text-slate-600">التقط صورة المنتج</p>
                        <p class="text-[10px] text-slate-400 mt-1">JPEG/PNG — حتى 5MB</p>
                    </div>
                </template>
                <img x-show="photoPreview" :src="photoPreview" class="w-full h-full object-cover">

                <div x-show="processing.photo"
                     class="absolute inset-0 bg-white/80 backdrop-blur-sm flex items-center justify-center">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin text-indigo-600 text-3xl mb-2"></i>
                        <p class="text-xs font-bold text-slate-700">جاري الرفع...</p>
                    </div>
                </div>
            </label>

            <div x-show="photoSubmitted" class="mt-3 flex items-center justify-center gap-1.5 text-xs text-emerald-600 font-bold">
                <i class="fas fa-check-circle"></i>
                <span>تم حفظ الصورة بنجاح</span>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Step 3: OTP --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @if(in_array($type->value, ['otp', 'id_verification']))
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden transition-all"
         :class="processing.otp ? 'processing-pulse' : ''">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0 text-white text-[11px] font-bold">3</div>
                <h3 class="font-bold text-slate-900 text-sm">رمز التحقق OTP</h3>
            </div>
            <span class="text-[10px] px-2 py-1 rounded-full font-bold ring-1"
                  :class="otpVerified ? 'bg-emerald-100 text-emerald-700 ring-emerald-200/50' : 'bg-slate-100 text-slate-500 ring-slate-200/50'">
                <i class="fas text-[8px]" :class="otpVerified ? 'fa-check' : 'fa-hourglass-half'"></i>
                <span x-text="otpVerified ? 'متحقق' : 'بانتظار'"></span>
            </span>
        </div>

        <div class="p-4 sm:p-5 space-y-3">
            {{-- زر إرسال الرمز --}}
            <button type="button"
                    @click="sendOtp()"
                    :disabled="otpSent || otpVerified || processing.otp"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed text-slate-700 text-xs font-bold rounded-xl transition-all">
                <i class="fas text-[10px]"
                   :class="processing.otp ? 'fa-spinner fa-spin' : (otpSent ? 'fa-check' : 'fa-paper-plane')"></i>
                <span x-text="processing.otp ? 'جاري الإرسال...' : (otpSent ? 'أُرسل — تحقق من جوال العميل' : 'إرسال الرمز للعميل')"></span>
            </button>

            {{-- ✅ بطاقة عرض الرمز (Dev Only) --}}
     <div x-show="otpSent" x-cloak
     class="relative overflow-hidden rounded-2xl border-2 border-dashed border-amber-400 bg-gradient-to-br from-amber-50 via-yellow-50 to-orange-50 p-4 animate-pulse-once">
    <div class="absolute -top-8 -end-8 w-24 h-24 bg-amber-200/40 rounded-full blur-2xl"></div>

    <div class="relative">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center shrink-0 shadow-md shadow-amber-500/30">
                <i class="fas fa-flask text-white text-[10px]"></i>
            </div>
            <p class="text-xs text-amber-800 font-bold flex items-center gap-1.5">
                <i class="fas fa-exclamation-circle text-amber-600"></i>
                رمز التحقق (يظهر في التطوير فقط)
            </p>
        </div>

        {{-- ✅ إذا وصل الرمز: اعرضه --}}
        <template x-if="sentOtpCode">
            <div class="flex items-center gap-3">
                <div class="flex-1 flex justify-center">
                    <p class="text-4xl sm:text-5xl font-mono font-black text-amber-900 tracking-[0.4em] pl-[0.4em]"
                       dir="ltr"
                       x-text="sentOtpCode"></p>
                </div>
                <div class="flex flex-col gap-1.5 shrink-0">
                    <button type="button"
                            @click="copyOtp()"
                            title="نسخ الرمز"
                            class="w-10 h-10 rounded-lg bg-white hover:bg-amber-100 text-amber-700 border-2 border-amber-300 flex items-center justify-center active:scale-95 transition-all shadow-sm">
                        <i class="fas fa-copy text-sm"></i>
                    </button>
                    <button type="button"
                            @click="fillOtp()"
                            title="استخدام الرمز"
                            class="w-10 h-10 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white flex items-center justify-center active:scale-95 transition-all shadow-md shadow-amber-500/30">
                        <i class="fas fa-bolt text-sm"></i>
                    </button>
                </div>
            </div>
        </template>

        {{-- ✅ إذا لم يصل الرمز: تحذير واضح --}}
        <template x-if="!sentOtpCode">
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-center">
                <p class="text-xs text-red-800 font-bold mb-1">
                    <i class="fas fa-exclamation-triangle"></i>
                    لم يتم استرجاع الرمز
                </p>
                <p class="text-[10px] text-red-600">
                    تحقق من: <strong>storage/logs/laravel.log</strong> وابحث عن <code class="bg-red-100 px-1 rounded">POD_OTP_DEBUG</code>
                </p>
            </div>
        </template>
    </div>
</div>

            {{-- حقل الإدخال + زر التحقق --}}
            <div class="flex gap-2">
                <input type="text"
                       x-model="otpCode"
                       maxlength="6"
                       inputmode="numeric"
                       pattern="[0-9]{6}"
                       @input="otpCode = otpCode.replace(/\D/g, '')"
                       :disabled="otpVerified"
                       placeholder="000000"
                       dir="ltr"
                       class="flex-1 min-h-[56px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-center font-mono text-2xl tracking-widest focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 disabled:bg-emerald-50 disabled:border-emerald-300 outline-none transition-all">
                <button type="button"
                        @click="verifyOtp()"
                        :disabled="otpCode.length !== 6 || otpVerified || processing.verify"
                        class="min-h-[56px] px-6 py-3 bg-indigo-600 hover:bg-indigo-700 active:scale-95 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 transition-all inline-flex items-center justify-center">
                    <i class="fas text-base"
                       :class="processing.verify ? 'fa-spinner fa-spin' : (otpVerified ? 'fa-check' : 'fa-shield-alt')"></i>
                </button>
            </div>

            <p class="text-[10px] text-slate-500 text-center font-bold flex items-center justify-center gap-1">
                <i class="fas fa-clock text-[9px]"></i>
                <span>الرمز صالح لمدة {{ $settings['otp_ttl_minutes'] }} دقائق</span>
            </p>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Step 4: Recipient Info --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @if($type->value === 'id_verification')
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0 text-white text-[11px] font-bold">4</div>
            <h3 class="font-bold text-slate-900 text-sm">بيانات المستلم</h3>
        </div>
        <div class="p-4 sm:p-5 space-y-3">
            <input type="text" x-model="recipientName" placeholder="اسم المستلم"
                   class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            <input type="text" x-model="recipientId" placeholder="رقم الهوية" dir="ltr"
                   class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            <select x-model="recipientRelation"
                    class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                <option value="self">صاحب الطلب نفسه</option>
                <option value="wife">زوج/زوجة</option>
                <option value="brother">أخ/أخت</option>
                <option value="son">ابن/ابنة</option>
                <option value="father">أب</option>
                <option value="mother">أم</option>
                <option value="neighbor">جار</option>
                <option value="secretary">سكرتير</option>
                <option value="other">آخر</option>
            </select>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Complete Button --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="sticky bottom-4 z-30 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/80 p-4 shadow-xl">
        <div class="mb-3 flex items-center justify-between text-[11px] font-bold">
            <span class="text-slate-500">جاهزية التسليم:</span>
            <span :class="readyToComplete ? 'text-emerald-600' : 'text-slate-600'">
                <span x-text="completionProgress"></span>%
            </span>
        </div>
        <div class="w-full bg-slate-100 rounded-full h-2 mb-4 overflow-hidden">
            <div data-progress-bar
                 class="h-2 rounded-full transition-all duration-200"
                 :class="readyToComplete ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : 'bg-gradient-to-r from-indigo-500 to-purple-600'"
                 :style="`width: ${completionProgress}%`"></div>
        </div>

        <button type="button"
                @click="completePod()"
                :disabled="!readyToComplete || completing"
                class="w-full inline-flex items-center justify-center gap-2 min-h-[56px] px-6 py-4 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:bg-slate-300 disabled:from-slate-300 disabled:to-slate-400 disabled:cursor-not-allowed text-white text-base font-bold rounded-2xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all">
            <i class="fas text-lg" :class="completing ? 'fa-spinner fa-spin' : 'fa-check-double'"></i>
            <span x-text="completing ? 'جاري التسليم...' : 'تأكيد التسليم النهائي'"></span>
        </button>

        <p x-show="!readyToComplete" class="text-[10px] text-center text-slate-500 font-bold mt-2">
            <i class="fas fa-info-circle"></i>
            أكمل جميع الخطوات المطلوبة أعلاه
        </p>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Success Overlay --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="showSuccessOverlay"
         x-cloak
         class="fixed inset-0 z-[9999] bg-gradient-to-br from-emerald-500 via-teal-500 to-emerald-600 flex items-center justify-center p-6">
        <div class="text-center text-white scale-in">
            <div class="w-28 h-28 rounded-full bg-white/20 backdrop-blur-sm ring-4 ring-white/40 flex items-center justify-center mx-auto mb-6 shadow-2xl">
                <i class="fas fa-check text-6xl drop-shadow-lg"></i>
            </div>
            <h2 class="text-3xl sm:text-4xl font-black mb-3 drop-shadow">تم التسليم بنجاح! 🎉</h2>
            <p class="text-emerald-100 text-lg font-bold mb-2">شكراً لك على إتمام المهمة</p>
            <p class="text-emerald-200 text-sm">جاري تحويلك لصفحة المهمة...</p>
            <div class="mt-6 flex justify-center">
                <div class="w-8 h-8 border-4 border-white/30 border-t-white rounded-full animate-spin"></div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
/* ✅ Toast — 1400ms افتراضي */
function showToast(message, type = 'info', duration = 1400) {
    const colors = {
        success: 'from-emerald-600 to-teal-600',
        error:   'from-red-600 to-rose-600',
        info:    'from-indigo-600 to-purple-600',
        warning: 'from-amber-500 to-orange-600',
    };
    const icons = {
        success: 'fa-check-circle',
        error:   'fa-times-circle',
        info:    'fa-info-circle',
        warning: 'fa-exclamation-triangle',
    };

    const toast = document.createElement('div');
    toast.className = `bottom-toast fixed bottom-6 left-1/2 -translate-x-1/2 z-[10000]
                       px-5 py-3.5 rounded-2xl shadow-2xl
                       text-white text-sm font-bold
                       bg-gradient-to-l ${colors[type] || colors.info}
                       flex items-center gap-2.5
                       max-w-md w-auto text-center`;
    toast.innerHTML = `
        <i class="fas ${icons[type] || icons.info} text-base shrink-0"></i>
        <span>${message}</span>
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 120);
    }, duration);
}

function podPage() {
    return {
        taskId: {{ $task->id }},
        requiresOtp: {{ in_array($type->value, ['otp', 'id_verification']) ? 'true' : 'false' }},
        requiresId: {{ $type->value === 'id_verification' ? 'true' : 'false' }},

        signatureSubmitted: false,
        photoSubmitted: false,
        otpSent: false,
        otpVerified: false,
        completing: false,
        showSuccessOverlay: false,
        sentOtpCode: '',

        signature: '',
        photoPreview: '',
        otpCode: '',

        recipientName: '',
        recipientId: '',
        recipientRelation: 'self',

        processing: {
            signature: false,
            photo: false,
            otp: false,
            verify: false,
        },

        canvas: null,
        ctx: null,
        drawing: false,
        isSignatureEmpty: true,
        signatureHistory: [],
        coords: { lat: 0, lng: 0, accuracy: 0 },
        _photoObjectUrl: null,

        get completionProgress() {
            const steps = [this.signatureSubmitted, this.photoSubmitted];
            if (this.requiresOtp) steps.push(this.otpVerified);
            const completed = steps.filter(Boolean).length;
            return Math.round((completed / steps.length) * 100);
        },

        get readyToComplete() {
            if (!this.signatureSubmitted) return false;
            if (!this.photoSubmitted) return false;
            if (this.requiresOtp && !this.otpVerified) return false;
            return true;
        },

        init() {
            this.canvas = this.$refs.signatureCanvas;
            this.resizeCanvas();
            this.ctx = this.canvas.getContext('2d');
            this.ctx.strokeStyle = '#1e293b';
            this.ctx.lineWidth = 2.5;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.coords = {
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude,
                            accuracy: Math.round(pos.coords.accuracy),
                        };
                    },
                    (err) => console.warn('GPS error:', err.message),
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }

            window.addEventListener('resize', () => {
                const data = this.signature;
                this.resizeCanvas();
                if (data) this.fromDataURL(data);
            });
        },

        resizeCanvas() {
            const rect = this.canvas.getBoundingClientRect();
            const dpr = window.devicePixelRatio || 1;
            this.canvas.width = rect.width * dpr;
            this.canvas.height = rect.height * dpr;
            this.ctx?.scale(dpr, dpr);
        },

        getPos(e) {
            const rect = this.canvas.getBoundingClientRect();
            return {
                x: (e.clientX || e.pageX) - rect.left,
                y: (e.clientY || e.pageY) - rect.top,
            };
        },

        startDraw(e) {
            if (this.signatureSubmitted) return;
            this.drawing = true;
            this.signatureHistory.push(this.signature);
            if (this.signatureHistory.length > 15) this.signatureHistory.shift();
            const pos = this.getPos(e);
            this.ctx.beginPath();
            this.ctx.moveTo(pos.x, pos.y);
            this.isSignatureEmpty = false;
        },

        draw(e) {
            if (!this.drawing || this.signatureSubmitted) return;
            const pos = this.getPos(e);
            this.ctx.lineTo(pos.x, pos.y);
            this.ctx.stroke();
        },

        stopDraw() {
            if (!this.drawing) return;
            this.drawing = false;
            this.signature = this.canvas.toDataURL('image/png');
        },

        clearSignature() {
            if (this.signatureSubmitted) return;
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            this.isSignatureEmpty = true;
            this.signature = '';
            this.signatureHistory = [];
        },

        undoSignature() {
            if (this.signatureHistory.length === 0 || this.signatureSubmitted) return;
            const data = this.signatureHistory.pop();
            this.fromDataURL(data);
        },

        fromDataURL(data) {
            const img = new Image();
            img.onload = () => {
                this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
                this.ctx.drawImage(img, 0, 0, this.canvas.width, this.canvas.height);
                this.signature = data;
                this.isSignatureEmpty = !data;
            };
            img.src = data || '';
        },

        async apiRequest(url, options = {}) {
            const res = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    ...(options.headers || {}),
                },
            });

            if (res.status === 419) throw new Error('انتهت الجلسة — يرجى إعادة تحميل الصفحة');
            if (res.status === 401 || res.status === 403) throw new Error('غير مصرح — يرجى تسجيل الدخول مجدداً');

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || `فشل الطلب (HTTP ${res.status})`);
            }
            return data;
        },

        // ✅ Signature — AJAX
        async submitSignature() {
            if (!this.signature) {
                showToast('يجب التوقيع أولاً', 'warning');
                return;
            }
            if (this.processing.signature) return;

            this.processing.signature = true;

            try {
                await this.apiRequest(`/agent/tasks/${this.taskId}/pod/signature`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        signature: this.signature,
                        lat: this.coords.lat,
                        lng: this.coords.lng,
                        accuracy: this.coords.accuracy,
                    }),
                });

                this.signatureSubmitted = true;
                showToast('تم حفظ التوقيع ✅', 'success', 1000);

            } catch (e) {
                showToast(e.message, 'error');
            } finally {
                this.processing.signature = false;
            }
        },

        // ✅ Photo — preview فوري
        async uploadPhoto(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (file.size > 5 * 1024 * 1024) {
                showToast('حجم الصورة يتجاوز 5MB', 'error');
                event.target.value = '';
                return;
            }

            if (this.processing.photo) return;

            if (this._photoObjectUrl) URL.revokeObjectURL(this._photoObjectUrl);
            this._photoObjectUrl = URL.createObjectURL(file);
            this.photoPreview = this._photoObjectUrl;

            this.processing.photo = true;

            try {
                const formData = new FormData();
                formData.append('photos[0]', file, file.name);

                await this.apiRequest(`/agent/tasks/${this.taskId}/pod/photos`, {
                    method: 'POST',
                    body: formData,
                });

                this.photoSubmitted = true;
                showToast('تم حفظ الصورة ✅', 'success', 1000);

            } catch (e) {
                showToast(e.message, 'error');
                if (this._photoObjectUrl) {
                    URL.revokeObjectURL(this._photoObjectUrl);
                    this._photoObjectUrl = null;
                }
                this.photoPreview = '';
            } finally {
                this.processing.photo = false;
                event.target.value = '';
            }
        },

        // ✅ OTP — مع عرض الرمز في التطوير
      async sendOtp() {
    if (this.processing.otp) return;

    this.processing.otp = true;

    try {
        const data = await this.apiRequest(`/agent/tasks/${this.taskId}/pod/otp/send`, {
            method: 'POST',
        });

        this.otpSent = true;

        if (data.dev_otp) {
            this.sentOtpCode = String(data.dev_otp);
            showToast(`🎯 الرمز: ${data.dev_otp}`, 'success', 4000);
            console.log('%c🎯 OTP: ' + data.dev_otp,
                'background:#fbbf24; color:#000; font-size:22px; padding:8px; font-weight:bold; border-radius:8px;');
        } else {
            // ⚠️ لم يصل الرمز — حاول مرة أخرى بعد 300ms
            console.warn('[POD] dev_otp is null — retrying...');
            showToast('جاري استرجاع الرمز...', 'info', 2000);

            // محاولة ثانية
            setTimeout(async () => {
                try {
                    const retry = await this.apiRequest(`/agent/tasks/${this.taskId}/pod/otp/debug`, {
                        method: 'GET',
                    });
                    if (retry.dev_otp) {
                        this.sentOtpCode = String(retry.dev_otp);
                        showToast(`🎯 الرمز: ${retry.dev_otp}`, 'success', 4000);
                        console.log('%c🎯 OTP (retry): ' + retry.dev_otp,
                            'background:#fbbf24; color:#000; font-size:22px; padding:8px; font-weight:bold;');
                    } else {
                        showToast('لم يُعثر على الرمز — راجع الـ log', 'error', 5000);
                    }
                } catch (e) {
                    showToast('لم يُعثر على الرمز — راجع الـ log', 'error', 5000);
                }
            }, 300);
        }

    } catch (e) {
        showToast(e.message, 'error');
    } finally {
        this.processing.otp = false;
    }
},

        async copyOtp() {
            if (!this.sentOtpCode) return;
            try {
                await navigator.clipboard.writeText(this.sentOtpCode);
                showToast('تم نسخ الرمز ✅', 'success', 1000);
            } catch (e) {
                const input = document.createElement('input');
                input.value = this.sentOtpCode;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                input.remove();
                showToast('تم نسخ الرمز ✅', 'success', 1000);
            }
        },

        fillOtp() {
            if (!this.sentOtpCode) return;
            this.otpCode = this.sentOtpCode;
            showToast('تم تعبئة الرمز', 'info', 1200);
        },

        async verifyOtp() {
            if (this.otpCode.length !== 6) {
                showToast('الرمز يجب أن يكون 6 أرقام', 'warning');
                return;
            }
            if (this.processing.verify || this.otpVerified) return;

            this.processing.verify = true;

            try {
                await this.apiRequest(`/agent/tasks/${this.taskId}/pod/otp/verify`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code: this.otpCode }),
                });

                this.otpVerified = true;
                showToast('تم التحقق ✅', 'success', 1000);

            } catch (e) {
                showToast(e.message, 'error');
                this.otpCode = '';
            } finally {
                this.processing.verify = false;
            }
        },

        // ✅ Complete POD — Success overlay ثم redirect سريع
        async completePod() {
            if (!this.readyToComplete) {
                showToast('أكمل جميع الخطوات', 'warning');
                return;
            }
            if (this.completing) return;
            if (!confirm('هل تريد تأكيد التسليم النهائي؟')) return;

            this.completing = true;

            try {
                const data = await this.apiRequest(`/agent/tasks/${this.taskId}/pod/complete`, {
                    method: 'POST',
                });

                this.showSuccessOverlay = true;

                setTimeout(() => {
                    window.location.href = data.redirect || `/agent/tasks/${this.taskId}`;
                }, 700);

            } catch (e) {
                showToast(e.message, 'error', 4000);
                this.completing = false;
            }
        },
    };
}
</script>
@endpush