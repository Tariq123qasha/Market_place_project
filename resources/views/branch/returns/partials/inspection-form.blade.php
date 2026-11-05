{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Inspection Form --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if(in_array($returnRequest->status, ['item_received', 'inspecting']))
<div x-data="inspectionForm()"
     class="relative overflow-hidden rounded-2xl md:rounded-3xl border-2 border-indigo-300/70 bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50 shadow-lg shadow-indigo-500/10">

    {{-- ═══ Header ═══ --}}
    <div class="relative p-4 sm:p-5 bg-gradient-to-l from-indigo-600 via-purple-600 to-pink-600 text-white">
        <div class="absolute -top-16 -end-16 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
        <div class="relative flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-white/20 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center shrink-0">
                    <i class="fas fa-shield-alt text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-base sm:text-lg">فحص المنتج المُرجَع</h3>
                    <p class="text-[11px] text-white/80 mt-0.5">افحص المنتج وحدد حالته قبل اتخاذ القرار النهائي</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/20 backdrop-blur-sm ring-1 ring-white/20 rounded-full text-[10px] font-bold shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-300 animate-pulse"></span>
                <span>يتطلب قرارك</span>
            </span>
        </div>
    </div>

    {{-- ═══ Form ═══ --}}
    <form x-ref="inspectionForm"
          action="{{ route('branch.returns.inspect', $returnRequest) }}"
          method="POST"
          class="relative p-4 sm:p-5 space-y-5">

        @csrf

        {{-- ═══ 1) Product Condition ═══ --}}
        <div>
            <label class="block text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fas fa-clipboard-check text-indigo-600 text-xs"></i>
                <span>حالة المنتج عند الفحص</span>
                <span class="text-rose-500">*</span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">

                {{-- Good --}}
                <label class="relative cursor-pointer group">
                    <input type="radio" name="product_condition" value="good"
                           x-model="condition" class="peer sr-only" checked>
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white
                                peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:shadow-lg peer-checked:shadow-emerald-500/20
                                hover:border-emerald-300">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-emerald-100 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                            </div>
                            <p class="font-bold text-slate-900 text-sm">سليم</p>
                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">يُعاد للمخزون</p>
                        </div>
                    </div>
                </label>

                {{-- Damaged --}}
                <label class="relative cursor-pointer group">
                    <input type="radio" name="product_condition" value="damaged"
                           x-model="condition" class="peer sr-only">
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white
                                peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:shadow-lg peer-checked:shadow-amber-500/20
                                hover:border-amber-300">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-amber-100 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                <i class="fas fa-exclamation-triangle text-amber-600 text-lg"></i>
                            </div>
                            <p class="font-bold text-slate-900 text-sm">تالف</p>
                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">لا يُعاد للمخزون</p>
                        </div>
                    </div>
                </label>

                {{-- Defective --}}
                <label class="relative cursor-pointer group">
                    <input type="radio" name="product_condition" value="defective"
                           x-model="condition" class="peer sr-only">
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white
                                peer-checked:border-rose-500 peer-checked:bg-rose-50 peer-checked:shadow-lg peer-checked:shadow-rose-500/20
                                hover:border-rose-300">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-xl bg-rose-100 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                <i class="fas fa-times-circle text-rose-600 text-lg"></i>
                            </div>
                            <p class="font-bold text-slate-900 text-sm">معيب</p>
                            <p class="text-[10px] text-slate-500 font-bold mt-0.5">لا يُعاد للمخزون</p>
                        </div>
                    </div>
                </label>
            </div>

            {{-- Info --}}
            <div x-show="condition === 'good'" x-transition class="mt-3 p-3 bg-emerald-50 border border-emerald-200/60 rounded-xl flex items-start gap-2">
                <i class="fas fa-check-circle text-emerald-600 text-[10px] mt-0.5 shrink-0"></i>
                <p class="text-[11px] text-emerald-800"><strong>المنتج سليم:</strong> سيُعاد إلى المخزون تلقائياً بعد القبول.</p>
            </div>

            <div x-show="condition === 'damaged' || condition === 'defective'" x-transition class="mt-3 p-3 bg-amber-50 border border-amber-200/60 rounded-xl flex items-start gap-2">
                <i class="fas fa-exclamation-triangle text-amber-600 text-[10px] mt-0.5 shrink-0"></i>
                <p class="text-[11px] text-amber-800"><strong>تنبيه:</strong> المنتج لن يُعاد للمخزون، وسيُسجَّل كـ <strong>تالف</strong>.</p>
            </div>
        </div>

        {{-- ═══ 2) Decision ═══ --}}
        <div>
            <label class="block text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fas fa-gavel text-indigo-600 text-xs"></i>
                <span>قرار الفحص</span>
                <span class="text-rose-500">*</span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                {{-- Approve --}}
                <label class="relative cursor-pointer group">
                    <input type="radio" name="approve" value="1" x-model="decision" class="peer sr-only" checked>
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white
                                peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:shadow-lg peer-checked:shadow-emerald-500/20
                                hover:border-emerald-300">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <i class="fas fa-check text-emerald-600"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-sm">قبول المنتج</p>
                                <p class="text-[10px] text-slate-600 mt-0.5" x-text="approveHintText"></p>
                            </div>
                        </div>
                    </div>
                </label>

                {{-- Reject --}}
                <label class="relative cursor-pointer group">
                    <input type="radio" name="approve" value="0" x-model="decision" class="peer sr-only">
                    <div class="p-4 border-2 border-slate-200 rounded-xl transition bg-white
                                peer-checked:border-rose-500 peer-checked:bg-rose-50 peer-checked:shadow-lg peer-checked:shadow-rose-500/20
                                hover:border-rose-300">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-rose-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                                <i class="fas fa-times text-rose-600"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-sm">رفض المنتج</p>
                                <p class="text-[10px] text-slate-600 mt-0.5">يُبلَّغ العميل بالرفض</p>
                            </div>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        {{-- ═══ 3) Notes ═══ --}}
        <div>
            <label for="inspection_note" class="block text-sm font-bold text-slate-800 mb-2 flex items-center gap-2 flex-wrap">
                <i class="fas fa-comment text-indigo-600 text-xs"></i>
                <span>ملاحظات الفحص</span>
                <span class="text-[10px] text-slate-500 font-normal" x-text="decision === '0' ? '(يُنصح بإضافة سبب الرفض)' : '(اختياري)'"></span>
            </label>
            <textarea name="note" id="inspection_note" rows="3" x-model="notes"
                      placeholder="اكتب ملاحظاتك حول حالة المنتج، تفاصيل العيوب إن وُجدت..."
                      class="w-full px-4 py-3 bg-white border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:ring-4 focus:ring-indigo-50 outline-none resize-none transition-all"></textarea>
            <p class="text-[10px] text-slate-500 mt-1.5 font-bold flex items-center gap-1">
                <i class="fas fa-info-circle text-sky-500 text-[9px]"></i>
                <span>ستظهر هذه الملاحظات للعميل والإدارة</span>
            </p>
        </div>

        {{-- ═══ 4) Summary ═══ --}}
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
                    <p :class="decision === '1' ? 'text-emerald-700' : 'text-rose-700'" class="text-[11px] mt-1 leading-relaxed" x-text="summaryText"></p>
                </div>
            </div>
        </div>

        {{-- ═══ 5) Actions ═══ --}}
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