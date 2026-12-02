<x-app-layout>
    @section('title', __('microsites.your_microsites'))

    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('teams.dashboard', $team) }}"
                    class="p-1.5 text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 rounded-lg transition-all shrink-0"
                    title="{{ __('navigation.back') ?? __('Back') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                @include('teams.partials.breadcrumb')
                <span class="text-gray-300 dark:text-gray-700 mx-1">/</span>
                <h1 class="text-base font-black text-gray-900 dark:text-white heading truncate select-none tracking-tight flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-pink-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                    <span class="truncate">{{ __("microsites.your_microsites") }}</span>
                </h1>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @include('teams.partials.header-toolbar')
            </div>
        </div>

        <div class="mt-2">
            <x-demo-hint>
                {{ __('Microsites allow you to publish independent, public web portals for your team or projects. You can define custom domains or subdomains, customize the design, link surveys or schedules, and share open corporate information with the outside world.') }}
            </x-demo-hint>
        </div>

        @include('partials.cross-module-nav')
    </x-slot>

    <div class="space-y-6" x-data="{
            search: '',
            folderModalOpen: false,
            editingFolderId: null,
            folderForm: { name: '', description: '', icon: '📁', color: '#ec4899' },
            folderActionUrl: '{{ route('teams.microsites.folders.store', $team) }}',
            icons: ['📁','🌐','📣','🎉','📍','📚','🏛️','🌿','💼','🎨','🏥','🎓'],
            colors: ['#ec4899','#8b5cf6','#3b82f6','#10b981','#f59e0b','#ef4444','#06b6d4','#64748b'],
            openCreateFolder() {
                this.editingFolderId = null;
                this.folderForm = { name: '', description: '', icon: '📁', color: '#ec4899' };
                this.folderActionUrl = '{{ route('teams.microsites.folders.store', $team) }}';
                this.folderModalOpen = true;
            },
            openEditFolder(folder) {
                this.editingFolderId = folder.id;
                this.folderForm = {
                    name: folder.name || '',
                    description: folder.description || '',
                    icon: folder.icon || '📁',
                    color: folder.color || '#ec4899'
                };
                this.folderActionUrl = '{{ route('teams.microsites.folders.update', [$team, 'FOLDER_ID']) }}'.replace('FOLDER_ID', folder.id);
                this.folderModalOpen = true;
            }
        }">

        <!-- Action Buttons for Microsites -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('teams.microsites.create', $team) }}" class="flex items-center gap-2 text-xs bg-pink-600 hover:bg-pink-500 text-white px-5 py-2.5 rounded-xl transition-all font-black shadow-lg shadow-pink-500/20 active:scale-95 group">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>{{ __('Create Microsite') }}</span>
                </a>

                <button type="button" @click="openCreateFolder()"
                    class="flex items-center gap-1.5 text-xs bg-white dark:bg-white/5 border border-gray-200 dark:border-gray-800 text-gray-700 dark:text-gray-300 px-4 py-2.5 rounded-xl transition-all font-bold hover:border-pink-300 hover:text-pink-600 dark:hover:text-pink-400 active:scale-95 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-pink-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                    </svg>
                    <span>Nueva carpeta temática</span>
                </button>

                <a href="{{ route('public.microsites.directory') }}" target="_blank" class="flex items-center gap-1.5 text-xs bg-white dark:bg-white/5 border border-gray-200 dark:border-gray-800 text-gray-700 dark:text-gray-300 px-4 py-2.5 rounded-xl transition-all font-bold hover:bg-gray-50 dark:hover:bg-white/10 active:scale-95 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-pink-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                    <span>{{ __("Public Directory") }}</span>
                </a>
            </div>

            {{-- Toggle Vista Agrupada por Carpeta --}}
            <a href="{{ route('teams.microsites.index', array_filter(['team' => $team, 'folder' => $selectedFolder, 'group' => $groupByFolder ? null : 1])) }}"
               class="inline-flex items-center gap-2 text-xs px-4 py-2.5 rounded-xl font-bold border transition-all shadow-sm
                    {{ $groupByFolder
                        ? 'bg-pink-50 dark:bg-pink-900/20 border-pink-300 dark:border-pink-700 text-pink-700 dark:text-pink-300'
                        : 'bg-white dark:bg-white/5 border-gray-200 dark:border-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
                <span>{{ $groupByFolder ? 'Vista agrupada activa' : 'Agrupar por carpetas' }}</span>
            </a>
        </div>

        <!-- Carpetas Temáticas + Buscador -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-4 shadow-sm space-y-4">
            <!-- Pills de Carpetas -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('teams.microsites.index', array_filter(['team' => $team, 'group' => $groupByFolder ? 1 : null])) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-bold border transition-all
                        {{ empty($selectedFolder)
                            ? 'bg-pink-600 text-white border-pink-600 shadow-sm'
                            : 'bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-pink-300' }}">
                    <span>Todos</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ empty($selectedFolder) ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">{{ $totalCount }}</span>
                </a>

                @foreach($folders as $folder)
                    @php $isActive = (string) $selectedFolder === (string) $folder->id; @endphp
                    <div class="inline-flex items-center rounded-xl border transition-all overflow-hidden
                        {{ $isActive ? 'shadow-sm ring-2 ring-offset-1 dark:ring-offset-gray-900' : 'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}"
                        style="{{ $isActive ? "background-color: {$folder->color}; border-color: {$folder->color}; --tw-ring-color: {$folder->color}55;" : '' }}">
                        <a href="{{ route('teams.microsites.index', array_filter(['team' => $team, 'folder' => $folder->id, 'group' => $groupByFolder ? 1 : null])) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold {{ $isActive ? 'text-white' : 'text-gray-700 dark:text-gray-200' }}">
                            <span>{{ $folder->icon ?: '📁' }}</span>
                            <span>{{ $folder->name }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/25 text-white' : 'bg-gray-200/80 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">
                                {{ $folder->user_microsites_count }}
                            </span>
                        </a>
                        <button type="button"
                            @click="openEditFolder({ id: {{ $folder->id }}, name: {{ \Illuminate\Support\Js::from($folder->name) }}, description: {{ \Illuminate\Support\Js::from($folder->description) }}, icon: {{ \Illuminate\Support\Js::from($folder->icon) }}, color: {{ \Illuminate\Support\Js::from($folder->color) }} })"
                            class="px-1.5 py-1.5 transition-colors {{ $isActive ? 'text-white/80 hover:text-white hover:bg-black/10' : 'text-gray-400 hover:text-pink-600' }}"
                            title="Editar carpeta">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732"/></svg>
                        </button>
                        <form action="{{ route('teams.microsites.folders.destroy', [$team, $folder]) }}" method="POST" class="inline" id="delete-folder-form-{{ $folder->id }}">
                            @csrf
                            @method('DELETE')
                            <button type="button"
                                onclick="confirmDeleteFolder({{ $folder->id }}, '{{ addslashes($folder->name) }}')"
                                class="pr-2 pl-1 py-1.5 transition-colors {{ $isActive ? 'text-white/80 hover:text-white hover:bg-black/10' : 'text-gray-400 hover:text-red-500' }}"
                                title="Eliminar carpeta">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </form>
                    </div>
                @endforeach

                @if($unfiledCount > 0 && $folders->isNotEmpty())
                    <a href="{{ route('teams.microsites.index', array_filter(['team' => $team, 'folder' => 'none', 'group' => $groupByFolder ? 1 : null])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all
                            {{ $selectedFolder === 'none'
                                ? 'bg-gray-800 dark:bg-white text-white dark:text-gray-900 border-gray-800 dark:border-white shadow-sm'
                                : 'bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}">
                        <span>Sin carpeta</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $selectedFolder === 'none' ? 'bg-white/20' : 'bg-gray-200 dark:bg-gray-700' }}">{{ $unfiledCount }}</span>
                    </a>
                @endif
            </div>

            <!-- Buscador -->
            <div class="flex gap-4">
                <div class="relative flex-1 group">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400 group-focus-within:text-pink-500 transition-colors"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" x-model="search"
                        placeholder="{{ __('Search by title or route...') }}" enterkeyhint="search"
                        :class="search !== '' ?
                            'bg-pink-50/50 dark:bg-pink-900/10 border-pink-300 dark:border-pink-800 ring-2 ring-pink-500/20' :
                            'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700'"
                        class="w-full pl-10 pr-12 py-2.5 border rounded-xl text-sm outline-none focus:ring-2 focus:ring-pink-500/20 focus:border-pink-500 dark:text-white transition-all shadow-sm">
                    <button x-show="search !== ''" @click="search = ''"
                        class="absolute right-2 top-1/2 -translate-y-1/2 p-1.5 text-gray-400 hover:text-red-500 transition-colors"
                        title="{{ __('Clear Filters') }}" x-cloak>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        @if($microsites->isEmpty())
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-12 text-center shadow-sm">
                <div class="w-20 h-20 mx-auto bg-pink-50 dark:bg-pink-900/20 rounded-full flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-pink-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                    {{ $selectedFolder ? 'No hay micrositios en esta carpeta' : __("No Microsites Yet") }}
                </h3>
                <p class="text-gray-500 dark:text-gray-400 mb-8 max-w-md mx-auto">
                    {{ $selectedFolder ? 'Crea un nuevo micrositio o edita uno existente para moverlo aquí.' : __("Create your first custom web page to share information, events or material with the public.") }}
                </p>
                <a href="{{ route('teams.microsites.create', $team) }}" class="inline-flex items-center gap-2 px-6 py-3 bg-pink-600 hover:bg-pink-700 text-white font-bold rounded-xl transition-all shadow-lg shadow-pink-500/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    {{ __("Create my first Microsite") }}
                </a>
            </div>
        @elseif($groupByFolder)
            @php
                $grouped = $microsites->getCollection()->groupBy(fn ($m) => $m->folder_id ?: 'unfiled');
            @endphp
            <div class="space-y-8">
                @foreach($grouped as $groupKey => $items)
                    @php
                        $grpFolder = $items->first()->folder;
                    @endphp
                    <div class="space-y-4" x-data="{ collapsed: false }">
                        <button type="button" @click="collapsed = !collapsed"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-sm hover:border-pink-300 dark:hover:border-pink-700 transition-all text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0"
                                      style="background-color: {{ $grpFolder ? $grpFolder->color . '20' : '#f3f4f6' }};">
                                    {{ $grpFolder ? ($grpFolder->icon ?: '📁') : '📄' }}
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-black text-gray-900 dark:text-white truncate">
                                        {{ $grpFolder ? $grpFolder->name : 'Sin carpeta temática' }}
                                    </h2>
                                    @if($grpFolder && $grpFolder->description)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $grpFolder->description }}</p>
                                    @endif
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 shrink-0">
                                    {{ $items->count() }}
                                </span>
                            </div>
                            <svg class="w-4 h-4 text-gray-400 transition-transform shrink-0" :class="collapsed ? '-rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="!collapsed" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach($items as $microsite)
                                @include('microsites.partials.index-card', ['microsite' => $microsite, 'team' => $team])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $microsites->links() }}
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($microsites as $microsite)
                    @include('microsites.partials.index-card', ['microsite' => $microsite, 'team' => $team])
                @endforeach
            </div>

            <div class="mt-6">
                {{ $microsites->links() }}
            </div>
        @endif

        <!-- Modal Crear / Editar Carpeta Temática -->
        <div x-show="folderModalOpen" x-cloak
             @keydown.escape.window="folderModalOpen = false"
             class="fixed inset-0 z-[1000] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div @click.outside="folderModalOpen = false"
                 class="w-full max-w-md bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl shadow-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                        <span x-text="folderForm.icon"></span>
                        <span x-text="editingFolderId ? 'Editar carpeta temática' : 'Nueva carpeta temática'"></span>
                    </h3>
                    <button type="button" @click="folderModalOpen = false" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form :action="folderActionUrl" method="POST" class="space-y-4">
                    @csrf
                    <template x-if="editingFolderId">
                        <input type="hidden" name="_method" value="PATCH">
                    </template>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Nombre de la carpeta *</label>
                        <input type="text" name="name" x-model="folderForm.name" required maxlength="120"
                               placeholder="Ej. Turismo, Eventos, Formación, Campañas..."
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white focus:border-pink-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Descripción (opcional)</label>
                        <input type="text" name="description" x-model="folderForm.description" maxlength="255"
                               placeholder="Breve resumen de la temática..."
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-900 dark:text-white focus:border-pink-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Icono</label>
                        <input type="hidden" name="icon" :value="folderForm.icon">
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="ic in icons" :key="ic">
                                <button type="button" @click="folderForm.icon = ic"
                                    class="w-9 h-9 rounded-xl text-lg flex items-center justify-center border transition-all"
                                    :class="folderForm.icon === ic ? 'bg-pink-50 dark:bg-pink-900/30 border-pink-500 ring-2 ring-pink-500/20 scale-105' : 'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-pink-300'">
                                    <span x-text="ic"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">Color identificativo</label>
                        <input type="hidden" name="color" :value="folderForm.color">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <template x-for="col in colors" :key="col">
                                <button type="button" @click="folderForm.color = col"
                                    class="w-7 h-7 rounded-full transition-transform"
                                    :style="`background-color: ${col}`"
                                    :class="folderForm.color === col ? 'ring-2 ring-offset-2 dark:ring-offset-gray-900 ring-gray-800 dark:ring-white scale-110' : 'opacity-75 hover:opacity-100'">
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="folderModalOpen = false"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-gray-500 hover:text-gray-700 dark:text-gray-400">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl text-xs font-black bg-pink-600 hover:bg-pink-500 text-white shadow-lg shadow-pink-500/20 transition-all">
                            <span x-text="editingFolderId ? 'Guardar cambios' : 'Crear carpeta'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function confirmDelete(id, title) {
            Swal.fire({
                title: '{{ __("Delete Microsite?") }}',
                text: `${'{{ __('You are about to delete') }}'} "${title}". ${'{{ __('This action cannot be undone.') }}'}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: '{{ __("Yes, delete") }}',
                cancelButtonText: '{{ __("Cancel") }}',
                background: document.documentElement.classList.contains('dark') ? '#111827' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#ffffff' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
        }

        function confirmDeleteFolder(id, name) {
            Swal.fire({
                title: '¿Eliminar carpeta temática?',
                text: `Se eliminará la carpeta "${name}". Los micrositios dentro de ella NO se borrarán, quedarán sin carpeta.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, eliminar carpeta',
                cancelButtonText: '{{ __("Cancel") }}',
                background: document.documentElement.classList.contains('dark') ? '#111827' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#ffffff' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-folder-form-' + id).submit();
                }
            });
        }
    </script>
    @endpush
</x-app-layout>
