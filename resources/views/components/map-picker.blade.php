{{-- resources/views/components/map-picker.blade.php --}}

@props([
    'lat'           => null,
    'lng'           => null,
    'zoom'          => 13,
    'height'        => '380px',
    'nameLat'       => 'latitude',
    'nameLng'       => 'longitude',
    'nameCountry'   => 'country_code',
    'country'       => null,
    'cityField'     => 'city',
    'districtField' => 'district',
    'streetField'   => 'street',
])

@php
    /* ═══════════════════════════════════════════════════════════
       القيم الافتراضية
    ═══════════════════════════════════════════════════════════ */
    $initialLat     = $lat ?? config('maps.default_center.lat', 24.7136);
    $initialLng     = $lng ?? config('maps.default_center.lng', 46.6753);
    $initialZoom    = $zoom ?? config('maps.default_center.zoom', 12);
    $initialCountry = strtoupper($country ?? config('maps.default_country', 'SA'));

    /* ─── Map ID آمن ─── */
    $mapId = 'map-picker-' . str_replace('.', '', uniqid('', true));

    /* ─── height آمن (منع القيم غير الصالحة) ─── */
    $safeHeight = is_string($height) && preg_match('/^\d+(px|rem|vh|%)$/', trim($height))
        ? trim($height)
        : '380px';
@endphp

{{-- ═══════════════════════════════════════════════════════════════
     Leaflet Assets (تُحمَّل مرة واحدة فقط)
═══════════════════════════════════════════════════════════════ --}}
@once
    @push('head')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
              crossorigin=""/>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
                crossorigin=""></script>
    @endpush
@endonce

