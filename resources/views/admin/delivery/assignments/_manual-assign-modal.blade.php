{{-- resources/views/admin/delivery/assignments/_manual-assign-modal.blade.php --}}

<div
    x-show="showManual"
    x-cloak
    x-transition.opacity
    @keydown.escape.window="closeManual()"
    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
    style="display: none;"
>
    {{-- Overlay --}}
    <div
        class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
        @click="closeManual()"
    ></div>{{-- Modal --}}
<div
    x-transition.scale.origin.center
    @click.stop
    class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-visible shadow-2xl border border-slate-200/50"
    role="dialog"
    aria-modal="true"
    aria-labelledby="manualAssignTitle"
>

    {{-- Header --}}
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 rounded-t-2xl md:rounded-t-3xl">

        <div class="absolute -top-16 -end-16 w-40 h-40 bg-indigo-500/20 rounded-full blur-3xl"></div>

        <div class="relative flex items-center gap-3">

            <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                <i class="fas fa-hand-pointer text-white"></i>
            </div>

            <div class="flex-1 min-w-0">
                <h3
                    id="manualAssignTitle"
                    class="font-bold text-white text-base"
                >
                    إسناد يدوي
                </h3>

                <p class="text-[11px] text-indigo-200 mt-0.5">
                    المهمة:
                    <span
                        x-text="manualTaskNumber"
                        class="font-mono font-bold"
                    ></span>
                </p>
            </div>

            <button
                type="button"
                @click="closeManual()"
                :disabled="manualAssigning"
                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors disabled:opacity-50"
                aria-label="إغلاق النافذة"
            >
                <i class="fas fa-times text-sm"></i>
            </button>

        </div>
    </div>

    {{-- Form --}}
    <form
        @submit.prevent="manualAssignSubmit()"
        class="p-5 space-y-4 overflow-visible"
    >

        @csrf

    <div class="relative z-[120]">
    <label class="block text-sm font-bold text-slate-700 mb-2">
        اختر المندوب
    </label>

    <x-smart-select
        name="manual_agent_id"
        :items="$manualAgents"
        placeholder="ابحث عن المندوب بالاسم..."
        empty-label="لا يوجد مندوبون متاحون"
    />

    <template x-if="manualAgentError">
        <p class="text-xs text-rose-600 mt-2"
           x-text="manualAgentError"></p>
    </template>
</div>

        {{-- Information --}}
        <div class="bg-sky-50 border border-sky-200/60 rounded-xl p-3 text-[11px] text-sky-800 flex items-start gap-2">

            <i class="fas fa-info-circle text-sky-500 mt-0.5 flex-shrink-0"></i>

            <span>
                سيتم إسناد المهمة فوراً إلى المندوب المحدد،
                وسيصل إليه إشعار بالمهمة.
            </span>

        </div>

        {{-- Selected Agent Warning --}}
        <div
            x-show="!selectedAgent"
            class="bg-amber-50 border border-amber-200 rounded-xl p-3 flex items-start gap-2"
        >
            <i class="fas fa-exclamation-circle text-amber-500 mt-0.5"></i>

            <p class="text-[11px] text-amber-800">
                يجب اختيار مندوب قبل تأكيد الإسناد.
            </p>
        </div>

        {{-- Buttons --}}
        <div class="flex gap-3 pt-3 border-t border-slate-100">

            {{-- Confirm --}}
            <button
                type="submit"
                :disabled="!selectedAgent || manualAssigning"
                class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:shadow-none flex items-center justify-center gap-2"
            >

                <template x-if="manualAssigning">
                    <div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                </template>

                <template x-if="!manualAssigning">
                    <i class="fas fa-check text-xs"></i>
                </template>

                <span
                    x-text="manualAssigning ? 'جاري الإسناد...' : 'تأكيد الإسناد'"
                ></span>

            </button>

            {{-- Cancel --}}
            <button
                type="button"
                @click="closeManual()"
                :disabled="manualAssigning"
                class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold rounded-xl active:scale-95 transition-all disabled:opacity-50"
            >
                إلغاء
            </button>

        </div>

    </form>

</div>

</div>