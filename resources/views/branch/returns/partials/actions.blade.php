@php
    $status = $returnRequest->status;

    $paymentMethod = $returnRequest->order->payment_method ?? null;
    $refundMethod  = $returnRequest->refund_method ?? 'original';

    $isCodSameMethod = $paymentMethod === 'cash_on_delivery'
        && in_array($refundMethod, ['original', 'same', null, ''], true);

    $isCodWithTransfer = $paymentMethod === 'cash_on_delivery'
        && !$isCodSameMethod;
@endphp

{{-- ═══ Pending Review ═══ --}}
@if($status === 'pending_review')
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl border-2 border-amber-300/70 bg-gradient-to-br from-amber-50 to-orange-50 shadow-lg shadow-amber-500/10">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>

    <div class="relative p-4 sm:p-5 border-b border-amber-200/60 flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0"><i class="fas fa-exclamation-triangle text-white text-xs"></i></div>
        <h3 class="font-bold text-amber-900 text-sm sm:text-base">يحتاج قرارك</h3>
    </div>

    <div class="relative p-4 sm:p-5 space-y-4">

        {{-- Approve Form --}}
        <form action="{{ route('branch.returns.approve', $returnRequest) }}" method="POST" class="space-y-4">
            @csrf

            @if($isCodSameMethod)
                <div class="p-4 bg-sky-50 border-2 border-sky-200/60 rounded-xl flex items-start gap-3">
                    <div class="w-9 h-9 rounded-full bg-sky-100 flex items-center justify-center shrink-0"><i class="fas fa-info-circle text-sky-600 text-sm"></i></div>
                    <div class="flex-1">
                        <p class="font-bold text-sky-900 text-sm">لا توجد تكلفة شحن إرجاع</p>
                        <p class="text-[11px] text-sky-700 mt-1 leading-relaxed">
                            <strong>السبب:</strong> طلب "الدفع عند الاستلام" بنفس طريقة الاسترداد.
                            لن يتم تحويل أي مبلغ فعلياً. يُسجَّل الإرجاع في النظام فقط.
                        </p>
                        <div class="mt-2 flex items-start gap-2 text-[11px] text-sky-800 bg-white/70 p-2 rounded-lg">
                            <i class="fas fa-lightbulb text-sky-600 text-[10px] mt-0.5 shrink-0"></i>
                            <span>لتطبيق تكلفة شحن، ارفض الطلب واطلب من العميل اختيار "محفظة" أو "تحويل بنكي".</span>
                        </div>
                    </div>
                </div>
            @else
                @if($isCodWithTransfer)
                <div class="p-3 bg-emerald-50 border border-emerald-200/60 rounded-xl flex items-start gap-2">
                    <i class="fas fa-check-circle text-emerald-600 text-[10px] mt-0.5 shrink-0"></i>
                    <p class="text-[11px] text-emerald-800">
                        <strong>استرداد عبر {{ $refundMethod === 'wallet' ? 'المحفظة' : 'تحويل بنكي' }}:</strong>
                        تكلفة شحن الإرجاع ستُخصَم بشكل فعلي.
                    </p>
                </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">من يتحمل تكلفة الشحن؟</label>
                        <select name="return_shipping_paid_by" class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                            <option value="branch" @selected(($returnRequest->reason->return_shipping_paid_by ?? 'branch') === 'branch')>الفرع (أنت)</option>
                            <option value="customer" @selected(($returnRequest->reason->return_shipping_paid_by ?? '') === 'customer')>العميل</option>
                            <option value="platform" @selected(($returnRequest->reason->return_shipping_paid_by ?? '') === 'platform')>المنصة</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">تكلفة شحن الإرجاع (ر.س)</label>
                        <input type="number" name="return_shipping_cost" step="0.01" min="0"
                               value="{{ old('return_shipping_cost', $returnRequest->return_shipping_cost ?? 0) }}"
                               class="w-full min-h-[44px] px-4 py-2 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                    </div>
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">ملاحظات (اختياري)</label>
                <textarea name="notes" rows="2" placeholder="أضف ملاحظاتك للعميل..."
                          class="w-full px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none resize-none">{{ old('notes') }}</textarea>
            </div>

            <button type="submit" onclick="return confirm('هل أنت متأكد من الموافقة على طلب الإرجاع؟')"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all">
                <i class="fas fa-check text-xs"></i>
                <span>الموافقة على الإرجاع</span>
            </button>
        </form>

        {{-- Divider --}}
        <div class="relative">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-amber-200"></div></div>
            <div class="relative flex justify-center"><span class="bg-amber-50 px-3 text-xs text-slate-500 font-bold">أو</span></div>
        </div>

        {{-- Reject --}}
        <form action="{{ route('branch.returns.reject', $returnRequest) }}" method="POST" x-data="{ open: false }">
            @csrf
            <button type="button" @click="open = !open"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 border-2 border-rose-300 text-rose-700 hover:bg-rose-50 rounded-xl font-bold text-sm active:scale-95 transition-all">
                <i class="fas fa-times text-xs"></i>
                <span>رفض الطلب</span>
            </button>

            <div x-show="open" x-cloak x-transition class="mt-3 space-y-3">
                <textarea name="reason" rows="3" required placeholder="اذكر سبب الرفض (مطلوب)..."
                          class="w-full px-4 py-3 bg-white border-2 border-rose-200 rounded-xl text-sm focus:border-rose-400 outline-none resize-none"></textarea>
                <button type="submit" onclick="return confirm('هل أنت متأكد من رفض الطلب؟')"
                        class="w-full min-h-[44px] px-4 py-2.5 bg-gradient-to-l from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-bold text-sm rounded-xl shadow-md active:scale-95 transition-all">
                    تأكيد الرفض
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ═══ Awaiting Return ═══ --}}
@if($status === 'awaiting_return')
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl border-2 border-sky-200/70 bg-gradient-to-br from-sky-50 to-blue-50 shadow-sm">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-sky-200/30 rounded-full blur-2xl"></div>
    <div class="relative p-4 sm:p-5 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0"><i class="fas fa-clock text-white text-sm"></i></div>
        <div class="flex-1">
            <p class="font-bold text-sky-900 text-sm">بانتظار شحن العميل للمنتج</p>
            <p class="text-[11px] text-sky-700 mt-1">وافقت على الطلب — العميل الآن يجب أن يشحن المنتج إليك.</p>
            @if($returnRequest->customer_return_deadline)
            <p class="text-[10px] text-sky-600 mt-2 font-bold tabular-nums"><i class="fas fa-calendar text-[9px]"></i> المهلة: {{ $returnRequest->customer_return_deadline->locale('ar')->translatedFormat('d M Y') }}</p>
            @endif

            @if(($returnRequest->return_shipping_cost ?? 0) > 0)
            <div class="mt-3 p-2.5 bg-white/70 border border-sky-200/50 rounded-lg text-[11px] text-sky-800 font-bold flex items-center gap-2">
                <i class="fas fa-coins text-sky-600 text-[10px]"></i>
                <span>تكلفة الشحن: {{ number_format($returnRequest->return_shipping_cost, 2) }} ر.س ({{ $returnRequest->return_shipping_paid_by === 'branch' ? 'الفرع' : ($returnRequest->return_shipping_paid_by === 'customer' ? 'العميل' : 'المنصة') }})</span>
            </div>
            @elseif($isCodSameMethod)
            <div class="mt-3 p-2.5 bg-white/70 border border-sky-200/50 rounded-lg text-[11px] text-sky-800 font-bold flex items-center gap-2">
                <i class="fas fa-check text-sky-600 text-[10px]"></i>
                <span>لا توجد تكلفة شحن إرجاع (دفع عند الاستلام)</span>
            </div>
            @endif
        </div>
    </div>
