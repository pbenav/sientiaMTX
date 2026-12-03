<x-app-layout>
    @section('title', __('Create') . ' ' . ucfirst($type) . ' — ' . $team->name)

    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('teams.activities.index', $team) }}"
                    class="p-1.5 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 rounded-lg transition-all shrink-0"
                    title="{{ __('navigation.back') ?? __('Back') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                @include('teams.partials.breadcrumb')
                <span class="text-gray-300 dark:text-gray-700 mx-1">/</span>
                <h1 class="text-base font-black text-gray-900 dark:text-white heading truncate select-none tracking-tight flex items-center gap-1.5">
                    <span class="truncate">{{ __('Create') }} {{ __('new activity') }}:
                        @switch($type)
                            @case('task') 📋 {{ __('activities.types.task') }} @break
                            @case('document') 📄 {{ __('activities.types.document') }} @break
                            @case('note') 📝 {{ __('activities.types.note') }} @break
                            @case('link') 🔗 {{ __('activities.types.link') }} @break
                            @case('agreement') ⚖️ {{ __('activities.types.agreement') }} @break
                            @case('meeting') 🎥 {{ __('activities.types.meeting') }} @break
                            @case('reminder') 🔔 {{ __('activities.types.reminder') }} @break
                            @case('allowance') 💼 {{ __('activities.types.allowance') }} @break
                            @default {{ ucfirst($type) }}
                        @endswitch
                    </span>
                </h1>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($type === 'task')
                    <button type="button" onclick="importFromClipboard()" class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 dark:bg-emerald-900/30 rounded-xl border border-emerald-100 dark:border-emerald-500/20 shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        {{ __('Paste JSON') }}
                    </button>
                    <button type="button" onclick="importTask()" class="text-[10px] font-black uppercase tracking-widest text-violet-600 dark:text-violet-400 hover:text-violet-700 dark:hover:text-violet-300 transition-colors flex items-center gap-1.5 px-3 py-1.5 bg-violet-50 dark:bg-violet-900/30 rounded-xl border border-violet-100 dark:border-violet-500/20 shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0l-4 4m4-4v12" />
                        </svg>
                        {{ __('Cargar Archivo (.json)') }}
                    </button>
                @endif
                @include('teams.partials.header-toolbar', ['toolsOnly' => true])
            </div>
        </div>
    </x-slot>

    <div class="w-full sm:px-6 lg:px-8">
        <div
            class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-6 shadow-sm dark:shadow-none transition-colors">
            <form id="create-task-form" method="POST" action="{{ route('teams.activities.store', $team) }}" class="" enctype="multipart/form-data" @submit="console.log('chapter_title:', document.querySelector('input[name=\'metadata[chapter_title]\']')?.value, 'chapter_content:', document.querySelector('textarea[name=\'metadata[chapter_content]\']')?.value)">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                @if(request('folder_id'))
                    <input type="hidden" name="folder_id" value="{{ request('folder_id') }}">
                @endif
                <div x-data="{ 
    activeTab: '{{ request('tab', 'general') }}',
    setActiveTab(t) {
        this.activeTab = t;
        const url = new URL(window.location);
        url.searchParams.set('tab', t);
        window.history.replaceState({}, '', url);
    }
}">
                    <!-- Tabs Nav -->
                    <div class="flex gap-4 border-b border-gray-200 dark:border-gray-800 pb-2 mb-6 overflow-x-auto">
                        <button type="button" @click="setActiveTab('general')" :class="activeTab === 'general' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('General') }}</button>
                        <button type="button" @click="activeTab = 'planning'" :class="activeTab === 'planning' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Planificación y Estado') }}</button>
                        <button type="button" @click="activeTab = 'team'" :class="activeTab === 'team' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Equipo y Ejecución') }}</button>
                        <button type="button" @click="activeTab = 'context'" :class="activeTab === 'context' ? 'border-violet-500 text-violet-600 dark:text-violet-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'" class="whitespace-nowrap px-4 py-2 border-b-2 font-bold text-sm tracking-tight transition-colors">{{ __('Contexto y Vinculaciones') }}</button>
                    </div>



                    <!-- TAB: {{ __('general') }} -->
                    <div x-show="activeTab === 'general'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;" class="space-y-6">
