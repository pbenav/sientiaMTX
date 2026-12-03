@php
    $userSettings = \App\Models\UserAllowanceSetting::forUser(auth()->user());
    $isEdit = isset($activity) && $activity->exists;
    $existingMeta = $isEdit ? $activity->asSubtype()->getAllowanceData() : [];

    $val = function (string $key, $default = '') use ($existingMeta) {
        return old("metadata.{$key}", $existingMeta[$key] ?? $default);
    };

    $initDistanceKm      = (float) $val('distance_km', 0);
    $initKmRate          = (float) $val('km_rate', $userSettings->km_rate ?? 0.26);
    $initPublicTransport = (float) $val('public_transport_amount', 0);
    $initOtherTravel     = (float) $val('other_travel_amount', 0);
    $initHasRight        = filter_var($val('has_allowance_right', true), FILTER_VALIDATE_BOOLEAN);
    $initHalfDays        = (float) $val('half_diet_days', 0);
    $initHalfRate        = (float) $val('half_diet_rate', $userSettings->half_diet_rate ?? 20.42);
    $initFullDays        = (float) $val('full_diet_days', 0);
    $initFullRate        = (float) $val('full_diet_rate', $userSettings->full_diet_rate ?? 40.82);
    $initOvernightDays   = (float) $val('overnight_days', 0);
    $initOvernightRate   = (float) $val('overnight_rate', $userSettings->overnight_rate ?? 64.27);
    $initDestination     = (string) $val('destination', '');
    $defaultOrigin       = (string) ($userSettings->default_origin_address ?: $userSettings->municipality ?: $userSettings->entity_name ?: '');
    $savedRoutes         = \App\Models\AllowanceRoute::recentForUser(auth()->id(), 25);
    $currentStatus       = old('status', $isEdit ? ($activity->status_value ?: 'pending') : 'pending');
@endphp

