@props(['name' => 'signature', 'required' => true])

<div x-data="signaturePad()" x-init="init()" class="space-y-3">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Canvas Area --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative bg-white border-2 border-dashed border-slate-300 rounded-2xl overflow-hidden transition-colors hover:border-indigo-400 focus-within:border-indigo-500 shadow-sm">

        <canvas x-ref="canvas"
                class="w-full touch-none block cursor-crosshair"
                style="height: 200px;"
                @mousedown="startDraw($event)"
                @mousemove="draw($event)"
                @mouseup="stopDraw"
                @mouseleave="stopDraw"
                @touchstart.prevent="startDraw($event.touches[0])"
                @touchmove.prevent="draw($event.touches[0])"
                @touchend="stopDraw"></canvas>

        {{-- Empty State Overlay --}}
        <div x-show="isEmpty"
             class="absolute inset-0 flex items-center justify-center pointer-events-none transition-opacity"
             x-transition.opacity>
            <div class="text-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-pen-fancy text-2xl text-slate-400"></i>
                </div>
                <p class="text-sm font-bold text-slate-500">وقّع هنا</p>
                <p class="text-[10px] text-slate-400 mt-1">استخدم الماوس أو إصبعك</p>
            </div>
        </div>
    </div>

    {{-- Hidden Input --}}
    <input type="hidden"
           :name="'{{ $name }}'"
           :value="signatureData"
           x-ref="input"
           @if($required) data-required="1" @endif>

    {{-- Actions --}}
    <div class="flex gap-2">
        <button type="button"
                @click="clear()"
                :disabled="isEmpty"
                class="flex-1 inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed text-slate-700 text-sm font-bold rounded-xl transition-all">
            <i class="fas fa-eraser text-xs"></i>
            <span>مسح</span>
        </button>
        <button type="button"
                @click="undo()"
                :disabled="history.length === 0"
                class="flex-1 inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed text-slate-700 text-sm font-bold rounded-xl transition-all">
            <i class="fas fa-undo text-xs"></i>
            <span>تراجع</span>
        </button>
    </div>

    {{-- Status Indicator --}}
    <div class="flex items-center gap-2 text-[11px] font-bold">
        <template x-if="isEmpty">
            <span class="inline-flex items-center gap-1.5 text-amber-600">
                <i class="fas fa-circle text-[6px]"></i>
                <span>لم يتم التوقيع بعد</span>
            </span>
        </template>
        <template x-if="!isEmpty">
            <span class="inline-flex items-center gap-1.5 text-emerald-600">
                <i class="fas fa-check-circle text-[10px]"></i>
                <span>تم التوقيع بنجاح</span>
            </span>
        </template>
    </div>
</div>

@once
@push('scripts')
<script>
function signaturePad() {
    return {
        canvas: null,
        ctx: null,
        drawing: false,
        isEmpty: true,
        signatureData: '',
        history: [],
        devicePixelRatio: Math.min(window.devicePixelRatio || 1, 3),

        init() {
            this.canvas = this.$refs.canvas;

            // ✅ FIX: إنشاء ctx قبل resize حتى يُطبَّق scale بشكل صحيح
            this.ctx = this.canvas.getContext('2d');
            this.ctx.strokeStyle = '#1e293b';
            this.ctx.lineWidth = 2.5;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';

            // الآن resize يجد ctx جاهزاً ويُطبّق scale
            this.resize();

            window.addEventListener('resize', () => {
                const data = this.signatureData;
                this.resize();
                if (data) this.fromDataURL(data);
            });
        },

        resize() {
            const rect = this.canvas.getBoundingClientRect();
            this.canvas.width = rect.width * this.devicePixelRatio;
            this.canvas.height = rect.height * this.devicePixelRatio;

            // إعادة تعيين الإعدادات لأن تغيير الحجم يُصفّرها
            this.ctx.strokeStyle = '#1e293b';
            this.ctx.lineWidth = 2.5;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';

            this.ctx.scale(this.devicePixelRatio, this.devicePixelRatio);
        },

        getPos(e) {
            const rect = this.canvas.getBoundingClientRect();
            return {
                x: (e.clientX ?? e.pageX) - rect.left,
                y: (e.clientY ?? e.pageY) - rect.top,
            };
        },

        startDraw(e) {
            this.drawing = true;
            this.history.push(this.signatureData);
            if (this.history.length > 10) this.history.shift();

            const pos = this.getPos(e);
            this.ctx.beginPath();
            this.ctx.moveTo(pos.x, pos.y);
            this.isEmpty = false;
        },

        draw(e) {
            if (!this.drawing) return;
            const pos = this.getPos(e);
            this.ctx.lineTo(pos.x, pos.y);
            this.ctx.stroke();
        },

        stopDraw() {
            if (!this.drawing) return;
            this.drawing = false;
            this.signatureData = this.canvas.toDataURL('image/png');
        },

        clear() {
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            this.isEmpty = true;
            this.signatureData = '';
            this.history = [];
        },

        undo() {
            if (this.history.length === 0) return;
            const data = this.history.pop();

            if (data) {
                this.fromDataURL(data);
            } else {
                this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
                this.signatureData = '';
                this.isEmpty = true;
            }
        },

        fromDataURL(data) {
            if (!data) {
                this.clear();
                return;
            }
            const img = new Image();
            img.onload = () => {
                this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
                this.ctx.drawImage(img, 0, 0, this.canvas.width, this.canvas.height);
                this.signatureData = data;
                this.isEmpty = false;
            };
            img.src = data;
        },
    };
}
</script>
@endpush
@endonce