</div>
@endif

{{-- ═══ Item Shipped Back ═══ --}}
@if($status === 'item_shipped_back')
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl border-2 border-indigo-200/70 bg-gradient-to-br from-indigo-50 to-purple-50 shadow-sm">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-indigo-200/30 rounded-full blur-2xl"></div>
    <div class="relative p-4 sm:p-5 flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0"><i class="fas fa-truck text-white text-sm"></i></div>
        <div class="flex-1">
            <p class="font-bold text-indigo-900 text-sm">العميل شحن المنتج</p>
            <p class="text-[11px] text-indigo-700 mt-1">بمجرد وصول المنتج إليك، اضغط على "تأكيد الاستلام".</p>

            <form action="{{ route('branch.returns.receive', $returnRequest) }}" method="POST" class="mt-4">
                @csrf
                <button type="submit" onclick="return confirm('هل استلمت المنتج فعلاً؟')"
                        class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                    <i class="fas fa-check text-xs"></i>
                    <span>تأكيد الاستلام</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endif

{{-- ═══ Inspection Form ═══ --}}
@if(in_array($returnRequest->status, ['item_received', 'inspecting']))
<div x-data="inspectionForm()"
     class="relative overflow-hidden rounded-2xl md:rounded-3xl border-2 border-indigo-300/70 bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50 shadow-lg shadow-indigo-500/10">

    {{-- Header --}}
    <div class="relative p-4 sm:p-5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center shrink-0"><i class="fas fa-shield-alt text-white text-sm"></i></div>
                <div>
                    <h3 class="font-bold text-base">فحص المنتج المُرجَع</h3>
                    <p class="text-[11px] text-white/80 mt-0.5">افحص المنتج وحدد حالته قبل اتخاذ القرار</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/20 backdrop-blur-sm rounded-full text-[10px] font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-300 animate-pulse"></span>
                <span>يتطلب قرارك</span>
            </span>
        </div>
    </div>

    <form x-ref="inspectionForm" action="{{ route('branch.returns.inspect', $returnRequest) }}" method="POST" class="relative p-4 sm:p-5 space-y-5">
        @csrf

        {{-- Condition --}}
        <div>
            <label class="block text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-clipboard-check text-indigo-600 text-xs"></i> حالة المنتج عند الفحص <span class="text-rose-500">*</span></label>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">

                <label class="relative cursor-pointer group">
                    <input type="radio" name="product_condition" value="good" x-model="condition" class="peer sr-only" checked>
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:shadow-lg peer-checked:shadow-emerald-500/20 hover:border-emerald-300">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-emerald-100 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform"><i class="fas fa-check-circle text-emerald-600 text-lg"></i></div>
                            <p class="font-bold text-slate-900 text-sm">سليم</p>
                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">يُعاد للمخزون</p>
                        </div>
                    </div>
                </label>

                <label class="relative cursor-pointer group">
                    <input type="radio" name="product_condition" value="damaged" x-model="condition" class="peer sr-only">
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:shadow-lg peer-checked:shadow-amber-500/20 hover:border-amber-300">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-amber-100 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform"><i class="fas fa-exclamation-triangle text-amber-600 text-lg"></i></div>
                            <p class="font-bold text-slate-900 text-sm">تالف</p>
                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">لا يُعاد للمخزون</p>
                        </div>
                    </div>
                </label>

                <label class="relative cursor-pointer group">
                    <input type="radio" name="product_condition" value="defective" x-model="condition" class="peer sr-only">
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white peer-checked:border-rose-500 peer-checked:bg-rose-50 peer-checked:shadow-lg peer-checked:shadow-rose-500/20 hover:border-rose-300">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-rose-100 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform"><i class="fas fa-times-circle text-rose-600 text-lg"></i></div>
                            <p class="font-bold text-slate-900 text-sm">معيب</p>
                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">لا يُعاد للمخزون</p>
                        </div>
                    </div>
                </label>
            </div>

            <div x-show="condition === 'good'" x-transition class="mt-3 p-3 bg-emerald-50 border border-emerald-200/60 rounded-xl flex items-start gap-2">
                <i class="fas fa-check-circle text-emerald-600 text-[10px] mt-0.5 shrink-0"></i>
                <p class="text-[11px] text-emerald-800"><strong>المنتج سليم:</strong> سيُعاد إلى المخزون تلقائياً بعد القبول.</p>
            </div>
            <div x-show="condition === 'damaged' || condition === 'defective'" x-transition class="mt-3 p-3 bg-amber-50 border border-amber-200/60 rounded-xl flex items-start gap-2">
                <i class="fas fa-exclamation-triangle text-amber-600 text-[10px] mt-0.5 shrink-0"></i>
                <p class="text-[11px] text-amber-800"><strong>تنبيه:</strong> المنتج لن يُعاد للمخزون، وسيُسجَّل كـ <strong>تالف</strong>.</p>
            </div>
        </div>

        {{-- Decision --}}
        <div>
            <label class="block text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-gavel text-indigo-600 text-xs"></i> قرار الفحص <span class="text-rose-500">*</span></label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">

                <label class="relative cursor-pointer group">
                    <input type="radio" name="approve" value="1" x-model="decision" class="peer sr-only" checked>
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:shadow-lg hover:border-emerald-300">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition"><i class="fas fa-check text-emerald-600"></i></div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-sm">قبول المنتج</p>
                                <p class="text-[10px] text-slate-600 mt-0.5" x-text="approveHintText"></p>
                            </div>
                        </div>
                    </div>
                </label>

                <label class="relative cursor-pointer group">
                    <input type="radio" name="approve" value="0" x-model="decision" class="peer sr-only">
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white peer-checked:border-rose-500 peer-checked:bg-rose-50 peer-checked:shadow-lg hover:border-rose-300">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-rose-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition"><i class="fas fa-times text-rose-600"></i></div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-sm">رفض المنتج</p>
                                <p class="text-[10px] text-slate-600 mt-0.5">يُبلَّغ العميل بالرفض</p>
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        {{-- Notes --}}
        <div>
            <label for="inspection_note" class="block text-sm font-bold text-slate-800 mb-2 flex items-center gap-2">
                <i class="fas fa-comment text-indigo-600 text-xs"></i>
                <span>ملاحظات الفحص</span>
                <span class="text-[10px] text-slate-500 font-normal" x-text="decision === '0' ? '(يُنصح بإضافة سبب الرفض)' : '(اختياري)'"></span>
            </label>
            <textarea name="note" id="inspection_note" rows="3" x-model="notes"
                      placeholder="اكتب ملاحظاتك حول حالة المنتج، تفاصيل العيوب إن وُجدت..."
                      class="w-full px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:ring-4 focus:ring-indigo-50 outline-none resize-none transition-all"></textarea>
            <p class="text-[10px] text-slate-500 mt-1.5 font-bold"><i class="fas fa-info-circle text-sky-500 text-[9px]"></i> ستظهر هذه الملاحظات للعميل والإدارة</p>
        </div>

        {{-- Summary --}}
        <div x-show="decision && condition" x-transition
             :class="decision === '1' ? 'bg-emerald-50 border-emerald-200/70' : 'bg-rose-50 border-rose-200/70'"
             class="rounded-xl p-3.5 border-2">
            <div class="flex items-start gap-3">
                <div :class="decision === '1' ? 'bg-emerald-100' : 'bg-rose-100'" class="w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                    <template x-if="decision === '1'"><i class="fas fa-check text-emerald-600 text-xs"></i></template>
                    <template x-if="decision === '0'"><i class="fas fa-times text-rose-600 text-xs"></i></template>
                </div>
                <div class="flex-1">
                    <p :class="decision === '1' ? 'text-emerald-800' : 'text-rose-800'" class="font-bold text-sm" x-text="decision === '1' ? 'سيتم قبول المنتج' : 'سيتم رفض المنتج'"></p>
                    <p :class="decision === '1' ? 'text-emerald-700' : 'text-rose-700'" class="text-[11px] mt-1" x-text="summaryText"></p>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse sm:flex-row gap-2.5 pt-3 border-t border-slate-200">
            <button type="button" onclick="history.back()"
                    class="inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-2.5 border-2 border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl font-bold text-sm active:scale-95 transition-all">
                <i class="fas fa-arrow-right text-xs"></i>
                <span>رجوع</span>
            </button>

            <button type="button" @click="submitInspection" :disabled="submitting"
                    :class="decision === '1'
                        ? 'from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-emerald-500/30'
                        : 'from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 shadow-rose-500/30'"
                    class="flex-1 inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l text-white font-bold text-sm rounded-xl shadow-lg active:scale-[0.98] transition-all disabled:opacity-60 disabled:cursor-not-allowed">
                <i x-show="submitting" class="fas fa-spinner fa-spin text-xs"></i>
                <i x-show="!submitting" class="fas fa-check text-xs"></i>
                <span x-text="submitting ? 'جارٍ الحفظ...' : 'تأكيد الفحص'"></span>
            </button>
        </div>
    </form>
