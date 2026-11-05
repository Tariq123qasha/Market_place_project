@extends('layouts.agent')

@section('title', 'الورديات')
@section('page-title', 'الورديات')

@section('content')
<div x-data="shiftPage()" x-init="init()" class="space-y-4 sm:space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Current Shift Card --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @if($agent->in_shift && $currentShift)
        @php
            $checkIn = $currentShift->check_in_at;
            $elapsedMinutes = $checkIn ? abs((int) $checkIn->diffInMinutes(now())) : 0;
            $maxMinutes = max(1, (int) $maxShiftHours * 60);
            $progress = min(100, round(($elapsedMinutes / $maxMinutes) * 100));
            $workedHours = $checkIn ? floor($elapsedMinutes / 60) : 0;
            $isOnBreak = $agent->workload?->value === 'break';
        @endphp

        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-2.5 h-2.5 bg-emerald-400 rounded-full animate-pulse ring-4 ring-emerald-400/30"></span>
                            <span class="text-[11px] text-indigo-200 font-bold">
                                {{ $isOnBreak ? 'في استراحة' : 'وردية نشطة' }}
                            </span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-white mb-1 tabular-nums">
                            {{ $currentShift->planned_start }} — {{ $currentShift->planned_end }}
                        </h2>
                        <p class="text-[11px] sm:text-xs text-indigo-200 flex items-center gap-1.5 flex-wrap">
                            <i class="fas fa-clock text-[10px]"></i>
                            <span>بدأت {{ $checkIn?->diffForHumans() ?? '—' }}</span>
                            <span class="text-indigo-400">·</span>
                            <span>مضى {{ $workedHours }} من {{ $maxShiftHours }} ساعة</span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button @click="toggleBreak()" :disabled="loading"
                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-white/10 hover:bg-white/20 active:scale-95 text-white ring-1 ring-white/20 backdrop-blur-sm font-bold text-xs rounded-xl transition-all disabled:opacity-50">
                            <i class="fas text-[11px]" :class="$isOnBreak ? 'fa-play' : 'fa-coffee'"></i>
                            <span>{{ $isOnBreak ? 'إنهاء' : 'استراحة' }}</span>
                        </button>
                        <button @click="endShift()" :disabled="loading"
                                class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-rose-500 hover:bg-rose-600 active:scale-95 text-white font-bold text-xs rounded-xl shadow-lg shadow-rose-500/30 transition-all disabled:opacity-50">
                            <i class="fas fa-stop text-[11px]"></i>
                            <span>إنهاء الوردية</span>
                        </button>
                    </div>
                </div>

                {{-- Progress --}}
                <div class="bg-white/10 rounded-full h-2 overflow-hidden mb-1.5">
                    <div class="h-2 bg-gradient-to-l from-emerald-400 to-emerald-500 rounded-full transition-all duration-500 shadow-sm"
                         style="width: {{ $progress }}%"></div>
                </div>
                <p class="text-[10px] text-indigo-300 font-bold tabular-nums">
                    {{ $progress }}% من الحد الأقصى ({{ $maxShiftHours }} ساعات)
                </p>
            </div>
        </div>
    @else
        {{-- No Active Shift --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 shadow-xl p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-slate-500/10 rounded-full blur-3xl"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-2.5 h-2.5 bg-slate-400 rounded-full"></span>
                        <span class="text-[11px] text-slate-300 font-bold">غير مسجل</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-white mb-1">لم تبدأ ورديتك بعد</h2>
                    <p class="text-[11px] sm:text-xs text-slate-300 flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-[10px]"></i>
                        <span>ابدأ الوردية لتلقي المهام تلقائياً</span>
                    </p>
                </div>

                <button @click="startShift()" :disabled="loading"
                        class="shrink-0 inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 bg-white hover:bg-slate-50 active:scale-95 text-slate-900 font-bold text-sm rounded-xl shadow-lg transition-all disabled:opacity-50">
                    <i class="fas fa-play text-xs"></i>
                    <span x-text="loading ? 'جاري التحقق...' : 'بدء الوردية'"></span>
                </button>
            </div>

            <div class="relative p-3 bg-white/5 backdrop-blur-sm ring-1 ring-white/10 rounded-xl text-[11px] text-slate-200 flex items-start gap-2">
                <i class="fas fa-clock text-slate-400 mt-0.5 text-[10px]"></i>
                <span class="leading-relaxed">
                    الوردية الافتراضية: <strong class="text-white">{{ $defaultShiftHours }} ساعات</strong> ·
                    الحد الأقصى: <strong class="text-white">{{ $maxShiftHours }} ساعات</strong> ·
                    استراحة: <strong class="text-white">{{ $breakMinutes }} دقيقة</strong>
                </span>
            </div>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Today Stats --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                    <i class="fas fa-check-double text-white text-[10px]"></i>
                </div>
                <p class="text-[11px] text-slate-500 font-bold">توصيلات اليوم</p>
            </div>
            <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ $agent->today_completed ?? 0 }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                    <i class="fas fa-clock text-white text-[10px]"></i>
                </div>
                <p class="text-[11px] text-slate-500 font-bold">ساعات العمل</p>
            </div>
            <p class="text-2xl font-bold text-slate-900 tabular-nums">
                {{ $currentShift?->worked_hours ?? 0 }}
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                    <i class="fas fa-mug-hot text-white text-[10px]"></i>
                </div>
                <p class="text-[11px] text-slate-500 font-bold">دقيقة استراحة</p>
            </div>
            <p class="text-2xl font-bold text-slate-900 tabular-nums">
                {{ $currentShift?->break_minutes ?? 0 }}
            </p>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Upcoming Shifts --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-calendar-alt text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">الورديات القادمة</h3>
            </div>
            <span class="text-[11px] text-slate-500 font-bold tabular-nums">{{ $upcomingShifts->count() }} وردية</span>
        </div>

        @if($upcomingShifts->isEmpty())
            <div class="p-8 sm:p-12 text-center">
                <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                    <i class="fas fa-calendar text-slate-400 text-2xl"></i>
                </div>
                <p class="text-slate-700 font-bold text-sm">لا توجد ورديات مبرمجة</p>
                <p class="text-slate-500 text-[11px] mt-1">ستظهر وردياتك هنا عند برمجتها</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($upcomingShifts as $shift)
                    @php
                        $iconMap = [
                            'MORNING' => ['bg-gradient-to-br from-amber-500 to-orange-500 text-white', 'fa-sun'],
                            'EVENING' => ['bg-gradient-to-br from-indigo-500 to-purple-600 text-white', 'fa-cloud-sun'],
                            'NIGHT'   => ['bg-gradient-to-br from-violet-500 to-purple-700 text-white', 'fa-moon'],
                        ];
                        [$iconBg, $iconFa] = $iconMap[$shift->shift_code] ?? ['bg-slate-100 text-slate-500', 'fa-clock'];
                    @endphp
                    <div class="p-4 sm:px-5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-md {{ $iconBg }}">
                                <i class="fas {{ $iconFa }}"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-slate-900 truncate">
                                    {{ $shift->shift_date->translatedFormat('l j F') }}
                                </p>
                                <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums font-mono">
                                    {{ $shift->planned_start }} — {{ $shift->planned_end }}
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0">
                            @if($shift->shift_date->isToday())
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    اليوم
                                </span>
                            @elseif($shift->shift_date->isTomorrow())
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-100 text-sky-700 rounded-full text-[10px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                    غداً
                                </span>
                            @else
                                <span class="text-[11px] text-slate-500 font-bold">{{ $shift->shift_date->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Shift History --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-history text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">سجل الورديات</h3>
            </div>
            <span class="text-[11px] text-slate-500 font-bold tabular-nums">آخر {{ $history->count() }}</span>
        </div>

        @if($history->isEmpty())
            <div class="p-8 sm:p-12 text-center">
                <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                    <i class="fas fa-history text-slate-400 text-2xl"></i>
                </div>
                <p class="text-slate-700 font-bold text-sm">لا يوجد سجل بعد</p>
            </div>
        @else
            {{-- Desktop Table --}}
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الوقت</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الساعات</th>
                            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($history as $shift)
                            @php
                                $statusConfig = match($shift->status) {
                                    'completed' => ['bg-emerald-100 text-emerald-700 ring-emerald-200/50',  'fa-check',  'مكتملة'],
                                    'absent'    => ['bg-rose-100 text-rose-700 ring-rose-200/50',            'fa-times',  'غياب'],
                                    'cancelled' => ['bg-slate-100 text-slate-600 ring-slate-200/50',         'fa-ban',    'ملغاة'],
                                    'active'    => ['bg-sky-100 text-sky-700 ring-sky-200/50',               'fa-circle', 'نشطة'],
                                    'scheduled' => ['bg-indigo-100 text-indigo-700 ring-indigo-200/50',      'fa-clock',  'مبرمجة'],
                                    default     => ['bg-slate-100 text-slate-600 ring-slate-200/50',         'fa-circle', $shift->status],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 text-[11px] text-slate-700 font-bold tabular-nums">
                                    {{ $shift->shift_date->format('Y-m-d') }}
                                </td>
                                <td class="px-4 py-3 text-[11px] text-slate-500 font-mono">
                                    {{ $shift->planned_start }} — {{ $shift->planned_end }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-bold text-slate-900 tabular-nums">{{ $shift->worked_hours }}</span>
                                    <span class="text-[10px] text-slate-500 ms-1">ساعة</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1 {{ $statusConfig[0] }}">
                                        <i class="fas {{ $statusConfig[1] }} text-[8px]"></i>
                                        <span>{{ $statusConfig[2] }}</span>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="sm:hidden divide-y divide-slate-100">
                @foreach($history as $shift)
                    @php
                        $statusConfig = match($shift->status) {
                            'completed' => ['bg-emerald-100 text-emerald-700',  'fa-check',  'مكتملة'],
                            'absent'    => ['bg-rose-100 text-rose-700',        'fa-times',  'غياب'],
                            'cancelled' => ['bg-slate-100 text-slate-600',      'fa-ban',    'ملغاة'],
                            'active'    => ['bg-sky-100 text-sky-700',          'fa-circle', 'نشطة'],
                            'scheduled' => ['bg-indigo-100 text-indigo-700',    'fa-clock',  'مبرمجة'],
                            default     => ['bg-slate-100 text-slate-600',      'fa-circle', $shift->status],
                        };
                    @endphp
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $shift->shift_date->format('Y-m-d') }}</p>
                                <p class="text-[10px] text-slate-500 font-mono mt-0.5">{{ $shift->planned_start }} — {{ $shift->planned_end }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $statusConfig[0] }}">
                                <i class="fas {{ $statusConfig[1] }} text-[8px]"></i>
                                <span>{{ $statusConfig[2] }}</span>
                            </span>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5 flex justify-between items-center text-xs">
                            <span class="text-slate-500">ساعات العمل</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $shift->worked_hours }} ساعة</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function shiftPage() {
    return {
        loading: false,

        init() {
            // لا شيء حالياً
        },

        async getLocation() {
            const tryGet = (opts) => new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, opts);
            });

            try {
                return await tryGet({
                    enableHighAccuracy: false,
                    timeout: 15000,
                    maximumAge: 60000,
                });
            } catch (firstError) {
                console.warn('[GPS] First attempt failed:', firstError.code);
                return await tryGet({
                    enableHighAccuracy: true,
                    timeout: 25000,
                    maximumAge: 0,
                });
            }
        },

        gpsErrorMessage(err) {
            switch (err?.code) {
                case 1: return '❌ رُفض إذن الموقع. افتح 🔒 في شريط العنوان → Site settings → Location → Allow';
                case 2: return '❌ خدمات الموقع معطّلة. فعّلها من إعدادات الجوال';
                case 3: return '⏱️ انتهت المدة. اقترب من نافذة أو اخرج للخارج';
                default: return 'تعذر الحصول على موقعك';
            }
        },

        async postWithLocation(url, successMsg, failIsWarning = false) {
            if (!navigator.geolocation) {
                toastr.error('المتصفح لا يدعم GPS');
                return;
            }

            this.loading = true;
            Alpine.store('app')?.start();

            try {
                const pos = await this.getLocation();

                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (response.ok) {
                    toastr.success(successMsg);
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    const show = failIsWarning ? toastr.warning : toastr.error;
                    show.call(toastr, data.message || 'حدث خطأ');
                }
            } catch (err) {
                toastr.error(this.gpsErrorMessage(err), 'GPS', { timeOut: 10000 });
                console.error('[GPS]', {
                    code: err?.code,
                    message: err?.message,
                    isSecure: window.isSecureContext,
                });
            } finally {
                this.loading = false;
                Alpine.store('app')?.stop();
            }
        },

        startShift() {
            return this.postWithLocation(
                '{{ route('agent.shifts.check-in') }}',
                'تم بدء الوردية ✅'
            );
        },

        endShift() {
            if (!confirm('هل تريد إنهاء الوردية؟')) return;
            return this.postWithLocation(
                '{{ route('agent.shifts.check-out') }}',
                'تم إنهاء الوردية. شكراً لك 🌟',
                true
            );
        },

        async toggleBreak() {
            if (this.loading) return;
            this.loading = true;

            try {
                const r = await fetch('{{ route('agent.shifts.break') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                });

                if (r.ok) {
                    toastr.success('تم');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    toastr.error('حدث خطأ');
                }
            } catch (e) {
                toastr.error('خطأ في الاتصال');
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endpush