<div x-data="mapPickerComponent({
        initialLat: {{ (float) $initialLat }},
        initialLng: {{ (float) $initialLng }},
        zoom: {{ (int) $initialZoom }},
        mapId: '{{ $mapId }}',
        initialCountry: '{{ $initialCountry }}',
        countryField: '{{ $nameCountry }}',
        cityField: '{{ $cityField }}',
        districtField: '{{ $districtField }}',
        streetField: '{{ $streetField }}',
    })"
    x-init="init()"
    x-cloak
    class="space-y-3 sm:space-y-4">

    {{-- ═══════════════════════════════════════════════════════════════
         1. الخريطة
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="relative rounded-2xl overflow-hidden
                border-2 border-slate-200 hover:border-slate-300
                shadow-sm
                transition-all duration-200">

        <div id="{{ $mapId }}" style="height: {{ $safeHeight }}; z-index: 1;"></div>

        {{-- شارة "انقر لتحديد الموقع" (top-start) --}}
        <div class="absolute top-2 sm:top-3 start-2 sm:start-3 z-[400]
                    inline-flex items-center gap-1.5
                    px-2.5 sm:px-3 py-1 sm:py-1.5
                    bg-white/95 backdrop-blur-sm
                    border border-slate-200/70
                    rounded-lg shadow-md
                    pointer-events-none">
            <i class="fas fa-hand-pointer text-indigo-500 text-[10px] sm:text-xs"></i>
            <p class="text-[10px] sm:text-xs font-bold text-slate-700 hidden xs:inline">
                انقر لتحديد الموقع
            </p>
        </div>

        {{-- شارة الدولة (top-end) --}}
        <div class="absolute top-2 sm:top-3 end-2 sm:end-3 z-[400]
                    inline-flex items-center gap-1.5
                    px-2.5 sm:px-3 py-1 sm:py-1.5
                    bg-gradient-to-br from-indigo-600 to-purple-600
                    text-white
                    rounded-lg shadow-md shadow-indigo-500/30
                    pointer-events-none">
            <i class="fas fa-flag text-[10px] sm:text-xs"></i>
            <span class="text-[10px] sm:text-xs font-bold" x-text="countryName"></span>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         2. Loading State
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="loading"
         x-transition.opacity
         x-cloak
         class="relative overflow-hidden rounded-xl
                bg-gradient-to-l from-blue-50 to-indigo-50
                border border-blue-200/60
                p-3 sm:p-3.5">
        <div class="absolute -top-6 -end-6 w-24 h-24 bg-blue-200/30 rounded-full blur-2xl"></div>
        <div class="relative flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg
                        bg-gradient-to-br from-blue-500 to-indigo-600
                        shadow-md shadow-blue-500/30
                        flex items-center justify-center shrink-0">
                <i class="fas fa-spinner fa-spin text-white text-xs"></i>
            </div>
            <span class="text-[11px] sm:text-xs font-bold text-blue-900"
                  x-text="loadingMessage"></span>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         3. Error State
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="error"
         x-transition.opacity
         x-cloak
         class="relative overflow-hidden rounded-xl
                bg-gradient-to-l from-rose-50 to-red-50
                border border-rose-200/60
                p-3 sm:p-3.5">
        <div class="absolute -top-6 -end-6 w-24 h-24 bg-rose-200/30 rounded-full blur-2xl"></div>
        <div class="relative flex items-start gap-2.5">
            <div class="w-8 h-8 rounded-lg
                        bg-gradient-to-br from-rose-500 to-red-600
                        shadow-md shadow-rose-500/30
                        flex items-center justify-center shrink-0">
                <i class="fas fa-exclamation-triangle text-white text-xs"></i>
            </div>
            <span class="flex-1 text-[11px] sm:text-xs font-bold text-rose-900 pt-1.5"
                  x-text="error"></span>
            <button type="button"
                    @click="error = null"
                    title="إغلاق"
                    aria-label="إغلاق"
                    class="shrink-0 w-8 h-8 rounded-lg
                           hover:bg-rose-100
                           text-rose-600 hover:text-rose-700
                           flex items-center justify-center
                           active:scale-95
                           transition-all duration-200">
                <i class="fas fa-times text-xs
                          group-hover:rotate-90 transition-transform duration-300"></i>
            </button>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         4. Success State
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="successMessage"
         x-transition.opacity
         x-cloak
         class="relative overflow-hidden rounded-xl
                bg-gradient-to-l from-emerald-50 to-teal-50
                border border-emerald-200/60
                p-3 sm:p-3.5">
        <div class="absolute -top-6 -end-6 w-24 h-24 bg-emerald-200/30 rounded-full blur-2xl"></div>
        <div class="relative flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg
                        bg-gradient-to-br from-emerald-500 to-teal-600
                        shadow-md shadow-emerald-500/30
                        flex items-center justify-center shrink-0">
                <i class="fas fa-check text-white text-xs"></i>
            </div>
            <span class="flex-1 text-[11px] sm:text-xs font-bold text-emerald-900"
                  x-text="successMessage"></span>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         5. Action Buttons
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-3">

        {{-- Use My Location --}}
        <button type="button"
                @click="useMyLocation()"
                :disabled="loading"
                class="group inline-flex items-center justify-center gap-2
                       min-h-[44px]
                       px-3 py-2.5
                       bg-indigo-50 hover:bg-indigo-100
                       border border-indigo-100 hover:border-indigo-200
                       text-indigo-700
                       font-bold text-[11px] sm:text-xs
                       rounded-xl
                       active:scale-95
                       disabled:opacity-50 disabled:cursor-not-allowed
                       transition-all duration-200">
            <i class="fas fa-crosshairs text-xs
                      group-hover:scale-110 transition-transform duration-300"></i>
            <span>موقعي الحالي</span>
        </button>

        {{-- Search by Address --}}
        <button type="button"
                @click="geocodeFromFields()"
                :disabled="loading"
                class="group inline-flex items-center justify-center gap-2
                       min-h-[44px]
                       px-3 py-2.5
                       bg-emerald-50 hover:bg-emerald-100
                       border border-emerald-100 hover:border-emerald-200
                       text-emerald-700
                       font-bold text-[11px] sm:text-xs
                       rounded-xl
                       active:scale-95
                       disabled:opacity-50 disabled:cursor-not-allowed
                       transition-all duration-200">
            <i class="fas fa-search text-xs
                      group-hover:scale-110 transition-transform duration-300"></i>
            <span>ابحث بالعنوان</span>
        </button>

        {{-- Reset Fields --}}
        <button type="button"
                @click="resetFieldEdits()"
                :disabled="loading"
                class="group inline-flex items-center justify-center gap-2
                       min-h-[44px]
                       px-3 py-2.5
                       bg-amber-50 hover:bg-amber-100
                       border border-amber-100 hover:border-amber-200
                       text-amber-700
                       font-bold text-[11px] sm:text-xs
                       rounded-xl
                       active:scale-95
                       disabled:opacity-50 disabled:cursor-not-allowed
                       transition-all duration-200">
            <i class="fas fa-undo text-xs
                      group-hover:rotate-[-90deg] transition-transform duration-300"></i>
            <span>إعادة تعيين</span>
        </button>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         6. Coordinates Display
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-2 gap-2 sm:gap-3">

        {{-- Latitude --}}
        <div class="flex items-center justify-between gap-2
                    p-2.5 sm:p-3
                    bg-slate-50
                    border border-slate-200/70
                    rounded-xl">
            <div class="flex items-center gap-1.5 min-w-0">
                <i class="fas fa-arrows-alt-v text-indigo-500 text-[10px] shrink-0"></i>
                <span class="text-[10px] sm:text-xs text-slate-500 font-bold truncate">
                    خط العرض
                </span>
            </div>
            <span class="font-mono font-bold text-[10px] sm:text-xs text-slate-900 tabular-nums shrink-0"
                  dir="ltr"
                  x-text="latitude.toFixed(6)"></span>
        </div>

        {{-- Longitude --}}
        <div class="flex items-center justify-between gap-2
                    p-2.5 sm:p-3
                    bg-slate-50
                    border border-slate-200/70
                    rounded-xl">
            <div class="flex items-center gap-1.5 min-w-0">
                <i class="fas fa-arrows-alt-h text-indigo-500 text-[10px] shrink-0"></i>
                <span class="text-[10px] sm:text-xs text-slate-500 font-bold truncate">
                    خط الطول
                </span>
            </div>
            <span class="font-mono font-bold text-[10px] sm:text-xs text-slate-900 tabular-nums shrink-0"
                  dir="ltr"
                  x-text="longitude.toFixed(6)"></span>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         7. Hint
    ═══════════════════════════════════════════════════════════════ --}}
    <p class="text-[10px] sm:text-xs text-slate-500 flex items-start gap-1.5 leading-relaxed">
        <i class="fas fa-info-circle text-slate-400 text-[10px] mt-0.5 shrink-0"></i>
        <span>اسحب الدبوس أو انقر على الخريطة لتحديد موقعك بدقة</span>
    </p>

    {{-- ═══════════════════════════════════════════════════════════════
         8. Hidden Inputs
    ═══════════════════════════════════════════════════════════════ --}}
    <input type="hidden" name="{{ $nameLat }}" :value="latitude">
    <input type="hidden" name="{{ $nameLng }}" :value="longitude">