</div>

<script>
function inspectionForm() {
    return {
        condition: 'good',
        decision: '1',
        notes: '',
        submitting: false,

        get approveHintText() {
            const conditions = {
                'good': 'سيُعاد للمخزون + استرداد للعميل',
                'damaged': 'لن يُعاد للمخزون + استرداد للعميل',
                'defective': 'لن يُعاد للمخزون + استرداد للعميل',
            };
            return conditions[this.condition] || 'استرداد للعميل';
        },

        get summaryText() {
            if (!this.decision || !this.condition) return '';

            if (this.decision === '1') {
                const conditionLabels = { 'good': 'سليم', 'damaged': 'تالف', 'defective': 'معيب' };
                const stockActions = { 'good': 'سيُعاد للمخزون تلقائياً', 'damaged': 'لن يُعاد للمخزون', 'defective': 'لن يُعاد للمخزون' };
                return `حالة المنتج: ${conditionLabels[this.condition]} — ${stockActions[this.condition]}. سيُحوَّل المبلغ للعميل.`;
            }
            return 'سيُبلَّغ العميل بالرفض مع سبب من ملاحظاتك. لن تُحوَّل أي مبالغ.';
        },

        submitInspection() {
            if (this.submitting) return;

            const messages = {
                '1': this.condition === 'good'
                    ? 'هل أنت متأكد من قبول المنتج؟\n\nسيُعاد للمخزون وسيُسترد المبلغ للعميل.'
                    : `هل أنت متأكد من قبول المنتج (${this.condition === 'damaged' ? 'تالف' : 'معيب'})؟\n\nلن يُعاد للمخزون، لكن سيُسترد المبلغ للعميل.`,
                '0': 'هل أنت متأكد من رفض المنتج؟\n\nسيُبلَّغ العميل بالرفض ولن يُسترد أي مبلغ.',
            };

            if (!confirm(messages[this.decision])) return;

            this.submitting = true;
            this.$refs.inspectionForm.submit();
        },
    };
}
</script>
@endif