<!-- Title -->
                <div>
                    <label
                        class="block text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">{{ __('tasks.name') }}</label>
                    <input type="text" name="title" value="{{ old('title') }}" required
                        class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none transition-all"
                        placeholder="{{ __('tasks.name') }}...">
                    @error('title')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Description -->
                <div>
                    <x-markdown-editor
                        name="description"
                        id="description"
                        :value="old('description')"
                        :label="__('tasks.description')"
                        rows="4"
                        :upload-url="route('teams.forum.upload_image', $team)"
                        :mentions-url="route('teams.mentions', $team)"
                    />
                </div>
                @if ($type === 'document')
                    <!-- DOCUMENTO ESPECÍFICO -->
                    <div class="bg-gray-50/50 dark:bg-gray-800/20 border border-gray-150 dark:border-gray-800 rounded-3xl p-6 mb-6">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed mb-6">
                            {{ __('This activity will create a structured document. You can start by creating the first chapter right here. Team members will also be able to edit it simultaneously using the OnlyOffice collaborative system.') }}
                        </p>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('First Chapter Title') }}</label>
                                <input type="text" name="metadata[chapter_title]" value="{{ old('metadata.chapter_title') }}" placeholder="{{ __('e.g. Introduction') }}" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2 text-sm text-gray-900 dark:text-white outline-none transition-all">
                            </div>
                            <div>
                                <x-markdown-editor
                                    name="metadata[chapter_content]"
                                    id="chapter_content"
                                    :value="old('metadata.chapter_content')"
                                    :label="__('First Chapter Content')"
                                    rows="8"
                                    :upload-url="route('teams.forum.upload_image', $team)"
                                    :mentions-url="route('teams.mentions', $team)"
                                />
                            </div>
                            <div class="pt-4 mt-4 border-t border-gray-200 dark:border-gray-700">
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Initial Version') }}</label>
                                <input type="text" name="metadata[version]" value="{{ old('metadata.version', '1.0.0') }}" class="w-1/3 min-w-[150px] bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2 text-sm text-gray-900 dark:text-white outline-none transition-all font-mono">
                            </div>
                        </div>
                    </div>
                @elseif ($type === 'link')
                    <!-- ENLACE ESPECÍFICO (CRUD) -->
                    <div class="bg-gray-50/50 dark:bg-gray-800/20 border border-gray-150 dark:border-gray-800 rounded-3xl p-6 mb-6">
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">Colección de Enlaces</label>
                        <x-link-crud :initialLinks="old('metadata.links', [])" />
                    </div>
                @elseif ($type === 'allowance')
                    @include('teams.activities.types.allowance.fields')
                @elseif ($type === 'agreement')
                    <!-- DECISIÓN ESPECÍFICO -->
                    <div class="bg-gray-50/50 dark:bg-gray-800/20 border border-gray-150 dark:border-gray-800 rounded-3xl p-6 mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed mb-4">
                                    Define los detalles del acuerdo. Más adelante, los participantes (internos o externos) podrán firmar este documento usando Autofirma.
                                </p>
                            </div>

                            <div class="md:col-span-2">
                                <x-markdown-editor
                                    name="metadata[terms]"
                                    id="metadata_terms"
                                    :value="old('metadata.terms')"
                                    label="Términos del Acuerdo (Documento a Firmar)"
                                    rows="8"
                                    :upload-url="route('teams.forum.upload_image', $team)"
                                    :mentions-url="route('teams.mentions', $team)"
                                />
                                <p class="text-[10px] text-gray-500 mt-1 mb-4 leading-tight">Este contenido será el que se exporte al documento PDF para su posterior firma.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">Fecha del Acuerdo</label>
                                <input type="date" name="metadata[agreement_date]" value="{{ old('metadata.agreement_date', now()->format('Y-m-d')) }}" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                            </div>
                        </div>
                    </div>
                @elseif ($type === 'meeting')
                    <!-- REUNIÓN ESPECÍFICO -->
                    <div class="bg-gray-50/50 dark:bg-gray-800/20 border border-gray-150 dark:border-gray-800 rounded-3xl p-6 mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Modality') }}</label>
                                <select name="metadata[modality]" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                                    <option value="remote" {{ old('metadata.modality') == 'remote' ? 'selected' : '' }}>💻 {{ __('Remote / Online') }}</option>
                                    <option value="presential" {{ old('metadata.modality', 'presential') == 'presential' ? 'selected' : '' }}>🏢 {{ __('In-person') }}</option>
                                    <option value="hybrid" {{ old('metadata.modality') == 'hybrid' ? 'selected' : '' }}>🤝 {{ __('Hybrid') }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">{{ __('Duration (Minutes)') }}</label>
                                <input type="number" name="metadata[duration_minutes]" value="{{ old('metadata.duration_minutes', 60) }}" min="1" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                            </div>

                            <div class="md:col-span-2" x-data="{
                                link: '{{ old('metadata.location') }}',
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
                                    <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400">Lugar / Enlace Videollamada</label>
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
                    </div>

                @endif


                @if($type === "task")
                <!-- Observations (Markdown) -->
                <div>
                    <x-markdown-editor
                        name="metadata[observations]"
                        id="observations"
                        :value="old('metadata.observations')"
                        :label="__('tasks.observations')"
                        rows="4"
                        :upload-url="route('teams.forum.upload_image', $team)"
                        :mentions-url="route('teams.mentions', $team)"
                    />
                </div>
                @endif

                <!-- Visibility -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">
                        {{ __('tasks.visibility') }}
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="relative flex cursor-pointer">
                            <input type="radio" name="visibility" value="public" class="peer sr-only"
                                {{ old('visibility', 'private') === 'public' ? 'checked' : '' }}>
                            <div
                                class="w-full p-3 bg-gray-50 dark:bg-gray-800 border-2 border-gray-100 dark:border-gray-700 rounded-xl peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:peer-checked:bg-violet-950/30 transition-all flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-white dark:bg-gray-900 flex items-center justify-center text-violet-600 shadow-sm border border-gray-100 dark:border-gray-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-bold text-gray-900 dark:text-white">{{ __('tasks.public') }}</span>
                                    <span class="text-[10px] text-gray-500">{{ __('tasks.public_hint') }}</span>
                                </div>
                            </div>
                        </label>
                        <label class="relative flex cursor-pointer">
                            <input type="radio" name="visibility" value="private" class="peer sr-only"
                                {{ old('visibility', 'private') === 'private' ? 'checked' : '' }}>
                            <div
                                class="w-full p-3 bg-gray-50 dark:bg-gray-800 border-2 border-gray-100 dark:border-gray-700 rounded-xl peer-checked:border-amber-500 peer-checked:bg-amber-50 dark:peer-checked:bg-amber-950/30 transition-all flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-lg bg-white dark:bg-gray-900 flex items-center justify-center text-amber-600 shadow-sm border border-gray-100 dark:border-gray-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-bold text-gray-900 dark:text-white">{{ __('tasks.private') }}</span>
                                    <span class="text-[10px] text-gray-500">{{ __('tasks.private_hint') }}</span>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Integrated Attachments Section -->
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
                                            {{ __('Google Drive') }}
                                        </button>
                                    @endif

                                    <button type="button" onclick="Swal.fire({icon: 'info', title: 'Guarda primero', text: 'Para crear documentos con OnlyOffice, primero debes crear y guardar la actividad. Una vez guardada, podrás crear documentos desde la pestaña de edición o vista.'})" class="flex items-center gap-1.5 text-xs bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400 border border-teal-200 dark:border-teal-500/20 hover:bg-teal-600 hover:text-white hover:border-teal-600 dark:hover:bg-teal-500 dark:hover:text-white dark:hover:border-teal-500 px-4 py-2 rounded-xl font-bold transition-all shadow-sm active:scale-95">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        {{ __('Crear en OnlyOffice') }}
                                    </button>
                                    <label class="cursor-pointer bg-violet-50 dark:bg-violet-900/20 hover:bg-violet-100 dark:hover:bg-violet-900/40 text-violet-600 dark:text-violet-400 px-4 py-2 rounded-xl text-xs font-bold transition-all border border-violet-200 dark:border-violet-500/20 flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                        </svg>
                                        {{ __('tasks.add_attachment') }}
                                        <input type="file" name="attachments[]" multiple class="hidden" onchange="updateFileList(this)">
                                    </label>
                                </div>
                                <input type="hidden" name="drive_attachments" id="drive_attachments_input">
                    </div>

                    <div id="file-list-preview" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-4">
                        <!-- Temporary list for selected files -->
                    </div>
                </div>


                    </div>

                    <!-- TAB: Planning -->
                    <div x-show="activeTab === 'planning'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;" class="space-y-6">
<!-- Priority + Urgency -->
                <div class="grid grid-cols-1 @if($type === 'task') md:grid-cols-2 @endif gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">
                            {{ __('tasks.priority') }}
                        </label>
                        <select name="priority" required
                            class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                            @foreach (__('tasks.priorities') as $val => $label)
                                <option value="{{ $val }}"
                                    {{ old('priority', 'medium') === $val ? 'selected' : '' }}>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('priority')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    @if($type === 'task')
                    <div>
                        <label class="block text-sm font-medium text-gray-600 dark:text-gray-300 mb-2">
                            {{ __('tasks.urgency') }}
                        </label>
                        <select name="urgency" required
                            class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                            @foreach (__('tasks.urgencies') as $val => $label)
                                <option value="{{ $val }}"
                                    {{ old('urgency', 'medium') === $val ? 'selected' : '' }}>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('urgency')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif
                </div>

                @if($type === "task")
                <!-- Quadrant preview -->
                <div id="quadrant-preview" class="rounded-xl border p-3 text-xs hidden transition-all">
                    <span class="font-semibold" id="qp-label"></span>
                    <span class="text-gray-400 ml-1" id="qp-desc"></span>
                </div>
                @endif

                <!-- Prioridad Automática -->
                @if(in_array($type, ['task', 'meeting', 'reminder']))
                <div class="bg-gray-50/50 dark:bg-gray-800/20 p-5 rounded-3xl border border-gray-150 dark:border-gray-800 flex items-center justify-between shadow-sm hover:border-violet-200 dark:hover:border-violet-800/50 transition-all">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-violet-100 dark:bg-violet-900/30 flex items-center justify-center text-violet-600 dark:text-violet-400 shrink-0 border border-violet-200/50 dark:border-violet-700/30 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-sm font-black uppercase tracking-wider text-gray-900 dark:text-white">{{ __('Automatic Priority') }}</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                @if($type === 'meeting')
                                    {{ __('La prioridad aumentará automáticamente conforme se acerque la fecha de la reunión.') }}
                                @elseif($type === 'reminder')
                                    {{ __('La prioridad aumentará automáticamente conforme se acerque la fecha límite del recordatorio.') }}
                                @else
                                    {{ __('La prioridad aumentará automáticamente (Media -> Alta -> Crítica) conforme se acerque la fecha de entrega.') }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" name="auto_priority" value="1" {{ old('auto_priority') ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 rounded-full peer peer-focus:ring-4 peer-focus:ring-violet-500/20 dark:peer-focus:ring-violet-800/20 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-violet-600"></div>
                    </label>
                </div>
                @endif

                <!-- Dates -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 font-mono"
                     x-data="{
                        startDate: '{{ old('scheduled_date', now()->format('Y-m-d\TH:i')) }}',
                        endDate: '{{ old('due_date') }}',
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
                        <label
                            class="block text-sm font-medium text-gray-600 dark:text-gray-300 mb-2 font-sans">{{ __('tasks.scheduled_date') }}</label>
                        <input type="datetime-local" name="scheduled_date" x-model="startDate"
                            class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 outline-none transition-all">
                        <div class="flex flex-wrap gap-1.5 mt-2.5 font-sans">
                            <button type="button" @click="addDaysStart(0)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 border border-violet-100 dark:border-violet-800/50 rounded-lg hover:bg-violet-100 dark:hover:bg-violet-900/50 transition-colors shadow-sm">{{ __('ahora') }}</button>
                            <button type="button" @click="addDaysStart(1)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Día</button>
                            <button type="button" @click="addDaysStart(7)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Sem</button>
                            <button type="button" @click="addDaysStart(15)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">{{ __('+15 Días') }}</button>
                            <button type="button" @click="addDaysStart(30)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Mes</button>
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-600 dark:text-gray-300 mb-2 font-sans">{{ __('tasks.due_date') }}</label>
                        <input type="datetime-local" name="due_date" x-model="endDate"
                            class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 outline-none transition-all">
                        <div class="flex flex-wrap gap-1.5 mt-2.5 font-sans">
                            <button type="button" @click="addDaysEnd(0)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 border border-violet-100 dark:border-violet-800/50 rounded-lg hover:bg-violet-100 dark:hover:bg-violet-900/50 transition-colors shadow-sm">{{ __('ahora') }}</button>
                            <button type="button" @click="addDaysEnd(1)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Día</button>
                            <button type="button" @click="addDaysEnd(7)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Sem</button>
                            <button type="button" @click="addDaysEnd(15)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">{{ __('+15 Días') }}</button>
                            <button type="button" @click="addDaysEnd(30)" class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shadow-sm">+1 Mes</button>
                        </div>
                    </div>
                </div>

                @if($type === 'reminder')
                <!-- RECORDATORIO ESPECÍFICO -->
                <div class="bg-gray-50/50 dark:bg-gray-800/20 border border-gray-150 dark:border-gray-800 rounded-3xl p-6 mb-6">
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
                            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">Canales de Notificación</label>
                            @php
                                $channels = old('metadata.channels', ['email']);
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
                            <input type="number" name="metadata[notify_before_minutes]" value="{{ old('metadata.notify_before_minutes') }}" min="1" max="10080" placeholder="Ej: 30" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all">
                            <p class="text-[10px] text-gray-400 mt-1">Si se establece, se notifica X minutos antes de la due_date. Si no se establece, se notifica en la due_date exacta.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400 mb-2">Notificar a una hora específica (HH:MM)</label>
                            <input type="time" name="metadata[notify_at_hour]" value="{{ old('metadata.notify_at_hour') }}" step="60" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all">
                            <p class="text-[10px] text-gray-400 mt-1">Si se establece, se notifica a esa hora exacta en la fecha de due_date. No se puede usar junto con "minutos antes".</p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Timeline Lock -->
                <div class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-900/30 flex items-center justify-center text-red-600 dark:text-red-400 shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Lock scheduling (Fixed)') }}</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ __('Evita que la tarea sea desplazada o redimensionada en el Gantt de forma accidental.') }}</span>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_timeline_locked" value="1" {{ old('is_timeline_locked') ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 rounded-full peer peer-focus:ring-4 peer-focus:ring-red-500/20 dark:peer-focus:ring-red-800/20 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-red-600"></div>
                    </label>
                </div>


                <!-- Autoprogrammable (Recurrence) -->
                <div x-data="{
                    isAutoprogrammable: {{ old('is_autoprogrammable', 0) ? 'true' : 'false' }},
                    frequency: '{{ old('autoprogram_settings.frequency', 'daily') }}',
                    monthlyType: '{{ old('autoprogram_settings.monthly_type', 'date') }}',
                    labels: {
                        'daily': '{{ __("tasks.days") }}',
                        'weekly': '{{ __("tasks.weeks") }}',
                        'monthly': '{{ __("tasks.months") }}',
                        'yearly': '{{ __("tasks.years") }}'
                    }
                }" class="bg-violet-50/30 dark:bg-gray-900/40 backdrop-blur-md border border-violet-100 dark:border-violet-500/20 rounded-2xl p-6 shadow-sm dark:shadow-[0_0_20px_-12px_rgba(139,92,246,0.3)] transition-all">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-violet-100 dark:bg-violet-500/10 flex items-center justify-center text-violet-600 dark:text-violet-400 shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ __('tasks.autoprogrammable') }}</span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ __('tasks.autoprogrammable_hint') }}</span>
                            </div>
                        </div>

                        <!-- Segmented Control -->
                        <div class="flex p-1 bg-gray-200 dark:bg-gray-950/50 rounded-xl w-fit self-start sm:self-center border border-transparent dark:border-gray-800">
                            <button type="button" @click="isAutoprogrammable = false"
                                :class="!isAutoprogrammable ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                                class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all duration-200">
                                {{ __('tasks.disabled') }}
                            </button>
                            <button type="button" @click="isAutoprogrammable = true"
                                :class="isAutoprogrammable ? 'bg-violet-600 text-white shadow-lg shadow-violet-500/20' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                                class="px-4 py-1.5 text-xs font-bold rounded-lg transition-all duration-200">
                                {{ __('tasks.active') }}
                            </button>
                        </div>
                        <input type="hidden" name="is_autoprogrammable" :value="isAutoprogrammable ? 1 : 0">
                    </div>

                    <div x-show="isAutoprogrammable" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform -translate-y-4" x-transition:enter-end="opacity-100 transform translate-y-0" class="space-y-6 pt-6 border-t border-violet-100/50 dark:border-violet-500/10">
                        <div class="grid grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ __('tasks.frequency') ?? 'Frecuencia' }}
                                </label>
                                <select name="autoprogram_settings[frequency]" x-model="frequency" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                    <option value="daily">{{ __('tasks.daily') ?? 'Diaria' }}</option>
                                    <option value="weekly">{{ __('tasks.weekly') ?? 'Semanal' }}</option>
                                    <option value="monthly">{{ __('tasks.monthly') ?? 'Mensual' }}</option>
                                    <option value="yearly">{{ __('tasks.yearly') ?? 'Anual' }}</option>
                                </select>
                            </div>
                            <div x-show="frequency === 'weekly'" class="col-span-2 space-y-3 pb-2" x-transition>
                                <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ __('tasks.days_of_week') ?? 'Días de la semana' }}
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach(['1' => 'L', '2' => 'M', '3' => 'X', '4' => 'J', '5' => 'V', '6' => 'S', '7' => 'D'] as $val => $label)
                                        <label class="relative cursor-pointer">
                                            <input type="checkbox" name="autoprogram_settings[days][]" value="{{ $val }}"
                                                {{ in_array($val, old('autoprogram_settings.days', [])) ? 'checked' : '' }}
                                                class="peer sr-only">
                                            <div class="w-9 h-9 rounded-xl border-2 border-gray-100 dark:border-gray-800 flex items-center justify-center text-xs font-black text-gray-400 peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:peer-checked:bg-violet-900/30 peer-checked:text-violet-600 transition-all hover:border-violet-200 shadow-sm">
                                                {{ $label }}
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="text-[9px] text-gray-400 italic">La tarea se generará en cada uno de los días seleccionados.</p>
                            </div>
                            <div x-show="frequency === 'monthly'" class="col-span-2 space-y-3 pb-2" x-transition x-cloak>
                                <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    {{ __('Monthly Pattern') }}
                                </label>
                                <div class="flex flex-col sm:flex-row gap-4">
                                    <label class="relative flex items-center gap-3 cursor-pointer group">
                                        <div class="relative flex items-center justify-center">
                                            <input type="radio" name="autoprogram_settings[monthly_type]" value="date" x-model="monthlyType" class="peer sr-only">
                                            <div class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-gray-600 peer-checked:border-violet-500 transition-all"></div>
                                            <div class="absolute w-2 h-2 rounded-full bg-violet-500 scale-0 peer-checked:scale-100 transition-all"></div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __('Same day of the month') }}</span>
                                    </label>
                                    <label class="relative flex items-center gap-3 cursor-pointer group">
                                        <div class="relative flex items-center justify-center">
                                            <input type="radio" name="autoprogram_settings[monthly_type]" value="ordinal" x-model="monthlyType" class="peer sr-only">
                                            <div class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-gray-600 peer-checked:border-violet-500 transition-all"></div>
                                            <div class="absolute w-2 h-2 rounded-full bg-violet-500 scale-0 peer-checked:scale-100 transition-all"></div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __('A specific day of the week') }}</span>
                                    </label>
                                </div>

                                <div x-show="monthlyType === 'ordinal'" class="flex items-center gap-2 mt-3" x-transition>
                                    <span class="text-sm text-gray-500">{{ __('The') }}</span>
                                    <select name="autoprogram_settings[monthly_ordinal]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                        <option value="first" {{ old('autoprogram_settings.monthly_ordinal') === 'first' ? 'selected' : '' }}>{{ __('First') }}</option>
                                        <option value="second" {{ old('autoprogram_settings.monthly_ordinal') === 'second' ? 'selected' : '' }}>{{ __('Second') }}</option>
                                        <option value="third" {{ old('autoprogram_settings.monthly_ordinal') === 'third' ? 'selected' : '' }}>{{ __('Third') }}</option>
                                        <option value="fourth" {{ old('autoprogram_settings.monthly_ordinal') === 'fourth' ? 'selected' : '' }}>{{ __('Fourth') }}</option>
                                        <option value="last" {{ old('autoprogram_settings.monthly_ordinal') === 'last' ? 'selected' : '' }}>{{ __('Last') }}</option>
                                    </select>
                                    <select name="autoprogram_settings[monthly_day]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-3 py-1.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                        <option value="monday" {{ old('autoprogram_settings.monthly_day') === 'monday' ? 'selected' : '' }}>{{ __('Monday') }}</option>
                                        <option value="tuesday" {{ old('autoprogram_settings.monthly_day') === 'tuesday' ? 'selected' : '' }}>{{ __('Tuesday') }}</option>
                                        <option value="wednesday" {{ old('autoprogram_settings.monthly_day') === 'wednesday' ? 'selected' : '' }}>{{ __('Wednesday') }}</option>
                                        <option value="thursday" {{ old('autoprogram_settings.monthly_day') === 'thursday' ? 'selected' : '' }}>{{ __('Thursday') }}</option>
                                        <option value="friday" {{ old('autoprogram_settings.monthly_day') === 'friday' ? 'selected' : '' }}>{{ __('Friday') }}</option>
                                        <option value="saturday" {{ old('autoprogram_settings.monthly_day') === 'saturday' ? 'selected' : '' }}>{{ __('Saturday') }}</option>
                                        <option value="sunday" {{ old('autoprogram_settings.monthly_day') === 'sunday' ? 'selected' : '' }}>{{ __('Sunday') }}</option>
                                    </select>
                                    <span class="text-sm text-gray-500">{{ __('of the month') }}</span>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    {{ __('tasks.interval') ?? 'Repetir cada' }}
                                </label>
                                <div class="flex items-center gap-2">
                                    <input type="number" name="autoprogram_settings[interval]" value="1" min="1" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all">
                                    <span class="text-xs font-medium text-gray-500 w-12" x-text="labels[frequency]">días</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                {{ __('tasks.lead_time') ?? 'Antelación de creación (despertar)' }}
                            </label>
                            <div class="flex items-center gap-3">
                                <input type="number" name="autoprogram_settings[lead_value]" value="7" min="1" class="w-24 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none">
                                <select name="autoprogram_settings[lead_unit]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none cursor-pointer">
                                    <option value="hours">{{ __('tasks.hours') ?? 'Horas' }}</option>
                                    <option value="days" selected>{{ __('tasks.days') ?? 'Días' }}</option>
                                    <option value="weeks">{{ __('tasks.weeks') ?? 'Semanas' }}</option>
                                    <option value="months">{{ __('tasks.months') ?? 'Meses' }}</option>
                                </select>
                                <span class="text-[10px] text-gray-400 italic">{{ __('tasks.lead_time_hint') ?? 'antes de la fecha señalada' }}</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="flex items-center gap-2 text-xs font-bold text-violet-600 dark:text-violet-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 11l7-7 7 7M5 19l7-7 7 7" />
                                </svg>
                                {{ __('tasks.limit') ?? 'Terminar' }}
                            </label>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-8">
                                <div class="relative flex items-center gap-3 group">
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <div class="relative flex items-center justify-center">
                                            <input type="radio" name="autoprogram_settings[limit_type]" value="count" checked class="peer sr-only">
                                            <div class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-gray-600 peer-checked:border-violet-500 transition-all"></div>
                                            <div class="absolute w-2 h-2 rounded-full bg-violet-500 scale-0 peer-checked:scale-100 transition-all"></div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __('tasks.after_n_times') ?? 'Después de' }}</span>
                                    </label>
                                    <input type="number" name="autoprogram_settings[limit_value_count]" value="5" min="1" class="w-16 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-lg px-2 py-1 text-xs text-gray-900 dark:text-white outline-none transition-all">
                                    <span class="text-xs text-gray-500">{{ __('tasks.times') ?? 'veces' }}</span>
                                </div>
                                <div class="relative flex items-center gap-3 group">
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <div class="relative flex items-center justify-center">
                                            <input type="radio" name="autoprogram_settings[limit_type]" value="date" class="peer sr-only">
                                            <div class="w-4 h-4 rounded-full border-2 border-gray-300 dark:border-gray-600 peer-checked:border-violet-500 transition-all"></div>
                                            <div class="absolute w-2 h-2 rounded-full bg-violet-500 scale-0 peer-checked:scale-100 transition-all"></div>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __('tasks.on_date') ?? 'El día' }}</span>
                                    </label>
                                    <input type="date" name="autoprogram_settings[limit_value_date]" class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-lg px-2 py-1 text-xs text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-4 pt-2">
                            <label class="relative flex items-center gap-2 cursor-pointer group">
                                <div class="relative flex items-center justify-center">
                                    <input type="checkbox" name="autoprogram_settings[skip_weekends]" value="1" checked class="peer sr-only">
                                    <div class="w-4 h-4 rounded border border-gray-300 dark:border-gray-600 peer-checked:bg-violet-600 peer-checked:border-violet-600 transition-all flex items-center justify-center text-white">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __('tasks.skip_weekends') ?? 'Saltar fines de semana' }}</span>
                            </label>
                            <label class="relative flex items-center gap-2 cursor-pointer group">
                                <div class="relative flex items-center justify-center">
                                    <input type="checkbox" name="autoprogram_settings[sequential]" value="1" checked class="peer sr-only">
                                    <div class="w-4 h-4 rounded border border-gray-300 dark:border-gray-600 peer-checked:bg-violet-600 peer-checked:border-violet-600 transition-all flex items-center justify-center text-white">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 group-hover:text-gray-900 dark:group-hover:text-white transition-colors">{{ __('tasks.sequential_dependencies') ?? 'Dependencias secuenciales (Gantt)' }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                    </div>

                    <!-- TAB: Team -->
                    <div x-show="activeTab === 'team'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;" class="space-y-6">

                @if($type === "task")