</div>

@once
@push('scripts')
<script>
window.mapPickerComponent = function (config) {
    return {
        /* ═══════════════════════════════════════════════════════════
           State
        ═══════════════════════════════════════════════════════════ */
        latitude:  parseFloat(config.initialLat) || 24.7136,
        longitude: parseFloat(config.initialLng) || 46.6753,
        zoom:      parseInt(config.zoom) || 12,
        mapId:     config.mapId,

        /* ─── Country + Fields ─── */
        country: (config.initialCountry || 'SA').toUpperCase(),
        countryField:  config.countryField  || 'country_code',
        cityField:     config.cityField     || 'city',
        districtField: config.districtField || 'district',
        streetField:   config.streetField   || 'street',

        /* ─── State ─── */
        map:    null,
        marker: null,

        loading: false,
        loadingMessage: 'جاري التحميل...',
        error: null,
        successMessage: null,

        reverseGeocodeTimer: null,
        countryChangeHandler: null,

        /* ─── Country Centers ─── */
        countryCenters: {
            SA: [24.7136, 46.6753], YE: [15.3694, 44.1910],
            AE: [24.4539, 54.3773], EG: [30.0444, 31.2357],
            KW: [29.3759, 47.9774], QA: [25.2854, 51.5310],
            BH: [26.2285, 50.5860], OM: [23.5880, 58.3829],
            JO: [31.9454, 35.9284], IQ: [33.3152, 44.3661],
            SY: [33.5138, 36.2765], LB: [33.8938, 35.5018],
            PS: [31.9522, 35.2332], SD: [15.5007, 32.5599],
            LY: [32.8872, 13.1913], MA: [33.5731, -7.5898],
            DZ: [36.7538, 3.0588],  TN: [36.8065, 10.1815],
        },

        get countryName() {
            const names = {
                SA: 'السعودية', YE: 'اليمن', AE: 'الإمارات', EG: 'مصر',
                KW: 'الكويت',   QA: 'قطر',  BH: 'البحرين', OM: 'عُمان',
                JO: 'الأردن',   IQ: 'العراق', SY: 'سوريا', LB: 'لبنان',
                PS: 'فلسطين',   SD: 'السودان', LY: 'ليبيا', MA: 'المغرب',
                DZ: 'الجزائر',  TN: 'تونس',
            };
            return names[this.country] || this.country;
        },

        /* ═══════════════════════════════════════════════════════════
           Init
        ═══════════════════════════════════════════════════════════ */
        init() {
            this.watchCountryField();
            this.watchFieldEdits();

            /* انتظر تحميل Leaflet */
            if (typeof L === 'undefined') {
                let tries = 0;
                const wait = setInterval(() => {
                    tries++;
                    if (typeof L !== 'undefined' || tries > 50) {
                        clearInterval(wait);
                        if (typeof L !== 'undefined') this.setupMap();
                    }
                }, 100);
                return;
            }

            this.setupMap();
        },

        setupMap() {
            const container = document.getElementById(this.mapId);
            if (!container) {
                console.warn('[MapPicker] Container not found:', this.mapId);
                return;
            }

            this.map = L.map(this.mapId, {
                center: [this.latitude, this.longitude],
                zoom: this.zoom,
                zoomControl: true,
            });

            /* Tile Layer */
            if (typeof window.createLeafletTileLayer === 'function') {
                window.createLeafletTileLayer(this.map);
            } else {
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap',
                }).addTo(this.map);
            }

            /* Marker */
            this.marker = L.marker([this.latitude, this.longitude], {
                draggable: true,
                autoPan: true,
            }).addTo(this.map);

            /* Drag End */
            this.marker.on('dragend', () => {
                const pos = this.marker.getLatLng();
                this.latitude  = pos.lat;
                this.longitude = pos.lng;
                this.scheduleReverseGeocode();
            });

            /* Map Click */
            this.map.on('click', (e) => {
                this.latitude  = e.latlng.lat;
                this.longitude = e.latlng.lng;
                this.marker.setLatLng(e.latlng);
                this.scheduleReverseGeocode();
            });

            /* Fix size after render */
            setTimeout(() => {
                if (this.map) this.map.invalidateSize();
            }, 300);
        },

        /* ═══════════════════════════════════════════════════════════
           Country Watching
        ═══════════════════════════════════════════════════════════ */
        watchCountryField() {
            const el = document.querySelector(`[name="${this.countryField}"]`);
            if (!el) return;

            if (el.value) this.country = el.value.toUpperCase();
            el.value = this.country;

            if (this.countryChangeHandler) {
                el.removeEventListener('change', this.countryChangeHandler);
            }

            this.countryChangeHandler = (e) => {
                this.country = (e.target.value || 'SA').toUpperCase();
                this.moveToCountry();
            };
            el.addEventListener('change', this.countryChangeHandler);
        },

        moveToCountry() {
            const center = this.countryCenters[this.country] || this.countryCenters.SA;

            this.latitude  = center[0];
            this.longitude = center[1];

            if (this.map)    this.map.setView(center, 11);
            if (this.marker) this.marker.setLatLng(center);

            [this.cityField, this.districtField, this.streetField].forEach(name => {
                const el = document.querySelector(`[name="${name}"]`);
                if (el) {
                    el.value = '';
                    el.dataset.userEdited = 'false';
                }
            });
        },

        /* ═══════════════════════════════════════════════════════════
           User Edit Tracking
        ═══════════════════════════════════════════════════════════ */
        watchFieldEdits() {
            [this.cityField, this.districtField, this.streetField].forEach(name => {
                const el = document.querySelector(`[name="${name}"]`);
                if (!el) return;

                el.dataset.userEdited = 'false';

                el.addEventListener('input', () => {
                    el.dataset.userEdited = 'true';
                });

                el.addEventListener('blur', () => {
                    if (!el.value.trim()) {
                        el.dataset.userEdited = 'false';
                    }
                });
            });
        },

        fillField(fieldName, value) {
            if (!value || !fieldName) return;

            const el = document.querySelector(`[name="${fieldName}"]`);
            if (!el) return;

            if (el.dataset.userEdited === 'true') return;

            el.value = value;
            el.dataset.userEdited = 'false';
        },

        resetFieldEdits() {
            [this.cityField, this.districtField, this.streetField].forEach(name => {
                const el = document.querySelector(`[name="${name}"]`);
                if (el) el.dataset.userEdited = 'false';
            });

            this.successMessage = 'تم فتح الحقول لإعادة الملء التلقائي';
            setTimeout(() => this.successMessage = null, 2500);
        },

        /* ═══════════════════════════════════════════════════════════
           Actions
        ═══════════════════════════════════════════════════════════ */
        useMyLocation() {
            if (!navigator.geolocation) {
                this.error = 'متصفحك لا يدعم تحديد الموقع الجغرافي';
                return;
            }

            this.loading = true;
            this.loadingMessage = 'جاري تحديد موقعك...';
            this.error = null;

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.latitude  = pos.coords.latitude;
                    this.longitude = pos.coords.longitude;
                    this.zoom      = 16;

                    if (this.map)    this.map.setView([this.latitude, this.longitude], 16);
                    if (this.marker) this.marker.setLatLng([this.latitude, this.longitude]);

                    this.loading = false;
                    this.successMessage = 'تم تحديد موقعك بنجاح';
                    setTimeout(() => this.successMessage = null, 3000);

                    this.reverseGeocode();
                },
                (err) => {
                    this.loading = false;
                    this.error = this.geolocationErrorMessage(err);
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        },

        geolocationErrorMessage(err) {
            switch (err.code) {
                case 1: return 'تم رفض الوصول للموقع. يرجى السماح للمتصفح بتحديد موقعك.';
                case 2: return 'الموقع غير متاح حالياً. تأكد من تشغيل GPS.';
                case 3: return 'انتهت مهلة تحديد الموقع. حاول مرة أخرى.';
                default: return 'فشل تحديد الموقع.';
            }
        },

        geocodeFromFields() {
            const city     = document.querySelector(`[name="${this.cityField}"]`)?.value?.trim() || '';
            const district = document.querySelector(`[name="${this.districtField}"]`)?.value?.trim() || '';
            const street   = document.querySelector(`[name="${this.streetField}"]`)?.value?.trim() || '';

            const parts = [city, district, street]
                .filter(Boolean)
                .filter((v, i, arr) => arr.indexOf(v) === i);

            const address = parts.join('، ');

            if (!address) {
                this.error = 'يرجى كتابة المدينة أو الحي أولاً';
                return;
            }

            this.loading = true;
            this.loadingMessage = 'جاري البحث عن العنوان...';
            this.error = null;

            const url = `{{ route('api.geo.geocode') }}?address=${encodeURIComponent(address)}&country=${this.country}`;

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
            .then(r => r.json())
            .then(res => {
                this.loading = false;

                if (!res.success || !res.data) {
                    this.error = res.message || 'لم يتم العثور على العنوان';
                    return;
                }

                this.latitude  = parseFloat(res.data.latitude);
                this.longitude = parseFloat(res.data.longitude);

                if (this.map)    this.map.setView([this.latitude, this.longitude], 16);
                if (this.marker) this.marker.setLatLng([this.latitude, this.longitude]);

                if (res.data.country_code) this.syncCountryField(res.data.country_code);

                this.successMessage = 'تم العثور على الموقع';
                setTimeout(() => this.successMessage = null, 3000);
            })
            .catch(err => {
                this.loading = false;
                this.error = 'فشل البحث. تحقق من الإنترنت.';
                console.error('[MapPicker] Geocode failed:', err);
            });
        },

        scheduleReverseGeocode() {
            clearTimeout(this.reverseGeocodeTimer);
            this.reverseGeocodeTimer = setTimeout(() => this.reverseGeocode(), 800);
        },

        reverseGeocode() {
            this.loading = true;
            this.loadingMessage = 'جاري جلب العنوان...';
            this.error = null;

            const url = `{{ route('api.geo.reverse') }}?lat=${this.latitude}&lng=${this.longitude}&country=${this.country}`;

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
            .then(r => r.json())
            .then(res => {
                this.loading = false;

                if (!res.success || !res.data) return;

                const data = res.data;

                this.fillField(this.cityField,     data.city);
                this.fillField(this.districtField, data.district);
                this.fillField(this.streetField,   data.street);

                if (data.country_code) this.syncCountryField(data.country_code);

                this.successMessage = 'تم تحديث تفاصيل العنوان تلقائياً';
                setTimeout(() => this.successMessage = null, 2500);
            })
            .catch(err => {
                this.loading = false;
                console.error('[MapPicker] Reverse geocode failed:', err);
            });
        },

        /* ═══════════════════════════════════════════════════════════
           Helpers
        ═══════════════════════════════════════════════════════════ */
        syncCountryField(newCode) {
            newCode = (newCode || '').toUpperCase();
            if (newCode === this.country) return;

            const el = document.querySelector(`[name="${this.countryField}"]`);
            if (!el) return;

            const option = el.querySelector(`option[value="${newCode}"]`);
            if (!option) return;

            el.value = newCode;
            this.country = newCode;
        },
    };
};
</script>
@endpush
@endonce