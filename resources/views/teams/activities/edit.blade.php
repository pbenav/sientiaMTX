<x-app-layout>
    @section('title', $activity->title . ' — ' . $team->name)

    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('teams.activities.show', [$team, $activity]) }}"
                class="text-gray-500 hover:text-gray-900 dark:hover:text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div>
                @include('teams.partials.breadcrumb')
                <div class="flex items-center gap-4">
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white heading truncate flex items-center gap-2">
                        <span class="truncate">{{ $activity->title }}</span>
                        <span class="ml-2 text-sm font-medium text-gray-500 bg-gray-100 dark:bg-gray-800 dark:text-gray-400 px-2 py-1 rounded-md shrink-0">
                            @if ($activity->is_template)
                                @if(isset($activity->metadata['assignment_mode']) && $activity->metadata['assignment_mode'] === 'shared')
                                    {{ __('activities.collaborative_task') ?? 'Tarea Colaborativa' }}
                                @else
                                    {{ __('activities.plan_master') ?? 'Plan Maestro' }}
                                @endif
                            @else
                                {{ $activity->type_label }}
                            @endif
                        </span>
                    </h1>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="w-full sm:px-6 lg:px-8 py-6">
        <div class="flex flex-col transition-all duration-300" x-data="{ 
    activeTab: '{{ request('tab', 'general') }}',
    setActiveTab(t) {
        this.activeTab = t;
        const url = new URL(window.location);
        url.searchParams.set('tab', t);
        window.history.replaceState({}, '', url);
    }
}">
            <form id="edit-activity-form" method="POST" action="{{ route('teams.activities.update', [$team, $activity]) }}" class="contents" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <input type="hidden" name="type" value="{{ $activity->type }}">
                <input type="hidden" name="tab" :value="activeTab">

                @php
                    $isAnotherUserCreator = $activity->created_by_id && $activity->created_by_id !== auth()->id();
                    $isExternalEvent = data_get($activity->metadata, 'is_external_event', false)
                        || data_get($activity->metadata, 'google_is_organizer') === false;
                    $originalOwnerName = $isExternalEvent
                        ? (data_get($activity->metadata, 'google_organizer_name') ?: data_get($activity->metadata, 'google_organizer_email', 'un organizador externo'))
                        : ($activity->creator?->name ?? 'otro usuario');
                    $hasAutoprogram = (bool) $activity->is_autoprogrammable;
                    $autoSettings = data_get($activity->metadata, 'autoprogram_settings', []);
                @endphp

                @if ($isAnotherUserCreator || $isExternalEvent)
                    <div class="mb-6 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/40 rounded-2xl p-4 flex items-center gap-3">
                        <div class="shrink-0 p-2 bg-amber-100 dark:bg-amber-800/40 text-amber-600 dark:text-amber-300 rounded-xl">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-amber-900 dark:text-amber-200">
                                {{ $isExternalEvent ? 'Evento de organizador externo (Google Calendar)' : 'Actividad programada por otra persona' }}
                            </p>
                            <p class="text-[11px] text-amber-700 dark:text-amber-300/80 mt-0.5">
                                Esta actividad fue convocada originalmente por <strong>{{ $originalOwnerName }}</strong>. Al guardar cambios podrás elegir entre modificar la original o <strong>crear una actividad paralela</strong> para la misma fecha y hora sin alterar la de otra persona.
                            </p>
                        </div>
                    </div>
                @endif
                    <!-- Tabs Nav -->
                    <div class="flex gap-4 border-b border-gray-200 dark:border-gray-800 pb-2 mb-6 overflow-x-auto">
                        <button type="button" @click="setActiveTab('general')" :class="activeTab === 'general' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('General') }}</button>
                        @if($activity->type === 'document')
                            <button type="button" @click="activeTab = 'chapters'" :class="activeTab === 'chapters' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Capítulos') }}</button>
                        @endif
                        <button type="button" @click="activeTab = 'planning'" :class="activeTab === 'planning' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Planificación y Estado') }}</button>
                        <button type="button" @click="activeTab = 'team'" :class="activeTab === 'team' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Equipo y Ejecución') }}</button>
                        <button type="button" @click="activeTab = 'context'" :class="activeTab === 'context' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Contexto y Vinculaciones') }}</button>
                        <button type="button" @click="setActiveTab('attachments')" :class="activeTab === 'attachments' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Adjuntos') }}</button>
                    </div>

                    <div x-show="activeTab === 'general'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                        <!-- BLOCK: {{ __('Título de la Actividad') }} -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-1">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    {{ __('Título de la Actividad') }}
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Identificación principal</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div>
                    <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('Título de la Actividad') }}</label>
                    <input type="text" name="title" value="{{ old('title', $activity->title) }}" required
                        class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-2xl px-4 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none transition-all"
                        placeholder="Ej. Redactar el acta de inicio...">
                    @error('title')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>
        </div>
    </div>

                        <!-- BLOCK: Descripción -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-2">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    Descripción
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Detalles y contexto de la actividad</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div>
                    <x-markdown-editor
                        name="description"
                        id="description"
                        :value="old('description', $activity->description)"
                        :label="__('Descripción o Contenido')"
                        rows="4"
                        :upload-url="route('teams.forum.upload_image', $team)"
                        :mentions-url="route('teams.mentions', $team)"
                    />
                </div>
        </div>
    </div>

                        <!-- BLOCK: Información Específica -->
    @if (in_array($activity->type, ['document', 'link', 'agreement', 'meeting', 'allowance']))
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-4">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    Información Específica
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Campos dinámicos según el tipo de actividad</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">

                    @if ($activity->type === 'document')
                        <!-- DOCUMENTO ESPECÍFICO -->
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">
                                {{ __('This activity is a collaborative document accessible via OnlyOffice.') }}
                            </p>
                            <div class="mt-4">
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Current Version') }}</label>
                                <input type="text" name="version" value="{{ old('version', data_get($activity->metadata, 'version', '1.0.0')) }}" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2 text-sm text-gray-900 dark:text-white outline-none">
                            </div>
                        </div>
                    @elseif ($activity->type === 'link')
                        <!-- ENLACE ESPECÍFICO (CRUD) -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Link Collection') }}</label>
                            <x-link-crud :initialLinks="old('metadata.links', data_get($activity->metadata, 'links', []))" />
                            @error('metadata.links')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    @elseif ($activity->type === 'allowance')
                        @include('teams.activities.types.allowance.fields')
                    @elseif ($activity->type === 'agreement')
                        @php
                            $agreementMeta = $activity->metadata ?? [];
                            $hasMemberSig = collect($agreementMeta['member_signatures'] ?? [])->contains(fn($s) => !empty($s['signed_at']));
                            $hasGuestSig  = collect($agreementMeta['guests'] ?? [])->contains(fn($g) => !empty($g['signed_at']));
                            $isTermsLocked = $hasMemberSig || $hasGuestSig;
                            $agreementSigSource = old('metadata.signature_source', $agreementMeta['signature_source'] ?? 'generated');
                            $agreementSourceIds = array_map('intval', old('metadata.source_attachment_ids', $agreementMeta['source_attachment_ids'] ?? []));
                            $agreementSignableAtts = app(\App\Services\SignableAttachmentService::class)->listSignableAttachments($activity);
                        @endphp
                        <!-- DECISIÓN ESPECÍFICO -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{ sigSource: '{{ $agreementSigSource }}', sigAttIds: @js($agreementSourceIds) }">
                            <div class="md:col-span-2">
                                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed mb-4">
                                    Define los detalles del acuerdo. Puedes redactar los términos para generar un PDF o elegir firmar directamente uno o varios archivos PDF/Office/Drive adjuntos.
                                </p>

                                @if (!$isTermsLocked)
                                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 space-y-3 mb-4">
                                        <input type="hidden" name="metadata[signature_source]" :value="sigSource">
                                        <label class="block text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            Documento objeto de firma
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <button type="button" @click="sigSource = 'generated'"
                                                    :class="sigSource === 'generated' ? 'border-violet-500 bg-violet-50/70 dark:bg-violet-950/30 text-violet-800 dark:text-violet-200 ring-1 ring-violet-500' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400'"
                                                    class="p-3 rounded-xl border text-left transition-all">
                                                <div class="text-xs font-bold">Texto de Términos del Acuerdo</div>
                                                <div class="text-[10px] opacity-75 mt-0.5">Genera el PDF a firmar desde el editor inferior.</div>
                                            </button>
                                            <button type="button" @click="sigSource = 'attachments'"
                                                    :class="sigSource === 'attachments' ? 'border-violet-500 bg-violet-50/70 dark:bg-violet-950/30 text-violet-800 dark:text-violet-200 ring-1 ring-violet-500' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400'"
                                                    class="p-3 rounded-xl border text-left transition-all">
                                                <div class="text-xs font-bold">PDF(s) adjunto(s) directamente</div>
                                                <div class="text-[10px] opacity-75 mt-0.5">Sin generar PDF de texto; firma tus archivos (Local, Drive u OnlyOffice).</div>
                                            </button>
                                        </div>

                                        <div x-show="sigSource === 'attachments'" x-cloak class="space-y-2 pt-1">
                                            @if($agreementSignableAtts->isEmpty())
                                                <p class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3">
                                                    No hay adjuntos PDF, de Google Drive ni de OnlyOffice en este acuerdo todavía. Sube primero el archivo y luego selecciónalo aquí o desde la ficha del acuerdo.
                                                </p>
                                            @else
                                                <div class="max-h-44 overflow-y-auto custom-scrollbar space-y-1.5 pr-1">
                                                    @foreach($agreementSignableAtts as $att)
                                                        <label class="flex items-center justify-between gap-2.5 p-2.5 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 hover:border-violet-400 cursor-pointer">
                                                            <div class="flex items-center gap-2.5 min-w-0">
                                                                <input type="checkbox"
                                                                       name="metadata[source_attachment_ids][]"
                                                                       value="{{ $att['id'] }}"
                                                                       x-model.number="sigAttIds"
                                                                       class="rounded border-gray-300 dark:border-gray-600 text-violet-600 focus:ring-violet-500 w-4 h-4 shrink-0">
                                                                <div class="min-w-0">
                                                                    <div class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate">{{ $att['file_name'] }}</div>
                                                                    <div class="text-[10px] text-gray-400">{{ $att['size_human'] }} · {{ $att['created_at'] }}</div>
                                                                </div>
                                                            </div>
                                                            <span class="shrink-0 text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md
                                                                {{ $att['origin'] === 'google_drive' ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' : ($att['origin'] === 'onlyoffice' ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300') }}">
                                                                {{ $att['origin_label'] }}
                                                            </span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="md:col-span-2">
                                @if ($isTermsLocked)
                                    {{-- Documento firmado: mostrar como solo lectura --}}
                                    <div class="mb-2 flex items-center gap-2 px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/40">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <p class="text-[11px] font-bold text-amber-700 dark:text-amber-400">
                                            Este documento ya ha sido firmado y no puede modificarse. El contenido de los Términos del Acuerdo es de solo lectura.
                                        </p>
                                    </div>
                                    {{-- Campo oculto para preservar el valor actual sin modificaciones --}}
                                    <input type="hidden" name="metadata[terms]" value="{{ data_get($activity->metadata, 'terms', '') }}">
                                    <div class="w-full bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 rounded-2xl px-5 py-4 text-sm text-gray-700 dark:text-gray-300 prose dark:prose-invert max-w-none prose-sm leading-relaxed overflow-y-auto resize-y custom-scrollbar" style="min-height: 200px; max-height: 420px;">
                                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-3">Términos del Acuerdo (Solo Lectura)</p>
                                        {!! str(data_get($activity->metadata, 'terms', ''))->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                                    </div>
                                @else
                                    <x-markdown-editor
                                        name="metadata[terms]"
                                        id="metadata_terms"
                                        :value="old('metadata.terms', data_get($activity->metadata, 'terms', ''))"
                                        label="Términos del Acuerdo (Documento a Firmar)"
                                        rows="8"
                                        :upload-url="route('teams.forum.upload_image', $team)"
                                        :mentions-url="route('teams.mentions', $team)"
                                    />
                                    <p class="text-[10px] text-gray-500 mt-1 mb-4 leading-tight">Este contenido será el que se exporte al documento PDF para su posterior firma.</p>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Fecha del Acuerdo') }}</label>
                                <input type="date" name="metadata[agreement_date]" value="{{ old('metadata.agreement_date', data_get($activity->metadata, 'agreement_date', now()->format('Y-m-d'))) }}" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                            </div>
                        </div>
                    @elseif ($activity->type === 'meeting')
                        <!-- REUNIÓN ESPECÍFICO -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Modality') }}</label>
                                <select name="metadata[modality]" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                                    <option value="remote" {{ old('metadata.modality', data_get($activity->metadata, 'modality')) == 'remote' ? 'selected' : '' }}>💻 {{ __('Remote / Online') }}</option>
                                    <option value="presential" {{ old('metadata.modality', data_get($activity->metadata, 'modality', 'presential')) == 'presential' ? 'selected' : '' }}>🏢 {{ __('In-person') }}</option>
                                    <option value="hybrid" {{ old('metadata.modality', data_get($activity->metadata, 'modality')) == 'hybrid' ? 'selected' : '' }}>🤝 {{ __('Hybrid') }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Duration (Minutes)') }}</label>
                                <input type="number" name="metadata[duration_minutes]" value="{{ old('metadata.duration_minutes', data_get($activity->metadata, 'duration_minutes', 60)) }}" min="1" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                            </div>

                            <div class="md:col-span-2" x-data="{
                                link: '{{ old('metadata.location', data_get($activity->metadata, 'location')) }}',
                                generateJitsi() {
                                    this.link = 'https://meet.jit.si/SientiaMTX-' + Math.random().toString(36).substring(2, 12);
                                },
                                async generateMeet() {
                                    Swal.fire({
                                        title: '🌐 Creando sala Meet...',
                                        text: 'Conectando con Google Meet',
                                        allowOutsideClick: false,
                                        showConfirmButton: false,
                                        didOpen: () => Swal.showLoading(),
                                    });

                                    try {
                                        let response = await fetch('{{ route('meet.generate') }}', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                'Accept': 'application/json',
                                            },
                                            body: JSON.stringify({ team_id: {{ $team->id ?? 'null' }} })
                                        });
                                        let data = await response.json();
                                        if (data.success && data.meet_url) {
                                            this.link = data.meet_url;
                                            Swal.close();
                                        } else {
                                            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo iniciar la llamada.', toast: true, position: 'top-end', timer: 4000, showConfirmButton: false });
                                        }
                                    } catch (err) {
                                        Swal.fire({ icon: 'error', title: 'Error de red', toast: true, position: 'top-end', timer: 3000, showConfirmButton: false });
                                    }
                                }
                            }">
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400">{{ __('Lugar / Enlace Videollamada') }}</label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="generateJitsi()" class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:hover:bg-emerald-900/50 px-2.5 py-1 rounded-lg transition-colors flex items-center gap-1.5 border border-emerald-100 dark:border-emerald-800/50">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z"/></svg>
                                            Generar Jitsi
                                        </button>
                                        <button type="button" @click="generateMeet()" class="text-[10px] font-bold text-blue-600 dark:text-blue-400 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 dark:hover:bg-blue-900/50 px-2.5 py-1 rounded-lg transition-colors flex items-center gap-1.5 border border-blue-100 dark:border-blue-800/50">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 48 48">
                                                <path fill="#FFC107" d="M17 6H11L2 22l3 5h6l9-16z"/>
                                                <path fill="#2196F3" d="M37 42H11l-9-15 4-7h26l9 16z"/>
                                                <path fill="#4CAF50" d="M15 6l9 16 9-16H15z"/>
                                            </svg>
                                            Generar Meet
                                        </button>
                                    </div>
                                </div>
                                <input type="text" name="metadata[location]" x-model="link" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none" placeholder="Ej. Sala de juntas principal o Enlace de Google Meet/Teams">
                            </div>
                        </div>
                    @endif
        </div>
    </div>
    @endif
                        <!-- BLOCK: {{ __('nivel') }} de Visibilidad -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-7">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    {{ __('nivel') }} de Visibilidad
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Privacidad y acceso</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50/30 dark:bg-gray-800/10 p-6 rounded-3xl border border-gray-150 dark:border-gray-800">
                    <div>
                        <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('activities.visibility') ?? 'Nivel de Privacidad' }}</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="relative flex cursor-pointer">
                                <input type="radio" name="visibility" value="public" class="peer sr-only" {{ old('visibility', $activity->visibility) === 'public' ? 'checked' : '' }}>
                                <div class="w-full p-3 bg-white dark:bg-gray-800 border-2 border-gray-100 dark:border-gray-700 rounded-xl peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:peer-checked:bg-violet-950/30 transition-all flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-gray-50 dark:bg-gray-900 flex items-center justify-center text-violet-600 shadow-sm border border-gray-100 dark:border-gray-800">
                                        👥
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ __('activities.public') ?? 'Pública' }}</span>
                                        <span class="text-[10px] text-gray-500">Todo el equipo</span>
                                    </div>
                                </div>
                            </label>
                            <label class="relative flex cursor-pointer">
                                <input type="radio" name="visibility" value="private" class="peer sr-only" {{ old('visibility', $activity->visibility) === 'private' ? 'checked' : '' }}>
                                <div class="w-full p-3 bg-white dark:bg-gray-800 border-2 border-gray-100 dark:border-gray-700 rounded-xl peer-checked:border-amber-500 peer-checked:bg-amber-50 dark:peer-checked:bg-amber-950/30 transition-all flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-gray-50 dark:bg-gray-900 flex items-center justify-center text-amber-600 shadow-sm border border-gray-100 dark:border-gray-800">
                                        🔒
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ __('activities.private') ?? 'Privada' }}</span>
                                        <span class="text-[10px] text-gray-500">Solo yo</span>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col justify-center">
                        <label class="relative flex items-center gap-3 cursor-pointer group w-full bg-violet-50/50 dark:bg-violet-900/10 border border-violet-100/50 dark:border-violet-800/50 rounded-2xl p-4 transition-all">
                            <input type="hidden" name="metadata[is_ephemeral]" value="0">
                            <input type="checkbox" name="metadata[is_ephemeral]" value="1" {{ old('metadata.is_ephemeral', data_get($activity->metadata, 'is_ephemeral', false)) ? 'checked' : '' }} class="accent-violet-600 rounded w-5 h-5 border-gray-300 dark:border-gray-600 focus:ring-violet-500/20">
                            <div class="flex flex-col">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Actividad Efímera (Ocultar)</span>
                                <span class="text-[11px] text-gray-500">No aparecerá en el Kanban ni en Gantt.</span>
                            </div>
                        </label>
                    </div>
                </div>
        </div>
                        <!-- BLOCK: Observaciones -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-5">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    Observaciones
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Notas internas o apuntes adicionales</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div>
                    <x-markdown-editor
                        name="metadata[observations]"
                        id="observations"
                        :value="old('metadata.observations', data_get($activity->metadata, 'observations'))"
                        :label="__('tasks.observations')"
                        rows="4"
                        :upload-url="route('teams.forum.upload_image', $team)"
                        :mentions-url="route('teams.mentions', $team)"
                    />
                </div>
        </div>
    </div>


                    </div>

                    </div>
                    <div x-show="activeTab === 'team'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                        <!-- BLOCK: Miembros {{ __('Asignados') }} -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-6">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    {{ __('Assigned Members') }}
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">{{ __('Responsible and collaborators') }}</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            @php
                    $assignedUserIds = $activity->assignedTo->pluck('id')->map(fn($id) => (int) $id)->toArray();
                    $assignedGroupIds = $activity->assignedGroups->pluck('id')->map(fn($id) => (int) $id)->toArray();
                    $isAgreementEdit = $activity->type === 'agreement';
                    $existingMemberSigs = data_get($activity->metadata, 'member_signatures', []);
                    $alreadySignedUserIds = collect($existingMemberSigs)
                        ->filter(fn($s) => !empty($s['signed_at']))
                        ->pluck('user_id')
                        ->map(fn($id) => (int) $id)
                        ->values()
                        ->all();
                    $initialSignerIds = data_get($activity->metadata, 'signer_selection_configured')
                        ? array_values(array_unique(array_merge(
                            array_map('intval', data_get($activity->metadata, 'signer_user_ids', [])),
                            $alreadySignedUserIds
                        )))
                        : array_values(array_unique(array_merge(
                            collect($existingMemberSigs)->pluck('user_id')->map(fn($id) => (int) $id)->all(),
                            $assignedUserIds
                        )));
                    $initialAssignedIds = array_map('intval', old('assigned_to', $assignedUserIds));
                    $initialSignerIds = array_map('intval', old('metadata.signer_user_ids', $initialSignerIds));
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 pt-4 border-t border-gray-100 dark:border-gray-800" x-data="{
                    isAgreement: @js($isAgreementEdit),
                    assignedIds: @js($initialAssignedIds),
                    signerIds: @js($initialSignerIds),
                    signedIds: @js($alreadySignedUserIds),
                    toggleAssigned(id, checked) {
                        id = Number(id);
                        if (checked) {
                            if (!this.assignedIds.includes(id)) this.assignedIds.push(id);
                            if (this.isAgreement && !this.signerIds.includes(id)) this.signerIds.push(id);
                        } else {
                            this.assignedIds = this.assignedIds.filter(i => i !== id);
                            if (!this.signedIds.includes(id)) {
                                this.signerIds = this.signerIds.filter(i => i !== id);
                            }
                        }
                    },
                    toggleSigner(id, checked) {
                        id = Number(id);
                        if (this.signedIds.includes(id)) return;
                        if (checked) {
                            if (!this.signerIds.includes(id)) this.signerIds.push(id);
                        } else {
                            this.signerIds = this.signerIds.filter(i => i !== id);
                        }
                    },
                    selectAll(status) {
                        document.querySelectorAll('.user-checkbox').forEach(cb => {
                            cb.checked = status;
                            this.toggleAssigned(cb.value, status);
                            cb.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                    },
                    syncGroup(groupCb) {
                        try {
                            const memberIds = JSON.parse(groupCb.dataset.members);
                            const isChecked = groupCb.checked;
                            memberIds.forEach(id => {
                                const userCb = document.getElementById('user_checkbox_' + id);
                                if (userCb) {
                                    userCb.checked = isChecked;
                                    this.toggleAssigned(id, isChecked);
                                    userCb.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            });
                        } catch (err) {
                            console.error('Group sync error:', err);
                        }
                    }
                }">
                    @if($isAgreementEdit)
                        <input type="hidden" name="metadata[signer_selection_configured]" value="1">
                    @endif
                    @if ($members->count() > 0)
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    {{ __('Assigned Members') }}
                                </label>
                                <div class="flex gap-2">
                                    <button type="button" @click="selectAll(true)" class="text-[10px] font-black uppercase tracking-widest text-violet-600 hover:text-violet-700 dark:text-violet-400 transition-colors">
                                        {{ __('All') }}
                                    </button>
                                    <span class="text-gray-300 dark:text-gray-700 text-[10px]">|</span>
                                    <button type="button" @click="selectAll(false)" class="text-[10px] font-black uppercase tracking-widest text-gray-500 hover:text-gray-700 dark:text-gray-400 transition-colors">
                                        {{ __('None') }}
                                    </button>
                                </div>
                            </div>
                            @if($isAgreementEdit)
                                <p class="text-[11px] text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800/30 rounded-xl px-3 py-2">
                                    Indica qué miembros asignados deben firmar el acuerdo. Quienes no estén marcados seguirán asignados solo para seguimiento.
                                </p>
                            @endif
                            <div class="bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-2xl p-4 space-y-2.5 max-h-80 overflow-y-auto">
                                @foreach ($members as $member)
                                    @php $memberAlreadySigned = in_array((int) $member->id, $alreadySignedUserIds, true); @endphp
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl hover:bg-white dark:hover:bg-gray-800 group transition-all border border-transparent hover:border-gray-150 shadow-sm">
                                        <label class="flex items-center gap-3 cursor-pointer min-w-0 flex-1">
                                            <input type="checkbox" name="assigned_to[]" value="{{ $member->id }}"
                                                id="user_checkbox_{{ $member->id }}"
                                                @change="toggleAssigned({{ $member->id }}, $event.target.checked)"
                                                {{ in_array($member->id, $initialAssignedIds) ? 'checked' : '' }}
                                                class="user-checkbox accent-violet-600 w-5 h-5 rounded-lg border-gray-300 dark:border-gray-600 focus:ring-violet-500/20 shrink-0">
                                            <div class="flex flex-col min-w-0">
                                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200 truncate group-hover:text-gray-900 transition-colors leading-tight">{{ $member->name }}</span>
                                                <span class="text-[10px] text-gray-500 truncate">{{ $member->email }}</span>
                                            </div>
                                        </label>
                                        @if($isAgreementEdit)
                                            @if($memberAlreadySigned)
                                                <input type="hidden" name="metadata[signer_user_ids][]" value="{{ $member->id }}">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700/50 shrink-0">
                                                    ✓ Firmado
                                                </span>
                                            @else
                                                <label x-show="assignedIds.includes({{ $member->id }})" x-cloak
                                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider cursor-pointer border shrink-0 transition-all"
                                                       :class="signerIds.includes({{ $member->id }})
                                                            ? 'bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-700/50'
                                                            : 'bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-600'">
                                                    <input type="checkbox"
                                                           name="metadata[signer_user_ids][]"
                                                           value="{{ $member->id }}"
                                                           :checked="signerIds.includes({{ $member->id }})"
                                                           @change="toggleSigner({{ $member->id }}, $event.target.checked)"
                                                           class="accent-indigo-600 w-3.5 h-3.5 rounded">
                                                    <span x-text="signerIds.includes({{ $member->id }}) ? 'Debe firmar' : 'Sin firma'"></span>
                                                </label>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($groups->count() > 0)
                        <div class="space-y-3">
                            <label class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                {{ __('Assigned Groups') }}
                            </label>
                            <div class="bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-2xl p-4 space-y-2.5 max-h-80 overflow-y-auto">
                                @foreach ($groups as $group)
                                    <label class="flex items-center gap-3 p-3 rounded-xl hover:bg-white dark:hover:bg-gray-800 cursor-pointer group transition-all border border-transparent hover:border-gray-150 shadow-sm">
                                        <input type="checkbox" name="assigned_groups[]" value="{{ $group->id }}"
                                            data-members="{{ json_encode($group->users->pluck('id')) }}"
                                            @change="syncGroup($el)"
                                            {{ in_array($group->id, old('assigned_groups', $assignedGroupIds)) ? 'checked' : '' }}
                                            class="group-checkbox accent-violet-600 w-5 h-5 rounded-lg border-gray-300 dark:border-gray-600 focus:ring-violet-500/20">
                                        <div class="flex flex-col min-w-0">
                                            <span class="text-sm font-bold text-gray-700 dark:text-gray-200 truncate group-hover:text-gray-900 transition-colors leading-tight">{{ $group->name }}</span>
                                            <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">{{ $group->users->count() }} {{ __('teams.members') }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
        </div>

        <!-- BLOCK: Invitados Externos y Destinatarios -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-7">
            <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
                <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                </div>
                <div>
                    <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                        Invitados Externos y Destinatarios
                    </h3>
                    <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Asistentes externos, firmantes de acuerdos o destinatarios de avisos</p>
                </div>
            </div>
            <div class="relative z-10">
                <x-guest-crud :initialGuests="old('metadata.guests', data_get($activity->metadata, 'guests', []))" :initialMessage="old('metadata.invitation_message', data_get($activity->metadata, 'invitation_message', ''))" />
            </div>
        </div>

        <!-- BLOCK: {{ __('Gamificación, Impacto y Bienestar') }} -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-12">
            <div class="absolute top-0 right-0 p-8 opacity-5">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </div>
            <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400 shadow-inner border border-amber-100/50 dark:border-amber-500/10 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                </div>
                <div>
                    <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                        {{ __('Gamificación, Impacto y Bienestar') }}
                    </h3>
                    <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Métricas humanas, resiliencia y esfuerzo mental</p>
                </div>
            </div>
            <div class="space-y-8 relative z-10">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Columna 1: Impacto Humano y {{ __('Gamificación') }} -->
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1">
                                Impacto Social / Humano (Puntos)
                            </label>
                            <p class="text-[10px] text-gray-500 uppercase font-black tracking-widest mb-3">Valor externo generado para la ciudadanía</p>
                            <input type="number" name="metadata[impact_human_metric]" value="{{ old('metadata.impact_human_metric', data_get($activity->metadata, 'impact_human_metric', 0)) }}" min="0" max="100" class="w-full bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-3 text-sm text-gray-900 dark:text-white outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all shadow-inner">
                        </div>

                        <div class="flex flex-col gap-3">
                            <label class="relative flex items-center gap-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-violet-300 dark:hover:border-violet-500/50 transition-all group shadow-inner">
                                <input type="checkbox" name="metadata[is_out_of_skill_tree]" value="1" {{ old('metadata.is_out_of_skill_tree', data_get($activity->metadata, 'is_out_of_skill_tree', false)) ? 'checked' : '' }} class="accent-violet-600 rounded w-5 h-5 focus:ring-violet-500/20">
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">Fuera de mi Skill Tree</span>
                                    <span class="text-[10px] text-gray-400 uppercase font-black tracking-widest mt-0.5">+ Puntos de {{ __('resiliencia') }}</span>
                                </div>
                            </label>

                            <label class="relative flex items-center gap-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-emerald-300 dark:hover:border-emerald-500/50 transition-all group shadow-inner">
                                <input type="checkbox" name="metadata[is_backstage]" value="1" {{ old('metadata.is_backstage', data_get($activity->metadata, 'is_backstage', false)) ? 'checked' : '' }} class="accent-emerald-600 rounded w-5 h-5 focus:ring-emerald-500/20">
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">Backstage / Preparación</span>
                                    <span class="text-[10px] text-gray-400 uppercase font-black tracking-widest mt-0.5">Visibiliza el esfuerzo invisible</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Columna 2: Skills -->
                    <div x-data="{ selectedSkills: {{ json_encode(old('skills', $activity->skills->pluck('id')->toArray())) }} }">
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                            Árbol de Capacidades
                        </label>
                        <select name="skills[]" multiple class="w-full bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-3 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none transition-all text-gray-900 dark:text-white h-64 resize-y shadow-inner">
                            @foreach($skills as $skill)
                                <option value="{{ $skill->id }}" :selected="selectedSkills.includes({{ $skill->id }})">
                                    {{ $skill->name }} ({{ $skill->category }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mt-2 flex items-center gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Mantén presionado Ctrl (o Cmd) para selección múltiple
                        </p>
                    </div>

                    <!-- Columna 3: Carga Cognitiva -->
                    <div x-data="{ load: {{ old('metadata.cognitive_load', data_get($activity->metadata, 'cognitive_load', 1)) }} }">
                        <label class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-4 flex items-center justify-between">
                            <span>{{ __('activities.cognitive_load') }}</span>
                            <span :class="{
                                'text-emerald-500': load <= 3,
                                'text-blue-500': load > 3 && load <= 6,
                                'text-amber-500': load > 6 && load <= 8,
                                'text-red-500': load > 8
                            }" class="font-black tabular-nums transition-colors text-lg" x-text="load"></span>
                        </label>
                        <p class="text-[10px] text-gray-500 uppercase font-black tracking-widest mb-3 -mt-3">Coste de esfuerzo interno y desgaste mental</p>
                        <div class="relative pt-2">
                            <input type="range" name="metadata[cognitive_load]" min="1" max="10" step="1" x-model="load"
                                class="w-full h-3 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-amber-500 shadow-inner">
                            <div class="flex justify-between text-[10px] text-gray-400 mt-3 font-black uppercase tracking-tighter">
                                <span>{{ __('Baja (1)') }}</span>
                                <span>{{ __('Media (5)') }}</span>
                                <span>{{ __('Extrema') }} (10)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


                    </div>
                    <div x-show="activeTab === 'planning'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                        <!-- BLOCK: Prioridad, Urgencia y Estado -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-8">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    Prioridad, Urgencia y Estado
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Matriz Eisenhower y situación actual</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-{{ $activity->type === 'task' ? '3' : '2' }} gap-6 bg-gray-50/30 dark:bg-gray-800/10 p-6 rounded-3xl border border-gray-150 dark:border-gray-800">

                    <div>
                        <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('activities.priority') ?? 'Prioridad' }}</label>
                        <select name="priority" id="priority_select" required class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                            <option value="low" {{ old('priority', $activity->priority) == 'low' ? 'selected' : '' }}>{{ __('activities.priorities.low') ?? 'Baja' }}</option>
                            <option value="medium" {{ old('priority', $activity->priority) == 'medium' ? 'selected' : '' }}>{{ __('activities.priorities.medium') ?? 'Media' }}</option>
                            <option value="high" {{ old('priority', $activity->priority) == 'high' ? 'selected' : '' }}>{{ __('activities.priorities.high') ?? 'Alta' }}</option>
                            <option value="critical" {{ old('priority', $activity->priority) == 'critical' ? 'selected' : '' }}>{{ __('activities.priorities.critical') ?? 'Crítica' }}</option>
                        </select>
                    </div>


                    @if ($activity->type === 'task')
                    <div>
                        <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('activities.urgency') ?? 'Urgencia' }}</label>
                        <select name="urgency" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                            <option value="low" {{ old('urgency', data_get($activity->metadata, 'urgency', 'medium')) == 'low' ? 'selected' : '' }}>{{ __('activities.urgencies.low') ?? 'Baja' }}</option>
                            <option value="medium" {{ old('urgency', data_get($activity->metadata, 'urgency', 'medium')) == 'medium' ? 'selected' : '' }}>{{ __('activities.urgencies.medium') ?? 'Media' }}</option>
                            <option value="high" {{ old('urgency', data_get($activity->metadata, 'urgency', 'medium')) == 'high' ? 'selected' : '' }}>{{ __('activities.urgencies.high') ?? 'Alta' }}</option>
                            <option value="critical" {{ old('urgency', data_get($activity->metadata, 'urgency', 'medium')) == 'critical' ? 'selected' : '' }}>{{ __('activities.urgencies.critical') ?? 'Crítica' }}</option>
                        </select>
                    </div>
                    @endif


                    <div>
                        <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('activities.status') ?? 'Estado' }}</label>
                        <select name="status" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                            @foreach ($allStatusesWithTypes as $statusKey => $data)
                                <option value="{{ $statusKey }}"
                                    {{ old('status', $activity->status_value) === $statusKey ? 'selected' : '' }}
                                    {{ in_array($activity->type, $data['types']) ? '' : 'disabled class="text-gray-400 dark:text-gray-600 line-through"' }}>
                                    {{ $data['label'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
                @if($activity->type === 'task')
                    <!-- Eisenhower Matrix Preview -->
                    <div id="quadrant-preview" class="rounded-xl border p-3 text-xs hidden transition-all">
                        <span class="font-bold uppercase tracking-wider" id="qp-label"></span>
                        <span class="text-gray-500 dark:text-gray-400 ml-1 italic font-medium" id="qp-desc"></span>
                    </div>
                @endif

                <!-- Prioridad Automática -->
                @if(in_array($activity->type, ['task', 'meeting', 'reminder']))
                <div class="bg-gray-50/50 dark:bg-gray-800/20 p-5 rounded-3xl border border-gray-150 dark:border-gray-800 flex items-center justify-between shadow-sm hover:border-violet-200 dark:hover:border-violet-800/50 transition-all">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-violet-100 dark:bg-violet-900/30 flex items-center justify-center text-violet-600 dark:text-violet-400 shrink-0 border border-violet-200/50 dark:border-violet-700/30 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $activity->auto_priority ? 'animate-pulse' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-sm font-black uppercase tracking-wider text-gray-900 dark:text-white">{{ __('Automatic Priority') }}</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                @if($activity->type === 'meeting')
                                    {{ __('La prioridad aumentará automáticamente conforme se acerque la fecha de la reunión.') }}
                                @elseif($activity->type === 'reminder')
                                    {{ __('La prioridad aumentará automáticamente conforme se acerque la fecha límite del recordatorio.') }}
                                @else
                                    {{ __('La prioridad aumentará automáticamente (Media -> Alta -> Crítica) conforme se acerque la fecha de entrega.') }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" name="auto_priority" value="1" {{ old('auto_priority', $activity->auto_priority) ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 rounded-full peer peer-focus:ring-4 peer-focus:ring-violet-500/20 dark:peer-focus:ring-violet-800/20 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-violet-600"></div>
                    </label>
                </div>
                @endif
<div class='my-8 border-t border-gray-100 dark:border-gray-800'></div>
<div class="bg-gray-50/30 dark:bg-gray-800/10 p-6 rounded-3xl border border-gray-150 dark:border-gray-800">
                    <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('Porcentaje de Progreso') }}</label>
                    <div x-data="{ progress: {{ old('progress_percentage', $activity->progress_percentage ?? 0) }} }" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <input type="range" name="progress_percentage" min="0" max="100" step="5" x-model="progress"
                                class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-violet-600 {{ $activity->is_template ? 'opacity-50 cursor-not-allowed' : '' }}"
                                {{ $activity->is_template ? 'disabled' : '' }}>
                            <span class="text-sm font-bold text-violet-600 dark:text-violet-400 w-12 text-right select-none ml-3" x-text="progress + '%'">0%</span>
                        </div>
                        @if($activity->is_template)
                            <p class="text-[10px] text-gray-500 dark:text-gray-400 mt-2 font-medium italic leading-tight">
                                El progreso global de este plan maestro se calcula automáticamente en base al progreso de sus subtareas y por tanto no es modificable directamente.
                            </p>
                        @endif
                        @error('progress_percentage')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
        </div>
                        <!-- BLOCK: Fechas y Bloqueo -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-9">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    Fechas y Bloqueo
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Planificación temporal e inamovilidad</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50/30 dark:bg-gray-800/10 p-6 rounded-3xl border border-gray-150 dark:border-gray-800"
                 x-data="{
                    startDate: '{{ old('scheduled_date', $activity->scheduled_date ? $activity->scheduled_date->format('Y-m-d\TH:i') : '') }}',
                    endDate: '{{ old('due_date', $activity->due_date ? $activity->due_date->format('Y-m-d\TH:i') : '') }}',
                    addDaysStart(days) {
                        let d = new Date();
                        if (days > 0) d.setDate(d.getDate() + days);
                        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
                        this.startDate = d.toISOString().slice(0, 16);
                    },
                    addDaysEnd(days) {
                        let d = this.startDate ? new Date(this.startDate) : new Date();
                        if (days > 0) d.setDate(d.getDate() + days);
                        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
                        this.endDate = d.toISOString().slice(0, 16);
                    }
                 }">
                    <div>
                        <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('activities.scheduled_date') ?? 'Fecha Programada' }}</label>
                        <input type="datetime-local" name="scheduled_date" x-model="startDate"
                            class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 outline-none">
                        <div class="flex flex-wrap gap-1.5 mt-2.5 font-sans">
                            <button type="button" @click="addDaysStart(0)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 border border-violet-100 dark:border-violet-800/50 rounded-lg hover:bg-violet-100 dark:hover:bg-violet-900/50 transition-colors shadow-sm">{{ __('ahora') }}</button>
                            <button type="button" @click="addDaysStart(1)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Día</button>
                            <button type="button" @click="addDaysStart(7)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Sem</button>
                            <button type="button" @click="addDaysStart(15)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">{{ __('+15 Días') }}</button>
                            <button type="button" @click="addDaysStart(30)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Mes</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 mb-2">{{ __('activities.due_date') ?? 'Fecha de Vencimiento' }}</label>
                        <input type="datetime-local" name="due_date" x-model="endDate"
                            class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 outline-none">
                        <div class="flex flex-wrap gap-1.5 mt-2.5 font-sans">
                            <button type="button" @click="addDaysEnd(0)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 border border-violet-100 dark:border-violet-800/50 rounded-lg hover:bg-violet-100 dark:hover:bg-violet-900/50 transition-colors shadow-sm">{{ __('ahora') }}</button>
                            <button type="button" @click="addDaysEnd(1)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Día</button>
                            <button type="button" @click="addDaysEnd(7)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Sem</button>
                            <button type="button" @click="addDaysEnd(15)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">{{ __('+15 Días') }}</button>
                            <button type="button" @click="addDaysEnd(30)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Mes</button>
                        </div>
                    </div>

                    <!-- Timeline Lock -->
                    <div class="md:col-span-2 bg-white dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-900/30 flex items-center justify-center text-red-600 dark:text-red-400 shrink-0">
                                🔒
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-bold text-gray-900 dark:text-white">Bloquear programación (Inamovible)</span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">Evita que la actividad sea desplazada o redimensionada en el Gantt de forma accidental.</span>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_timeline_locked" value="1" {{ old('is_timeline_locked', $activity->is_timeline_locked ?? false) ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 rounded-full peer peer-focus:ring-4 peer-focus:ring-red-500/20 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-red-600"></div>
                        </label>
                    </div>

                    @if ($activity->type === 'reminder')
                    <!-- RECORDATORIO ESPECÍFICO -->
                    <div class="bg-gray-50/50 dark:bg-gray-800/20 border border-gray-150 dark:border-gray-800 rounded-3xl p-6 mt-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-8 h-8 rounded-xl bg-pink-100 dark:bg-pink-900/40 text-pink-600 dark:text-pink-400 flex items-center justify-center shrink-0 shadow-sm border border-pink-200 dark:border-pink-500/10">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.158c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-black uppercase tracking-widest text-pink-700 dark:text-pink-400">{{ __('Settings') }} de Notificación</h3>
                                <p class="text-[10px] text-gray-500 dark:text-gray-400">Elige los canales y cuándo se enviará la notificación.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Canales de Notificación') }}</label>
                                @php
                                    $channels = data_get($activity->metadata, 'channels', ['email']);
                                    $isWhatsappEnabled = config('services.whatsapp.enabled', true) && ($team->settings['has_whatsapp'] ?? false);
                                @endphp
                                <div class="flex flex-wrap gap-4 mt-2">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="metadata[channels][]" value="email" {{ in_array('email', $channels) ? 'checked' : '' }} class="accent-violet-600 rounded">
                                        <span class="text-sm text-gray-700 dark:text-gray-300"> Correo Electrónico</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="metadata[channels][]" value="push" {{ in_array('push', $channels) ? 'checked' : '' }} class="accent-violet-600 rounded">
                                        <span class="text-sm text-gray-700 dark:text-gray-300"> Notificación en la App (Push/Nudge)</span>
                                    </label>
                                    <label class="flex items-center gap-2 {{ !$isWhatsappEnabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                                        <input type="checkbox" name="metadata[channels][]" value="whatsapp"
                                               {{ in_array('whatsapp', $channels) ? 'checked' : '' }}
                                               {{ !$isWhatsappEnabled ? 'disabled' : '' }}
                                               class="accent-violet-600 rounded disabled:opacity-50">
                                        <span class="text-sm text-gray-700 dark:text-gray-300"> WhatsApp
                                            @if(!$isWhatsappEnabled)
                                                <span class="text-[10px] text-gray-400 dark:text-gray-500 font-normal">({{ __('desactivado') }})</span>
                                            @endif
                                        </span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="metadata[channels][]" value="telegram" {{ in_array('telegram', $channels) ? 'checked' : '' }} class="accent-violet-600 rounded">
                                        <span class="text-sm text-gray-700 dark:text-gray-300"> Telegram</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">Notificar X minutos antes de la fecha de vencimiento</label>
                                <input type="number" name="metadata[notify_before_minutes]" value="{{ old('metadata.notify_before_minutes', data_get($activity->metadata, 'notify_before_minutes')) }}" min="1" max="10080" placeholder="Ej: 30" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all">
                                <p class="text-[10px] text-gray-400 mt-1">Si se establece, se notifica X minutos antes de la due_date. Si no se establece, se notifica en la due_date exacta.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">Notificar a una hora específica (HH:MM)</label>
                                <input type="time" name="metadata[notify_at_hour]" value="{{ old('metadata.notify_at_hour', data_get($activity->metadata, 'notify_at_hour')) }}" step="60" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all">
                                <p class="text-[10px] text-gray-400 mt-1">Si se establece, se notifica a esa hora exacta en la fecha de due_date. No se puede usar junto con "minutos antes".</p>
                            </div>

                        </div>
                    </div>
                    @endif
                </div>
        </div>
                        <!-- BLOCK: Autoprogramación -->
    <div id="recurrence-block" class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-10">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    Autoprogramación
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Recurrencia y automatización</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            @php
                $hasAutoprogram = (bool) $activity->is_autoprogrammable;
                $autoSettings = data_get($activity->metadata, 'autoprogram_settings', []);
            @endphp
                        <div x-data="{
                            isAutoprogrammable: {{ old('is_autoprogrammable', $hasAutoprogram ? 1 : 0) ? 'true' : 'false' }},
                            frequency: '{{ old('autoprogram_settings.frequency', $autoSettings['frequency'] ?? 'daily') }}',
                            monthlyType: '{{ old('autoprogram_settings.monthly_type', $autoSettings['monthly_type'] ?? 'date') }}',
                            labels: {
                                'daily': 'días',
                                'weekly': 'semanas',
                                'monthly': 'meses',
                                'yearly': 'años'
                            }
                        }" class="bg-violet-50/30 dark:bg-gray-900/40 backdrop-blur-md border border-violet-100 dark:border-violet-500/20 rounded-2xl p-6 shadow-sm transition-all mt-6">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-violet-100 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shrink-0">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white">Autoprogramable (Recurrencia)</span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">Permite que esta actividad se duplique automáticamente según el patrón definido.</span>
                                    </div>
                                </div>

                                <div class="flex p-1 bg-gray-200 dark:bg-gray-950/50 rounded-xl w-fit self-start sm:self-center border border-transparent dark:border-gray-800">
                                    <button type="button" @click="isAutoprogrammable = false"
                                        :class="!isAutoprogrammable ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                                        class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all duration-200">
                                        Desactivado
                                    </button>
                                    <button type="button" @click="isAutoprogrammable = true"
                                        :class="isAutoprogrammable ? 'bg-violet-600 text-white shadow-lg shadow-violet-500/20' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                                        class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all duration-200">
                                        Activo
                                    </button>
                                </div>
                                <input type="hidden" name="is_autoprogrammable" :value="isAutoprogrammable ? 1 : 0">
                            </div>

                            <div x-show="isAutoprogrammable" x-transition class="space-y-6 pt-6 border-t border-violet-100/50 dark:border-violet-500/10">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                            Frecuencia
                                        </label>
                                        <select name="autoprogram_settings[frequency]" x-model="frequency" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                                            <option value="daily">Diaria</option>
                                            <option value="weekly">Semanal</option>
                                            <option value="monthly">Mensual</option>
                                            <option value="yearly">Anual</option>
                                        </select>
                                    </div>

                                    <div class="space-y-2">
                                        <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                            Repetir cada
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <input type="number" name="autoprogram_settings[interval]" value="{{ old('autoprogram_settings.interval', $autoSettings['interval'] ?? 1) }}" min="1" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                                            <span class="text-xs font-medium text-gray-500 w-16" x-text="labels[frequency]">días</span>
                                        </div>
                                    </div>

                                    <div x-show="frequency === 'weekly'" class="col-span-2 space-y-3 pb-2" x-transition>
                                        <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                            Días de la semana
                                        </label>
                                        <div class="flex flex-wrap gap-2">
                                            @php $selectedDays = $autoSettings['days'] ?? []; @endphp
                                            @foreach(['1' => 'L', '2' => 'M', '3' => 'X', '4' => 'J', '5' => 'V', '6' => 'S', '7' => 'D'] as $val => $label)
                                                <label class="relative cursor-pointer">
                                                    <input type="checkbox" name="autoprogram_settings[days][]" value="{{ $val }}"
                                                        {{ in_array($val, old('autoprogram_settings.days', $selectedDays)) ? 'checked' : '' }}
                                                        class="peer sr-only">
                                                    <div class="w-9 h-9 rounded-xl border-2 border-gray-100 dark:border-gray-800 flex items-center justify-center text-xs font-black text-gray-400 peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:peer-checked:bg-violet-900/30 peer-checked:text-violet-600 transition-all hover:border-violet-200 shadow-sm">
                                                        {{ $label }}
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div x-show="frequency === 'monthly'" class="col-span-2 space-y-3 pb-2" x-transition>
                                        <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                            Patrón Mensual
                                        </label>
                                        <div class="flex flex-col sm:flex-row gap-4">
                                            <label class="relative flex items-center gap-3 cursor-pointer group">
                                                <input type="radio" name="autoprogram_settings[monthly_type]" value="date" x-model="monthlyType" class="peer sr-only">
                                                <div class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-gray-600 peer-checked:border-violet-500 flex items-center justify-center transition-all">
                                                    <div class="w-2 h-2 rounded-full bg-violet-500 hidden peer-checked:block"></div>
                                                </div>
                                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">El mismo día del mes</span>
                                            </label>
                                            <label class="relative flex items-center gap-3 cursor-pointer group">
                                                <input type="radio" name="autoprogram_settings[monthly_type]" value="ordinal" x-model="monthlyType" class="peer sr-only">
                                                <div class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-gray-600 peer-checked:border-violet-500 flex items-center justify-center transition-all">
                                                    <div class="w-2 h-2 rounded-full bg-violet-500 hidden peer-checked:block"></div>
                                                </div>
                                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('A specific day of the week') }}</span>
                                            </label>
                                        </div>

                                        <div x-show="monthlyType === 'ordinal'" class="flex items-center gap-2 mt-3" x-transition>
                                            <span class="text-sm text-gray-500">{{ __("The") }}</span>
                                            <select name="autoprogram_settings[monthly_ordinal]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                                                <option value="first" {{ ($autoSettings['monthly_ordinal'] ?? '') === 'first' ? 'selected' : '' }}>{{ __("First") }}</option>
                                                <option value="second" {{ ($autoSettings['monthly_ordinal'] ?? '') === 'second' ? 'selected' : '' }}>{{ __("Second") }}</option>
                                                <option value="third" {{ ($autoSettings['monthly_ordinal'] ?? '') === 'third' ? 'selected' : '' }}>{{ __("Third") }}</option>
                                                <option value="fourth" {{ ($autoSettings['monthly_ordinal'] ?? '') === 'fourth' ? 'selected' : '' }}>{{ __("Fourth") }}</option>
                                                <option value="last" {{ ($autoSettings['monthly_ordinal'] ?? '') === 'last' ? 'selected' : '' }}>{{ __("Last") }}</option>
                                            </select>
                                            <select name="autoprogram_settings[monthly_day]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none">
                                                <option value="monday" {{ ($autoSettings['monthly_day'] ?? '') === 'monday' ? 'selected' : '' }}>{{ __("Monday") }}</option>
                                                <option value="tuesday" {{ ($autoSettings['monthly_day'] ?? '') === 'tuesday' ? 'selected' : '' }}>{{ __("Tuesday") }}</option>
                                                <option value="wednesday" {{ ($autoSettings['monthly_day'] ?? '') === 'wednesday' ? 'selected' : '' }}>{{ __("Wednesday") }}</option>
                                                <option value="thursday" {{ ($autoSettings['monthly_day'] ?? '') === 'thursday' ? 'selected' : '' }}>{{ __("Thursday") }}</option>
                                                <option value="friday" {{ ($autoSettings['monthly_day'] ?? '') === 'friday' ? 'selected' : '' }}>{{ __("Friday") }}</option>
                                                <option value="saturday" {{ ($autoSettings['monthly_day'] ?? '') === 'saturday' ? 'selected' : '' }}>{{ __("Saturday") }}</option>
                                                <option value="sunday" {{ ($autoSettings['monthly_day'] ?? '') === 'sunday' ? 'selected' : '' }}>{{ __("Sunday") }}</option>
                                            </select>
                                            <span class="text-sm text-gray-500">{{ __("of the month") }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                        {{ __("Advance creation time (wake up)") }}
                                    </label>
                                    <div class="flex items-center gap-3">
                                        <input type="number" name="autoprogram_settings[lead_value]" value="{{ old('autoprogram_settings.lead_value', $autoSettings['lead_value'] ?? 7) }}" min="1" class="w-24 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                                        <select name="autoprogram_settings[lead_unit]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                                            <option value="hours" {{ ($autoSettings['lead_unit'] ?? '') === 'hours' ? 'selected' : '' }}>{{ __("Hours") }}</option>
                                            <option value="days" {{ ($autoSettings['lead_unit'] ?? 'days') === 'days' ? 'selected' : '' }}>{{ __("Days") }}</option>
                                            <option value="weeks" {{ ($autoSettings['lead_unit'] ?? '') === 'weeks' ? 'selected' : '' }}>{{ __("Weeks") }}</option>
                                            <option value="months" {{ ($autoSettings['lead_unit'] ?? '') === 'months' ? 'selected' : '' }}>{{ __("Months") }}</option>
                                        </select>
                                        <span class="text-[10px] text-gray-400 italic">{{ __("before the specified date") }}</span>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                        {{ __("End") }}
                                    </label>
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-8">
                                        <div class="relative flex items-center gap-3 group">
                                            <label class="flex items-center gap-3 cursor-pointer">
                                                <input type="radio" id="limit_type_count_1" name="autoprogram_settings[limit_type]" value="count" {{ ($autoSettings['limit_type'] ?? 'count') === 'count' ? 'checked' : '' }} class="w-4 h-4 text-violet-600 border-gray-300 focus:ring-violet-500 dark:border-gray-600 dark:bg-gray-800 dark:focus:ring-violet-600 dark:focus:ring-offset-gray-900 transition-all cursor-pointer">
                                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __("After") }}</span>
                                            </label>
                                            <input type="number" onclick="document.getElementById('limit_type_count_1').checked = true" name="autoprogram_settings[limit_value_count]" value="{{ old('autoprogram_settings.limit_value_count', $autoSettings['limit_value_count'] ?? 5) }}" min="1" class="w-16 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-lg px-2 py-1 text-xs text-gray-900 dark:text-white outline-none transition-all">
                                            <span class="text-xs text-gray-500">{{ __("times") }}</span>
                                        </div>
                                        <div class="relative flex items-center gap-3 group">
                                            <label class="flex items-center gap-3 cursor-pointer">
                                                <input type="radio" id="limit_type_date_1" name="autoprogram_settings[limit_type]" value="date" {{ ($autoSettings['limit_type'] ?? '') === 'date' ? 'checked' : '' }} class="w-4 h-4 text-violet-600 border-gray-300 focus:ring-violet-500 dark:border-gray-600 dark:bg-gray-800 dark:focus:ring-violet-600 dark:focus:ring-offset-gray-900 transition-all cursor-pointer">
                                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __("On date") }}</span>
                                            </label>
                                            <input type="date" onclick="document.getElementById('limit_type_date_1').checked = true" name="autoprogram_settings[limit_value_date]" value="{{ old('autoprogram_settings.limit_value_date', $autoSettings['limit_value_date'] ?? '') }}" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-lg px-2 py-1 text-xs text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-4 pt-2">
                                    <label class="flex items-center gap-2 cursor-pointer group">
                                        <input type="checkbox" name="autoprogram_settings[skip_weekends]" value="1" {{ ($autoSettings['skip_weekends'] ?? false) ? 'checked' : '' }} class="accent-violet-600 rounded">
                                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __("Skip weekends") }}</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer group">
                                        <input type="checkbox" name="autoprogram_settings[sequential]" value="1" {{ ($autoSettings['sequential'] ?? false) ? 'checked' : '' }} class="accent-violet-600 rounded">
                                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __("Sequential dependencies (Gantt)") }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>
        </div>
    </div>


                    </div>

                    </div>
                    </div>
                    <div x-show="activeTab === 'context'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                        <!-- BLOCK: {{ __('Contexto y Vinculaciones') }} -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-11">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    {{ __('Contexto y Vinculaciones') }}
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Relaciones con expedientes y servicios</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div class="flex items-center gap-3 mb-1">
                        <div class="w-8 h-8 rounded-xl bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 border border-violet-200 dark:border-violet-500/10">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                        </div>
                        <div>

                            <p class="text-[10px] text-gray-500 dark:text-gray-400">Asocia esta actividad a un expediente o dependencias.</p>
                        </div>
                    </div>

                    <!-- Expediente Vinculado -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400">
                                {{ __('Linked File') }}
                            </label>
                            @if(!($activity->parent_id && !$activity->is_template))
                                <button type="button" onclick="quickCreateExpediente({{ $team->id }})" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>{{ __('Nuevo Expediente') }}</span>
                                </button>
                            @endif
                        </div>
                        @if($activity->parent_id && !$activity->is_template)
                            <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-900 p-3 rounded-xl border border-gray-200 dark:border-gray-700">
                                <div class="flex items-center gap-3">
                                    @if($activity->expediente)
                                        <span class="px-2 py-1 bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 rounded-md text-[10px] font-black uppercase font-mono">
                                            {{ $activity->expediente->code }}
                                        </span>
                                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ $activity->expediente->title }}</span>
                                    @else
                                        <span class="text-sm text-gray-400 italic">({{ __("No case") }})</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1 text-[10px] font-bold text-gray-400 bg-white dark:bg-gray-800 px-2 py-1 rounded-lg shadow-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                    {{ __("Inherited from Master") }}
                                </div>
                            </div>
                            <!-- Hidden input to preserve existing value on submission -->
                            <input type="hidden" name="expediente_id" value="{{ $activity->expediente_id }}">
                        @else
                            <select name="expediente_id" id="expediente_id_select" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white transition-all cursor-pointer font-medium">
                                <option value="">({{ __("No case") }})</option>
                                @foreach ($expedientes as $exp)
                                    <option value="{{ $exp->id }}" data-code="{{ $exp->code }}" {{ old('expediente_id', $activity->expediente_id) == $exp->id ? 'selected' : '' }}>
                                        {{ $exp->code }} — {{ $exp->title }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <!-- Secondary Grid: Actividad Padre y Dependencia de Servicio -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                        <!-- Actividad Padre -->
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-2">Actividad Padre (Dependencia)</label>
                            <select name="parent_id" id="parent_id_select" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer font-medium">
                                <option value="">(Ninguna)</option>
                                @foreach ($parentActivities as $parent)
                                    <option value="{{ $parent->id }}" {{ old('parent_id', $activity->parent_id) == $parent->id ? 'selected' : '' }}
                                        data-assignee="{{ $parent->creator ? $parent->creator->name : __('Unassigned') }}"
                                        data-expediente="{{ $parent->expediente ? $parent->expediente->code : '' }}">
                                        {{ $parent->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Dependencia de Servicio -->
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-2">Dependencia de Servicio</label>
                            <select name="service_id" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer font-medium font-sans">
                                <option value="">Sin dependencia externa</option>
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}" {{ old('service_id', data_get($activity->metadata, 'service_id')) == $service->id ? 'selected' : '' }}>
                                        {{ $service->icon }} {{ $service->name }} ({{ $service->getStatusLabel() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Circuito de Tramitación y Aprobación -->
                    @php
                        $templatesList = $circuitTemplates ?? $team->circuitTemplates()->active()->forTarget('activity')->get();
                    @endphp
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400">
                                {{ __('circuits.circuit_template') }}
                            </label>
                            @if(Route::has('teams.circuits.templates.create'))
                                <a href="{{ route('teams.circuits.templates.create', $team) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-violet-600 dark:text-violet-400 hover:underline">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    <span>Nueva plantilla</span>
                                </a>
                            @endif
                        </div>

                        @if($activity->activeCircuitExecution)
                            <div class="p-4 rounded-2xl bg-violet-50 dark:bg-violet-950/30 border border-violet-200 dark:border-violet-800/50 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-violet-100 dark:bg-violet-900/50 text-violet-700 dark:text-violet-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-violet-500 animate-pulse"></span>
                                            Circuito Activo
                                        </span>
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                            {{ $activity->activeCircuitExecution->title }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                        Paso actual: <strong>{{ $activity->activeCircuitExecution->currentStep?->name ?? 'En curso' }}</strong> ({{ $activity->activeCircuitExecution->progress_percentage }}% completado)
                                    </p>
                                </div>
                                <a href="{{ route('teams.circuits.show', [$team, $activity->activeCircuitExecution]) }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-black uppercase bg-violet-600 text-white hover:bg-violet-700 shadow-sm transition">
                                    <span>Ver Tramitación</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                            <input type="hidden" name="circuit_template_id" value="{{ $activity->circuit_template_id }}">
                        @else
                            <select name="circuit_template_id" id="circuit_template_id_select" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer font-medium font-sans">
                                <option value="">{{ __('circuits.no_circuit') }}</option>
                                @foreach ($templatesList as $tmpl)
                                    <option value="{{ $tmpl->id }}" {{ old('circuit_template_id', $activity->circuit_template_id) == $tmpl->id ? 'selected' : '' }}>
                                        ⚡ {{ $tmpl->name }} ({{ $tmpl->steps->count() }} pasos: {{ $tmpl->steps->pluck('name')->take(3)->implode(' → ') }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
                                {{ __('circuits.auto_start_desc') }}
                            </p>

                            <div class="mt-3 flex items-center gap-2">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="start_circuit_now" value="1" {{ old('start_circuit_now') ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-violet-600"></div>
                                    <span class="ml-2.5 text-xs font-bold text-gray-700 dark:text-gray-300">
                                        {{ __('circuits.auto_start') }}
                                    </span>
                                </label>
                            </div>
                        @endif
                    </div>
        </div>
    </div>


                    </div>

                    <div x-show="activeTab === 'attachments'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                        <!-- BLOCK: {{ __('archivos') }} {{ __('adjuntos') }} -->
    <div  class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-all hover:shadow-md mb-8 group relative overflow-hidden order-[13]">
        <div class="absolute top-0 right-0 p-8 opacity-5">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
        </div>
        <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 relative z-10">
            <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shadow-inner border border-violet-100/50 dark:border-violet-500/10 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 dark:text-gray-200">
                    {{ __('archivos') }} {{ __('adjuntos') }}
                </h3>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5 uppercase tracking-wider">Documentos y evidencias</p>
            </div>
        </div>
        <div class="space-y-6 relative z-10">
            <div class="pt-8 border-t border-gray-100 dark:border-gray-800">
                    <div class="flex items-center justify-end mb-6">
                        <div class="flex items-center gap-2">
                            @php
                                $isGoogleLinked = auth()->user()->teams()->where('team_id', $team->id)->wherePivotNotNull('google_token')->exists();
                            @endphp
                            @if($isGoogleLinked)
                                <button type="button" onclick="openDrivePicker()"
                                    class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-blue-600 dark:text-blue-400 text-xs font-bold px-4 py-2 rounded-xl border border-blue-200 dark:border-blue-800 transition-all shadow-sm flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M7.71 3.5L1.15 15l3.43 6 6.55-11.5H7.71zM9.73 15L6.3 21h13.12l3.43-6H9.73zM18.74 3.5l-6.55 11.5 3.43 6L22.18 9.5l-3.44-6z"/>
                                    </svg>
                                    Google Drive
                                </button>
                            @endif
                            <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                                <button type="button" @click="open = !open" class="flex items-center gap-1.5 text-xs bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400 border border-teal-200 dark:border-teal-500/20 hover:bg-teal-600 hover:text-white hover:border-teal-600 dark:hover:bg-teal-500 dark:hover:text-white dark:hover:border-teal-500 px-4 py-2 rounded-xl font-bold transition-all shadow-sm active:scale-95">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    {{ __('Crear en OnlyOffice') }}
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>


                                <div x-show="open" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95 -translate-y-1" x-transition:enter-end="opacity-100 scale-100 translate-y-0" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" x-cloak class="absolute right-0 top-full mt-2 w-56 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-2xl shadow-2xl z-[300] overflow-hidden ring-1 ring-black/5 dark:ring-white/5">
                                    <div class="px-3 pt-3 pb-1.5">
                                        <p class="text-[9px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest">{{ __('Create') }} con OnlyOffice</p>
                                    </div>
                                    <button type="button" onclick="sessionStorage.setItem('needs_office_reload', '1'); document.getElementById('edit-act-docx-form').submit()" class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors group/item">
                                        <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0 group-hover/item:scale-110 transition-transform">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 7V3.5L18.5 9H13zM9 13h6v1H9v-1zm0 2h6v1H9v-1zm0 2h4v1H9v-1z"/></svg>
                                        </div>
                                        <div class="text-left">
                                            <div class="text-xs font-bold text-gray-800 dark:text-white">Documento de texto</div>
                                            <div class="text-[10px] text-gray-400 font-medium">.docx · Word / Writer</div>
                                        </div>
                                    </button>
                                    <button type="button" onclick="sessionStorage.setItem('needs_office_reload', '1'); document.getElementById('edit-act-xlsx-form').submit()" class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 transition-colors group/item">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0 group-hover/item:scale-110 transition-transform">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 7V3.5L18.5 9H13zM8 12h2v1H8v-1zm0 2h2v1H8v-1zm0 2h2v1H8v-1zm3-4h5v1h-5v-1zm0 2h5v1h-5v-1zm0 2h5v1h-5v-1z"/></svg>
                                        </div>
                                        <div class="text-left">
                                            <div class="text-xs font-bold text-gray-800 dark:text-white">Hoja de cálculo</div>
                                            <div class="text-[10px] text-gray-400 font-medium">.xlsx · Excel / Calc</div>
                                        </div>
                                    </button>
                                    <button type="button" onclick="sessionStorage.setItem('needs_office_reload', '1'); document.getElementById('edit-act-pptx-form').submit()" class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors group/item">
                                        <div class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center text-orange-600 dark:text-orange-400 shrink-0 group-hover/item:scale-110 transition-transform">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 7V3.5L18.5 9H13zm-2 3l-2 3h4l-2-3zm2.5 3.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/></svg>
                                        </div>
                                        <div class="text-left">
                                            <div class="text-xs font-bold text-gray-800 dark:text-white">Presentación</div>
                                            <div class="text-[10px] text-gray-400 font-medium">.pptx · PowerPoint / Impress</div>
                                        </div>
                                    </button>
                                    <div class="px-3 py-2 border-t border-gray-100 dark:border-gray-800 mt-1">
                                        <p class="text-[9px] text-gray-400 dark:text-gray-500 text-center">Se abre en una nueva pestaña ↗</p>
                                    </div>
                                </div>
                            </div>
                            <label class="cursor-pointer bg-violet-50 dark:bg-violet-900/20 hover:bg-violet-100 dark:hover:bg-violet-900/40 text-violet-600 dark:text-violet-400 px-4 py-2 rounded-xl text-xs font-bold transition-all border border-violet-200 dark:border-violet-500/20 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                </svg>
                                Añadir Archivo
                                <input type="file" name="attachments[]" multiple class="hidden" onchange="updateFileList(this)">
                            </label>
                        </div>
                        <input type="hidden" name="drive_attachments" id="drive_attachments_input">
                    </div>

                    <!-- {{ __('archivos') }} existentes -->
                    @if ($activity->attachments->count() > 0)
                        <div class="mb-4">
                            <h4 class="text-xs font-bold text-gray-500 dark:text-gray-400 mb-2 uppercase tracking-wider">{{ __('archivos') }} ya subidos</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($activity->attachments as $attach)
                                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                                        <div class="flex items-center gap-3 overflow-hidden">
                                            <span class="text-xl">📄</span>
                                            <div class="flex flex-col min-w-0">
                                                @if($attach->storage_provider === 'google' && $attach->web_view_link)
                                                    <a href="{{ $attach->web_view_link }}" target="_blank"
                                                       class="text-xs font-bold text-blue-600 dark:text-blue-400 truncate hover:underline transition-colors flex items-center gap-1">
                                                        {{ $attach->file_name }}
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    </a>
                                                @else
                                                    <a href="{{ route('teams.activities.attachments.view', [$team, $activity, $attach]) }}" target="_blank"
                                                       class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate hover:text-violet-600 transition-colors">
                                                        {{ $attach->file_name }}
                                                    </a>
                                                @endif
                                                <span class="text-[9px] text-gray-400">{{ number_format($attach->file_size / 1024, 1) }} KB</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            @if($attach->is_office_compatible)
                                                <a href="{{ route('onlyoffice.activity.edit', $attach) }}" target="_blank" rel="noopener noreferrer"
                                                   class="text-teal-500 hover:text-teal-700 p-1 hover:bg-teal-50 dark:hover:bg-teal-950/20 rounded-lg transition-all"
                                                   title="{{ __('Edit') }} con Office">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>
                                            @endif

                                            <a href="{{ route('teams.activities.attachments.download', [$team, $activity, $attach]) }}"
                                               class="text-gray-500 hover:text-violet-600 p-1 hover:bg-violet-50 dark:hover:bg-violet-950/20 rounded-lg transition-all"
                                               title="{{ __("html.download") }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                </svg>
                                            </a>

                                            <!-- Botón para eliminar archivo de la DB -->
                                            <button type="button" onclick="deleteExistingAttachment(this, {{ $attach->id }})" class="text-red-500 hover:text-red-700 p-1 hover:bg-red-50 dark:hover:bg-red-950/20 rounded-lg transition-all" title="{{ __('Delete') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div id="file-list-preview" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-4">
                        <!-- Lista temporal de nuevos archivos seleccionados -->
                    </div>
                </div>
        </div>
    </div>

                    </div>

<!-- Botones de Acción -->
                <div class="flex flex-wrap items-center justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-800 order-[20]">
                    <a href="{{ route('teams.activities.show', [$team, $activity]) }}"
                        class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 transition-all font-medium">{{ __("Cancel") }}</a>

                    @if ($isAnotherUserCreator || $isExternalEvent)
                        <button type="button" id="btn-create-parallel"
                            class="text-sm bg-emerald-600 hover:bg-emerald-500 text-white px-6 py-2.5 rounded-xl font-bold transition-all shadow-lg hover:shadow-emerald-500/25 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" /></svg>
                            {{ __('Create') }} como Paralela
                        </button>
                    @endif

                    <button type="submit"
                        class="text-sm bg-violet-600 hover:bg-violet-500 text-white px-8 py-2.5 rounded-xl font-bold transition-all shadow-lg hover:shadow-violet-500/25">
                        {{ __('Save') }} Cambios
                    </button>
                </div>
            </form>

        <!-- OnlyOffice Forms (Moved out of main form to prevent HTML nesting validation issues) -->
        <form id="edit-act-docx-form" method="POST" action="{{ route('onlyoffice.activity.create', [$team, $activity]) }}" target="_blank" class="hidden">
            @csrf <input type="hidden" name="type" value="docx">
        </form>
        <form id="edit-act-xlsx-form" method="POST" action="{{ route('onlyoffice.activity.create', [$team, $activity]) }}" target="_blank" class="hidden">
            @csrf <input type="hidden" name="type" value="xlsx">
        </form>
        <form id="edit-act-pptx-form" method="POST" action="{{ route('onlyoffice.activity.create', [$team, $activity]) }}" target="_blank" class="hidden">
            @csrf <input type="hidden" name="type" value="pptx">
        </form>

        @if ($activity->type === 'document')
            @php
                $chapters = $activity->metadata['chapters'] ?? [];
                $docVersion = $activity->metadata['version'] ?? '1.0.0';
                $canEditDocument = auth()->user()->is_admin || $team->isCoordinator(auth()->user()) || auth()->id() === $activity->created_by_id || auth()->id() === $activity->assigned_user_id || $activity->assignedTo->contains(auth()->id()) || auth()->user()->can('update', $activity);
            @endphp
            <div id="chapters-section" x-show="activeTab === 'chapters'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;" class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm transition-colors space-y-6 mb-8 order-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-violet-50 dark:bg-violet-950/40 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 border border-violet-100 dark:border-violet-800/50 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Estructura del Documento (Modo Libro)</h3>
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300 text-[10px] font-black uppercase tracking-widest border border-violet-200 dark:border-violet-700/50 shadow-sm">
                                    v{{ $docVersion }}
                                </span>
                            </div>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 font-medium uppercase tracking-wide">Añade secciones sin interferir en la descripción principal</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">


                        <button type="button" onclick="printDocumentBook()" class="flex items-center gap-1.5 text-xs bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:text-violet-600 dark:hover:text-violet-400 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 font-bold transition-all shadow-sm active:scale-95">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            📖 {{ __('Imprimir') }} Libro
                        </button>
                        @if($canEditDocument)
                            <button type="button" @click="$dispatch('open-add-chapter-modal')" class="flex items-center gap-1.5 text-xs bg-violet-600 hover:bg-violet-500 text-white px-4 py-2 rounded-xl font-bold transition-all shadow-lg shadow-violet-500/25 active:scale-95">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                Añadir {{ __('Chapter') }}
                            </button>
                        @endif
                    </div>
                </div>

                @if (empty($chapters))
                    <div class="text-center py-8">
                        <p class="text-xs text-gray-400 italic">No hay capítulos registrados en este documento. Haz clic en "Añadir {{ __('Chapter') }}" para comenzar.</p>
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach ($chapters as $idx => $chapter)
                            <div x-data="{ editing: false }" class="bg-gray-50/40 dark:bg-gray-800/20 border border-gray-100 dark:border-gray-800/60 rounded-2xl p-5 space-y-4">
                                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800/50">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-7 h-7 rounded-xl bg-violet-100 dark:bg-violet-950 text-violet-700 dark:text-violet-300 font-black text-xs flex items-center justify-center border border-violet-200 dark:border-violet-800 shadow-sm shrink-0">
                                            {{ $idx + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <h4 class="text-xs font-bold text-gray-900 dark:text-white truncate">{{ $chapter['title'] }}</h4>
                                            <p class="text-[10px] text-gray-400">Por {{ $chapter['author_name'] ?? 'Autor' }} • {{ \Carbon\Carbon::parse($chapter['updated_at'] ?? $chapter['created_at'] ?? now())->diffForHumans() }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" @click.stop="$dispatch('ai:analyze-task', { taskId: {{ $activity->id }}, teamId: {{ $team->id }}, taskTitle: '{{ addslashes($activity->title) }}', section: 'chapter-{{ $idx }}' })" class="p-1.5 text-gray-400 hover:text-indigo-500 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-colors" title="{{ __('Send') }} a Ax.ia">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                        </button>
                                        <button type="button" onclick="printSection('{{ addslashes($chapter['title'] ?? 'Capítulo ' . ($idx + 1)) }}', 'chapter-content-{{ $chapter['id'] }}')" class="p-1.5 text-gray-400 hover:text-orange-500 rounded-xl hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors" title="{{ __('Print') }} / {{ __('Preview') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                        </button>
                                        @if($canEditDocument)
                                            <button type="button" @click="editing = !editing" class="p-1.5 text-gray-400 hover:text-blue-500 rounded-xl hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-colors" title="{{ __('Edit chapter') }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                </svg>
                                            </button>
                                            <form action="{{ route('teams.activities.chapters.destroy', [$team, $activity, $chapter['id']]) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('swal.confirm_delete_chapter') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-xl transition-all" title="{{ __('Delete chapter') }}">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                                <div x-show="!editing" id="chapter-content-{{ $chapter['id'] }}" style="height: 200px; max-height: none; overflow-y: auto;" class="prose dark:prose-invert prose-sm max-w-none text-xs text-gray-700 dark:text-gray-300 leading-relaxed resize-y min-h-[120px] custom-scrollbar pr-4 p-4 bg-white dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800/80 rounded-2xl shadow-sm">
                                    {!! str($chapter['content'] ?? '')->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                                </div>

                                <form x-show="editing" x-cloak action="{{ route('teams.activities.chapters.update', [$team, $activity, $chapter['id']]) }}" method="POST" class="space-y-4 pt-2">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label class="block text-[10px] uppercase font-bold text-gray-400 mb-1">Título del {{ __('Chapter') }}</label>
                                        <input type="text" name="chapter_title" value="{{ $chapter['title'] }}" required class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2 text-xs text-gray-800 dark:text-white outline-none shadow-sm">
                                    </div>
                                    <div style="height: 220px; max-height: none; overflow-y: auto;" class="resize-y min-h-[150px] overflow-y-auto custom-scrollbar border border-gray-100 dark:border-gray-800 rounded-2xl p-2 bg-white dark:bg-gray-900 shadow-sm">
                                        <label class="block text-[10px] uppercase font-bold text-gray-400 mb-1">Contenido (Markdown)</label>
                                        <x-markdown-editor
                                            name="chapter_content"
                                            id="edit-chap-{{ $chapter['id'] }}"
                                            :value="$chapter['content'] ?? ''"
                                            :label="null"
                                            rows="4"
                                            placeholder="Contenido del capítulo..."
                                            :upload-url="route('teams.forum.upload_image', $team)"
                                            :mentions-url="route('teams.mentions', $team)"
                                        />
                                    </div>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click.prevent="$dispatch('ai:analyze-task', { taskId: {{ $activity->id }}, teamId: {{ $team->id }}, taskTitle: '{{ addslashes($activity->title) }}', section: 'chapter-{{ $idx }}' })" class="px-4 py-2 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/40 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5" title="{{ __('html.ai_assistance_for_chapter') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                            Consultar Ax.ia
                                        </button>
                                        <button type="button" @click="editing = false" class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400 text-[10px] font-black uppercase tracking-widest px-4 py-2 rounded-xl transition-all active:scale-95">
                                            {{ __("Cancel") }}
                                        </button>
                                        <button type="submit" class="bg-violet-600 hover:bg-violet-500 text-white text-[10px] font-black uppercase tracking-widest px-4 py-2 rounded-xl shadow-lg shadow-violet-500/20 transition-all active:scale-95">
                                            {{ __('Save') }} {{ __('Chapter') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function printDocumentBook() {
            if (window.SientiaPrint && window.SientiaPrint.printDocumentBook) {
                window.SientiaPrint.printDocumentBook({
                    title:    @json($activity->title),
                    teamName: @json($team->name),
                    version:  @json($activity->metadata['version'] ?? '1.0.0'),
                    chapters: @json($activity->metadata['chapters'] ?? []),
                    attachments: {!! json_encode($activity->attachments->map(fn($att) => ['name' => $att->file_name, 'url' => route('teams.activities.attachments.view', [$team, $activity, $att]), 'mime_type' => $att->mime_type, 'is_image' => str_starts_with($att->mime_type, 'image/')])->toArray()) !!}
                });
            }
        }
    </script>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <style>@media print{/* -- Print Mode Code Block Fix -- */pre,code,pre *,code *,.prose pre,.prose code{background-color:transparent!important;color:#000!important}div[class*=bg-gray-8],div[class*=bg-gray-9],div[class*=bg-slate-8],div[class*=bg-slate-9],div[style*=background],.prose div,.markdown-body div,.bg-gray-800,.bg-gray-900,.dark\\:bg-gray-800,.dark\\:bg-gray-900{background-color:transparent!important}pre,.prose pre{border:1px solid #cbd5e1!important;border-radius:0.25rem!important;white-space:pre-wrap!important;word-break:break-all!important;padding:0.5rem!important}code,.prose code{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace!important}}.ts-wrapper {
            border: none !important;
            background: transparent !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        .ts-control {
            border-radius: 0.75rem !important;
            border-width: 1px !important;
            background-color: #f9fafb !important;
            border-color: #e5e7eb !important;
            padding: 0.625rem 1rem !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            min-height: 44px !important;
            display: flex !important;
            align-items: center !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
        }
        .ts-control input {
            font-size: 14px !important;
            padding: 0 !important;
            margin: 0 !important;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            line-height: 1 !important;
            height: auto !important;
            min-width: 200px !important;
            max-width: 100% !important;
        }
        .ts-control input::placeholder { color: #9ca3af !important; font-weight: 500 !important; }
        .ts-control.has-items input::placeholder { color: transparent !important; }

        .dark .ts-control {
            background-color: #1f2937 !important;
            border-color: #374151 !important;
            color: #f3f4f6 !important;
        }

        .ts-wrapper.focus .ts-control {
            border-color: #7c3aed !important;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2) !important;
        }

        .ts-wrapper .clear-button {
            right: 1rem !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            font-size: 1.25rem !important;
            color: #9ca3af !important;
            opacity: 0.7 !important;
            transition: all 0.2s ease !important;
        }
        .ts-wrapper .clear-button:hover { opacity: 1 !important; color: #ef4444 !important; }
        .ts-wrapper .ts-control { padding-right: 2.5rem !important; }

        .ts-dropdown {
            border-radius: 1rem !important;
            border: 1px solid #e5e7eb !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
            margin-top: 6px !important;
            padding: 0.5rem !important;
            z-index: 9999 !important;
        }
        .dark .ts-dropdown { background-color: #111827 !important; border-color: #374151 !important; }

        .ts-dropdown .option {
            padding: 0.625rem 0.75rem !important;
            border-radius: 0.6rem !important;
            margin-bottom: 2px !important;
            transition: all 0.15s ease !important;
            color: #374151 !important;
        }
        .dark .ts-dropdown .option { color: #e5e7eb !important; }

        .ts-dropdown .active {
            background-color: #f5f3ff !important;
            color: #4f46e5 !important;
        }
        .dark .ts-dropdown .active { background-color: #4f46e5 !important; color: #ffffff !important; }
    </style>

    <script>
        window.deleteExistingAttachment = function(btnEl, attachmentId) {
            Swal.fire({
                title: '¿{{ __('Delete') }} archivo?',
                text: 'Esta acción borrará permanentemente el archivo del servidor.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: '{{ __("Cancel") }}'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/teams/{{ $team->id }}/activities/attachments/${attachmentId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => {
                        if (res.ok) {
                            btnEl.closest('.flex.items-center.justify-between').remove();
                            Swal.fire('Eliminado', 'El archivo ha sido borrado.', 'success');
                        } else {
                            Swal.fire('Error', 'No se pudo borrar el archivo.', 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        Swal.fire('Error', 'Ocurrió un fallo de conexión.', 'error');
                    });
                }
            });
        }

        function setupParallelConfirmation() {
            // --- Confirmación Consciente para {{ __("Activities") }} Ajenas o Externas ---
            const editForm = document.getElementById('edit-activity-form');
            if (!editForm || editForm.dataset.parallelBound) return;

            const isAnotherUser = @json($isAnotherUserCreator);
            const isExternal = @json($isExternalEvent);
            const ownerName = @json($originalOwnerName);

            if (isAnotherUser || isExternal) {
                editForm.dataset.parallelBound = 'true';
                let userConfirmed = false;

                const submitAsParallel = () => {
                    if (editForm.checkValidity && !editForm.checkValidity()) {
                        editForm.reportValidity();
                        return;
                    }
                    let parallelInput = editForm.querySelector('input[name="create_as_parallel"]');
                    if (!parallelInput) {
                        parallelInput = document.createElement('input');
                        parallelInput.type = 'hidden';
                        parallelInput.name = 'create_as_parallel';
                        editForm.appendChild(parallelInput);
                    }
                    parallelInput.value = '1';
                    userConfirmed = true;
                    editForm.submit();
                };

                const submitAsOriginal = () => {
                    if (editForm.checkValidity && !editForm.checkValidity()) {
                        editForm.reportValidity();
                        return;
                    }
                    const existing = editForm.querySelector('input[name="create_as_parallel"]');
                    if (existing) {
                        existing.remove();
                    }
                    userConfirmed = true;
                    editForm.submit();
                };

                window.activitySubmitAsParallel = submitAsParallel;
                window.activitySubmitAsOriginal = submitAsOriginal;

                const btnParallel = document.getElementById('btn-create-parallel');
                if (btnParallel) {
                    btnParallel.addEventListener('click', function(e) {
                        e.preventDefault();
                        submitAsParallel();
                    });
                }

                const floatingBtnParallel = document.getElementById('floating-btn-create-parallel');
                if (floatingBtnParallel) {
                    floatingBtnParallel.addEventListener('click', function(e) {
                        e.preventDefault();
                        submitAsParallel();
                    });
                }

                const promptModal = (e) => {
                    if (userConfirmed) return;
                    if (editForm.checkValidity && !editForm.checkValidity()) {
                        return;
                    }
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }

                    const isDark = document.documentElement.classList.contains('dark');
                    const titleText = @json('⚠️ ' . __('Modify someone else\'s activity?'));
                    const ownerText = @json(__('This activity was originally scheduled by :owner.')).replace(':owner', `<strong class="text-gray-900 dark:text-white font-black">${ownerName}</strong>`);
                    const attentionLabel = @json(__('Attention:'));
                    const attentionText = @json(__('If you modify the original, you will alter the event or task that belongs to someone else.'));
                    const parallelLabel = @json(__('Parallel option:'));
                    const parallelText = @json(__('You can create a parallel activity for the same date and time with current data, owned by you without modifying the original.'));

                    Swal.fire({
                        title: titleText,
                        html: `
                            <div class="text-left mt-2 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                                <p class="mb-3">${ownerText}</p>
                                <p class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/30 p-3 rounded-2xl border border-amber-200 dark:border-amber-800 leading-normal mb-3">
                                    <strong>${attentionLabel}</strong> ${attentionText}
                                </p>
                                <p class="text-xs text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-900/30 p-3 rounded-2xl border border-emerald-200 dark:border-emerald-800 leading-normal">
                                    <strong>${parallelLabel}</strong> ${parallelText}
                                </p>
                            </div>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        showDenyButton: true,
                        confirmButtonText: @json(__('Modify original')),
                        denyButtonText: @json(__('Create parallel activity')),
                        cancelButtonText: @json(__('Cancel')),
                        confirmButtonColor: '#7c3aed',
                        denyButtonColor: '#059669',
                        cancelButtonColor: '#6b7280',
                        background: isDark ? '#0f172a' : '#ffffff',
                        color: isDark ? '#f1f5f9' : '#1e293b',
                        customClass: {
                            popup: 'rounded-[2rem]',
                            actions: 'flex flex-wrap gap-2 justify-center',
                            confirmButton: 'rounded-xl font-black uppercase text-xs tracking-wider px-4 py-3',
                            denyButton: 'rounded-xl font-black uppercase text-xs tracking-wider px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white',
                            cancelButton: 'rounded-xl font-black uppercase text-xs tracking-wider px-4 py-3'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            submitAsOriginal();
                        } else if (result.isDenied) {
                            submitAsParallel();
                        }
                    });
                };

                window.activityPromptModal = promptModal;

                // Interceptar tanto el evento submit como el click en el botón de guardar
                editForm.addEventListener('submit', promptModal, true);
                const saveBtn = editForm.querySelector('button[type="submit"]');
                if (saveBtn) {
                    saveBtn.addEventListener('click', function(e) {
                        if (!userConfirmed) {
                            if (editForm.checkValidity && !editForm.checkValidity()) {
                                return;
                            }
                            e.preventDefault();
                            promptModal(e);
                        }
                    });
                }
            }
        }

        function initActivityEditPage() {
            setupParallelConfirmation();

            // --- Eisenhower Matrix Preview ---
            const quadrantData = {
                1: { label: 'Urgente e Importante', description: 'Hacer de inmediato' },
                2: { label: 'Importante pero No Urgente', description: 'Planificar/Programar' },
                3: { label: 'Urgente pero No Importante', description: 'Delegar' },
                4: { label: 'Ni Urgente ni Importante', description: '{{ __('Delete') }}/Posponer' }
            };
            const priorityEl = document.querySelector('[name="priority"]');
            const urgencyEl = document.querySelector('[name="urgency"]');
            const preview = document.getElementById('quadrant-preview');
            const highLevels = ['high', 'critical'];

            const qColors = {
                1: { border: 'border-red-200 dark:border-red-700', bg: 'bg-red-50 dark:bg-red-950/30', text: 'text-red-600 dark:text-red-300' },
                2: { border: 'border-blue-200 dark:border-blue-700', bg: 'bg-blue-50 dark:bg-blue-950/30', text: 'text-blue-600 dark:text-blue-300' },
                3: { border: 'border-amber-200 dark:border-amber-700', bg: 'bg-amber-50 dark:bg-amber-950/30', text: 'text-amber-600 dark:text-amber-300' },
                4: { border: 'border-gray-200 dark:border-gray-700', bg: 'bg-gray-50 dark:bg-gray-800', text: 'text-gray-600 dark:text-gray-300' },
            };

            function updatePreview() {
                if (!priorityEl || !urgencyEl || !preview) return;
                const imp = highLevels.includes(priorityEl.value);
                const urg = highLevels.includes(urgencyEl.value);
                let q = 4;
                if (imp && urg) q = 1;
                else if (imp) q = 2;
                else if (urg) q = 3;

                const cfg = qColors[q];
                preview.className = `rounded-xl border p-3 text-xs transition-all shadow-sm dark:shadow-none ${cfg.border} ${cfg.bg}`;
                preview.classList.remove('hidden');
                document.getElementById('qp-label').className = `font-bold uppercase tracking-wider ${cfg.text}`;
                document.getElementById('qp-label').textContent = `Q${q}: ${quadrantData[q].label}`;
                document.getElementById('qp-desc').className = `text-gray-500 dark:text-gray-400 ml-1 italic font-medium`;
                document.getElementById('qp-desc').textContent = `— ${quadrantData[q].description}`;
            }

            if (priorityEl && urgencyEl) {
                priorityEl.addEventListener('change', updatePreview);
                urgencyEl.addEventListener('change', updatePreview);
                updatePreview();
            }

            // --- Quick Create Expediente ---
            window.quickCreateExpediente = function(teamId) {
                if (typeof Swal === 'undefined') {
                    alert('{{ __('swal.alert_sweetalert_not_available') }}');
                    return;
                }

                Swal.fire({
                    title: '{{ __('Crear Nuevo Expediente') }}',
                    html: `
                        <div class="text-left space-y-4 pt-2">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1 uppercase tracking-wider">
                                    {{ __('File Title') }} <span class="text-red-500">*</span>
                                </label>
                                <input id="swal-exp-title" type="text" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="{{ __("Ej. Expediente de Contratación 2026") }}">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1 uppercase tracking-wider">
                                    {{ __('Description (Optional)') }}
                                </label>
                                <textarea id="swal-exp-desc" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="{{ __("Resumen o notas sobre este expediente...") }}"></textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1 uppercase tracking-wider">
                                        {{ __("Prioridad") }}
                                    </label>
                                    <select id="swal-exp-priority" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                                        <option value="low">{{ __("Baja") }}</option>
                                        <option value="medium" selected>{{ __("Media") }}</option>
                                        <option value="high">{{ __("Alta") }}</option>
                                        <option value="critical">{{ __("Crítica") }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1 uppercase tracking-wider">
                                        {{ __("Visibilidad") }}
                                    </label>
                                    <select id="swal-exp-visibility" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                                        <option value="public" selected>{{ __('Pública (Equipo)') }}</option>
                                        <option value="private">{{ __("Privada") }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    confirmButtonText: '{{ __('Crear y Asignar') }}',
                    cancelButtonText: '{{ __('Cancel') }}',
                    customClass: {
                        popup: 'rounded-2xl dark:bg-gray-800 dark:text-white',
                        confirmButton: 'bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded-xl text-sm transition-colors',
                        cancelButton: 'bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 text-gray-700 dark:text-gray-300 font-bold px-4 py-2 rounded-xl text-sm transition-colors mr-2'
                    },
                    buttonsStyling: false,
                    preConfirm: () => {
                        const title = document.getElementById('swal-exp-title').value.trim();
                        const description = document.getElementById('swal-exp-desc').value.trim();
                        const priority = document.getElementById('swal-exp-priority').value;
                        const visibility = document.getElementById('swal-exp-visibility').value;

                        if (!title) {
                            Swal.showValidationMessage('{{ __("Por favor, introduce el título del expediente") }}');
                            return false;
                        }

                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                        return fetch(`/teams/${teamId}/expedientes`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({
                                title: title,
                                description: description,
                                priority: priority,
                                visibility: visibility,
                                status: 'open'
                            })
                        })
                        .then(response => {
                            if (!response.ok) {
                                return response.json().then(err => {
                                    throw new Error(err.message || '{{ __("Error al crear el expediente") }}');
                                });
                            }
                            return response.json();
                        })
                        .catch(error => {
                            Swal.showValidationMessage(`Error: ${error.message}`);
                        });
                    }
                }).then((result) => {
                    if (result.isConfirmed && result.value && result.value.success) {
                        const exp = result.value.expediente;
                        const selectEl = document.getElementById('expediente_id_select');

                        if (selectEl) {
                            if (selectEl.tomselect) {
                                selectEl.tomselect.addOption({
                                    value: exp.id,
                                    text: exp.display_name
                                });
                                selectEl.tomselect.setValue(exp.id);
                            } else {
                                const option = new Option(exp.display_name, exp.id, true, true);
                                selectEl.add(option);
                                selectEl.value = exp.id;
                            }
                        }

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: '{{ __("Expediente creado y vinculado") }}',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }
                });
            };

            // --- TomSelect for {{ __("Files") }} ---
            const expedSelectEl = document.getElementById('expediente_id_select');
            if (expedSelectEl) {
                new TomSelect("#expediente_id_select", {
                    plugins: ['clear_button'],
                    create: false,
                    sortField: { field: "text", direction: "asc" },
                    placeholder: '{{ __('Search') }} expediente...',
                    allowEmptyOption: true,
                    render: {
                        option: function(data, escape) {
                            if (!data.value) return '<div class="text-gray-400 italic py-1 px-2 text-sm">' + escape(data.text) + '</div>';
                            const p = data.text.split('—');
                            const code = p[0].trim();
                            const title = p.length > 1 ? p.slice(1).join('—').trim() : code;
                            return '<div style="display:flex; align-items:center; gap:12px; padding:2px 4px;">' +
                                '<div style="flex-shrink:0; min-width:85px; height:24px; display:flex; align-items:center; justify-content:center; background:rgba(79,70,229,0.08); border:1px solid rgba(79,70,229,0.15); border-radius:6px; font-size:9px; font-weight:900; font-family:monospace; color:#4f46e5;">' + escape(code) + '</div>' +
                                '<div style="font-size:13px; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">' + escape(title) + '</div>' +
                            '</div>';
                        },
                        item: function(data, escape) {
                            if (!data.value) return '<div class="text-gray-500 font-bold text-sm">' + escape(data.text) + '</div>';
                            const p = data.text.split('—');
                            const code = p[0].trim();
                            const title = p.length > 1 ? p.slice(1).join('—').trim() : code;
                            return '<div style="display:flex; align-items:center; gap:8px;">' +
                                '<span style="flex-shrink:0; display:inline-flex; align-items:center; height:18px; padding:0 6px; background:rgba(79,70,229,0.1); color:#4f46e5; border-radius:4px; font-size:9px; font-weight:900; font-family:monospace;">' + escape(code) + '</span>' +
                                '<span style="font-size:13px; font-weight:700;">' + escape(title) + '</span>' +
                            '</div>';
                        }
                    }
                });
            }

            // --- TomSelect for Searchable Dependencies ---
            const parenSelectEl = document.getElementById('parent_id_select');
            if (parenSelectEl) {
                new TomSelect("#parent_id_select", {
                    create: false,
                    sortField: { field: "text", direction: "asc" },
                    placeholder: '{{ __('Search') }} actividad padre...',
                    dropdownParent: 'body',
                    render: {
                        option: function(data, escape) {
                            return '<div class="flex items-center gap-3">' +
                                '<div class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 shrink-0 border border-gray-200/50 dark:border-gray-700/50">' +
                                    '<span class="text-[9px] font-mono font-black">#' + escape(data.value) + '</span>' +
                                '</div>' +
                                '<div class="flex flex-col min-w-0">' +
                                    '<span class="font-bold text-gray-900 dark:text-white truncate text-xs">' + escape(data.text) + '</span>' +
                                    '<span class="text-[10px] text-gray-700 dark:text-gray-200 font-black uppercase tracking-widest mt-0.5 flex items-center gap-1.5">' +
                                        '<span class="w-1.5 h-1.5 rounded-full bg-violet-400"></span>' +
                                        escape(data.assignee) +
                                        (data.expediente ? '<span class="ml-1.5 px-1 bg-violet-100 dark:bg-violet-900/50 text-violet-600 dark:text-violet-400 rounded-sm font-mono">[' + escape(data.expediente) + ']</span>' : '') +
                                    '</span>' +
                                '</div>' +
                            '</div>';
                        },
                        item: function(data, escape) {
                            return '<div class="flex items-center gap-2">' +
                                '<span class="text-[10px] font-mono font-bold text-violet-500 bg-violet-50 dark:bg-violet-900/30 px-1.5 py-0.5 rounded">#' + escape(data.value) + '</span>' +
                                '<span class="font-medium text-gray-900 dark:text-white">' + escape(data.text) + '</span>' +
                                '<span class="text-[9px] text-gray-500 bg-gray-100 dark:bg-gray-800 dark:text-gray-400 px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-700 font-black uppercase tracking-tighter">@' + escape(data.assignee) + '</span>' +
                                (data.expediente ? '<span class="text-[9px] text-violet-500 bg-violet-50 dark:bg-violet-900/30 dark:text-violet-400 px-1.5 py-0.5 rounded border border-violet-100 dark:border-violet-800 font-mono font-bold uppercase tracking-tighter">[' + escape(data.expediente) + ']</span>' : '') +
                            '</div>';
                        }
                    }
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initActivityEditPage);
        } else {
            initActivityEditPage();
        }
        document.addEventListener('turbo:load', initActivityEditPage);

        let selectedDriveFiles = [];

        function openDrivePicker(folderId = 'root') {
            Swal.fire({
                title: 'Google Drive',
                html: `
                    <div class="flex flex-col gap-4">
                        <div id="drive-contents" class="max-h-64 overflow-y-auto flex flex-col gap-1 text-left">
                            <div class="flex items-center justify-center py-8">
                                <svg class="animate-spin h-8 w-8 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                `,
                width: '32rem',
                showConfirmButton: false,
                showCancelButton: true,
                cancelButtonText: '{{ __('Close') }}',
                didOpen: () => {
                    loadDriveFolder(folderId);
                },
                background: document.documentElement.classList.contains('dark') ? '#111827' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#fff' : '#111827'
            });
        }

        function loadDriveFolder(folderId) {
            const container = document.getElementById('drive-contents');
            const teamId = '{{ $team->id }}';

            fetch(`{{ route('google.drive.list') }}?team_id=${teamId}&folderId=${folderId}`)
                .then(response => response.json())
                .then(data => {
                    if (!data.files) {
                        container.innerHTML = '<p class="text-center py-4 text-gray-500">No se pudieron cargar los archivos.</p>';
                        return;
                    }

                    container.innerHTML = '';

                    if (folderId !== 'root') {
                        const backBtn = document.createElement('button');
                        backBtn.className = 'p-2 text-blue-600 font-bold text-sm mb-2';
                        backBtn.innerHTML = '⬅️ {{ __('Back') }}';
                        backBtn.onclick = () => loadDriveFolder('root');
                        container.appendChild(backBtn);
                    }

                    data.files.forEach(file => {
                        const isFolder = file.mimeType === 'application/vnd.google-apps.folder';
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'flex items-center justify-between p-3 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-xl w-full text-left';
                        btn.innerHTML = `
                            <div class="flex items-center gap-3">
                                <span>${isFolder ? '📁' : '📄'}</span>
                                <div class="flex flex-col min-w-0">
                                    <span class="text-xs font-bold truncate">${file.name}</span>
                                    <span class="text-[9px] text-gray-400">${file.mimeType.split('.').pop()}</span>
                                </div>
                            </div>
                        `;
                        btn.onclick = () => {
                            if (isFolder) {
                                loadDriveFolder(file.id);
                            } else {
                                selectDriveFile(file);
                            }
                        };
                        container.appendChild(btn);
                    });
                });
        }

        function selectDriveFile(file) {
            if (!selectedDriveFiles.some(f => f.id === file.id)) {
                selectedDriveFiles.push(file);
                updateFileListDisplays();
                Swal.close();
            } else {
                Swal.fire('Info', 'Este archivo ya está seleccionado', 'info');
            }
        }

        function updateFileListDisplays() {
            const driveInput = document.getElementById('drive_attachments_input');
            driveInput.value = JSON.stringify(selectedDriveFiles);
            renderFilesUI(document.querySelector('input[name="attachments[]"]'));
        }

        window.updateFileList = function(input) {
            renderFilesUI(input);
        }

        function renderFilesUI(fileInput) {
            const list = document.getElementById('file-list-preview');
            list.innerHTML = '';

            // Drive Files
            selectedDriveFiles.forEach((file, index) => {
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-3 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-100 dark:border-blue-800';
                div.innerHTML = `
                    <div class="flex items-center gap-3 overflow-hidden">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-800 flex items-center justify-center text-blue-600">
                             <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M7.71 3.5L1.15 15l3.43 6 6.55-11.5H7.71zM9.73 15L6.3 21h13.12l3.43-6H9.73zM18.74 3.5l-6.55 11.5 3.43 6L22.18 9.5l-3.44-6z"/>
                            </svg>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <span class="text-xs font-bold text-blue-700 dark:text-blue-300 truncate">${file.name}</span>
                            <span class="text-[9px] text-blue-400 uppercase font-bold">Google Drive</span>
                        </div>
                    </div>
                    <button type="button" onclick="removeDriveFile(${index})" class="text-red-500 hover:text-red-700 p-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                `;
                list.appendChild(div);
            });

            // Local Files
            if (fileInput && fileInput.files.length > 0) {
                Array.from(fileInput.files).forEach((file, fileIndex) => {
                    const isImage = file.type.startsWith('image/');
                    const div = document.createElement('div');
                    div.className = 'flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-gray-100 dark:border-gray-700/50';

                    let imagePreview = '';
                    if (isImage) {
                        const objectUrl = URL.createObjectURL(file);
                        imagePreview = `<div class="w-8 h-8 rounded-lg overflow-hidden shrink-0"><img src="${objectUrl}" class="w-full h-full object-cover"></div>`;
                    } else {
                        imagePreview = `<div class="w-8 h-8 rounded-lg bg-white dark:bg-gray-900 flex items-center justify-center text-gray-400 font-mono text-[9px] shrink-0">${file.name.split('.').pop().toUpperCase()}</div>`;
                    }

                    div.innerHTML = `
                        <div class="flex items-center gap-3 overflow-hidden">
                            ${imagePreview}
                            <div class="flex flex-col min-w-0">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate">${file.name}</span>
                                <span class="text-[10px] text-gray-400">${(file.size / 1024).toFixed(1)} KB</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            ${isImage ? `
                            <button type="button" onclick="editLocalFile(${fileIndex})" class="text-violet-500 hover:text-violet-700 p-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 transition-all hover:bg-violet-50" title="{{ __('Edit') }} Imagen">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                            </button>
                            ` : ''}
                            <button type="button" onclick="removeLocalFile(${fileIndex})" class="text-red-500 hover:text-red-700 p-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 transition-all hover:bg-red-50" title="{{ __('Delete') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    `;
                    list.appendChild(div);
                });
            }
        }

        window.removeDriveFile = function(index) {
            selectedDriveFiles.splice(index, 1);
            document.getElementById('drive_attachments_input').value = JSON.stringify(selectedDriveFiles);
            renderFilesUI(document.querySelector('input[name="attachments[]"]'));
        }

        window.removeLocalFile = function(index) {
            const input = document.querySelector('input[name="attachments[]"]');
            const dataTransfer = new DataTransfer();
            Array.from(input.files).forEach((file, i) => {
                if (i !== index) dataTransfer.items.add(file);
            });
            input.files = dataTransfer.files;
            renderFilesUI(input);
        }

        window.editLocalFile = function(index) {
            const input = document.querySelector('input[name="attachments[]"]');
            const file = input.files[index];
            if (typeof window.openGlobalImageEditor === 'function') {
                window.openGlobalImageEditor(file, (editedFile) => {
                    const dataTransfer = new DataTransfer();
                    Array.from(input.files).forEach((f, i) => {
                        if (i === index) dataTransfer.items.add(editedFile);
                        else dataTransfer.items.add(f);
                    });
                    input.files = dataTransfer.files;
                    renderFilesUI(input);
                });
            }
        }
    </script>
    @endpush

    {{-- BARRA FLOTANTE DE ACCIONES RÁPIDAS --}}
    <div id="activity-edit-floating-bar"
         x-data="floatingDraggable"
         @mousedown="startDrag"
         @touchstart.passive="startDrag"
         @window:mousemove="drag"
         @window:touchmove.passive="drag"
         @window:mouseup="stopDrag"
         @window:touchend="stopDrag"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 translate-y-4 z-[800] flex items-center gap-2 px-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-2xl opacity-0 pointer-events-none transition-all duration-300 whitespace-nowrap cursor-move"
         :class="isDragging ? 'scale-105 shadow-[0_20px_50px_rgba(0,0,0,0.2)]' : ''">

        <a href="{{ route('teams.activities.show', [$team, $activity]) }}"
           style="display:flex;align-items:center;gap:0.375rem;font-size:0.75rem;font-weight:700;color:#6b7280;padding:0.375rem 0.75rem;border-radius:0.625rem;text-decoration:none;transition:all 0.15s ease;"
           onmouseover="this.style.color='#7c3aed';this.style.background='#f5f3ff'"
           onmouseout="this.style.color='#6b7280';this.style.background='transparent'">
            <svg style="width:1rem;height:1rem;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>{{ __("Cancel") }}</span>
        </a>

        <div style="width:1px;height:1.25rem;background:#e5e7eb;flex-shrink:0"></div>

        <span style="font-size:0.75rem;font-weight:900;color:#1f2937;max-width:200px;overflow:hidden;text-overflow:ellipsis;" class="dark:text-gray-300">
            {{ $activity->title }}
        </span>

        <div style="width:1px;height:1.25rem;background:#e5e7eb;flex-shrink:0" class="dark:bg-gray-800"></div>

        <button type="button" onclick="window.scrollTo({top: 0, behavior: 'smooth'})"
           style="display:flex;align-items:center;gap:0.375rem;font-size:0.75rem;font-weight:700;color:#6b7280;padding:0.375rem 0.75rem;border-radius:0.625rem;text-decoration:none;transition:all 0.15s ease;border:none;background:transparent;cursor:pointer;"
           onmouseover="this.style.color='#7c3aed';this.style.background='#f5f3ff'"
           onmouseout="this.style.color='#6b7280';this.style.background='transparent'">
            <svg style="width:1rem;height:1rem;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>
            </svg>
            <span class="hidden sm:inline">Subir</span>
        </button>

        @if ($isAnotherUserCreator || $isExternalEvent)
            <div style="width:1px;height:1.25rem;background:#e5e7eb;flex-shrink:0" class="dark:bg-gray-800"></div>

            <button type="button"
                    id="floating-btn-create-parallel"
                    onclick="const p = document.getElementById('btn-create-parallel'); if (p) { p.click(); } else if (window.activitySubmitAsParallel) { window.activitySubmitAsParallel(); }"
                    style="display:flex;align-items:center;gap:0.375rem;font-size:0.75rem;font-weight:700;color:#fff;background:#059669;padding:0.375rem 0.75rem;border-radius:0.625rem;text-decoration:none;transition:background 0.15s ease;border:none;cursor:pointer;"
                    onmouseover="this.style.background='#047857'"
                    onmouseout="this.style.background='#059669'"
                    title="{{ __('Create parallel activity') }}">
                <svg style="width:1rem;height:1rem;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                </svg>
                <span class="hidden sm:inline">{{ __('Crear Paralela') }}</span>
                <span class="sm:hidden">{{ __('Paralela') }}</span>
            </button>
        @endif

        <div style="width:1px;height:1.25rem;background:#e5e7eb;flex-shrink:0" class="dark:bg-gray-800"></div>

        <button type="button"
                id="floating-btn-save"
                onclick="const btn = document.querySelector('#edit-activity-form button[type=\'submit\']'); if (btn) { btn.click(); } else if (window.activityPromptModal) { window.activityPromptModal(); } else { const f = document.getElementById('edit-activity-form'); if (f) { typeof f.requestSubmit === 'function' ? f.requestSubmit() : f.submit(); } }"
           style="display:flex;align-items:center;gap:0.375rem;font-size:0.75rem;font-weight:700;color:#fff;background:#7c3aed;padding:0.375rem 0.75rem;border-radius:0.625rem;text-decoration:none;transition:background 0.15s ease;border:none;cursor:pointer;"
           onmouseover="this.style.background='#6d28d9'"
           onmouseout="this.style.background='#7c3aed'">
            <svg style="width:1rem;height:1rem;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ __('Save') }}</span>
        </button>
    </div>


    <!-- MODAL DE AÑADIR CAPÍTULO A DOCUMENTO -->
    <div x-data="{ show: false }"
        @open-add-chapter-modal.window="show = true"
        x-show="show"
        class="fixed inset-0 z-[1000] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
        @click.self="show = false">

        <div class="bg-white dark:bg-gray-900 rounded-[2.5rem] w-full max-w-2xl overflow-hidden shadow-2xl border border-gray-100 dark:border-gray-800 transform transition-all text-left flex flex-col max-h-[90vh]"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95">

            <div class="px-8 py-6 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-violet-50/50 dark:bg-violet-955/20">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-xl">✍️</span>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">
                            {{ __('Añadir Nuevo Capítulo') }}
                        </h3>
                    </div>
                    <p class="text-xs text-gray-500 font-medium">
                        {{ __('Añade una nueva sección estructurada al documento. Podrás editarla o eliminarla de forma independiente.') }}
                    </p>
                </div>
                <button @click="show = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-2 rounded-2xl hover:bg-white dark:hover:bg-gray-800 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('teams.activities.chapters.store', [$team, $activity]) }}" method="POST" class="flex flex-col flex-1 overflow-hidden m-0">
                @csrf
                <div class="p-8 overflow-y-auto custom-scrollbar space-y-5 flex-1">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-400 dark:text-gray-500 mb-2">
                            Título del {{ __('Chapter') }}
                        </label>
                        <input type="text" name="chapter_title" required placeholder="Ej. 1. Introducción y Objetivos..." class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-4 py-3 text-xs text-gray-800 dark:text-white outline-none shadow-sm">
                    </div>

                    <div style="height: 250px; max-height: none; overflow-y: auto;" class="resize-y min-h-[150px] overflow-y-auto custom-scrollbar border border-gray-200 dark:border-gray-700 rounded-2xl p-3 bg-white dark:bg-gray-900 shadow-sm">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-400 dark:text-gray-500 mb-2">
                            Contenido (Markdown)
                        </label>
                        <x-markdown-editor
                            name="chapter_content"
                            id="new-chap-content"
                            :value="''"
                            :label="null"
                            rows="5"
                            placeholder="Escribe el contenido del capítulo utilizando sintaxis Markdown..."
                            :upload-url="route('teams.forum.upload_image', $team)"
                            :mentions-url="route('teams.mentions', $team)"
                        />
                    </div>
                </div>

                <div class="px-8 py-5 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3 shrink-0">
                    <button type="button" @click="show = false" class="px-6 py-3 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-xs font-black uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-800 transition-all shadow-sm active:scale-95">
                        {{ __("Cancel") }}
                    </button>
                    <button type="submit" class="px-6 py-3 rounded-2xl bg-violet-600 hover:bg-violet-500 text-white text-xs font-black uppercase tracking-widest transition-all shadow-lg shadow-violet-500/25 active:scale-95">
                        {{ __('Save') }} {{ __('Chapter') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