<!-- Assignment Mode -->
                <div class="mb-6 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700">
                    <label class="block text-sm font-bold text-gray-900 dark:text-white mb-3">{{ __('tasks.assignment_mode') ?? 'Modo de Asignación (Si delegas a otros)' }}</label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="relative flex">
                            <input type="radio" id="mode_shared" name="assignment_mode" value="shared" class="peer sr-only" {{ old('assignment_mode', 'shared') === 'shared' ? 'checked' : '' }}>
                            <label for="mode_shared" class="cursor-pointer w-full p-4 bg-white dark:bg-gray-900 border-2 border-gray-100 dark:border-gray-800 rounded-xl peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:peer-checked:bg-violet-950/30 transition-all flex gap-3 hover:border-violet-300 dark:hover:border-violet-700/50 group">
                                <div class="mt-0.5 w-5 h-5 rounded-full border-2 border-gray-300 dark:border-gray-600 group-hover:border-violet-400 peer-checked:border-violet-500 peer-checked:bg-violet-500 flex items-center justify-center shrink-0 transition-all">
                                    <div class="w-2 h-2 rounded-full bg-white opacity-0 peer-checked:opacity-100 transition-all"></div>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white mb-1">{{ __('tasks.shared_task') ?? 'Tarea Compartida (Colaborativa)' }}</span>
                                    <span class="text-[11px] text-gray-500 leading-tight">{{ __('tasks.shared_hint') ?? 'Es UNA única tarea. Todos trabajan sobre ella, comparten el progreso y el tiempo se suma.' }}</span>
                                </div>
                            </label>
                        </div>
                        <div class="relative flex">
                            <input type="radio" id="mode_distributed" name="assignment_mode" value="distributed" class="peer sr-only" {{ old('assignment_mode') === 'distributed' ? 'checked' : '' }}>
                            <label for="mode_distributed" class="cursor-pointer w-full p-4 bg-white dark:bg-gray-900 border-2 border-gray-100 dark:border-gray-800 rounded-xl peer-checked:border-violet-500 peer-checked:bg-violet-50 dark:peer-checked:bg-violet-950/30 transition-all flex gap-3 hover:border-violet-300 dark:hover:border-violet-700/50 group">
                                <div class="mt-0.5 w-5 h-5 rounded-full border-2 border-gray-300 dark:border-gray-600 group-hover:border-violet-400 peer-checked:border-violet-500 peer-checked:bg-violet-500 flex items-center justify-center shrink-0 transition-all">
                                    <div class="w-2 h-2 rounded-full bg-white opacity-0 peer-checked:opacity-100 transition-all"></div>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white mb-1">{{ __('tasks.distributed_task') ?? 'Plan Maestro (Distribución)' }}</span>
                                    <span class="text-[11px] text-gray-500 leading-tight">{{ __('tasks.distributed_hint') ?? 'Crea un contenedor de solo-lectura y genera una copia (instancia) independiente para cada miembro.' }}</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Assigned To -->
                <!-- Assigned To -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8" x-data="{
                    isAgreement: @js($type === 'agreement'),
                    assignedIds: @js(array_map('intval', old('assigned_to', []))),
                    signerIds: @js(array_map('intval', old('metadata.signer_user_ids', old('assigned_to', [])))),
                    toggleAssigned(id, checked) {
                        id = Number(id);
                        if (checked) {
                            if (!this.assignedIds.includes(id)) this.assignedIds.push(id);
                            if (this.isAgreement && !this.signerIds.includes(id)) this.signerIds.push(id);
                        } else {
                            this.assignedIds = this.assignedIds.filter(i => i !== id);
                            this.signerIds = this.signerIds.filter(i => i !== id);
                        }
                    },
                    toggleSigner(id, checked) {
                        id = Number(id);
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
                    @if($type === 'agreement')
                        <input type="hidden" name="metadata[signer_selection_configured]" value="1">
                    @endif
                    @if ($members->count() > 0)
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    {{ __('tasks.assigned_to') }}
                                </label>
                                <div class="flex gap-2">
                                    <button type="button" @click="selectAll(true)" class="text-[10px] font-black uppercase tracking-widest text-violet-600 hover:text-violet-700 dark:text-violet-400 dark:hover:text-violet-300 transition-colors">
                                        {{ __('tasks.all') ?? 'Todo' }}
                                    </button>
                                    <span class="text-gray-300 dark:text-gray-700 text-[10px]">|</span>
                                    <button type="button" @click="selectAll(false)" class="text-[10px] font-black uppercase tracking-widest text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                                        {{ __('tasks.none') ?? 'Nada' }}
                                    </button>
                                </div>
                            </div>
                            @if($type === 'agreement')
                                <p class="text-[11px] text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800/30 rounded-xl px-3 py-2">
                                    Marca <strong>«Debe firmar»</strong> solo en los miembros asignados cuya firma sea obligatoria en este acuerdo.
                                </p>
                            @endif
                            <div class="bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-2xl p-4 space-y-2.5 max-h-80 overflow-y-auto scrollbar-thin scrollbar-thumb-gray-300 dark:scrollbar-thumb-gray-600">
                                @foreach ($members as $user)
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl hover:bg-white dark:hover:bg-gray-800 group transition-all border border-transparent hover:border-gray-100 dark:hover:border-gray-700 shadow-sm hover:shadow-md">
                                        <label class="flex items-center gap-3 cursor-pointer min-w-0 flex-1">
                                            <input type="checkbox" name="assigned_to[]" value="{{ $user->id }}"
                                                id="user_checkbox_{{ $user->id }}"
                                                @change="toggleAssigned({{ $user->id }}, $event.target.checked)"
                                                {{ in_array($user->id, old('assigned_to', [])) ? 'checked' : '' }}
                                                class="user-checkbox accent-violet-600 w-5 h-5 rounded-lg border-gray-300 dark:border-gray-600 focus:ring-violet-500/20 transition-all shrink-0">
                                            <div class="flex flex-col min-w-0">
                                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200 leading-tight group-hover:text-gray-900 dark:group-hover:text-white transition-colors truncate">{{ $user->name }}</span>
                                                <span class="text-[10px] text-gray-500 dark:text-gray-400 truncate">{{ $user->email }}</span>
                                            </div>
                                        </label>
                                        @if($type === 'agreement')
                                            <label x-show="assignedIds.includes({{ $user->id }})" x-cloak
                                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider cursor-pointer border shrink-0 transition-all"
                                                   :class="signerIds.includes({{ $user->id }})
                                                        ? 'bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-700/50'
                                                        : 'bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-600'">
                                                <input type="checkbox"
                                                       name="metadata[signer_user_ids][]"
                                                       value="{{ $user->id }}"
                                                       :checked="signerIds.includes({{ $user->id }})"
                                                       @change="toggleSigner({{ $user->id }}, $event.target.checked)"
                                                       class="accent-indigo-600 w-3.5 h-3.5 rounded">
                                                <span x-text="signerIds.includes({{ $user->id }}) ? 'Debe firmar' : 'Sin firma'"></span>
                                            </label>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($groups->count() > 0)
                        <div class="space-y-3">
                            <label class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                {{ __('tasks.assign_groups') }}
                            </label>
                            <div class="bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-2xl p-4 space-y-2.5 max-h-80 overflow-y-auto scrollbar-thin scrollbar-thumb-gray-300 dark:scrollbar-thumb-gray-600">
                                @foreach ($groups as $group)
                                    <label class="flex items-center gap-3 p-3 rounded-xl hover:bg-white dark:hover:bg-gray-800 cursor-pointer group transition-all border border-transparent hover:border-gray-100 dark:hover:border-gray-700 shadow-sm hover:shadow-md">
                                        <input type="checkbox" name="assigned_groups[]" value="{{ $group->id }}"
                                            data-members="{{ json_encode($group->users->pluck('id')) }}"
                                            @change="syncGroup($el)"
                                            {{ in_array($group->id, old('assigned_groups', [])) ? 'checked' : '' }}
                                            class="group-checkbox accent-violet-600 w-5 h-5 rounded-lg border-gray-300 dark:border-gray-600 focus:ring-violet-500/20 transition-all">
                                        <div class="flex flex-col min-w-0">
                                            <span class="text-sm font-bold text-gray-700 dark:text-gray-200 leading-tight group-hover:text-gray-900 dark:group-hover:text-white transition-colors truncate">{{ $group->name }}</span>
                                            <span class="text-[10px] text-gray-500 dark:text-gray-400 font-bold uppercase tracking-wider">
                                                {{ $group->users->count() }} {{ __('teams.members') }}
                                            </span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Gamification Features ({{ __('resiliencia') }} Colectiva) -->
                <div class="bg-amber-50/20 dark:bg-amber-900/10 border border-amber-100 dark:border-amber-900/30 rounded-2xl p-6 space-y-6">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center text-amber-600 shadow-sm border border-amber-200/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <h4 class="text-sm font-bold uppercase tracking-wide text-amber-700 dark:text-amber-400">Impacto y Bienestar</h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <!-- Skill Category Selection -->
                        <div x-data="{ selectedSkills: @json(old('skills', [])) }">
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                Árbol de Capacidades (Selección Múltiple)
                            </label>
                            <select name="skills[]" multiple class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-3 text-sm focus:border-amber-500 outline-none transition-all text-gray-900 dark:text-white h-64 resize-y">
                                @foreach($skills as $skill)
                                    <option value="{{ $skill->id }}" :selected="selectedSkills.includes('{{ $skill->id }}') || selectedSkills.includes({{ $skill->id }})">
                                        {{ $skill->name }} ({{ $skill->category }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-gray-500 mt-2">Mantén presionado Ctrl (o Cmd) para seleccionar varias habilidades.</p>
                        </div>

                        <!-- Cognitive Load (Energy Drain) -->
                        <div x-data="{ load: 1 }">
                            <label class="flex items-center justify-between text-sm font-bold text-gray-700 dark:text-gray-300 mb-4">
                                <span>{{ __('activities.cognitive_load') }}</span>
                                <span :class="{
                                    'text-emerald-500': load == 1,
                                    'text-blue-500': load == 2,
                                    'text-amber-500': load == 3,
                                    'text-orange-500': load == 4,
                                    'text-red-500': load == 5
                                }" class="font-black tabular-nums transition-colors" x-text="load">1</span>
                            </label>
                            <p class="text-[9px] text-gray-400 uppercase font-black tracking-widest mb-3 -mt-2">Coste de esfuerzo interno y desgaste mental</p>
                            <input type="range" name="cognitive_load" min="1" max="5" step="1" x-model="load"
                                class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-amber-500">
                            <div class="flex justify-between text-[10px] text-gray-400 mt-2 font-black uppercase tracking-tighter">
                                <span>Baja</span>
                                <span>Media</span>
                                <span>{{ __('Extrema') }}</span>
                            </div>
                        </div>

                        <!-- Skill Tree & Backstage -->
                        <div class="space-y-4">
                            <label class="relative flex items-center gap-3 p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 cursor-pointer hover:border-violet-300 dark:hover:border-violet-500/50 transition-all group">
                                <input type="checkbox" name="is_out_of_skill_tree" value="1" class="peer sr-only">
                                <div class="w-5 h-5 rounded border-2 border-gray-200 dark:border-gray-600 peer-checked:bg-violet-600 peer-checked:border-violet-600 transition-all flex items-center justify-center text-white">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white">Fuera de mi Skill Tree</span>
                                    <span class="text-[9px] text-gray-400 uppercase font-black">+ Puntos de {{ __('resiliencia') }}</span>
                                </div>
                            </label>

                            <label class="relative flex items-center gap-3 p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 cursor-pointer hover:border-emerald-300 dark:hover:border-emerald-500/50 transition-all group">
                                <input type="checkbox" name="is_backstage" value="1" class="peer sr-only">
                                <div class="w-5 h-5 rounded border-2 border-gray-200 dark:border-gray-600 peer-checked:bg-emerald-600 peer-checked:border-emerald-600 transition-all flex items-center justify-center text-white">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-white">Backstage / Preparación</span>
                                    <span class="text-[9px] text-gray-400 uppercase font-black">Visibiliza el esfuerzo invisible</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- BLOCK: Invitados Externos y Destinatarios -->
                    <div class="bg-gray-50/50 dark:bg-gray-800/30 border border-gray-150 dark:border-gray-800 rounded-3xl p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-8 h-8 rounded-xl bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 shadow-sm border border-violet-200 dark:border-violet-500/10">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                            </div>
                            <div>
                                <h4 class="text-xs font-black uppercase tracking-widest text-violet-700 dark:text-violet-400">Invitados Externos y Destinatarios</h4>
                                <p class="text-[10px] text-gray-500 dark:text-gray-400">Añade personas externas al equipo (asistentes a reuniones, firmantes de acuerdos o destinatarios de avisos/recordatorios).</p>
                            </div>
                        </div>
                        <x-guest-crud :initialGuests="old('metadata.guests', [])" :initialMessage="old('metadata.invitation_message', '')" />
                    </div>
                    </div>

                    <!-- TAB: Context -->
                    </div>
                    <div x-show="activeTab === 'context'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;" class="space-y-6">
<!-- {{ __('Contexto y Vinculaciones') }} Card -->
                <div class="bg-gray-50 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 mb-8 space-y-6 transition-all shadow-sm">
                    <div class="flex items-center gap-3 mb-1">
                        <div class="w-8 h-8 rounded-xl bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 shadow-sm border border-violet-200 dark:border-violet-500/10">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-widest text-violet-700 dark:text-violet-400">{{ __('Contexto y Vinculaciones') }}</h3>
                            <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ __('Asocia esta tarea a un expediente, dependencias o servicios.') }}</p>
                        </div>
                    </div>

                    <!-- Primary: Expediente (Pre-eminent) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-400">
                                {{ __('Linked File') }}
                            </label>
                            <button type="button" onclick="quickCreateExpediente({{ $team->id }})" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                <span>{{ __('Nuevo Expediente') }}</span>
                            </button>
                        </div>
                        <select name="expediente_id" id="expediente_id_select"
                            class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white transition-all cursor-pointer">
                            <option value="">{{ __('(No file)') }}</option>
                            @foreach ($expedientes as $exp)
                                <option value="{{ $exp->id }}"
                                    data-code="{{ $exp->code }}"
                                    {{ (old('expediente_id', request('expediente_id')) == $exp->id) ? 'selected' : '' }}>
                                    {{ $exp->code }} — {{ $exp->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Secondary grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                        <!-- Tarea Padre -->
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-2">
                                {{ __('tasks.dependency') ?? 'Dependencia (Tarea Padre)' }}
                            </label>
                            <select name="parent_id" id="parent_id_select"
                                class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                <option value="">{{ __('tasks.no_dependency') ?? 'Sin dependencia' }}</option>
                                @foreach ($parentActivities as $t)
                                    <option value="{{ $t->id }}" {{ old('parent_id') == $t->id ? 'selected' : '' }}
                                        data-assignee="{{ $t->assignedUser ? $t->assignedUser->name : __('tasks.unassigned') }}"
                                        data-expediente="{{ $t->expediente ? $t->expediente->code : '' }}">
                                        {{ $t->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Servicio -->
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 mb-2">
                                {{ __('Dependencia de Servicio') }}
                            </label>
                            <select name="service_id"
                                class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                                <option value="">{{ __('Sin dependencia externa') }}</option>
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}"
                                        {{ old('service_id') == $service->id ? 'selected' : '' }}>
                                        {{ $service->icon }} {{ $service->name }}
                                        ({{ $service->getStatusLabel() }})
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
                        <select name="circuit_template_id" id="circuit_template_id_select"
                            class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:border-violet-500 focus:ring focus:ring-violet-500/20 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none transition-all cursor-pointer">
                            <option value="">{{ __('circuits.no_circuit') }}</option>
                            @foreach ($templatesList as $tmpl)
                                <option value="{{ $tmpl->id }}" {{ old('circuit_template_id') == $tmpl->id ? 'selected' : '' }}>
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
                    </div>
                </div>

                    </div>

                </div>
<div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <a href="{{ route('teams.dashboard', $team) }}"
                        class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600 transition-all font-medium">{{ __('tasks.back') }}</a>
                    <button type="submit"
                        class="text-sm bg-violet-600 hover:bg-violet-500 text-white px-8 py-2.5 rounded-xl font-bold transition-all shadow-lg hover:shadow-violet-500/25">
                        {{ __('tasks.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <style>@media print{/* -- Print Mode Code Block Fix -- */pre,code,pre *,code *,.prose pre,.prose code{background-color:transparent!important;color:#000!important}div[class*=bg-gray-8],div[class*=bg-gray-9],div[class*=bg-slate-8],div[class*=bg-slate-9],div[style*=background],.prose div,.markdown-body div,.bg-gray-800,.bg-gray-900,.dark\\:bg-gray-800,.dark\\:bg-gray-900{background-color:transparent!important}pre,.prose pre{border:1px solid #cbd5e1!important;border-radius:0.25rem!important;white-space:pre-wrap!important;word-break:break-all!important;padding:0.5rem!important}code,.prose code{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace!important}}/* Bulletproof Modern TomSelect Wrapper */
        /* Prevenir que el wrapper herede los estilos de Tailwind del select original causando doble caja */
        .ts-wrapper {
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

        /* Clear Button Esthetic */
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

        /* Ocultar el select original para evitar duplicidad si TomSelect tarda un instante */
        #parent_id_select, #expediente_id_select { display: none; }
    </style>

    <script>
        // --- End of global helpers ---

        window.applyImportData = function(data) {
            try {
                if (!data.type || !data.type.startsWith('sientia_task')) {
                    throw new Error('El formato no es un JSON de Sientia MTX válido.');
                }
                const task = data.task;

                // Title
                document.querySelector('[name="title"]').value = task.title || '';

                // Description (Rich Editor)
                const descEl = document.getElementById('description');
                if (descEl) {
                    if (window.EasyMDEInstances && window.EasyMDEInstances['description']) {
                        window.EasyMDEInstances['description'].value(task.description || '');
                    } else {
                        descEl.value = task.description || '';
                    }
                }

                // Observations (Rich Editor)
                const obsEl = document.getElementById('observations');
                if (obsEl) {
                    if (window.EasyMDEInstances && window.EasyMDEInstances['observations']) {
                        window.EasyMDEInstances['observations'].value(task.observations || '');
                    } else {
                        obsEl.value = task.observations || '';
                    }
                }

                if (task.priority) document.querySelector('[name="priority"]').value = task.priority;
                if (task.urgency) document.querySelector('[name="urgency"]').value = task.urgency;

                // Visibility
                const visRadio = document.querySelector(`input[name="visibility"][value="${task.visibility}"]`);
                if (visRadio) visRadio.checked = true;

                // Cog Load
                const cogLoad = document.querySelector('[name="cognitive_load"]');
                if (cogLoad) {
                    cogLoad.value = task.cognitive_load || 1;
                    cogLoad.dispatchEvent(new Event('input'));
                }

                // Checkboxes
                if (document.querySelector('[name="is_out_of_skill_tree"]'))
                    document.querySelector('[name="is_out_of_skill_tree"]').checked = !!task.is_out_of_skill_tree;

                if (document.querySelector('[name="is_backstage"]'))
                    document.querySelector('[name="is_backstage"]').checked = !!task.is_backstage;

                // Trigger any change listeners
                document.querySelector('[name="priority"]').dispatchEvent(new Event('change'));

                Swal.fire({
                    icon: 'success',
                    title: '¡Datos inyectados!',
                    text: 'El formulario se ha rellenado con éxito.',
                    toast: true,
                    position: 'top-end',
                    timer: 3000,
                    showConfirmButton: false
                });
            } catch (err) {
                Swal.fire('Error de Importación', err.message, 'error');
            }
        };

        window.importFromClipboard = async function() {
            try {
                const text = await navigator.clipboard.readText();
                if (!text) throw new Error('El portapapeles está vacío.');
                const data = JSON.parse(text);
                window.applyImportData(data);
            } catch (err) {
                Swal.fire('Error al pegar', 'Asegúrate de haber copiado el JSON correcto. ' + err.message, 'error');
            }
        };

        window.importTask = function() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'application/json';
            input.onchange = e => {
                const file = e.target.files[0];
                const reader = new FileReader();
                reader.onload = event => {
                    try {
                        const data = JSON.parse(event.target.result);
                        window.applyImportData(data);
                    } catch (err) {
                        Swal.fire('Error', 'Archivo JSON corrupto.', 'error');
                    }
                };
                reader.readAsText(file);
            };
            input.click();
        };

        document.addEventListener('DOMContentLoaded', function() {
            // --- Eisenhower Matrix Preview ---
            const quadrantData = @json(__('tasks.quadrants'));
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

            priorityEl?.addEventListener('change', updatePreview);
            urgencyEl?.addEventListener('change', updatePreview);
            updatePreview();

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
                    placeholder: '{{ __("tasks.search_task") ?? "Buscar tarea..." }}',
                    dropdownParent: "body",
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
        });

        let selectedDriveFiles = [];

        function openDrivePicker(folderId = 'root') {
            Swal.fire({
                title: '{{ __("Google Drive") }}',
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
            const list = document.getElementById('file-list-preview');
            // We'll regenerate the whole list including drive files
            const driveInput = document.getElementById('drive_attachments_input');
            driveInput.value = JSON.stringify(selectedDriveFiles);

            // Keep existing logic for local files if possible, or just merge
            // For now, let's just add drive files to the UI list
            renderFiles();
        }

        function renderFiles() {
            const list = document.getElementById('file-list-preview');
            // Note: This won't show the local files again if we cleared it,
            // so we should handle local files and drive files together.
            // I'll update updateFileList to also call renderFiles.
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
                            <button type="button" onclick="editLocalFile(${fileIndex})" class="text-violet-500 hover:text-violet-700 p-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 transition-all hover:bg-violet-50 dark:hover:bg-violet-900/30" title="{{ __('Edit') }} Imagen">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                            </button>
                            ` : ''}
                            <button type="button" onclick="removeLocalFile(${fileIndex})" class="text-red-500 hover:text-red-700 p-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 transition-all hover:bg-red-50 dark:hover:bg-red-900/30" title="{{ __('Delete') }}">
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

        function parsePHPSize(size) {
            const unit = size.slice(-1).toUpperCase();
            const value = parseFloat(size);
            switch (unit) {
                case 'G': return value * 1024 * 1024 * 1024;
                case 'M': return value * 1024 * 1024;
                case 'K': return value * 1024;
                default: return value;
            }
        }
    </script>
    @endpush

{{-- ============================================================
     BARRA FLOTANTE DE ACCIONES RÁPIDAS (CREACIÓN)
     ============================================================ --}}
<div id="task-create-floating-bar"
     x-data="floatingDraggable"
     @mousedown="startDrag"
     @touchstart.passive="startDrag"
     @window:mousemove="drag"
     @window:touchmove.passive="drag"
     @window:mouseup="stopDrag"
     @window:touchend="stopDrag"
     class="fixed bottom-6 left-1/2 -translate-x-1/2 translate-y-4 z-[800] flex items-center gap-2 px-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-2xl opacity-0 pointer-events-none transition-all duration-300 whitespace-nowrap cursor-move"
     :class="isDragging ? 'scale-105 shadow-[0_20px_50px_rgba(0,0,0,0.2)]' : ''">

    {{-- {{ __('Back') }} --}}
    <a href="{{ $backUrl ?? route('teams.activities.index', $team) }}"
       style="display:flex;align-items:center;gap:0.375rem;font-size:0.75rem;font-weight:700;color:#6b7280;padding:0.375rem 0.75rem;border-radius:0.625rem;text-decoration:none;transition:all 0.15s ease;"
       onmouseover="this.style.color='#7c3aed';this.style.background='#f5f3ff'"
       onmouseout="this.style.color='#6b7280';this.style.background='transparent'">
        <svg style="width:1rem;height:1rem;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
        <span>{{ __('tasks.back') ?? __('Back') }}</span>
    </a>

    <div style="width:1px;height:1.25rem;background:#e5e7eb;flex-shrink:0"></div>

    {{-- Texto identificador --}}
    <span style="font-size:0.75rem;font-weight:900;color:#1f2937;max-width:200px;overflow:hidden;text-overflow:ellipsis;" class="dark:text-gray-300">
        {{ __('tasks.create') }}
    </span>

    <div style="width:1px;height:1.25rem;background:#e5e7eb;flex-shrink:0"></div>

    {{-- {{ __('Save') }} --}}
    <button type="button"
            onclick="document.getElementById('create-task-form').submit()"
       style="display:flex;align-items:center;gap:0.375rem;font-size:0.75rem;font-weight:700;color:#fff;background:#7c3aed;padding:0.375rem 0.75rem;border-radius:0.625rem;text-decoration:none;transition:background 0.15s ease;border:none;cursor:pointer;"
       onmouseover="this.style.background='#6d28d9'"
       onmouseout="this.style.background='#7c3aed'">
        <svg style="width:1rem;height:1rem;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        <span>{{ __('tasks.save') ?? __('Save') }}</span>
    </button>
</div>

</x-app-layout>
