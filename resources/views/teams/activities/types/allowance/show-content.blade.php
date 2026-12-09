@php
    /** @var \App\Models\Activities\AllowanceActivity $allowance */
    $allowance = $activity->asSubtype();
    $d = $allowance->getAllowanceData();
    $status = $activity->status_value ?: 'pending';
    $statusLabels = \App\Models\Activities\AllowanceActivity::STATUS_LABELS;
    $receiptTypes = \App\Models\Activities\AllowanceActivity::RECEIPT_TYPES;
    $accreditationTypes = \App\Models\Activities\AllowanceActivity::ACCREDITATION_TYPES;

    $receipts = $activity->attachments()->where('category', 'receipt')->orderByDesc('created_at')->get();
    $accreditations = $activity->attachments()->where('category', 'accreditation')->orderByDesc('created_at')->get();
    $generalAttachments = $activity->attachments()->generalAttachments()->orderByDesc('created_at')->get();
    $receiptsSum = round((float) $receipts->sum('amount'), 2);
    $fmt = fn($v) => number_format((float) $v, 2, ',', '.') . ' €';
    $travelDateStr = !empty($d['travel_date']) ? \Carbon\Carbon::parse($d['travel_date'])->translatedFormat('l, j \d\e F \d\e Y') : '—';
    $issueDateStr = !empty($d['issue_date']) ? \Carbon\Carbon::parse($d['issue_date'])->translatedFormat('d/m/Y') : '—';
@endphp

