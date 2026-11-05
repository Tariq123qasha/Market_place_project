@extends('layouts.public')

@section('title', 'تتبع الطلب ' . $task->task_number)

@push('styles')
{{-- ✅ إصلاح حرج: كلاسات علامات الخريطة كانت مفقودة --}}
<style>
    .customer-marker-icon {
        width: 40px; height: 40px;
        background: linear-gradient(135deg, #10b981, #059669);
        border: 3px solid #ffffff;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        color: #ffffff; font-size: 16px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
    }
    .warehouse-marker-icon {
        width: 36px; height: 36px;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        border: 3px solid #ffffff;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        color: #ffffff; font-size: 14px;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
    }
    .agent-marker-pulse {
        position: relative;
        width: 50px; height: 50px;
        display: flex; align-items: center; justify-content: center;
    }
    .agent-marker-pulse::before {
        content: '';
        position: absolute; inset: 0;
        border-radius: 50%;
        background: rgba(99, 102, 241, 0.35);
        animation: agentPulse 2s ease-out infinite;
    }
    .agent-icon {
        position: relative;
        width: 40px; height: 40px;
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        border: 3px solid #ffffff;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        color: #ffffff; font-size: 16px;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.5);
        z-index: 1;
    }
    @keyframes agentPulse {
        0%   { transform: scale(0.9); opacity: 0.9; }
        100% { transform: scale(2);   opacity: 0; }
    }

    /* Leaflet overrides */
    .leaflet-container { font-family: inherit !important; }
    .leaflet-control-attribution {
        font-size: 9px !important;
        background: rgba(255, 255, 255, 0.75) !important;
        padding: 1px 6px !important;
    }
    .leaflet-control-zoom a {
        color: #1e293b !important;
        font-weight: bold !important;
    }

    @media (prefers-reduced-motion: reduce) {
        .agent-marker-pulse::before { animation: none !important; }
    }
</style>
@endpush

@section('content')
<div x-data="deliveryTracker()"
     x-init="init({{ json_encode($live) }}, '{{ $token }}')"
     x-cloak
     class="bg-slate-50/70 min-h-screen">

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- Header — Bento Dark Hero --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <header class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/20">
        <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.03]"
             style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative max-w-3xl mx-auto px-3 sm:px-5 md:px-6 py-5 sm:py-6">

            {{-- Top Bar --}}
            <div class="flex items-center justify-between gap-2 mb-5">
                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-1.5 min-h-[40px] px-2 -ms-2 rounded-lg text-white/80 hover:text-white hover:bg-white/10 transition-colors">
                    <i class="fas fa-chevron-right text-[10px] rtl:rotate-180"></i>
                    <span class="text-[11px] sm:text-xs font-bold">الرئيسية</span>
                </a>

                <div class="flex items-center gap-1.5">
                    <button @click="share()"
                            aria-label="مشاركة"
                            class="group w-11 h-11 rounded-xl bg-white/10 hover:bg-white/20 ring-1 ring-white/15 text-white flex items-center justify-center active:scale-95 transition-all">
                        <i class="fas fa-share-alt text-sm group-hover:scale-110 transition-transform"></i>
                    </button>
                    <button @click="refresh(true)"
                            :disabled="refreshing"
                            aria-label="تحديث"
                            class="group w-11 h-11 rounded-xl bg-white/10 hover:bg-white/20 ring-1 ring-white/15 text-white flex items-center justify-center active:scale-95 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas text-sm"
                           :class="refreshing ? 'fa-spinner fa-spin' : 'fa-sync-alt group-hover:rotate-180 transition-transform duration-500'"></i>
                    </button>
                </div>
            </div>

            {{-- Center --}}
            <div class="text-center">

                {{-- Live badge --}}
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-white/10 backdrop-blur-md ring-1 ring-white/20 rounded-full mb-4">
                    <span class="relative flex w-2 h-2">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full w-2 h-2 bg-emerald-400"></span>
                    </span>
                    <span class="text-[10px] sm:text-[11px] font-bold tracking-wider text-white">تتبع مباشر</span>
                </div>

                {{-- Title --}}
                <h1 class="text-xl sm:text-2xl md:text-3xl font-black text-white tracking-tight mb-1.5">
                    طلبك في الطريق إليك
                </h1>

                {{-- Task number --}}
                <p class="inline-flex items-center gap-1 text-[11px] sm:text-xs font-mono font-bold text-indigo-200 bg-white/5 px-2.5 py-1 rounded-lg ring-1 ring-white/10 tabular-nums">
                    <i class="fas fa-hashtag text-[9px]"></i>
                    {{ $task->task_number }}
                </p>
            </div>
        </div>
    </header>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- Main Content --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <main class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 -mt-5 pb-24 space-y-4 sm:space-y-5 relative z-10">

        {{-- ═══ Live Map ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl shadow-xl shadow-slate-500/5 border border-slate-200/70 overflow-hidden">
            <div class="relative">
                <div id="delivery-map" style="height: 380px; z-index: 1;"></div>

                {{-- Overlay: Status Badge --}}
                <div class="absolute top-3 start-3 z-[400] pointer-events-none">
                    <div class="bg-white/95 backdrop-blur-md border border-slate-200/50 rounded-xl shadow-lg px-3 py-2 flex items-center gap-2">
                        <span class="relative flex w-2 h-2">
                            <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                            <span class="relative inline-flex rounded-full w-2 h-2 bg-emerald-500"></span>
                        </span>
                        <span class="text-[11px] sm:text-xs font-bold text-slate-800"
                              x-text="data.task?.status_label || '—'"></span>
                    </div>
                </div>

                {{-- Overlay: Refresh Info --}}
                <div class="absolute top-3 end-3 z-[400] pointer-events-none">
                    <div class="bg-white/95 backdrop-blur-md border border-slate-200/50 rounded-full shadow-lg px-2.5 py-1">
                        <p class="text-[10px] text-slate-500 font-bold">
                            آخر تحديث: <span class="font-bold text-slate-800 tabular-nums" x-text="lastUpdateText"></span>
                        </p>
                    </div>
                </div>

                {{-- Overlay: No Agent --}}
                <div x-show="!data.available"
                     class="absolute inset-0 z-[500] bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-4">
                    <div class="bg-white rounded-2xl p-5 sm:p-6 max-w-xs w-full text-center shadow-2xl border border-slate-200/70">
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30 flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-clock text-xl text-white animate-pulse"></i>
                        </div>
                        <p class="font-bold text-slate-900 text-sm mb-1" x-text="data.message || 'جاري التحميل...'"></p>
                        <p class="text-[11px] text-slate-500 flex items-center justify-center gap-1.5">
                            <i class="fas fa-sync-alt text-[9px] text-indigo-500"></i>
                            سيتم التحديث تلقائياً
                        </p>
                    </div>
                </div>
            </div>

            {{-- ═══ Route Info Strip ═══ --}}
            <div x-show="data.available" class="border-t border-slate-100 grid grid-cols-2">
                <div class="p-3.5 sm:p-4 text-center border-e border-slate-100">
                    <p class="text-[10px] sm:text-[11px] font-bold text-slate-500 mb-1 flex items-center justify-center gap-1">
                        <i class="far fa-clock text-[9px]"></i>
                        الوقت المتوقع
                    </p>
                    <p class="text-xl sm:text-2xl font-black text-indigo-600 tabular-nums">
                        <span x-text="etaText"></span>
                    </p>
                </div>
                <div class="p-3.5 sm:p-4 text-center">
                    <p class="text-[10px] sm:text-[11px] font-bold text-slate-500 mb-1 flex items-center justify-center gap-1">
                        <i class="fas fa-route text-[9px]"></i>
                        المسافة المتبقية
                    </p>
                    <p class="text-xl sm:text-2xl font-black text-indigo-600 tabular-nums">
                        <span x-text="distanceText"></span>
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══ Timeline / Progress ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl shadow-lg shadow-slate-500/5 border border-slate-200/70 p-4 sm:p-5 md:p-6">
            <div class="flex items-center gap-2.5 mb-5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-route text-white text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                    مراحل الطلب
                </h2>
            </div>

            <div class="relative">
                {{-- Line Background --}}
                <div class="absolute top-4 bottom-4 start-4 w-0.5 bg-slate-200 rounded-full"></div>

                {{-- Line Progress --}}
                <div class="absolute top-4 start-4 w-0.5 bg-gradient-to-b from-indigo-600 to-emerald-500 rounded-full transition-all duration-500"
                     :style="`height: calc(${progress}% - 16px)`"></div>

                {{-- Steps --}}
                <div class="space-y-4 sm:space-y-5 relative">
                    <template x-for="(step, index) in steps" :key="index">
                        <div class="flex items-start gap-3 sm:gap-4">
                            <div class="relative z-10 shrink-0">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center transition-all duration-300 border-2"
                                     :class="step.done
                                        ? 'bg-gradient-to-br from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/30 border-transparent'
                                        : 'bg-white border-slate-300 text-slate-400'">
                                    <i class="fas text-[11px]" :class="step.done ? 'fa-check' : step.icon"></i>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0 pt-1">
                                <p class="font-bold text-xs sm:text-sm truncate"
                                   :class="step.done ? 'text-slate-900' : 'text-slate-400'"
                                   x-text="step.label"></p>
                                <p x-show="step.hint"
                                   class="text-[10px] sm:text-[11px] mt-0.5 truncate"
                                   :class="step.done ? 'text-slate-500' : 'text-slate-300'"
                                   x-text="step.hint"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- ═══ Agent Card ═══ --}}
        <div x-show="data.agent" x-transition
             class="bg-white rounded-2xl md:rounded-3xl shadow-lg shadow-slate-500/5 border border-slate-200/70 p-4 sm:p-5 md:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-motorcycle text-white text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                    مندوب التوصيل
                </h2>
            </div>

            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-5">
                <div class="relative shrink-0">
                    <img :src="data.agent?.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(data.agent?.name || 'م') + '&background=6366f1&color=fff'"
                         :alt="data.agent?.name"
                         class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover ring-4 ring-indigo-100">
                    <span class="absolute -bottom-1 -end-1 w-5 h-5 bg-emerald-500 rounded-full ring-2 ring-white flex items-center justify-center">
                        <span class="absolute inset-0 rounded-full bg-emerald-400 animate-ping opacity-75"></span>
                        <span class="relative w-2 h-2 rounded-full bg-white"></span>
                    </span>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="font-black text-slate-900 text-sm sm:text-base truncate" x-text="data.agent?.full_name"></p>
                    <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 border border-amber-100 rounded-full">
                            <i class="fas fa-star text-amber-500 text-[9px]"></i>
                            <span class="text-[10px] sm:text-[11px] font-bold text-amber-700 tabular-nums" x-text="data.agent?.rating || '—'"></span>
                        </span>
                        <span class="text-slate-300 text-[10px]">·</span>
                        <span class="text-[10px] sm:text-[11px] text-slate-500 font-medium" x-text="'(' + (data.agent?.rating_count || 0) + ' تقييم)'"></span>
                    </div>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 font-mono tabular-nums" dir="ltr" x-text="data.agent?.phone_display"></p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                <a :href="'tel:' + (data.agent?.phone_full || '')"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[48px] px-4 py-3
                          bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700
                          text-white font-bold text-xs sm:text-sm rounded-xl
                          shadow-md shadow-indigo-500/30 hover:shadow-lg
                          active:scale-95 transition-all duration-200">
                    <i class="fas fa-phone text-sm group-hover:scale-110 transition-transform"></i>
                    <span>اتصال</span>
                </a>

                <a :href="'https://wa.me/' + (data.agent?.whatsapp || data.agent?.phone_full || '').replace(/\D/g, '')"
                   target="_blank"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[48px] px-4 py-3
                          bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700
                          text-white font-bold text-xs sm:text-sm rounded-xl
                          shadow-md shadow-emerald-500/30 hover:shadow-lg
                          active:scale-95 transition-all duration-200">
                    <i class="fab fa-whatsapp text-base group-hover:scale-110 transition-transform"></i>
                    <span>واتساب</span>
                </a>
            </div>
        </div>

        {{-- ═══ Destination Info ═══ --}}
        <div x-show="data.destination"
             class="bg-white rounded-2xl md:rounded-3xl shadow-lg shadow-slate-500/5 border border-slate-200/70 p-4 sm:p-5 md:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-map-marker-alt text-white text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                    عنوان التسليم
                </h2>
            </div>

            <div class="flex items-start gap-3">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-50 to-emerald-100 ring-1 ring-emerald-200/50 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-home text-emerald-600"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-slate-900 text-sm truncate" x-text="data.destination?.city || '—'"></p>
                    <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 leading-relaxed">
                        <span x-text="data.destination?.district"></span>
                        <span x-show="data.destination?.street" x-text="' · ' + data.destination?.street"></span>
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══ Footer Note ═══ --}}
        <p class="text-center text-[10px] sm:text-xs text-slate-400 pt-2 flex items-center justify-center gap-1.5">
            <i class="fas fa-shield-alt text-emerald-500 text-[10px]"></i>
            <span class="font-medium">يتم تحديث الموقع تلقائياً كل 30 ثانية</span>
        </p>
    </main>

    {{-- ═══ Toast ═══ --}}
    <div x-show="toast.show"
         x-transition
         x-cloak
         class="fixed bottom-6 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 z-[9999] px-3">
        <div class="px-4 sm:px-5 py-3 rounded-xl shadow-2xl text-white text-xs sm:text-sm font-bold flex items-center gap-2"
             :class="toast.type === 'error'
                ? 'bg-gradient-to-l from-rose-600 to-red-600 shadow-rose-500/30'
                : 'bg-gradient-to-l from-emerald-600 to-teal-600 shadow-emerald-500/30'">
            <i class="fas text-xs"
               :class="toast.type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'"></i>
            <span x-text="toast.message"></span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function deliveryTracker() {
    return {
        // ═══ State ═══
        data: {},
        token: '',
        refreshing: false,
        lastUpdate: null,
        pollTimer: null,
        pollInterval: 30000, // 30 ثانية

        toast: { show: false, message: '', type: 'success' },

        // ═══ Map ═══
        map: null,
        agentMarker: null,
        customerMarker: null,
        warehouseMarker: null,
        routeLine: null,
        hasFitBounds: false,

        // ═══ Init ═══
        init(initialData, token) {
            this.data = initialData;
            this.token = token;
            this.lastUpdate = new Date();

            this.$nextTick(() => {
                this.initMap();
                this.startPolling();
                this.setupVisibilityHandler();
            });
        },

        // ═══ Map Init ═══
        initMap() {
            if (typeof L === 'undefined') {
                setTimeout(() => this.initMap(), 200);
                return;
            }

            const container = document.getElementById('delivery-map');
            if (!container) return;

            // Default center (Sanaa)
            const defaultLat = this.data.destination?.lat || this.data.location?.lat || 15.3694;
            const defaultLng = this.data.destination?.lng || this.data.location?.lng || 44.1910;

            this.map = L.map('delivery-map', {
                center: [defaultLat, defaultLng],
                zoom: 13,
                zoomControl: true,
                attributionControl: false,
            });

            // Tiles — Carto مع المفتاح
            L.tileLayer(
                'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png?key=cb1_4c1t_1_358f77d724594dc4f8529302',
                {
                    maxZoom: 20,
                    subdomains: 'abcd',
                    crossOrigin: true,
                    attribution: '© OpenStreetMap © CARTO',
                }
            ).addTo(this.map);

            // Attribution (small)
            L.control.attribution({ position: 'bottomleft', prefix: false })
                .addAttribution('© OSM')
                .addTo(this.map);

            // Markers
            this.updateMarkers(true);

            // Force render
            setTimeout(() => this.map?.invalidateSize(), 300);
        },

        // ═══ Markers Management ═══
        updateMarkers(fitBounds = false) {
            if (!this.map) return;

            const d = this.data;

            // ═══ Customer Marker (Destination) ═══
            if (d.destination?.lat && d.destination?.lng) {
                const customerIcon = L.divIcon({
                    className: '',
                    html: '<div class="customer-marker-icon"><i class="fas fa-home"></i></div>',
                    iconSize: [40, 40],
                    iconAnchor: [20, 20],
                });

                if (!this.customerMarker) {
                    this.customerMarker = L.marker(
                        [d.destination.lat, d.destination.lng],
                        { icon: customerIcon, title: 'موقع التسليم' }
                    ).addTo(this.map);
                } else {
                    this.customerMarker.setLatLng([d.destination.lat, d.destination.lng]);
                }
            }

            // ═══ Warehouse Marker (Origin) ═══
            if (d.origin?.lat && d.origin?.lng) {
                const warehouseIcon = L.divIcon({
                    className: '',
                    html: '<div class="warehouse-marker-icon"><i class="fas fa-warehouse"></i></div>',
                    iconSize: [36, 36],
                    iconAnchor: [18, 18],
                });

                if (!this.warehouseMarker) {
                    this.warehouseMarker = L.marker(
                        [d.origin.lat, d.origin.lng],
                        { icon: warehouseIcon, title: d.origin.name || 'المستودع' }
                    ).addTo(this.map);
                } else {
                    this.warehouseMarker.setLatLng([d.origin.lat, d.origin.lng]);
                }
            }

            // ═══ Agent Marker ═══
            if (d.available && d.location?.lat && d.location?.lng) {
                const agentIcon = L.divIcon({
                    className: '',
                    html: '<div class="agent-marker-pulse"><div class="agent-icon"><i class="fas fa-motorcycle"></i></div></div>',
                    iconSize: [50, 50],
                    iconAnchor: [25, 25],
                });

                if (!this.agentMarker) {
                    this.agentMarker = L.marker(
                        [d.location.lat, d.location.lng],
                        { icon: agentIcon, title: 'المندوب' }
                    ).addTo(this.map);
                } else {
                    // Smooth move
                    this.agentMarker.setLatLng([d.location.lat, d.location.lng]);
                }

                // ═══ Route Line (dashed) ═══
                if (d.destination?.lat && d.destination?.lng) {
                    const lineCoords = [
                        [d.location.lat, d.location.lng],
                        [d.destination.lat, d.destination.lng],
                    ];

                    if (!this.routeLine) {
                        this.routeLine = L.polyline(lineCoords, {
                            color: '#4f46e5',
                            weight: 3,
                            dashArray: '8, 8',
                            opacity: 0.7,
                        }).addTo(this.map);
                    } else {
                        this.routeLine.setLatLngs(lineCoords);
                    }
                }
            }

            // ═══ Fit Bounds on first load ═══
            if (fitBounds && !this.hasFitBounds) {
                const bounds = [];
                if (d.location?.lat)    bounds.push([d.location.lat, d.location.lng]);
                if (d.destination?.lat) bounds.push([d.destination.lat, d.destination.lng]);
                if (d.origin?.lat)      bounds.push([d.origin.lat, d.origin.lng]);

                if (bounds.length >= 2) {
                    this.map.fitBounds(bounds, { padding: [50, 50] });
                    this.hasFitBounds = true;
                } else if (bounds.length === 1) {
                    this.map.setView(bounds[0], 15);
                    this.hasFitBounds = true;
                }
            }
        },

        // ═══ Polling ═══
        startPolling() {
            this.stopPolling();
            this.pollTimer = setInterval(() => this.refresh(), this.pollInterval);
        },

        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        setupVisibilityHandler() {
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.stopPolling();
                } else {
                    this.refresh();
                    this.startPolling();
                }
            });
        },

        async refresh(showSpinner = false) {
            if (this.refreshing) return;

            this.refreshing = true;

            try {
                const res = await fetch(`/track/delivery/${this.token}/live`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!res.ok) throw new Error('HTTP ' + res.status);

                const json = await res.json();

                if (!json.success) throw new Error(json.error || 'Invalid response');

                this.data = json.data;
                this.lastUpdate = new Date();
                this.updateMarkers();

                // ✅ Stop polling if completed
                if (this.data.completed || this.data.task?.is_terminal) {
                    this.stopPolling();
                }
            } catch (err) {
                console.error('[Tracker] Refresh failed:', err);

                if (showSpinner) {
                    this.showToast('تعذر التحديث. حاول مرة أخرى.', 'error');
                }
            } finally {
                this.refreshing = false;
            }
        },

        // ═══ Share ═══
        async share() {
            const url = window.location.href;

            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'تتبع الطلب',
                        text: 'تتبع طلبك مباشرة',
                        url: url,
                    });
                    return;
                } catch (err) {
                    // المستخدم أغلق نافذة المشاركة
                    if (err.name !== 'AbortError') console.error(err);
                }
            }

            // Fallback: copy to clipboard
            try {
                await navigator.clipboard.writeText(url);
                this.showToast('✅ تم نسخ الرابط');
            } catch {
                this.showToast('تعذر النسخ', 'error');
            }
        },

        // ═══ Computed ═══
        get etaText() {
            const mins = this.data.route?.eta_minutes;
            if (mins === null || mins === undefined) return '—';
            if (mins < 1) return 'أقل من دقيقة';
            if (mins < 60) return `${mins} دقيقة`;
            const hours = Math.floor(mins / 60);
            const rem = mins % 60;
            return rem > 0 ? `${hours}س ${rem}د` : `${hours} ساعة`;
        },

        get distanceText() {
            const km = this.data.route?.distance_km;
            if (km === null || km === undefined) return '—';
            if (km < 1) {
                const m = Math.round(km * 1000);
                return `${m} م`;
            }
            return `${km.toFixed(1)} كم`;
        },

        get lastUpdateText() {
            if (!this.lastUpdate) return 'الآن';
            const secs = Math.floor((Date.now() - this.lastUpdate.getTime()) / 1000);
            if (secs < 10) return 'الآن';
            if (secs < 60) return `منذ ${secs} ث`;
            const mins = Math.floor(secs / 60);
            return `منذ ${mins} د`;
        },

        get progress() {
            const statusMap = {
                'pending_assignment': 5,
                'offered_to_agent':   10,
                'assigned':           15,
                'accepted':           25,
                'heading_to_warehouse': 35,
                'at_warehouse':       45,
                'picked_up':          55,
                'heading_to_customer': 70,
                'arrived_at_customer': 85,
                'delivered':          100,
            };
            return statusMap[this.data.task?.status] ?? 5;
        },

        get steps() {
            const status = this.data.task?.status || '';
            const order = ['accepted', 'picked_up', 'heading_to_customer', 'delivered'];
            const currentIdx = order.indexOf(status);

            const stepDefs = [
                { key: 'accepted',            label: 'تم قبول الطلب',      icon: 'fa-check',    hint: 'المندوب في طريقه للمستودع' },
                { key: 'picked_up',           label: 'تم استلام الشحنة',   icon: 'fa-box',      hint: 'المندوب يحمل طلبك' },
                { key: 'heading_to_customer', label: 'في الطريق إليك',     icon: 'fa-motorcycle', hint: 'المندوب قادم' },
                { key: 'delivered',           label: 'تم التسليم',          icon: 'fa-flag-checkered', hint: '' },
            ];

            return stepDefs.map((s, i) => ({
                ...s,
                done: i <= currentIdx,
            }));
        },

        // ═══ Toast ═══
        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => this.toast.show = false, 3000);
        },
    };
}
</script>
@endpush