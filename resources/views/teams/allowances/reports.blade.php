<x-app-layout maxWidth="max-w-full">
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('teams.activities.index', $team) }}"
                    class="p-1.5 text-gray-400 hover:text-teal-600 dark:hover:text-teal-400 rounded-lg transition-all shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                @include('teams.partials.breadcrumb')
                <span class="text-gray-300 dark:text-gray-700 mx-1">/</span>
                <h1 class="text-base font-black text-gray-900 dark:text-white tracking-tight flex items-center gap-2">
                    <span>💼</span> Dietas y Desplazamientos
                </h1>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @include('teams.partials.header-toolbar')
            </div>
        </div>
        @include('teams.partials.team-view-nav', ['showCreateActions' => true])
    </x-slot>

    @php
        $fmt = fn($v) => number_format((float) $v, 2, ',', '.') . ' €';
        $statusLabels = \App\Models\Activities\AllowanceActivity::STATUS_LABELS;
        $selectableMap = $items->mapWithKeys(fn($i) => [$i['activity']->id => (float) ($i['data']['total_amount'] ?? 0)])->all();
    @endphp

    <div class="py-6 px-4 xl:px-8 space-y-6 pb-28"
         x-init="loadRecentExports()"
         x-data="{
            showSettings: window.location.hash === '#config-entidad',
            syncingCth: false,
            exporting: false,
            clearingExports: false,
            exportJobs: [],
            exportError: '',
            downloadedUuids: {},
            previewWindows: {},
            pollTimer: null,
            selectedIds: [],
            amountsMap: @js($selectableMap),
            allIds: @js(array_keys($selectableMap)),
            includeSummary: true,
            includeTickets: true,
            includeAccreditations: true,
            includeAttachments: true,
            toggleAll(checked) { this.selectedIds = checked ? [...this.allIds] : []; },
            toggleOne(id) {
                const idx = this.selectedIds.indexOf(id);
                if (idx >= 0) this.selectedIds.splice(idx, 1);
                else this.selectedIds.push(id);
            },
            get allSelected() { return this.allIds.length > 0 && this.selectedIds.length === this.allIds.length; },
            get selectedTotal() {
                return this.selectedIds.reduce((acc, id) => acc + Number(this.amountsMap[id] || 0), 0);
            },
            fmtEur(n) { return Number(n || 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; },
            fmtBytes(b) {
                if (!b) return '';
                if (b >= 1048576) return (b / 1048576).toLocaleString('es-ES', { maximumFractionDigits: 1 }) + ' MB';
                return Math.max(1, Math.round(b / 1024)) + ' KB';
            },
            triggerDownload(job) {
                if (!job || !job.download_url || this.downloadedUuids[job.uuid]) return;
                this.downloadedUuids[job.uuid] = true;
                if (job.inline) {
                    const preWin = this.previewWindows[job.uuid];
                    if (preWin && !preWin.closed) {
                        preWin.location.href = job.download_url;
                        delete this.previewWindows[job.uuid];
                    } else {
                        const opened = window.open(job.download_url, '_blank');
                        if (!opened) {
                            this.exportError = 'El navegador bloqueó la ventana emergente de vista previa. Pulsa Abrir en la tarjeta de Cola de descargas recientes.';
                        }
                    }
                } else {
                    const a = document.createElement('a');
                    a.href = job.download_url;
                    a.download = job.file_name || '';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                }
            },
            upsertExportJob(job) {
                const idx = this.exportJobs.findIndex(j => j.uuid === job.uuid);
                if (idx >= 0) this.exportJobs.splice(idx, 1, job);
                else this.exportJobs.unshift(job);
                if (this.exportJobs.length > 6) this.exportJobs = this.exportJobs.slice(0, 6);
            },
            async loadRecentExports() {
                try {
                    const res = await fetch('{{ route('exports.recent') }}?team_id={{ $team->id }}', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && Array.isArray(data.jobs)) {
                        this.exportJobs = data.jobs;
                        data.jobs.forEach(j => { if (j.status === 'ready') this.downloadedUuids[j.uuid] = true; });
                        this.ensurePolling();
                    }
                } catch (_) {}
            },
            ensurePolling() {
                const hasActive = this.exportJobs.some(j => j.status === 'queued' || j.status === 'processing');
                if (hasActive && !this.pollTimer) {
                    this.pollTimer = setInterval(() => this.pollActiveExports(), 2500);
                } else if (!hasActive && this.pollTimer) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = null;
                }
            },
            async pollActiveExports() {
                const active = this.exportJobs.filter(j => j.status === 'queued' || j.status === 'processing');
                if (active.length === 0) { this.ensurePolling(); return; }
                for (const j of active) {
                    try {
                        const res = await fetch(j.status_url, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.job) {
                            this.upsertExportJob(data.job);
                            if (data.job.status === 'ready') {
                                this.triggerDownload(data.job);
                            } else if (data.job.status === 'failed' && this.previewWindows[data.job.uuid]) {
                                try { this.previewWindows[data.job.uuid].close(); } catch (_) {}
                                delete this.previewWindows[data.job.uuid];
                            }
                        }
                    } catch (_) {}
                }
                this.ensurePolling();
            },
            async deleteExportJob(job) {
                if (!job || !job.uuid) return;
                const url = job.delete_url || ('/exports/' + job.uuid);
                try {
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (res.ok) {
                        this.exportJobs = this.exportJobs.filter(j => j.uuid !== job.uuid);
                        delete this.previewWindows[job.uuid];
                        this.ensurePolling();
                    }
                } catch (_) {}
            },
            async clearAllExports() {
                if (this.clearingExports || this.exportJobs.length === 0) return;
                if (!confirm('¿Eliminar todos los archivos generados en esta cola?')) return;
                this.clearingExports = true;
                try {
                    const res = await fetch('{{ route('exports.clear') }}?team_id={{ $team->id }}', {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (res.ok) {
                        this.exportJobs = [];
                        this.previewWindows = {};
                        this.ensurePolling();
                    }
                } catch (_) {
                } finally {
                    this.clearingExports = false;
                }
            },
            async requestAsyncExport(url, method = 'POST', payload = null) {
                if (this.exporting) return;
                this.exporting = true;
                this.exportError = '';
                let preWin = null;
                if (payload && Number(payload.inline) === 1) {
                    preWin = window.open('about:blank', '_blank');
                    if (preWin && preWin.document && preWin.document.body) {
                        preWin.document.body.style.fontFamily = 'sans-serif';
                        preWin.document.body.style.padding = '24px';
                        preWin.document.body.style.color = '#334155';
                        preWin.document.body.textContent = '⏳ Generando vista previa PDF, espera un momento...';
                    }
                }
                try {
                    const opts = {
                        method,
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    };
                    if (method === 'POST' && payload) {
                        opts.headers['Content-Type'] = 'application/json';
                        opts.body = JSON.stringify(payload);
                    }
                    const res = await fetch(url, opts);
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || 'No se pudo iniciar la exportación.');
                    }
                    if (data.job) {
                        this.downloadedUuids[data.job.uuid] = false;
                        if (preWin && !preWin.closed) {
                            this.previewWindows[data.job.uuid] = preWin;
                        }
                        this.upsertExportJob(data.job);
                        if (data.job.status === 'ready') {
                            this.triggerDownload(data.job);
                        } else if (data.job.status === 'failed') {
                            if (preWin && !preWin.closed) preWin.close();
                        } else {
                            this.ensurePolling();
                        }
                    } else if (preWin && !preWin.closed) {
                        preWin.close();
                    }
                } catch (e) {
                    if (preWin && !preWin.closed) preWin.close();
                    this.exportError = e.message || 'Error al solicitar la exportación.';
                } finally {
                    this.exporting = false;
                }
            },
            requestBatchExport(url, extra = {}) {
                if (this.selectedIds.length === 0) return;
                this.requestAsyncExport(url, 'POST', Object.assign({ ids: [...this.selectedIds] }, extra));
            },
            submitBatch(action, extra = {}, newTab = false) {
                if (this.selectedIds.length === 0) return;
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = action;
                if (newTab) form.target = '_blank';
                const csrf = document.createElement('input');
                csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = '{{ csrf_token() }}';
                form.appendChild(csrf);
                this.selectedIds.forEach(id => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
                    form.appendChild(inp);
                });
                Object.entries(extra).forEach(([k, v]) => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden'; inp.name = k; inp.value = v;
                    form.appendChild(inp);
                });
                document.body.appendChild(form);
                form.submit();
                form.remove();
            }
         }">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-bold">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 text-sm font-bold">
                {{ session('error') }}
            </div>
        @endif

        <!-- AVISOS Y COLA DE DESCARGAS EN SEGUNDO PLANO -->
        <div x-show="exportError !== ''" x-transition x-cloak
             class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-sm font-bold flex items-center justify-between gap-3">
            <span x-text="exportError"></span>
            <button type="button" @click="exportError = ''" class="text-xs underline">Cerrar</button>
        </div>

        <div x-show="exportJobs.length > 0" x-transition x-cloak
             class="bg-white dark:bg-gray-900 border border-sky-200 dark:border-sky-900/60 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-black uppercase tracking-wider text-sky-800 dark:text-sky-300">
                    📥 Cola de descargas recientes (disponibles 24h)
                </span>
                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-[11px] text-gray-400">Generación protegida en segundo plano</span>
                    <button type="button"
                            @click="clearAllExports()"
                            :disabled="clearingExports"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 dark:bg-red-950/40 dark:hover:bg-red-900/50 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800/60 text-[11px] font-bold transition disabled:opacity-50">
                        🗑️ <span x-text="clearingExports ? 'Vaciando...' : 'Vaciar cola'"></span>
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <template x-for="job in exportJobs" :key="job.uuid">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs"
                         :class="{
                            'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200': job.status === 'queued' || job.status === 'processing',
                            'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200': job.status === 'ready',
                            'bg-red-50 dark:bg-red-950/30 border-red-200 dark:border-red-800 text-red-700 dark:text-red-300': job.status === 'failed'
                         }">
                        <span x-show="job.status === 'queued'">⏳ En cola:</span>
                        <span x-show="job.status === 'processing'">⚙️ Generando:</span>
                        <span x-show="job.status === 'ready'" x-text="job.cached ? '⚡ Caché:' : '✅'"></span>
                        <span x-show="job.status === 'failed'">❌</span>
                        <span class="font-bold" x-text="job.label"></span>
                        <span x-show="job.file_size" class="text-[11px] opacity-75" x-text="'(' + fmtBytes(job.file_size) + ')'"></span>
                        <a x-show="job.status === 'ready' && job.download_url"
                           :href="job.download_url"
                           :target="job.inline ? '_blank' : '_self'"
                           class="px-2 py-0.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">
                            <span x-text="job.inline ? 'Abrir' : 'Descargar'"></span>
                        </a>
                        <span x-show="job.status === 'failed' && job.error_message" class="text-[11px]" x-text="job.error_message"></span>
                        <button type="button"
                                @click="deleteExportJob(job)"
                                title="Eliminar archivo de la cola"
                                class="ml-0.5 w-5 h-5 inline-flex items-center justify-center rounded-md hover:bg-black/10 dark:hover:bg-white/10 text-current opacity-65 hover:opacity-100 transition">
                            ✕
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- BARRA SUPERIOR DE FILTROS + EXPORTACIÓN + BOTÓN CONFIGURAR ENTIDAD -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-5 shadow-sm space-y-4">
            <form method="GET" action="{{ route('teams.allowances.reports', $team) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Desde</label>
                    <input type="date" name="from" value="{{ $filters['from'] }}"
                           class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Hasta</label>
                    <input type="date" name="to" value="{{ $filters['to'] }}"
                           class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Estado</label>
                    <select name="status" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                        <option value="">Todos</option>
                        @foreach($statusLabels as $k => $lbl)
                            <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                @if($isManager)
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Persona</label>
                    <select name="user_id" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                        <option value="">Todas</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}" {{ (string) $filters['user_id'] === (string) $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="{{ $isManager ? 'md:col-span-2' : 'md:col-span-4' }}">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Buscar</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Asunto, destino, entidad..."
                           class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                </div>
                <div class="md:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-black transition-colors">
                        Filtrar
                    </button>
                    <a href="{{ route('teams.allowances.reports', $team) }}" class="py-2 px-3 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-xs font-bold">
                        Reset
                    </a>
                </div>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="showSettings = !showSettings" id="config-entidad"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-black bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-800 hover:bg-amber-100 transition-colors">
                        🏛️ Mi Entidad, Escudo y Tarifas
                        <span x-text="showSettings ? '▲' : '▼'"></span>
                    </button>

                    @if(auth()->user()->sync_with_cth)
                        <form method="POST" action="{{ route('teams.allowances.sync.cth', $team) }}"
                              @submit="syncingCth = true" class="inline">
                            @csrf
                            <button type="submit" :disabled="syncingCth"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black bg-sky-50 dark:bg-sky-900/20 text-sky-800 dark:text-sky-200 border border-sky-200 dark:border-sky-800 hover:bg-sky-100 dark:hover:bg-sky-900/40 transition-colors disabled:opacity-50"
                                    title="Enviar todas tus dietas existentes de este equipo y tu configuración personal a sientiaCTH (sin duplicar)">
                                <span x-show="!syncingCth">🔄 Sincronizar con CTH</span>
                                <span x-show="syncingCth" x-cloak>⏳ Sincronizando con CTH...</span>
                            </button>
                        </form>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" :disabled="exporting"
                            @click="requestAsyncExport('{{ route('teams.allowances.reports.pdf', array_merge(['team' => $team->id], $filters)) }}', 'GET')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition-colors disabled:opacity-50">
                        📄 Exportar Informe PDF
                    </button>
                    <a href="{{ route('teams.allowances.reports.csv', array_merge(['team' => $team->id], $filters)) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-colors">
                        📊 Exportar CSV / Excel
                    </a>
                </div>
            </div>
        </div>

        <!-- PANEL COLAPSABLE: CONFIGURACIÓN PERSONAL DE ENTIDAD, ESCUDO Y TARIFAS -->
        <div x-show="showSettings" x-transition class="bg-white dark:bg-gray-900 border-2 border-teal-200 dark:border-teal-800 rounded-3xl p-6 shadow-md">
            <h3 class="text-sm font-black uppercase tracking-wider text-teal-800 dark:text-teal-300 mb-1">
                🏛️ Mi Configuración Personal de Entidad, Escudo y Tarifas
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
                Estos datos son personales de tu cuenta (cada compañero puede pertenecer a una administración diferente). Se precargarán automáticamente en cada nueva dieta y en tus PDFs oficiales.
            </p>

            <form action="{{ route('teams.allowances.settings.update', $team) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Nombre de tu Entidad / Ayuntamiento</label>
                        <input type="text" name="entity_name" value="{{ old('entity_name', $userSettings->entity_name) }}" placeholder="Ej. Ayuntamiento de Zafarraya"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Municipio / Lugar</label>
                        <input type="text" name="municipality" value="{{ old('municipality', $userSettings->municipality) }}" placeholder="Ej. Zafarraya"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">📍 Dirección habitual de salida / radicación (para cálculo automático de km)</label>
                        <input type="text" name="default_origin_address" value="{{ old('default_origin_address', $userSettings->default_origin_address) }}" placeholder="Ej. Plaza de la Libertad 1, Zafarraya, Granada"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                        <p class="text-[11px] text-gray-400 mt-0.5">Se usará como punto de origen por defecto al pulsar «Calcular km» en tus dietas.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Escudo / Logo (PNG / JPG)</label>
                        <div class="flex items-center gap-3">
                            @if($userSettings->logo_url)
                                <img src="{{ $userSettings->logo_url }}" class="h-10 w-10 object-contain rounded-lg border border-gray-200 p-0.5 bg-white" alt="Escudo">
                            @endif
                            <input type="file" name="logo" accept="image/*" class="text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-teal-100 file:text-teal-800 file:font-bold">
                        </div>
                        @if($userSettings->logo_path)
                            <label class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] text-red-500 cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded"> Eliminar escudo actual
                            </label>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Tratamiento beneficiario</label>
                        <input type="text" name="beneficiary_treatment" value="{{ old('beneficiary_treatment', $userSettings->beneficiary_treatment ?: 'D.') }}"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Tu nombre completo en el PDF</label>
                        <input type="text" name="beneficiary_name_default" value="{{ old('beneficiary_name_default', $userSettings->beneficiary_name_default) }}"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Categoría beneficiario</label>
                        <input type="text" name="beneficiary_role_default" value="{{ old('beneficiary_role_default', $userSettings->beneficiary_role_default) }}"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Tratamiento autorizante</label>
                        <input type="text" name="authorizer_treatment" value="{{ old('authorizer_treatment', $userSettings->authorizer_treatment) }}"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Nombre autorizante</label>
                        <input type="text" name="authorizer_name" value="{{ old('authorizer_name', $userSettings->authorizer_name) }}" placeholder="Ej. Rosana Molina Molina"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Cargo autorizante</label>
                        <input type="text" name="authorizer_role" value="{{ old('authorizer_role', $userSettings->authorizer_role) }}" placeholder="Ej. Alcaldesa-Presidenta del Ayuntamiento de Zafarraya"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Pie firma izquierdo</label>
                        <input type="text" name="left_signature_label" value="{{ old('left_signature_label', $userSettings->left_signature_label) }}" placeholder="LA ALCALDESA"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Pie firma derecho</label>
                        <input type="text" name="right_signature_label" value="{{ old('right_signature_label', $userSettings->right_signature_label) }}" placeholder="El CONCEJAL O FUNCIONARIO."
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Matrícula habitual (opcional)</label>
                        <input type="text" name="default_vehicle_plate" value="{{ old('default_vehicle_plate', $userSettings->default_vehicle_plate) }}" placeholder="1234 ABC"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white uppercase">
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Tarifa km (€/km)</label>
                        <input type="number" step="0.0001" name="km_rate" value="{{ old('km_rate', $userSettings->km_rate) }}" required
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Media Dieta (€/día)</label>
                        <input type="number" step="0.01" name="half_diet_rate" value="{{ old('half_diet_rate', $userSettings->half_diet_rate) }}" required
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Dieta Entera (€/día)</label>
                        <input type="number" step="0.01" name="full_diet_rate" value="{{ old('full_diet_rate', $userSettings->full_diet_rate) }}" required
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-1">Pernoctar (€/noche)</label>
                        <input type="number" step="0.01" name="overnight_rate" value="{{ old('overnight_rate', $userSettings->overnight_rate) }}" required
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-sm text-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-black shadow-sm">
                        💾 Guardar mi configuración
                    </button>
                </div>
            </form>
        </div>

        <!-- TARJETAS KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-4 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Total Periodo ({{ $kpis['count'] }})</div>
                <div class="text-2xl font-black text-teal-600 dark:text-teal-400 mt-1">{{ $fmt($kpis['total_amount']) }}</div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-amber-200/70 dark:border-amber-800/50 rounded-2xl p-4 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-amber-600">Pendientes ({{ $kpis['pending_count'] }})</div>
                <div class="text-2xl font-black text-amber-700 dark:text-amber-300 mt-1">{{ $fmt($kpis['pending_amount']) }}</div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-blue-200/70 dark:border-blue-800/50 rounded-2xl p-4 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-blue-600">Presentadas ({{ $kpis['submitted_count'] }})</div>
                <div class="text-2xl font-black text-blue-700 dark:text-blue-300 mt-1">{{ $fmt($kpis['submitted_amount']) }}</div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-emerald-200/70 dark:border-emerald-800/50 rounded-2xl p-4 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Cobradas ({{ $kpis['paid_count'] }})</div>
                <div class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $fmt($kpis['paid_amount']) }}</div>
            </div>
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-4 shadow-sm">
                <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Kilómetros</div>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format((float) $kpis['total_km'], 1, ',', '.') }} km</div>
            </div>
        </div>

        <!-- TABLA DE DIETAS -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 dark:bg-gray-800/70 text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-3 py-3 w-10 text-center">
                                <input type="checkbox" :checked="allSelected" @change="toggleAll($event.target.checked)"
                                       class="rounded border-gray-300 dark:border-gray-600 text-teal-600 focus:ring-teal-500 cursor-pointer"
                                       title="Seleccionar todas las dietas mostradas">
                            </th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Asunto / Evento</th>
                            <th class="px-4 py-3">Destino</th>
                            <th class="px-4 py-3">Beneficiario</th>
                            <th class="px-4 py-3 text-right">Km</th>
                            <th class="px-4 py-3 text-right">Total A</th>
                            <th class="px-4 py-3 text-right">Total B</th>
                            <th class="px-4 py-3 text-right">Total A+B</th>
                            <th class="px-4 py-3 text-center">Docs</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($items as $item)
                            @php
                                $act = $item['activity'];
                                $d = $item['data'];
                                $st = $item['status'];
                                $badgeClass = match($st) {
                                    'paid' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    'submitted' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                                    'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                                    default => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition-colors"
                                :class="selectedIds.includes({{ $act->id }}) ? 'bg-teal-50/60 dark:bg-teal-950/30' : ''">
                                <td class="px-3 py-3 text-center">
                                    <input type="checkbox" :checked="selectedIds.includes({{ $act->id }})" @change="toggleOne({{ $act->id }})"
                                           class="rounded border-gray-300 dark:border-gray-600 text-teal-600 focus:ring-teal-500 cursor-pointer">
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-gray-600 dark:text-gray-300">
                                    {{ $item['travel_date_obj']->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('teams.activities.show', [$team, $act]) }}" class="font-bold text-gray-900 dark:text-white hover:text-teal-600">
                                        {{ $act->title }}
                                    </a>
                                    @if(!empty($d['entity_name']))
                                        <div class="text-[11px] text-gray-400">{{ $d['entity_name'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $d['destination'] ?: '—' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-xs">{{ $d['beneficiary_name'] ?: ($act->creator?->name ?? '—') }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float) ($d['distance_km'] ?? 0), 1, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs">{{ $fmt($d['total_a'] ?? 0) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs">{{ $fmt($d['total_b'] ?? 0) }}</td>
                                <td class="px-4 py-3 text-right font-black text-teal-700 dark:text-teal-300 whitespace-nowrap">{{ $fmt($d['total_amount'] ?? 0) }}</td>
                                <td class="px-4 py-3 text-center text-xs whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 font-bold" title="Tickets de gasto">
                                        🧾 {{ $item['receipts_count'] }}
                                    </span>
                                    @if(($item['accreditations_count'] ?? 0) > 0)
                                        <span class="ml-1 px-2 py-0.5 rounded-lg bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300 font-bold" title="Documentos acreditativos (actas, títulos, certificados)">
                                            📜 {{ $item['accreditations_count'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @can('update', $act)
                                        <form action="{{ route('teams.allowances.status', [$team, $act]) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" onchange="this.form.submit()"
                                                    class="text-xs font-bold rounded-xl border-0 py-1 pl-2.5 pr-7 cursor-pointer {{ $badgeClass }}">
                                                @foreach($statusLabels as $sk => $sl)
                                                    <option value="{{ $sk }}" {{ $st === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $badgeClass }}">{{ $statusLabels[$st] ?? $st }}</span>
                                    @endcan
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('teams.activities.show', [$team, $act]) }}" class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-teal-100 text-xs" title="Ver dieta">👁️</a>
                                        <a href="{{ route('teams.allowances.pdf', [$team, $act, 'include_tickets' => 1, 'include_accreditations' => 1, 'include_attachments' => 1]) }}" class="p-1.5 rounded-lg bg-teal-50 dark:bg-teal-900/30 hover:bg-teal-100 text-xs" title="Descargar PDF oficial con tickets, actas y adjuntos">📄</a>
                                        <form action="{{ route('teams.allowances.sign', [$team, $act]) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="include_tickets" value="1">
                                            <input type="hidden" name="include_accreditations" value="1">
                                            <input type="hidden" name="include_attachments" value="1">
                                            <button type="submit" class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 hover:bg-indigo-100 text-xs" title="Enviar a firma electrónica (Sede / AutoFirma)">✍️</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-6 py-12 text-center text-gray-400">
                                    No hay dietas registradas en el rango de fechas seleccionado.
                                    <div class="mt-3">
                                        <a href="{{ route('teams.activities.create', [$team, 'type' => 'allowance']) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-teal-600 text-white text-xs font-black">
                                            + Crear primera dieta
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BARRA FLOTANTE DE SELECCIÓN MÚLTIPLE E IMPRESIÓN AVANZADA -->
        <div x-show="selectedIds.length > 0"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-4"
             x-cloak
             class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 w-[96%] max-w-5xl bg-slate-900/95 dark:bg-slate-950/95 text-white backdrop-blur-md border border-slate-700/80 rounded-2xl shadow-2xl px-4 py-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-teal-500/20 border border-teal-400/40 text-teal-200 text-xs font-black">
                        <span x-text="selectedIds.length"></span> seleccionada(s) · <span x-text="fmtEur(selectedTotal)"></span>
                    </span>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-200 cursor-pointer select-none">
                        <input type="checkbox" x-model="includeSummary" class="rounded border-slate-600 bg-slate-800 text-teal-500 focus:ring-teal-500">
                        <span>Portada resumen</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-200 cursor-pointer select-none">
                        <input type="checkbox" x-model="includeTickets" class="rounded border-slate-600 bg-slate-800 text-teal-500 focus:ring-teal-500">
                        <span>🧾 + Tickets (img/PDF)</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-200 cursor-pointer select-none">
                        <input type="checkbox" x-model="includeAccreditations" class="rounded border-slate-600 bg-slate-800 text-sky-400 focus:ring-sky-400">
                        <span>📜 + Actas/Docs</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-200 cursor-pointer select-none">
                        <input type="checkbox" x-model="includeAttachments" class="rounded border-slate-600 bg-slate-800 text-indigo-400 focus:ring-indigo-400">
                        <span>📎 + Adjuntos</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" :disabled="exporting"
                            @click="requestBatchExport('{{ route('teams.allowances.batch.pdf', $team) }}', { include_summary: includeSummary ? 1 : 0, include_tickets: includeTickets ? 1 : 0, include_accreditations: includeAccreditations ? 1 : 0, include_attachments: includeAttachments ? 1 : 0, inline: 1 })"
                            class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-600 text-xs font-bold transition-colors disabled:opacity-50">
                        👁️ Vista previa
                    </button>
                    <button type="button" :disabled="exporting"
                            @click="requestBatchExport('{{ route('teams.allowances.batch.pdf', $team) }}', { include_summary: includeSummary ? 1 : 0, include_tickets: includeTickets ? 1 : 0, include_accreditations: includeAccreditations ? 1 : 0, include_attachments: includeAttachments ? 1 : 0, inline: 0 })"
                            class="px-3.5 py-1.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 text-xs font-black shadow-sm transition-colors disabled:opacity-50">
                        🖨️ Imprimir / PDF Lote
                    </button>
                    <button type="button"
                            @click="submitBatch('{{ route('teams.allowances.batch.sign', $team) }}', { include_summary: includeSummary ? 1 : 0, include_tickets: includeTickets ? 1 : 0, include_accreditations: includeAccreditations ? 1 : 0, include_attachments: includeAttachments ? 1 : 0 }, false)"
                            class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black shadow-sm transition-colors"
                            title="Generar Acuerdo de firma electrónica con el dossier PDF seleccionado para firmarlo con AutoFirma">
                        ✍️ Firmar en Sede
                    </button>
                    <button type="button"
                            @click="submitBatch('{{ route('teams.allowances.batch.csv', $team) }}', {}, false)"
                            class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-colors">
                        📊 CSV
                    </button>
                    <button type="button" :disabled="exporting"
                            @click="requestBatchExport('{{ route('teams.allowances.batch.json', $team) }}', { include_tickets: includeTickets ? 1 : 0, include_accreditations: includeAccreditations ? 1 : 0 })"
                            class="px-3 py-1.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold transition-colors disabled:opacity-50"
                            title="Exportar dietas seleccionadas en JSON (incluye adjuntos marcados, reimportable)">
                        📦 JSON
                    </button>
                    @if(auth()->user()->sync_with_cth)
                        <button type="button"
                                @click="syncingCth = true; submitBatch('{{ route('teams.allowances.sync.cth', $team) }}', {}, false)"
                                :disabled="syncingCth"
                                class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition-colors disabled:opacity-50"
                                title="Sincronizar las dietas seleccionadas con sientiaCTH">
                            🔄 Sync CTH
                        </button>
                    @endif
                    <button type="button"
                            @click="if (confirm('¿Recalcular importes y datos de entidad de las ' + selectedIds.length + ' dietas seleccionadas con las tarifas actuales?')) submitBatch('{{ route('teams.allowances.batch.recalculate', $team) }}', {}, false)"
                            class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black transition-colors"
                            title="Recalcular importes, tarifas y datos de entidad de las dietas seleccionadas">
                        🧮 Recalcular
                    </button>
                    <select @change="if ($event.target.value) { submitBatch('{{ route('teams.allowances.batch.status', $team) }}', { status: $event.target.value }, false); $event.target.value = ''; }"
                            class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold border-0 cursor-pointer transition-colors"
                            title="Cambiar estado de todas las dietas seleccionadas">
                        <option value="">🔄 Cambiar estado...</option>
                        @foreach($statusLabels as $sk => $sl)
                            <option value="{{ $sk }}">{{ $sl }}</option>
                        @endforeach
                    </select>
                    <button type="button" @click="selectedIds = []"
                            class="p-1.5 rounded-xl bg-slate-800 hover:bg-red-600 text-slate-300 hover:text-white text-xs transition-colors" title="Limpiar selección">
                        ✕
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
