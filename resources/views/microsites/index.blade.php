@php
    $pageMicrositeIds = $microsites->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values();
@endphp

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

    <div class="space-y-6 pb-24" x-data="{
            search: '',
            allPageIds: @js($pageMicrositeIds),
            selectedIds: [],
            dragKind: null,
            draggingIds: [],
            draggingFolderId: null,
            dragOverFolder: null,
            dragOverCard: null,
            isMoving: false,
            submittingFolder: false,
            bulkMoveModalOpen: false,
            folderModalOpen: false,
            editingFolderId: null,
            folderForm: { name: '', description: '', icon: '📁', color: '#ec4899' },
            folderActionUrl: '{{ route('teams.microsites.folders.store', $team) }}',
            icons: ['📁','🌐','📣','🎉','📍','📚','🏛️','🌿','💼','🎨','🏥','🎓'],
            colors: ['#ec4899','#8b5cf6','#3b82f6','#10b981','#f59e0b','#ef4444','#06b6d4','#64748b'],

            get isDragging() {
                return this.dragKind === 'microsite' && this.draggingIds.length > 0;
            },
            get isDraggingFolder() {
                return this.dragKind === 'folder' && this.draggingFolderId !== null;
            },
            get allSelected() {
                return this.allPageIds.length > 0 && this.selectedIds.length === this.allPageIds.length;
            },
            isSelected(id) {
                return this.selectedIds.includes(Number(id));
            },
            toggleSelect(id) {
                id = Number(id);
                if (this.selectedIds.includes(id)) {
                    this.selectedIds = this.selectedIds.filter(i => i !== id);
                } else {
                    this.selectedIds.push(id);
                }
            },
            toggleSelectAll() {
                if (this.allSelected) {
                    this.selectedIds = [];
                } else {
                    this.selectedIds = [...this.allPageIds];
                }
            },
            clearSelection() {
                this.selectedIds = [];
            },

            startDrag(event, id, title) {
                id = Number(id);
                let idsToMove;
                if (this.selectedIds.includes(id)) {
                    idsToMove = [...this.selectedIds];
                } else if (this.selectedIds.length > 0) {
                    idsToMove = Array.from(new Set([...this.selectedIds, id]));
                } else {
                    idsToMove = [id];
                }

                this.dragKind = 'microsite';
                this.draggingIds = idsToMove;
                this.draggingFolderId = null;
                event.dataTransfer.setData('text/plain', JSON.stringify({ kind: 'microsite', microsite_ids: idsToMove }));
                event.dataTransfer.effectAllowed = 'move';
                this.createDragGhost(event, idsToMove.length, title);
            },
            startFolderDrag(event, folderId, folderName) {
                this.dragKind = 'folder';
                this.draggingFolderId = Number(folderId);
                this.draggingIds = [];
                event.dataTransfer.setData('text/plain', JSON.stringify({ kind: 'folder', folder_id: Number(folderId) }));
                event.dataTransfer.effectAllowed = 'move';
                this.createDragGhost(event, 1, '📁 ' + (folderName || 'Carpeta'));
            },
            endDrag() {
                this.dragKind = null;
                this.draggingIds = [];
                this.draggingFolderId = null;
                this.dragOverFolder = null;
                this.dragOverCard = null;
            },
            onCardDragOver(event, targetId) {
                if (this.dragKind !== 'microsite' || this.draggingIds.length !== 1) return;
                if (this.draggingIds[0] === Number(targetId)) return;
                this.dragOverCard = Number(targetId);
            },
            async dropOnCard(event, targetId) {
                this.dragOverCard = null;
                if (this.dragKind !== 'microsite' || this.draggingIds.length !== 1) return;

                const draggedId = this.draggingIds[0];
                targetId = Number(targetId);
                if (draggedId === targetId) return;

                const draggedEl = document.querySelector(`[data-microsite-card-id='${draggedId}']`);
                const targetEl = document.querySelector(`[data-microsite-card-id='${targetId}']`);
                if (!draggedEl || !targetEl || draggedEl.parentNode !== targetEl.parentNode) return;

                const parent = targetEl.parentNode;
                const siblings = Array.from(parent.querySelectorAll(':scope > [data-microsite-card-id]'));
                const fromIdx = siblings.indexOf(draggedEl);
                const toIdx = siblings.indexOf(targetEl);
                if (fromIdx === -1 || toIdx === -1) return;

                if (fromIdx < toIdx) {
                    parent.insertBefore(draggedEl, targetEl.nextSibling);
                } else {
                    parent.insertBefore(draggedEl, targetEl);
                }

                const orderedIds = Array.from(document.querySelectorAll('[data-microsite-card-id]'))
                    .map(el => Number(el.getAttribute('data-microsite-card-id')))
                    .filter(n => !Number.isNaN(n));

                this.allPageIds = orderedIds;
                this.endDrag();

                try {
                    const res = await fetch('{{ route('teams.microsites.reorder', $team) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ ordered_ids: orderedIds })
                    });
                    if (!res.ok) throw new Error('No se pudo guardar el orden.');
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Orden de micrositios guardado',
                            toast: true,
                            position: 'top-end',
                            timer: 1300,
                            showConfirmButton: false
                        });
                    }
                } catch (err) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Error', text: err.message, toast: true, position: 'top-end', timer: 3000, showConfirmButton: false });
                    }
                }
            },
            async dropOnFolderPill(event, targetFolderId) {
                if (this.dragKind === 'folder' && this.draggingFolderId !== null) {
                    const draggedId = this.draggingFolderId;
                    targetFolderId = Number(targetFolderId);
                    this.dragOverFolder = null;
                    if (draggedId === targetFolderId) {
                        this.endDrag();
                        return;
                    }

                    const draggedEl = document.querySelector(`[data-folder-pill-id='${draggedId}']`);
                    const targetEl = document.querySelector(`[data-folder-pill-id='${targetFolderId}']`);
                    if (!draggedEl || !targetEl || draggedEl.parentNode !== targetEl.parentNode) {
                        this.endDrag();
                        return;
                    }

                    const parent = targetEl.parentNode;
                    const pills = Array.from(parent.querySelectorAll(':scope > [data-folder-pill-id]'));
                    const fromIdx = pills.indexOf(draggedEl);
                    const toIdx = pills.indexOf(targetEl);

                    if (fromIdx < toIdx) {
                        parent.insertBefore(draggedEl, targetEl.nextSibling);
                    } else {
                        parent.insertBefore(draggedEl, targetEl);
                    }

                    const orderedIds = Array.from(parent.querySelectorAll(':scope > [data-folder-pill-id]'))
                        .map(el => Number(el.getAttribute('data-folder-pill-id')))
                        .filter(n => !Number.isNaN(n));

                    this.endDrag();

                    try {
                        const res = await fetch('{{ route('teams.microsites.folders.reorder', $team) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ ordered_ids: orderedIds })
                        });
                        if (!res.ok) throw new Error('No se pudo guardar el orden de carpetas.');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Orden de carpetas guardado',
                                toast: true,
                                position: 'top-end',
                                timer: 1300,
                                showConfirmButton: false
                            });
                        }
                    } catch (err) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Error', text: err.message, toast: true, position: 'top-end', timer: 3000, showConfirmButton: false });
                        }
                    }
                    return;
                }

                await this.dropIntoFolder(event, targetFolderId);
            },
            createDragGhost(event, count, title) {
                const ghost = document.createElement('div');
                ghost.style.position = 'absolute';
                ghost.style.top = '-9999px';
                ghost.style.left = '-9999px';
                ghost.style.padding = '7px 14px';
                ghost.style.background = '#db2777';
                ghost.style.color = '#ffffff';
                ghost.style.borderRadius = '14px';
                ghost.style.fontSize = '12px';
                ghost.style.fontWeight = '800';
                ghost.style.boxShadow = '0 12px 28px -5px rgba(219, 39, 119, 0.55)';
                ghost.style.display = 'flex';
                ghost.style.alignItems = 'center';
                ghost.style.gap = '8px';
                ghost.style.pointerEvents = 'none';
                ghost.style.zIndex = '99999';

                const badge = document.createElement('span');
                badge.style.background = 'rgba(255,255,255,0.25)';
                badge.style.borderRadius = '9999px';
                badge.style.padding = '1px 8px';
                badge.style.fontSize = '11px';
                badge.textContent = count;

                const label = document.createElement('span');
                label.textContent = count === 1
                    ? (title ? (title.length > 28 ? title.slice(0, 28) + '…' : title) : '1 micrositio')
                    : `${count} micrositios`;

                ghost.appendChild(badge);
                ghost.appendChild(label);
                document.body.appendChild(ghost);

                if (event.dataTransfer && event.dataTransfer.setDragImage) {
                    event.dataTransfer.setDragImage(ghost, 24, 20);
                }
                setTimeout(() => {
                    if (ghost.parentNode) ghost.parentNode.removeChild(ghost);
                }, 0);
            },
            async dropIntoFolder(event, targetFolderId) {
                this.dragOverFolder = null;
                let ids = [...this.draggingIds];
                try {
                    const raw = event.dataTransfer ? event.dataTransfer.getData('text/plain') : '';
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed.microsite_ids) && parsed.microsite_ids.length > 0) {
                            ids = parsed.microsite_ids;
                        }
                    }
                } catch (e) {}

                this.draggingIds = [];
                if (ids.length === 0) return;
                await this.moveMicrosites(ids, targetFolderId);
            },
            async moveMicrosites(ids, targetFolderId) {
                if (this.isMoving || !ids || ids.length === 0) return;
                this.isMoving = true;
                try {
                    const res = await fetch('{{ route('teams.microsites.bulk-move', $team) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            microsite_ids: ids,
                            folder_id: targetFolderId
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        throw new Error(data.message || 'No se pudieron mover los micrositios.');
                    }
                    this.bulkMoveModalOpen = false;
                    this.selectedIds = [];
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: data.message || 'Micrositios movidos',
                            toast: true,
                            position: 'top-end',
                            timer: 1400,
                            showConfirmButton: false
                        });
                    }
                    window.location.reload();
                } catch (err) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error al mover',
                            text: err.message || 'No se pudieron mover los micrositios.',
                            toast: true,
                            position: 'top-end',
                            timer: 3500,
                            showConfirmButton: false
                        });
                    }
                } finally {
                    this.isMoving = false;
                }
            },
            async confirmBulkDelete() {
                if (this.selectedIds.length === 0 || this.isMoving) return;
                const count = this.selectedIds.length;
                const result = await Swal.fire({
                    title: count === 1 ? '¿Eliminar 1 micrositio?' : `¿Eliminar ${count} micrositios?`,
                    text: 'Esta acción eliminará los micrositios seleccionados. No se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: '{{ __("Cancel") }}',
                    background: document.documentElement.classList.contains('dark') ? '#111827' : '#ffffff',
                    color: document.documentElement.classList.contains('dark') ? '#ffffff' : '#111827',
                });
                if (!result.isConfirmed) return;

                this.isMoving = true;
                try {
                    const res = await fetch('{{ route('teams.microsites.bulk-destroy', $team) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ microsite_ids: this.selectedIds })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'No se pudieron eliminar.');
                    window.location.reload();
                } catch (err) {
                    Swal.fire({ icon: 'error', title: 'Error', text: err.message });
                } finally {
                    this.isMoving = false;
                }
            },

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

            <div class="flex items-center gap-2">
                @if($microsites->isNotEmpty())
                    <button type="button" @click="toggleSelectAll()"
                        class="inline-flex items-center gap-1.5 text-xs px-3.5 py-2.5 rounded-xl font-bold border transition-all shadow-sm"
                        :class="allSelected
                            ? 'bg-pink-50 dark:bg-pink-900/20 border-pink-300 dark:border-pink-700 text-pink-700 dark:text-pink-300'
                            : 'bg-white dark:bg-white/5 border-gray-200 dark:border-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span x-text="allSelected ? 'Deseleccionar todos' : 'Seleccionar todos'"></span>
                    </button>
                @endif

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
        </div>

        <!-- Carpetas Temáticas (Drop Zones activas!) + Buscador -->
        <div class="bg-white dark:bg-gray-900 border rounded-2xl p-4 shadow-sm space-y-4 transition-all"
             :class="isDragging ? 'border-pink-400 dark:border-pink-600 ring-2 ring-pink-500/20' : 'border-gray-200 dark:border-gray-800'">

            <!-- Aviso interactivo mientras arrastras -->
            <div x-show="isDragging || isDraggingFolder" x-cloak x-transition
                 class="flex items-center gap-2 px-3 py-2 rounded-xl bg-pink-50 dark:bg-pink-950/40 border border-pink-200 dark:border-pink-800/50 text-xs font-bold text-pink-700 dark:text-pink-300">
                <svg class="w-4 h-4 animate-bounce shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
                <span x-show="isDragging">
                    Suelta sobre una carpeta para mover
                    <strong x-text="draggingIds.length === 1 ? '1 micrositio' : `${draggingIds.length} micrositios`"></strong>
                    <span x-show="draggingIds.length === 1"> o sobre otra tarjeta para reordenar.</span>
                </span>
                <span x-show="isDraggingFolder">
                    Suelta sobre otra carpeta temática para cambiar su orden.
                </span>
            </div>

            <!-- Pills de Carpetas (Zonas de soltado Drag & Drop + Reordenables) -->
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
                    <div data-folder-pill-id="{{ $folder->id }}"
                         draggable="true"
                         @dragstart="startFolderDrag($event, {{ $folder->id }}, {{ \Illuminate\Support\Js::from($folder->name) }})"
                         @dragend="endDrag()"
                         @dragover.prevent="dragOverFolder = {{ $folder->id }}"
                         @dragleave="if (dragOverFolder === {{ $folder->id }}) dragOverFolder = null"
                         @drop.prevent="dropOnFolderPill($event, {{ $folder->id }})"
                         :class="[
                            dragOverFolder === {{ $folder->id }}
                                ? 'scale-105 ring-2 ring-pink-500 border-pink-500 shadow-lg bg-pink-50 dark:bg-pink-950/60'
                                : ((isDragging || isDraggingFolder) ? 'border-dashed border-pink-300 dark:border-pink-700' : ''),
                            draggingFolderId === {{ $folder->id }} ? 'opacity-50 scale-95' : ''
                         ]"
                         class="inline-flex items-center rounded-xl border transition-all overflow-hidden cursor-grab active:cursor-grabbing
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

                {{-- Zona "Sin carpeta": visible siempre si hay elementos sin carpeta O mientras se arrastra --}}
                @if($folders->isNotEmpty())
                    <a x-show="isDragging || {{ $unfiledCount > 0 ? 'true' : 'false' }}"
                       href="{{ route('teams.microsites.index', array_filter(['team' => $team, 'folder' => 'none', 'group' => $groupByFolder ? 1 : null])) }}"
                       @dragover.prevent="dragOverFolder = 'none'"
                       @dragleave="if (dragOverFolder === 'none') dragOverFolder = null"
                       @drop.prevent="dropIntoFolder($event, null)"
                       :class="[
                            dragOverFolder === 'none'
                                ? 'scale-105 ring-2 ring-pink-500 border-pink-500 bg-pink-50 dark:bg-pink-950/60 text-pink-700 dark:text-pink-300 shadow-lg'
                                : (isDragging ? 'border-dashed border-gray-400 dark:border-gray-500' : '')
                       ]"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all
                            {{ $selectedFolder === 'none'
                                ? 'bg-gray-800 dark:bg-white text-white dark:text-gray-900 border-gray-800 dark:border-white shadow-sm'
                                : 'bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700 hover:border-gray-300' }}">
                        <span>📄 Sin carpeta</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $selectedFolder === 'none' ? 'bg-white/20' : 'bg-gray-200 dark:bg-gray-700' }}">{{ $unfiledCount }}</span>
                    </a>
                @endif
            </div>

            <!-- Buscador + Sugerencia drag & drop -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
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

                @if($microsites->isNotEmpty())
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 font-medium shrink-0 hidden lg:block">
                        💡 Arrastra tarjetas o carpetas para reordenar, o suelta micrositios sobre una carpeta
                    </p>
                @endif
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
                    {{ $selectedFolder ? 'Crea un nuevo micrositio o arrastra uno existente hacia esta carpeta.' : __("Create your first custom web page to share information, events or material with the public.") }}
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
                        $dropKey = $grpFolder ? $grpFolder->id : "'none'";
                        $dropTargetArg = $grpFolder ? $grpFolder->id : 'null';
                    @endphp
                    <div class="space-y-4" x-data="{ collapsed: false }">
                        <button type="button" @click="collapsed = !collapsed"
                                @dragover.prevent="dragOverFolder = {{ $dropKey }}"
                                @dragleave="if (dragOverFolder === {{ $dropKey }}) dragOverFolder = null"
                                @drop.prevent="dropIntoFolder($event, {{ $dropTargetArg }})"
                                :class="dragOverFolder === {{ $dropKey }} ? 'ring-2 ring-pink-500 border-pink-500 bg-pink-50/70 dark:bg-pink-950/40 scale-[1.01]' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900'"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border shadow-sm hover:border-pink-300 dark:hover:border-pink-700 transition-all text-left">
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

        <!-- Barra Flotante de Acciones Masivas (coherente con Biblioteca) -->
        <div x-show="selectedIds.length > 0"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-6 scale-95"
             style="display: none;"
             class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 bg-gray-900/95 dark:bg-gray-800/95 backdrop-blur-md text-white px-5 py-3 rounded-2xl shadow-2xl border border-gray-700/80 flex items-center gap-3 sm:gap-5 select-none max-w-xl w-auto">

            <div class="flex items-center gap-2.5 shrink-0">
                <span class="w-6 h-6 rounded-full bg-pink-600 text-white text-xs font-black flex items-center justify-center shrink-0 shadow-sm"
                      x-text="selectedIds.length"></span>
                <div class="flex flex-col">
                    <span class="text-xs font-bold text-gray-100 whitespace-nowrap">
                        <span x-text="selectedIds.length"></span>
                        <span x-text="selectedIds.length === 1 ? 'micrositio' : 'micrositios'"></span>
                    </span>
                    <span class="text-[10px] text-gray-400 font-medium hidden sm:inline">
                        Arrastra cualquiera a una carpeta o usa las acciones
                    </span>
                </div>
            </div>

            <div class="h-6 w-px bg-gray-700 shrink-0"></div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        @click="bulkMoveModalOpen = true"
                        :disabled="isMoving"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-pink-600 hover:bg-pink-500 text-white rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95 disabled:opacity-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                    </svg>
                    <span>Mover a carpeta</span>
                </button>

                <button type="button"
                        @click="confirmBulkDelete()"
                        :disabled="isMoving"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-rose-600/90 hover:bg-rose-600 text-white rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95 disabled:opacity-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Eliminar</span>
                </button>

                <button type="button"
                        @click="clearSelection()"
                        class="p-1.5 text-gray-400 hover:text-white hover:bg-gray-800 rounded-lg transition-colors ml-1"
                        title="Deseleccionar todo">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Modal Mover en Lote a Carpeta -->
        <div x-show="bulkMoveModalOpen" x-cloak
             @keydown.escape.window="bulkMoveModalOpen = false"
             class="fixed inset-0 z-[1000] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div @click.outside="bulkMoveModalOpen = false"
                 class="w-full max-w-md bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-gray-900 dark:text-white">
                        Mover <span class="text-pink-600" x-text="selectedIds.length"></span>
                        <span x-text="selectedIds.length === 1 ? 'micrositio' : 'micrositios'"></span> a:
                    </h3>
                    <button type="button" @click="bulkMoveModalOpen = false" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-2 max-h-72 overflow-y-auto custom-scrollbar pr-1">
                    <button type="button"
                            @click="moveMicrosites(selectedIds, null)"
                            :disabled="isMoving"
                            class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border border-gray-200 dark:border-gray-700 hover:border-pink-400 hover:bg-pink-50/40 dark:hover:bg-pink-950/20 transition-all text-left">
                        <span class="flex items-center gap-2.5 text-sm font-bold text-gray-700 dark:text-gray-200">
                            <span class="text-lg">📄</span>
                            <span>Sin carpeta (raíz)</span>
                        </span>
                        <span class="text-xs font-bold text-gray-400">{{ $unfiledCount }}</span>
                    </button>

                    @foreach($folders as $folder)
                        <button type="button"
                                @click="moveMicrosites(selectedIds, {{ $folder->id }})"
                                :disabled="isMoving"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border border-gray-200 dark:border-gray-700 hover:border-pink-400 hover:bg-pink-50/40 dark:hover:bg-pink-950/20 transition-all text-left">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-xl flex items-center justify-center text-base shrink-0"
                                      style="background-color: {{ $folder->color }}20;">
                                    {{ $folder->icon ?: '📁' }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-bold text-gray-900 dark:text-white truncate">{{ $folder->name }}</span>
                                    @if($folder->description)
                                        <span class="block text-[11px] text-gray-400 truncate">{{ $folder->description }}</span>
                                    @endif
                                </span>
                            </span>
                            <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 shrink-0">
                                {{ $folder->user_microsites_count }}
                            </span>
                        </button>
                    @endforeach
                </div>

                @if($folders->isEmpty())
                    <p class="text-xs text-gray-500 dark:text-gray-400 text-center py-2">
                        Aún no has creado carpetas temáticas. Crea una primero con «Nueva carpeta temática».
                    </p>
                @endif
            </div>
        </div>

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

                <form :action="folderActionUrl" method="POST"
                      @submit="if (submittingFolder) { $event.preventDefault(); return; } submittingFolder = true;"
                      class="space-y-4">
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
                                :disabled="submittingFolder"
                                class="px-5 py-2.5 rounded-xl text-xs font-black bg-pink-600 hover:bg-pink-500 text-white shadow-lg shadow-pink-500/20 transition-all disabled:opacity-50">
                            <span x-text="submittingFolder ? 'Guardando...' : (editingFolderId ? 'Guardar cambios' : 'Crear carpeta')"></span>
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