<div class="space-y-6">
    <!-- BARRA DE ACCIONES Y CAMBIO RÁPIDO DE ESTADO -->
    <div class="bg-gradient-to-r from-teal-50 via-white to-emerald-50 dark:from-teal-950/30 dark:via-gray-900 dark:to-emerald-950/20 border border-teal-200/80 dark:border-teal-800/60 rounded-3xl p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[10px] font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 mr-1">Estado:</span>
                @foreach(['pending' => ['Pendiente', 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/40 dark:text-amber-200'], 'submitted' => ['Presentada', 'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-900/40 dark:text-blue-200'], 'paid' => ['Cobrada', 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-900/40 dark:text-emerald-200']] as $stKey => $stMeta)
                    @can('update', $activity)
                        <form action="{{ route('teams.allowances.status', [$team, $activity]) }}" method="POST" class="inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $stKey }}">
                            <button type="submit"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black border transition-all {{ $status === $stKey ? $stMeta[1] . ' ring-2 ring-offset-1 ring-teal-500 shadow-sm scale-105' : 'bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700 hover:border-teal-400' }}">
                                {{ $status === $stKey ? '✓ ' : '' }}{{ $stMeta[0] }}
                            </button>
                        </form>
                    @else
                        @if($status === $stKey)
                            <span class="px-3.5 py-1.5 rounded-xl text-xs font-black border {{ $stMeta[1] }}">{{ $stMeta[0] }}</span>
                        @endif
                    @endcan
                @endforeach

                @if(!empty($d['submitted_at']))
                    <span class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold ml-2">
                        Presentada: {{ \Carbon\Carbon::parse($d['submitted_at'])->format('d/m/Y') }}
                    </span>
                @endif
                @if(!empty($d['paid_at']))
                    <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold ml-2">
                        Cobrada: {{ \Carbon\Carbon::parse($d['paid_at'])->format('d/m/Y') }}
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('teams.allowances.pdf', [$team, $activity]) }}" class="flex flex-wrap items-center gap-2">
                    @if($receipts->count() > 0 || $accreditations->count() > 0 || $generalAttachments->count() > 0)
                        <div class="flex flex-wrap items-center gap-2 px-3 py-1.5 rounded-xl bg-white/90 dark:bg-gray-800/90 border border-teal-200/80 dark:border-teal-800/70 text-[11px] font-bold text-gray-700 dark:text-gray-200">
                            <span class="text-[10px] uppercase tracking-wider text-gray-400">Anexar al PDF:</span>
                            @if($receipts->count() > 0)
                                <label class="inline-flex items-center gap-1 cursor-pointer select-none text-amber-800 dark:text-amber-300">
                                    <input type="checkbox" name="include_tickets" value="1" checked class="rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                                    <span>🧾 Tickets ({{ $receipts->count() }})</span>
                                </label>
                            @endif
                            @if($accreditations->count() > 0)
                                <label class="inline-flex items-center gap-1 cursor-pointer select-none text-sky-800 dark:text-sky-300">
                                    <input type="checkbox" name="include_accreditations" value="1" checked class="rounded border-sky-300 text-sky-600 focus:ring-sky-500">
                                    <span>📜 Actas/Acreditativos ({{ $accreditations->count() }})</span>
                                </label>
                            @endif
                            @if($generalAttachments->count() > 0)
                                <label class="inline-flex items-center gap-1 cursor-pointer select-none text-indigo-800 dark:text-indigo-300">
                                    <input type="checkbox" name="include_attachments" value="1" checked class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>📎 Adjuntos ({{ $generalAttachments->count() }})</span>
                                </label>
                            @endif
                        </div>
                    @endif
                    <button type="submit" name="inline" value="1" formtarget="_blank"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:border-teal-500 transition-all shadow-sm">
                        👁️ Vista previa PDF
                    </button>
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black bg-teal-600 hover:bg-teal-700 text-white transition-all shadow-sm">
                        📄 Descargar Justificación PDF
                    </button>
                </form>
                <form method="POST" action="{{ route('teams.allowances.sign', [$team, $activity]) }}" class="inline">
                    @csrf
                    <input type="hidden" name="include_tickets" value="1">
                    <input type="hidden" name="include_accreditations" value="1">
                    <input type="hidden" name="include_attachments" value="1">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-indigo-600 hover:bg-indigo-700 text-white transition-all shadow-sm"
                            title="Generar Acuerdo de firma electrónica con AutoFirma para esta dieta">
                        ✍️ Firmar en Sede
                    </button>
                </form>
                <a href="{{ route('teams.allowances.reports', $team) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700 transition-all">
                    📊 Informes
                </a>
            </div>
        </div>
    </div>

    <!-- TARJETAS ECONÓMICAS RESUMEN -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Bloque A — Desplazamiento</div>
            <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ $fmt($d['total_a']) }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 space-y-0.5">
                @if((float) $d['distance_km'] > 0)
                    <div>🚗 {{ number_format((float) $d['distance_km'], 1, ',', '.') }} km × {{ number_format((float) $d['km_rate'], 2, ',', '.') }} €/km = <strong>{{ $fmt($d['own_vehicle_total']) }}</strong></div>
                @endif
                @if((float) $d['public_transport_amount'] > 0)
                    <div>🚆 Transporte público: <strong>{{ $fmt($d['public_transport_amount']) }}</strong></div>
                @endif
                @if((float) $d['other_travel_amount'] > 0)
                    <div>🛣️ Otros gastos: <strong>{{ $fmt($d['other_travel_amount']) }}</strong></div>
                @endif
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Bloque B — Dietas</div>
            <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ $fmt($d['total_b']) }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 space-y-0.5">
                @if(!$d['has_allowance_right'])
                    <div class="italic">Sin derecho a dieta</div>
                @else
                    @if((float) $d['half_diet_days'] > 0)
                        <div>🍽️ Media dieta: {{ $d['half_diet_days'] }} × {{ $fmt($d['half_diet_rate']) }} = <strong>{{ $fmt($d['half_diet_total']) }}</strong></div>
                    @endif
                    @if((float) $d['full_diet_days'] > 0)
                        <div>🍽️ Dieta entera: {{ $d['full_diet_days'] }} × {{ $fmt($d['full_diet_rate']) }} = <strong>{{ $fmt($d['full_diet_total']) }}</strong></div>
                    @endif
                    @if((float) $d['overnight_days'] > 0)
                        <div>🏨 Pernoctar: {{ $d['overnight_days'] }} × {{ $fmt($d['overnight_rate']) }} = <strong>{{ $fmt($d['overnight_total']) }}</strong></div>
                    @endif
                    @if((float) $d['total_b'] == 0)
                        <div class="text-gray-400">0 días registrados</div>
                    @endif
                @endif
            </div>
        </div>

        <div class="bg-teal-600 text-white rounded-2xl p-4 shadow-md flex flex-col justify-between">
            <div class="text-[10px] font-black uppercase tracking-widest opacity-85">Total a indemnizar A) + B)</div>
            <div class="text-3xl font-black mt-1">{{ $fmt($d['total_amount']) }}</div>
            <div class="text-xs opacity-90 mt-1">
                🧾 {{ $receipts->count() }} ticket(s)
                @if($receiptsSum > 0)
                    ({{ $fmt($receiptsSum) }})
                @endif
                &nbsp;·&nbsp; 📜 {{ $accreditations->count() }} acreditativo(s)
            </div>
        </div>
    </div>

    <!-- DETALLE DEL VIAJE Y AUTORIZACIÓN -->
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Entidad / Municipio</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5">{{ $d['entity_name'] ?: '—' }} @if(!empty($d['municipality']))({{ $d['municipality'] }})@endif</div>
        </div>
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Destino</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5">{{ $d['destination'] ?: '—' }}</div>
        </div>
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Fecha del viaje</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5 capitalize">{{ $travelDateStr }}</div>
        </div>
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Horario del viaje</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5">{{ $d['travel_schedule'] ?: '—' }}</div>
        </div>
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Beneficiario</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5">{{ trim(($d['beneficiary_treatment'] ?? '') . ' ' . ($d['beneficiary_name'] ?? '')) ?: '—' }}</div>
            @if(!empty($d['beneficiary_role']))
                <div class="text-[11px] text-gray-500">{{ $d['beneficiary_role'] }}</div>
            @endif
        </div>
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Autoriza</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5">{{ trim(($d['authorizer_treatment'] ?? '') . ' ' . ($d['authorizer_name'] ?? '')) ?: '—' }}</div>
            @if(!empty($d['authorizer_role']))
                <div class="text-[11px] text-gray-500">{{ $d['authorizer_role'] }}</div>
            @endif
        </div>
        @if(!empty($d['vehicle_plate']))
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Matrícula</div>
            <div class="font-mono font-bold text-gray-900 dark:text-white mt-0.5">{{ $d['vehicle_plate'] }}</div>
        </div>
        @endif
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Fecha justificante</div>
            <div class="font-bold text-gray-900 dark:text-white mt-0.5">{{ $issueDateStr }}</div>
        </div>
        @if(!empty($d['cth_synced_at']))
        <div>
            <div class="text-[10px] font-black uppercase tracking-widest text-gray-400">Sincronización CTH</div>
            <div class="text-xs font-bold text-teal-600 dark:text-teal-400 mt-0.5">
                🔄 Sincronizado {{ \Carbon\Carbon::parse($d['cth_synced_at'])->diffForHumans() }}
            </div>
        </div>
        @endif
    </div>

    <!-- BLOQUE DIFERENCIADO: TICKETS Y JUSTIFICANTES -->
    <div class="bg-amber-50/50 dark:bg-amber-950/15 border border-amber-200 dark:border-amber-800/60 rounded-3xl p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-black uppercase tracking-wider text-amber-900 dark:text-amber-300 flex items-center gap-2">
                    <span>🧾</span> Tickets y Justificantes ({{ $receipts->count() }})
                </h4>
                <p class="text-xs text-amber-800/80 dark:text-amber-300/70">
                    Justificantes económicos de gastos (peajes, aparcamiento, billetes, comidas, hotel). Separados de documentos acreditativos y adjuntos generales.
                </p>
            </div>
            @if($receiptsSum > 0)
                <span class="px-3 py-1 rounded-xl bg-amber-100 dark:bg-amber-900/40 text-xs font-black text-amber-900 dark:text-amber-200">
                    Importe en tickets: {{ $fmt($receiptsSum) }}
                </span>
            @endif
        </div>

        @can('attach', $activity)
        <form action="{{ route('teams.activities.attachments.upload', [$team, $activity]) }}" method="POST" enctype="multipart/form-data"
              class="bg-white dark:bg-gray-900 border border-amber-200/70 dark:border-amber-800/50 rounded-2xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf
            <input type="hidden" name="category" value="receipt">
            <div class="md:col-span-3">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Tipo</label>
                <select name="receipt_type" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                    @foreach($receiptTypes as $rKey => $rLabel)
                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Concepto / descripción</label>
                <input type="text" name="label" placeholder="Ej. Peaje AP-46, Factura hotel..."
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
            </div>
            <div class="md:col-span-2">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Importe (€)</label>
                <input type="number" step="0.01" min="0" name="amount" placeholder="0.00"
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
            </div>
            <div class="md:col-span-3">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Archivo(s)</label>
                <input type="file" name="files[]" multiple required accept=".pdf,image/*"
                       class="w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-800 cursor-pointer">
            </div>
            <div class="md:col-span-1">
                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black transition-colors">
                    Subir
                </button>
            </div>
        </form>
        @endcan

        @if($receipts->isEmpty())
            <div class="text-center py-6 text-xs text-amber-800/70 dark:text-amber-300/60 italic">
                Aún no hay tickets ni justificantes adjuntos a esta dieta.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($receipts as $receipt)
                    <div class="flex items-center justify-between gap-3 bg-white dark:bg-gray-900 border border-amber-200/70 dark:border-amber-800/50 rounded-2xl p-3 shadow-sm">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 flex items-center justify-center text-lg shrink-0">
                                {{ $receipt->isImage() ? '🖼️' : ($receipt->isPdf() ? '📄' : '🧾') }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                    {{ $receipt->label ?: $receipt->file_name }}
                                </div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 flex flex-wrap items-center gap-2 mt-0.5">
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100/80 dark:bg-amber-900/40 text-amber-800 dark:text-amber-200 text-[10px] font-bold">
                                        {{ $receiptTypes[$receipt->receipt_type] ?? 'Justificante' }}
                                    </span>
                                    @if($receipt->amount !== null)
                                        <span class="font-black text-teal-700 dark:text-teal-300">{{ $fmt($receipt->amount) }}</span>
                                    @endif
                                    <span>{{ $receipt->file_size_human }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @can('update', $activity)
                                @if(($receipt->isImage() || $receipt->isPdf()) && $receipt->disk !== 'google_drive')
                                    <button type="button"
                                        onclick="analyzeAllowanceReceiptWithAi(this, '{{ route('teams.allowances.receipts.analyze', [$team, $activity, $receipt]) }}', '{{ route('teams.allowances.receipts.apply-ai', [$team, $activity, $receipt]) }}')"
                                        class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-[11px] font-black shadow-sm transition-all"
                                        title="Leer ticket con Ax.ia y completar datos faltantes">
                                        ✨ IA
                                    </button>
                                @endif
                            @endcan
                            <a href="{{ route('teams.activities.attachments.view', [$team, $activity, $receipt]) }}" target="_blank"
                               class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-teal-600" title="Ver">
                                👁️
                            </a>
                            <a href="{{ route('teams.activities.attachments.download', [$team, $activity, $receipt]) }}"
                               class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-teal-600" title="Descargar">
                                ⬇️
                            </a>
                            @can('update', $activity)
                                <form action="{{ route('teams.activities.attachments.destroy', [$team, $activity, $receipt]) }}" method="POST" onsubmit="return confirm('¿Eliminar este justificante?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Eliminar">
                                        🗑️
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- BLOQUE DIFERENCIADO: DOCUMENTOS ACREDITATIVOS (ACTA, CERTIFICADO, TÍTULO, CONVOCATORIA) -->
    <div class="bg-sky-50/50 dark:bg-sky-950/15 border border-sky-200 dark:border-sky-800/60 rounded-3xl p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-black uppercase tracking-wider text-sky-900 dark:text-sky-300 flex items-center gap-2">
                    <span>📜</span> Documentos Acreditativos de Asistencia / Actividad ({{ $accreditations->count() }})
                </h4>
                <p class="text-xs text-sky-800/80 dark:text-sky-300/70">
                    Acta de la reunión, certificado de asistencia, título o diploma del congreso, convocatoria oficial o comisión de servicio.
                </p>
            </div>
        </div>

        @can('attach', $activity)
        <form action="{{ route('teams.activities.attachments.upload', [$team, $activity]) }}" method="POST" enctype="multipart/form-data"
              class="bg-white dark:bg-gray-900 border border-sky-200/70 dark:border-sky-800/50 rounded-2xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf
            <input type="hidden" name="category" value="accreditation">
            <div class="md:col-span-3">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Tipo de documento</label>
                <select name="receipt_type" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
                    @foreach($accreditationTypes as $aKey => $aLabel)
                        <option value="{{ $aKey }}">{{ $aLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Descripción / título</label>
                <input type="text" name="label" placeholder="Ej. Acta reunión 27/03, Certificado asistencia, Diploma..."
                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white outline-none">
            </div>
            <div class="md:col-span-4">
                <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Archivo(s)</label>
                <input type="file" name="files[]" multiple required accept=".pdf,image/*,.doc,.docx,.odt"
                       class="w-full text-xs text-gray-600 dark:text-gray-300 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-100 file:text-sky-800 cursor-pointer">
            </div>
            <div class="md:col-span-1">
                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black transition-colors">
                    Subir
                </button>
            </div>
        </form>
        @endcan

        @if($accreditations->isEmpty())
            <div class="text-center py-5 text-xs text-sky-800/70 dark:text-sky-300/60 italic">
                Aún no hay documentos acreditativos (actas, certificados, títulos...) adjuntos a esta dieta.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($accreditations as $doc)
                    <div class="flex items-center justify-between gap-3 bg-white dark:bg-gray-900 border border-sky-200/70 dark:border-sky-800/50 rounded-2xl p-3 shadow-sm">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-sky-100 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 flex items-center justify-center text-lg shrink-0">
                                {{ $doc->isImage() ? '🖼️' : ($doc->isPdf() ? '📜' : '📄') }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                    {{ $doc->label ?: $doc->file_name }}
                                </div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 flex flex-wrap items-center gap-2 mt-0.5">
                                    <span class="px-1.5 py-0.5 rounded bg-sky-100/80 dark:bg-sky-900/40 text-sky-800 dark:text-sky-200 text-[10px] font-bold">
                                        {{ $accreditationTypes[$doc->receipt_type] ?? 'Documento acreditativo' }}
                                    </span>
                                    <span>{{ $doc->file_size_human }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('teams.activities.attachments.view', [$team, $activity, $doc]) }}" target="_blank"
                               class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-sky-600" title="Ver">
                                👁️
                            </a>
                            <a href="{{ route('teams.activities.attachments.download', [$team, $activity, $doc]) }}"
                               class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-sky-600" title="Descargar">
                                ⬇️
                            </a>
                            @can('update', $activity)
                                <form action="{{ route('teams.activities.attachments.destroy', [$team, $activity, $doc]) }}" method="POST" onsubmit="return confirm('¿Eliminar este documento acreditativo?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-red-50 dark:bg-red-900/20 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Eliminar">
                                        🗑️
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@can('update', $activity)
<script>
async function analyzeAllowanceReceiptWithAi(btn, analyzeUrl, applyUrl) {
    const isDark = document.documentElement.classList.contains('dark');
    const bg = isDark ? '#0f172a' : '#ffffff';
    const fg = isDark ? '#f1f5f9' : '#1e293b';
    const receiptTypes = @json($receiptTypes);

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳...';

    Swal.fire({
        title: 'Leyendo justificante con Ax.ia...',
        html: '<p class="text-xs opacity-75">Extrayendo tipo de gasto, concepto, fecha, destino e importe.</p>',
        allowOutsideClick: false,
        showConfirmButton: false,
        background: bg,
        color: fg,
        didOpen: () => Swal.showLoading(),
    });

    try {
        const res = await fetch(analyzeUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'No se pudo analizar el justificante.');
        }

        const ex = data.extracted || {};
        const tk = data.ticket || {};
        const al = data.allowance || {};
        const missing = data.missing || {};

        const finalType   = ex.receipt_type || tk.receipt_type || 'other';
        const finalLabel  = (tk.label && tk.label.trim() !== '') ? tk.label : (ex.label || ex.merchant || '');
        const finalAmount = (tk.amount !== null && tk.amount !== undefined && tk.amount !== '')
            ? tk.amount
            : (ex.amount !== null && ex.amount !== undefined ? ex.amount : '');

        const esc = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

        const typeOptionsHtml = Object.entries(receiptTypes).map(([k, v]) =>
            `<option value="${esc(k)}" ${k === finalType ? 'selected' : ''}>${esc(v)}</option>`
        ).join('');

        const suggestedField = ex.suggested_allowance_field || 'none';
        const hasAmountSuggestion = suggestedField !== 'none' && Number(finalAmount) > 0;
        const inputCls = isDark
            ? 'w-full rounded-xl px-3 py-2 text-xs bg-slate-800 border border-slate-700 text-slate-100'
            : 'w-full rounded-xl px-3 py-2 text-xs bg-gray-50 border border-gray-200 text-gray-900';

        let extraSuggestionsHtml = '';
        if (ex.destination) {
            extraSuggestionsHtml += `
                <label class="flex items-start gap-2 text-left text-xs mt-2 cursor-pointer">
                    <input type="checkbox" id="ai-apply-dest" class="mt-0.5 rounded text-teal-600" ${missing.destination ? 'checked' : ''}>
                    <span>Completar <strong>Destino</strong> de la dieta: <input type="text" id="ai-dest" value="${esc(ex.destination)}" class="${inputCls} mt-1"></span>
                </label>`;
        }
        if (ex.receipt_date) {
            extraSuggestionsHtml += `
                <label class="flex items-start gap-2 text-left text-xs mt-2 cursor-pointer">
                    <input type="checkbox" id="ai-apply-date" class="mt-0.5 rounded text-teal-600" ${missing.travel_date ? 'checked' : ''}>
                    <span>Usar <strong>Fecha del viaje</strong>: <input type="date" id="ai-date" value="${esc(ex.receipt_date)}" class="${inputCls} mt-1"></span>
                </label>`;
        }
        if (ex.travel_schedule) {
            extraSuggestionsHtml += `
                <label class="flex items-start gap-2 text-left text-xs mt-2 cursor-pointer">
                    <input type="checkbox" id="ai-apply-sched" class="mt-0.5 rounded text-teal-600" ${missing.travel_schedule ? 'checked' : ''}>
                    <span>Completar <strong>Horario del viaje</strong>: <input type="text" id="ai-sched" value="${esc(ex.travel_schedule)}" class="${inputCls} mt-1"></span>
                </label>`;
        }
        if (Number(finalAmount) > 0) {
            extraSuggestionsHtml += `
                <div class="mt-3 text-left">
                    <label class="block text-[11px] font-bold uppercase opacity-75 mb-1">¿Sumar este importe al Bloque A de la dieta?</label>
                    <select id="ai-apply-amount-to" class="${inputCls}">
                        <option value="none" ${!hasAmountSuggestion ? 'selected' : ''}>No modificar importes de la dieta (solo guardar en el ticket)</option>
                        <option value="public_transport_amount" ${suggestedField === 'public_transport_amount' ? 'selected' : ''}>+ Sumar a Billete de transporte público (actual: ${Number(al.public_transport_amount || 0).toFixed(2)} €)</option>
                        <option value="other_travel_amount" ${suggestedField === 'other_travel_amount' ? 'selected' : ''}>+ Sumar a Peajes / Aparcamiento / Otros (actual: ${Number(al.other_travel_amount || 0).toFixed(2)} €)</option>
                    </select>
                </div>`;
        }

        const modalHtml = `
            <div class="text-left space-y-3">
                ${ex.summary ? `<div class="p-2.5 rounded-xl text-xs ${isDark ? 'bg-violet-950/50 border border-violet-800 text-violet-200' : 'bg-violet-50 border border-violet-200 text-violet-900'}"><strong>✨ Ax.ia detectó:</strong> ${esc(ex.summary)}</div>` : ''}
                <div>
                    <label class="block text-[11px] font-bold uppercase opacity-75 mb-1">Tipo de justificante</label>
                    <select id="ai-receipt-type" class="${inputCls}">${typeOptionsHtml}</select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase opacity-75 mb-1">Concepto / Etiqueta del ticket</label>
                    <input type="text" id="ai-receipt-label" value="${esc(finalLabel)}" class="${inputCls}">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase opacity-75 mb-1">Importe detectado (€)</label>
                    <input type="number" step="0.01" min="0" id="ai-receipt-amount" value="${esc(finalAmount)}" placeholder="Sin importe" class="${inputCls}">
                </div>
                ${extraSuggestionsHtml ? `<div class="pt-2 border-t ${isDark ? 'border-slate-700' : 'border-gray-200'}"><div class="text-[11px] font-black uppercase text-teal-600 dark:text-teal-400">Datos sugeridos para la dieta</div>${extraSuggestionsHtml}</div>` : ''}
            </div>
        `;

        const confirmRes = await Swal.fire({
            title: '✨ Datos leídos del justificante',
            html: modalHtml,
            width: 540,
            showCancelButton: true,
            confirmButtonText: 'Aplicar datos',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#0d9488',
            background: bg,
            color: fg,
            preConfirm: () => {
                const payload = {
                    receipt_type: document.getElementById('ai-receipt-type')?.value || 'other',
                    label: document.getElementById('ai-receipt-label')?.value || '',
                    amount: document.getElementById('ai-receipt-amount')?.value || null,
                    apply_destination: document.getElementById('ai-apply-dest')?.checked || false,
                    destination: document.getElementById('ai-dest')?.value || '',
                    apply_travel_date: document.getElementById('ai-apply-date')?.checked || false,
                    travel_date: document.getElementById('ai-date')?.value || '',
                    apply_schedule: document.getElementById('ai-apply-sched')?.checked || false,
                    travel_schedule: document.getElementById('ai-sched')?.value || '',
                    apply_amount_to: document.getElementById('ai-apply-amount-to')?.value || 'none',
                };
                return payload;
            }
        });

        if (!confirmRes.isConfirmed) return;

        const applyResp = await fetch(applyUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(confirmRes.value),
        });
        const applyJson = await applyResp.json();
        if (!applyResp.ok || !applyJson.success) {
            throw new Error(applyJson.message || 'No se pudieron guardar los datos.');
        }

        await Swal.fire({
            icon: 'success',
            title: '¡Listo!',
            text: applyJson.message || 'Datos actualizados.',
            timer: 1500,
            showConfirmButton: false,
            background: bg,
            color: fg,
        });
        window.location.reload();
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'No se pudo analizar el ticket',
            text: err.message || 'Error inesperado al contactar con Ax.ia.',
            background: bg,
            color: fg,
        });
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}
</script>
@endcan