<div class="bg-teal-50/40 dark:bg-teal-950/20 border border-teal-200/70 dark:border-teal-800/60 rounded-3xl p-6 mb-6 space-y-6"
     x-data="{
        destination: @js($initDestination),
        distanceKm: {{ $initDistanceKm }},
        kmRate: {{ $initKmRate }},
        publicTransport: {{ $initPublicTransport }},
        otherTravel: {{ $initOtherTravel }},
        hasRight: {{ $initHasRight ? 'true' : 'false' }},
        halfDays: {{ $initHalfDays }},
        halfRate: {{ $initHalfRate }},
        fullDays: {{ $initFullDays }},
        fullRate: {{ $initFullRate }},
        overnightDays: {{ $initOvernightDays }},
        overnightRate: {{ $initOvernightRate }},
        showEntityConfig: {{ empty($userSettings->entity_name) && !$isEdit ? 'true' : 'false' }},
        showRouteCalc: false,
        routeOrigin: @js($defaultOrigin),
        routeRoundTrip: true,
        routeTrips: 1,
        routeLoading: false,
        routeError: '',
        routeResult: null,
        savedRoutes: @js($savedRoutes),
        dismissedSuggestionId: null,
        norm(s) { return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); },
        get matchedSavedRoute() {
            const q = this.norm(this.destination);
            if (!q || q.length < 2) return null;
            const found = this.savedRoutes.find(r => {
                const dk = this.norm(r.destination);
                return dk === q || dk.includes(q) || q.includes(dk);
            });
            if (!found || found.id === this.dismissedSuggestionId) return null;
            return found;
        },
        useSavedRoute(r, applyImmediately = false) {
            this.destination = r.destination;
            if (!this.routeOrigin.trim() && r.origin) this.routeOrigin = r.origin;
            this.routeResult = { ...r };
            this.routeError = '';
            if (applyImmediately) {
                this.distanceKm = this.suggestedTotalKm;
                this.dismissedSuggestionId = r.id;
            } else {
                this.showRouteCalc = true;
            }
        },
        get suggestedTotalKm() {
            if (!this.routeResult) return 0;
            const mult = (this.routeRoundTrip ? 2 : 1) * Math.max(1, Number(this.routeTrips || 1));
            return +(Number(this.routeResult.one_way_km || 0) * mult).toFixed(2);
        },
        get ownVehicleTotal() { return +(Math.max(0, Number(this.distanceKm || 0)) * Math.max(0, Number(this.kmRate || 0))).toFixed(2); },
        get totalA() { return +(this.ownVehicleTotal + Math.max(0, Number(this.publicTransport || 0)) + Math.max(0, Number(this.otherTravel || 0))).toFixed(2); },
        get halfTotal() { return this.hasRight ? +(Math.max(0, Number(this.halfDays || 0)) * Math.max(0, Number(this.halfRate || 0))).toFixed(2) : 0; },
        get fullTotal() { return this.hasRight ? +(Math.max(0, Number(this.fullDays || 0)) * Math.max(0, Number(this.fullRate || 0))).toFixed(2) : 0; },
        get overnightTotal() { return this.hasRight ? +(Math.max(0, Number(this.overnightDays || 0)) * Math.max(0, Number(this.overnightRate || 0))).toFixed(2) : 0; },
        get totalB() { return +(this.halfTotal + this.fullTotal + this.overnightTotal).toFixed(2); },
        get totalAmount() { return +(this.totalA + this.totalB).toFixed(2); },
        fmt(n) { return Number(n || 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; },
        fmtKm(n) { return Number(n || 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        async calculateRoute(forceRefresh = false) {
            this.routeError = '';
            if (!this.routeOrigin.trim()) {
                this.routeError = 'Indica una dirección de origen (o guárdala en tu configuración personal).';
                return;
            }
            if (!this.destination.trim()) {
                this.routeError = 'Indica el destino del desplazamiento para calcular la ruta.';
                return;
            }
            this.routeLoading = true;
            try {
                const res = await fetch(@js(route('teams.allowances.calculate-distance', $team)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                    },
                    body: JSON.stringify({
                        origin: this.routeOrigin.trim(),
                        destination: this.destination.trim(),
                        round_trip: this.routeRoundTrip,
                        trips: Math.max(1, Number(this.routeTrips || 1)),
                        force_refresh: !!forceRefresh
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    this.routeError = json.message || 'No se pudo calcular la distancia.';
                    this.routeResult = null;
                } else {
                    this.routeResult = json.route;
                }
            } catch (e) {
                this.routeError = 'Error de conexión al calcular la ruta.';
            } finally {
                this.routeLoading = false;
            }
        },
        applyCalculatedKm() {
            if (!this.routeResult) return;
            this.distanceKm = this.suggestedTotalKm;
            this.showRouteCalc = false;
        }
     }">

    <!-- Cabecera + Total en tiempo real -->
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-teal-200/60 dark:border-teal-800/50">
        <div>
            <h4 class="text-sm font-black uppercase tracking-wider text-teal-800 dark:text-teal-300 flex items-center gap-2">
                <span>💼</span> Datos de la Dieta y Desplazamiento
            </h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Los importes se calculan automáticamente y se usan para generar tu PDF oficial de Justificación de Dietas.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('teams.allowances.reports', $team) }}#config-entidad" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-gray-800 border border-teal-200 dark:border-teal-700 text-teal-700 dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-900/40 transition-colors">
                ⚙️ Configurar mi entidad y escudo
            </a>
            <div class="px-4 py-2 rounded-2xl bg-teal-600 text-white shadow-sm text-right">
                <div class="text-[10px] font-bold uppercase tracking-wider opacity-85">Total a indemnizar</div>
                <div class="text-lg font-black leading-tight" x-text="fmt(totalAmount)">0,00 €</div>
            </div>
        </div>
    </div>

    <!-- Datos del Viaje y Estado -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="md:col-span-2">
            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-1.5">Destino / Localidad</label>
            <input type="text" name="metadata[destination]" x-model="destination" list="mtx-saved-destinations" placeholder="Ej. Escúzar, Granada, Madrid..."
                   class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
            <datalist id="mtx-saved-destinations">
                <template x-for="r in savedRoutes" :key="r.id">
                    <option :value="r.destination"></option>
                </template>
            </datalist>
            <!-- Propuesta instantánea si el destino ya fue usado anteriormente (0 llamadas externas) -->
            <template x-if="matchedSavedRoute">
                <div class="mt-2 p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="text-emerald-900 dark:text-emerald-200">
                        💡 <strong>Destino ya registrado:</strong>
                        <span x-text="matchedSavedRoute.destination"></span>
                        (<span x-text="fmtKm(matchedSavedRoute.one_way_km)"></span> km ida ·
                        <strong x-text="fmtKm(matchedSavedRoute.one_way_km * 2) + ' km ida y vuelta'"></strong>)
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="useSavedRoute(matchedSavedRoute, true)"
                                class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px]">
                            ✓ Usar <span x-text="fmtKm(matchedSavedRoute.one_way_km * 2)"></span> km
                        </button>
                        <button type="button" @click="useSavedRoute(matchedSavedRoute, false)"
                                class="px-2.5 py-1 rounded-lg bg-white dark:bg-gray-800 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 font-bold text-[11px]">
                            ⚙️ Ajustar viajes
                        </button>
                    </div>
                </div>
            </template>
        </div>
        <div>
            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-1.5">Fecha del viaje</label>
            <input type="date" name="metadata[travel_date]" value="{{ $val('travel_date', now()->format('Y-m-d')) }}"
                   class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-1.5">Fecha fin (opcional)</label>
            <input type="date" name="metadata[travel_end_date]" value="{{ $val('travel_end_date') }}"
                   class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
        </div>

        <div class="md:col-span-2">
            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-1.5">Horario para realizar el viaje</label>
            <input type="text" name="metadata[travel_schedule]" value="{{ $val('travel_schedule') }}" placeholder="Ej. de 08:00 a 19:00 horas"
                   class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-1.5">Fecha firma / justificante</label>
            <input type="date" name="metadata[issue_date]" value="{{ $val('issue_date', now()->format('Y-m-d')) }}"
                   class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-1.5">Estado de la dieta</label>
            <select name="status" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-teal-500 rounded-xl px-4 py-2.5 text-sm font-bold text-gray-900 dark:text-white outline-none">
                <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>🟡 Pendiente</option>
                <option value="submitted" {{ $currentStatus === 'submitted' ? 'selected' : '' }}>🔵 Presentada</option>
                <option value="paid" {{ $currentStatus === 'paid' ? 'selected' : '' }}>🟢 Cobrada</option>
                <option value="cancelled" {{ $currentStatus === 'cancelled' ? 'selected' : '' }}>🔴 Anulada</option>
            </select>
        </div>
    </div>

    <!-- BLOQUE A: GASTOS POR DESPLAZAMIENTO -->
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <h5 class="text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300">🚗 Bloque A — Gastos por Desplazamiento</h5>
                <button type="button" @click="showRouteCalc = !showRouteCalc"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-black bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-200 border border-indigo-200 dark:border-indigo-700 hover:bg-indigo-100 dark:hover:bg-indigo-900/70 transition-colors">
                    🗺️ Calcular km automáticamente
                    <span class="text-[10px]" x-text="showRouteCalc ? '▲' : '▼'"></span>
                </button>
            </div>
            <span class="px-3 py-1 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-black text-teal-700 dark:text-teal-300">
                TOTAL A): <span x-text="fmt(totalA)">0,00 €</span>
            </span>
        </div>

        <!-- ASISTENTE DE CÁLCULO DE KM POR CARRETERA -->
        <div x-show="showRouteCalc" x-transition
             class="p-4 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/70 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-black text-indigo-800 dark:text-indigo-200">
                    🧭 Asistente de distancia por carretera (tú decides si aplicar o ajustar el resultado)
                </div>
                <a href="{{ route('teams.allowances.reports', $team) }}#config-entidad" target="_blank"
                   class="text-[11px] font-bold text-indigo-600 dark:text-indigo-300 hover:underline">
                    📍 Cambiar origen habitual
                </a>
            </div>

            <template x-if="savedRoutes.length > 0">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300">⭐ Tus destinos guardados:</span>
                    <template x-for="sr in savedRoutes.slice(0, 8)" :key="sr.id">
                        <button type="button" @click="useSavedRoute(sr, false)"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white dark:bg-gray-800 border border-indigo-200 dark:border-indigo-700 text-indigo-800 dark:text-indigo-200 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors">
                            📍 <span x-text="sr.destination"></span>
                            <span class="opacity-65" x-text="'(' + fmtKm(sr.one_way_km) + ' km)'"></span>
                        </button>
                    </template>
                </div>
            </template>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">Origen (tu radicación)</label>
                    <input type="text" x-model="routeOrigin" placeholder="Ej. Zafarraya, Granada"
                           class="w-full bg-white dark:bg-gray-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none focus:border-indigo-500">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">Destino</label>
                    <input type="text" x-model="destination" placeholder="Ej. Escúzar, Granada"
                           class="w-full bg-white dark:bg-gray-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none focus:border-indigo-500">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">Nº viajes / días</label>
                    <input type="number" min="1" max="60" step="1" x-model.number="routeTrips"
                           class="w-full bg-white dark:bg-gray-800 border border-indigo-200 dark:border-indigo-700 rounded-xl px-3 py-2 text-xs font-bold text-gray-900 dark:text-white outline-none focus:border-indigo-500">
                </div>
                <div class="md:col-span-2">
                    <button type="button" @click="calculateRoute()" :disabled="routeLoading"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-black bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white shadow-sm transition-colors">
                        <span x-show="!routeLoading">✨ Calcular</span>
                        <span x-show="routeLoading">⏳ Buscando...</span>
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300">Tipo de trayecto:</span>
                <button type="button" @click="routeRoundTrip = true"
                        :class="routeRoundTrip ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'"
                        class="px-3 py-1 rounded-lg text-xs font-bold border transition-colors">
                    ⇄ Ida y vuelta (×2)
                </button>
                <button type="button" @click="routeRoundTrip = false"
                        :class="!routeRoundTrip ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700'"
                        class="px-3 py-1 rounded-lg text-xs font-bold border transition-colors">
                    → Solo ida (×1)
                </button>
            </div>

            <template x-if="routeError">
                <div class="p-3 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-xs font-semibold text-red-700 dark:text-red-300" x-text="routeError"></div>
            </template>

            <template x-if="routeResult">
                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-900 border border-indigo-200 dark:border-indigo-700 space-y-2.5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="text-xs text-gray-700 dark:text-gray-200 space-y-0.5">
                            <div class="font-bold">
                                <span x-text="routeResult.origin_resolved"></span>
                                <span class="text-indigo-500 mx-1">→</span>
                                <span x-text="routeResult.destination_resolved"></span>
                            </div>
                            <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                Solo ida: <strong x-text="fmtKm(routeResult.one_way_km) + ' km'"></strong>
                                <template x-if="routeResult.duration_minutes">
                                    <span> · ~<span x-text="routeResult.duration_minutes"></span> min</span>
                                </template>
                                <span> · Fuente: <span x-text="routeResult.provider"></span></span>
                                <template x-if="routeResult.from_database">
                                    <button type="button" @click="calculateRoute(true)" class="ml-1.5 text-indigo-600 dark:text-indigo-300 hover:underline font-bold">
                                        ↻ Recalcular online
                                    </button>
                                </template>
                            </div>
                            <div class="text-xs font-black text-indigo-700 dark:text-indigo-300 pt-0.5">
                                Cálculo: <span x-text="fmtKm(routeResult.one_way_km)"></span> km
                                <span x-text="routeRoundTrip ? ' × 2 (ida y vuelta)' : ' × 1 (solo ida)'"></span>
                                <template x-if="Number(routeTrips || 1) > 1">
                                    <span> × <span x-text="routeTrips"></span> viajes</span>
                                </template>
                                = <span class="underline" x-text="fmtKm(suggestedTotalKm) + ' km'"></span>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a :href="routeResult.google_maps_url" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                                🗺️ Ver en Google Maps ↗
                            </a>
                            <button type="button" @click="applyCalculatedKm()"
                                    class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-colors">
                                ✓ Aplicar <span x-text="fmtKm(suggestedTotalKm)"></span> km
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">Distancia (km)</label>
                <input type="number" step="0.01" min="0" name="metadata[distance_km]" x-model.number="distanceKm"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none focus:border-teal-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">Tarifa (€/km)</label>
                <input type="number" step="0.0001" min="0" name="metadata[km_rate]" x-model.number="kmRate"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none focus:border-teal-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">Subtotal vehículo propio</label>
                <div class="w-full bg-teal-50/60 dark:bg-teal-900/20 border border-teal-200/70 dark:border-teal-800 rounded-xl px-3 py-2 text-sm font-black text-teal-700 dark:text-teal-300" x-text="fmt(ownVehicleTotal)"></div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">Billete transporte público (€)</label>
                <input type="number" step="0.01" min="0" name="metadata[public_transport_amount]" x-model.number="publicTransport"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none focus:border-teal-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">Peajes / Parking / Otros (€)</label>
                <input type="number" step="0.01" min="0" name="metadata[other_travel_amount]" x-model.number="otherTravel"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none focus:border-teal-500">
            </div>
        </div>
        <div class="max-w-xs">
            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">Matrícula vehículo (registro interno, opcional)</label>
            <input type="text" name="metadata[vehicle_plate]" value="{{ $val('vehicle_plate', $userSettings->default_vehicle_plate) }}" placeholder="Ej. 1234 ABC"
                   class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none focus:border-teal-500 uppercase">
        </div>
    </div>

    <!-- BLOQUE B: CLASE DE DIETA -->
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <h5 class="text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300">🍽️ Bloque B — Clase de Dieta</h5>
                <label class="inline-flex items-center gap-2 cursor-pointer select-none px-3 py-1 rounded-xl bg-teal-50 dark:bg-teal-900/30 border border-teal-200 dark:border-teal-700">
                    <input type="hidden" name="metadata[has_allowance_right]" :value="hasRight ? 1 : 0">
                    <input type="checkbox" x-model="hasRight" class="rounded border-teal-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-xs font-bold text-teal-800 dark:text-teal-200">Con derecho a dieta (SI)</span>
                </label>
            </div>
            <span class="px-3 py-1 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-black text-teal-700 dark:text-teal-300">
                TOTAL B): <span x-text="fmt(totalB)">0,00 €</span>
            </span>
        </div>

        <div class="space-y-3" x-show="hasRight" x-transition>
            <!-- 1. Media Dieta -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center p-3 rounded-xl bg-gray-50/70 dark:bg-gray-800/40">
                <div class="text-xs font-bold text-gray-700 dark:text-gray-300">1. Media Dieta</div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400">Días</label>
                    <input type="number" step="0.5" min="0" name="metadata[half_diet_days]" x-model.number="halfDays"
                           class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400">Tarifa (€/día)</label>
                    <input type="number" step="0.01" min="0" name="metadata[half_diet_rate]" x-model.number="halfRate"
                           class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                </div>
                <div class="text-right font-black text-sm text-teal-700 dark:text-teal-300" x-text="fmt(halfTotal)"></div>
            </div>

            <!-- 2. Dieta Entera -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center p-3 rounded-xl bg-gray-50/70 dark:bg-gray-800/40">
                <div class="text-xs font-bold text-gray-700 dark:text-gray-300">2. Dieta Entera (manutención)</div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400">Días</label>
                    <input type="number" step="0.5" min="0" name="metadata[full_diet_days]" x-model.number="fullDays"
                           class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400">Tarifa (€/día)</label>
                    <input type="number" step="0.01" min="0" name="metadata[full_diet_rate]" x-model.number="fullRate"
                           class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                </div>
                <div class="text-right font-black text-sm text-teal-700 dark:text-teal-300" x-text="fmt(fullTotal)"></div>
            </div>

            <!-- 3. Pernoctar -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center p-3 rounded-xl bg-gray-50/70 dark:bg-gray-800/40">
                <div class="text-xs font-bold text-gray-700 dark:text-gray-300">3. Pernoctar (alojamiento)</div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400">Noches / Días</label>
                    <input type="number" step="0.5" min="0" name="metadata[overnight_days]" x-model.number="overnightDays"
                           class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400">Tarifa (€/noche)</label>
                    <input type="number" step="0.01" min="0" name="metadata[overnight_rate]" x-model.number="overnightRate"
                           class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                </div>
                <div class="text-right font-black text-sm text-teal-700 dark:text-teal-300" x-text="fmt(overnightTotal)"></div>
            </div>
        </div>
    </div>

    <!-- DATOS DE ENTIDAD / AUTORIZANTE / BENEFICIARIO PARA EL PDF -->
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-4">
        <button type="button" @click="showEntityConfig = !showEntityConfig"
                class="w-full flex items-center justify-between text-left">
            <span class="text-xs font-black uppercase tracking-widest text-gray-600 dark:text-gray-300">
                🏛️ Datos de Entidad, Autorizante y Firmas para el PDF (precargados de tu perfil)
            </span>
            <span class="text-xs font-bold text-teal-600 dark:text-teal-400" x-text="showEntityConfig ? 'Ocultar ▲' : 'Mostrar / Personalizar ▼'"></span>
        </button>

        <div x-show="showEntityConfig" x-transition class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Entidad / Administración</label>
                <input type="text" name="metadata[entity_name]" value="{{ $val('entity_name', $userSettings->entity_name) }}" placeholder="Ej. Ayuntamiento de Zafarraya"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Municipio / Lugar de firma</label>
                <input type="text" name="metadata[municipality]" value="{{ $val('municipality', $userSettings->municipality) }}" placeholder="Ej. Zafarraya"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Categoría del beneficiario</label>
                <input type="text" name="metadata[beneficiary_role]" value="{{ $val('beneficiary_role', $userSettings->beneficiary_role_default) }}" placeholder="Concejal/Funcionario/Personal municipal"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Tratamiento beneficiario</label>
                <input type="text" name="metadata[beneficiary_treatment]" value="{{ $val('beneficiary_treatment', $userSettings->beneficiary_treatment ?: 'D.') }}" placeholder="D. / Dña."
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Nombre completo del beneficiario</label>
                <input type="text" name="metadata[beneficiary_name]" value="{{ $val('beneficiary_name', $userSettings->beneficiary_name_default ?: auth()->user()?->name) }}"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Tratamiento autorizante</label>
                <input type="text" name="metadata[authorizer_treatment]" value="{{ $val('authorizer_treatment', $userSettings->authorizer_treatment ?: 'D./Dña.') }}"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Nombre del autorizante</label>
                <input type="text" name="metadata[authorizer_name]" value="{{ $val('authorizer_name', $userSettings->authorizer_name) }}" placeholder="Ej. Rosana Molina Molina"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Cargo del autorizante</label>
                <input type="text" name="metadata[authorizer_role]" value="{{ $val('authorizer_role', $userSettings->authorizer_role) }}" placeholder="Ej. Alcaldesa-Presidenta del Ayuntamiento..."
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Pie de firma izquierdo</label>
                <input type="text" name="metadata[left_signature_label]" value="{{ $val('left_signature_label', $userSettings->left_signature_label ?: 'LA ALCALDESA') }}"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold text-gray-500 mb-1">Pie de firma derecho</label>
                <input type="text" name="metadata[right_signature_label]" value="{{ $val('right_signature_label', $userSettings->right_signature_label ?: 'El CONCEJAL O FUNCIONARIO.') }}"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white outline-none">
            </div>
        </div>
    </div>

    <!-- SUBIDA INICIAL DE TICKETS Y DOCUMENTOS ACREDITATIVOS -->
    @if(!$isEdit)
    <div class="space-y-4">
        <div class="bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/60 rounded-2xl p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h5 class="text-xs font-black uppercase tracking-widest text-amber-800 dark:text-amber-300">
                    🧾 Tickets y Justificantes de Gasto (opcional ahora — podrás añadir más después)
                </h5>
                <span class="text-[10px] font-bold text-amber-700 dark:text-amber-400">Facturas, parking, peaje, comidas, hotel…</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Tipo de justificante</label>
                    <select name="receipt_type" class="w-full bg-white dark:bg-gray-800 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                        @foreach(\App\Models\Activities\AllowanceActivity::RECEIPT_TYPES as $rKey => $rLabel)
                            <option value="{{ $rKey }}">{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Concepto / etiqueta</label>
                    <input type="text" name="receipt_label" placeholder="Ej. Ticket parking, Billete AVE..."
                           class="w-full bg-white dark:bg-gray-800 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Importe ticket (€, opc.)</label>
                    <input type="number" step="0.01" min="0" name="receipt_amount" placeholder="0.00"
                           class="w-full bg-white dark:bg-gray-800 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Archivos (PDF / Fotos)</label>
                    <input type="file" name="receipt_files[]" multiple accept=".pdf,image/*"
                           class="w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer">
                </div>
            </div>
        </div>

        <div class="bg-sky-50/60 dark:bg-sky-950/20 border border-sky-200/80 dark:border-sky-800/60 rounded-2xl p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h5 class="text-xs font-black uppercase tracking-widest text-sky-800 dark:text-sky-300">
                    📜 Documentos Acreditativos de Asistencia / Actividad (opcional)
                </h5>
                <span class="text-[10px] font-bold text-sky-700 dark:text-sky-400">Acta de reunión, certificado, título/diploma de congreso, convocatoria…</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Tipo de documento</label>
                    <select name="accreditation_type" class="w-full bg-white dark:bg-gray-800 border border-sky-200 dark:border-sky-800 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                        @foreach(\App\Models\Activities\AllowanceActivity::ACCREDITATION_TYPES as $aKey => $aLabel)
                            <option value="{{ $aKey }}">{{ $aLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Descripción / título</label>
                    <input type="text" name="accreditation_label" placeholder="Ej. Acta reunión 27/03, Diploma congreso..."
                           class="w-full bg-white dark:bg-gray-800 border border-sky-200 dark:border-sky-800 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1">Archivos (PDF / Imagen / Doc)</label>
                    <input type="file" name="accreditation_files[]" multiple accept=".pdf,image/*,.doc,.docx,.odt"
                           class="w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-100 file:text-sky-800 hover:file:bg-sky-200 cursor-pointer">
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
