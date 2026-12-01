@php
    $meta = $activity->metadata ?? [];
    $links = method_exists($activity, 'getLinks') ? $activity->getLinks() : ($meta['links'] ?? []);
    if (empty($links) && !empty($meta['url'])) {
        $links = [['title' => 'Enlace Adjunto', 'url' => $meta['url']]];
    }
    $canReorderLinks = count($links) > 1 && auth()->check() && auth()->user()->can('update', $activity);
    $status = $activity->status_value ?? $meta['status'] ?? 'draft';
    $statusColors = [
        'draft'    => ['class' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 border-amber-200 dark:border-amber-800/30', 'label' => __('Borrador')],
        'active'   => ['class' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/30', 'label' => __('Activo')],
        'broken'   => ['class' => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 border-rose-200 dark:border-rose-800/30', 'label' => __('Roto')],
        'archived' => ['class' => 'bg-gray-100 text-gray-700 dark:bg-gray-800/50 dark:text-gray-300 border-gray-200 dark:border-gray-700', 'label' => __('Archivado')],
    ][$status] ?? ['class' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border-blue-200 dark:border-blue-800/30', 'label' => ucfirst($status)];
@endphp


{{-- Links Card --}}
<div x-data="{
        links: @js(array_values($links)),
        canReorder: @js($canReorderLinks),
        reorderUrl: @js(route('teams.activities.links.reorder', [$team, $activity])),
        draggingIndex: null,
        dragOverIndex: null,
        savingOrder: false,
        orderSaved: false,
        orderError: '',
        async persistOrder() {
            if (!this.canReorder) return;
            this.savingOrder = true;
            this.orderSaved = false;
            this.orderError = '';
            try {
                const res = await fetch(this.reorderUrl, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        links: this.links.map(l => ({ title: l.title || '', url: l.url || '' }))
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.orderSaved = true;
                    setTimeout(() => { this.orderSaved = false; }, 2200);
                } else {
                    this.orderError = data.message || 'No se pudo guardar el orden.';
                }
            } catch (e) {
                this.orderError = 'Error de conexión al guardar el orden.';
            } finally {
                this.savingOrder = false;
            }
        },
        moveLink(fromIndex, toIndex) {
            if (!this.canReorder || toIndex < 0 || toIndex >= this.links.length || fromIndex === toIndex) return;
            const updated = [...this.links];
            const [moved] = updated.splice(fromIndex, 1);
            updated.splice(toIndex, 0, moved);
            this.links = updated;
            this.persistOrder();
        },
        onDragStart(e, index) {
            if (!this.canReorder) return;
            this.draggingIndex = index;
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', String(index)); } catch (_) {}
        },
        onDragOver(e, index) {
            if (!this.canReorder || this.draggingIndex === null || this.draggingIndex === index) return;
            e.dataTransfer.dropEffect = 'move';
            this.dragOverIndex = index;
        },
        onDragLeave(index) {
            if (this.dragOverIndex === index) this.dragOverIndex = null;
        },
        onDrop(e, index) {
            if (this.canReorder && this.draggingIndex !== null && this.draggingIndex !== index) {
                this.moveLink(this.draggingIndex, index);
            }
            this.draggingIndex = null;
            this.dragOverIndex = null;
        },
        onDragEnd() {
            this.draggingIndex = null;
            this.dragOverIndex = null;
        }
     }"
     class="bg-purple-50 dark:bg-purple-900/10 border border-purple-100 dark:border-purple-800/30 rounded-2xl p-5 shadow-sm">
    <div class="flex items-center justify-between gap-2 mb-3">
        <h3 class="text-xs font-black text-purple-600 dark:text-purple-400 uppercase tracking-widest flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
            {{ __('Enlaces Coleccionados') }}
            <span x-show="links.length > 0" class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300" x-text="links.length"></span>
        </h3>

        <div class="flex items-center gap-2">
            <span x-show="canReorder && !savingOrder && !orderSaved && !orderError" class="text-[10px] font-semibold text-purple-500/80 dark:text-purple-400/80 hidden sm:inline">
                {{ __('Arrastra para ordenar') }}
            </span>
            <span x-show="savingOrder" style="display: none;" class="text-[10px] font-bold text-purple-600 dark:text-purple-300">
                {{ __('Guardando orden...') }}
            </span>
            <span x-show="orderSaved" style="display: none;" class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                ✓ {{ __('Orden guardado') }}
            </span>
            <span x-show="orderError" style="display: none;" class="text-[10px] font-bold text-rose-600 dark:text-rose-400" x-text="orderError"></span>
        </div>
    </div>

    <div class="space-y-2.5 mt-4" x-show="links.length > 0">
        <template x-for="(link, index) in links" :key="index + '-' + link.url">
            <div :draggable="canReorder"
                 @dragstart="onDragStart($event, index)"
                 @dragover.prevent="onDragOver($event, index)"
                 @dragleave="onDragLeave(index)"
                 @drop.prevent="onDrop($event, index)"
                 @dragend="onDragEnd()"
                 :class="{
                    'opacity-50 scale-[0.99] border-dashed border-purple-400': draggingIndex === index,
                    'border-purple-500 ring-2 ring-purple-300/60 dark:ring-purple-700/60': dragOverIndex === index && draggingIndex !== index,
                    'border-purple-100 dark:border-purple-800/20 hover:border-purple-400': draggingIndex !== index && dragOverIndex !== index
                 }"
                 class="flex items-center justify-between gap-2 p-3 bg-white dark:bg-gray-900 rounded-xl border transition-all group shadow-sm">
                <div class="flex items-center gap-2.5 flex-1 min-w-0">
                    <div x-show="canReorder"
                         class="cursor-grab active:cursor-grabbing text-gray-300 hover:text-purple-500 dark:text-gray-600 dark:hover:text-purple-400 p-1 -ml-1 shrink-0 transition-colors"
                         title="{{ __('Arrastrar para reordenar') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                            <circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" />
                            <circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" />
                            <circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" />
                        </svg>
                    </div>

                    <a :href="link.url" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 flex-1 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center text-purple-600 dark:text-purple-400 shrink-0 border border-purple-100 dark:border-purple-800 text-xs font-bold">
                            <span x-text="index + 1"></span>
                        </div>
                        <div class="flex flex-col min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors truncate" x-text="link.title || 'Enlace'"></span>
                                <span x-show="index === 0 && links.length > 1"
                                      class="shrink-0 text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300">
                                    {{ __('Principal') }}
                                </span>
                            </div>
                            <span class="text-[10px] text-gray-500 truncate" x-text="link.url"></span>
                        </div>
                    </a>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <template x-if="canReorder">
                        <div class="flex items-center gap-0.5">
                            <button type="button"
                                    @click.prevent.stop="moveLink(index, index - 1)"
                                    :disabled="index === 0 || savingOrder"
                                    class="p-1.5 text-gray-400 hover:text-purple-600 dark:hover:text-purple-400 hover:bg-purple-50 dark:hover:bg-purple-900/20 rounded-lg transition-colors disabled:opacity-25 disabled:cursor-not-allowed"
                                    title="{{ __('Subir posición') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                </svg>
                            </button>
                            <button type="button"
                                    @click.prevent.stop="moveLink(index, index + 1)"
                                    :disabled="index === links.length - 1 || savingOrder"
                                    class="p-1.5 text-gray-400 hover:text-purple-600 dark:hover:text-purple-400 hover:bg-purple-50 dark:hover:bg-purple-900/20 rounded-lg transition-colors disabled:opacity-25 disabled:cursor-not-allowed"
                                    title="{{ __('Bajar posición') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                    </template>

                    <a :href="link.url" target="_blank" rel="noopener noreferrer"
                       class="p-1.5 text-purple-400 group-hover:text-purple-600 dark:group-hover:text-purple-300 transition-colors"
                       title="{{ __('Abrir en nueva pestaña') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                </div>
            </div>
        </template>
    </div>
    <p x-show="links.length === 0" class="text-xs text-gray-500 italic mt-2">No hay enlaces asociados a esta actividad.</p>
</div>

{{-- Status & Description --}}
<div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Estado</p>
            <span class="px-3 py-1 rounded-lg text-xs font-black border {{ $statusColors['class'] }}">
                {{ $statusColors['label'] }}
            </span>
        </div>
        @if(!empty($meta['verified_at']))
        <div>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Última verificación</p>
            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ \Carbon\Carbon::parse($meta['verified_at'])->diffForHumans() }}</p>
        </div>
        @endif
    </div>
</div>

{{-- Description --}}
@php
    $displayDescription = $activity->description ?: ($activity->parent?->description ?? null);
    $displayObservations = $activity->observations ?: ($activity->parent?->observations ?? null);
@endphp

@if ($displayDescription)
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">
                {{ __('activities.description') }}
            </h3>
            <button onclick="printSection('Descripción', 'description-content')" 
                    class="p-1.5 bg-gray-50 dark:bg-gray-800 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 rounded-xl transition-all border border-transparent hover:border-violet-100 dark:hover:border-violet-800 shadow-sm flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest"
                    title="{{ __("html.print_description") }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Imprimir
            </button>
        </div>
        <div id="description-content" style="height: 350px; max-height: none; overflow-y: auto;"
            class="text-sm text-gray-700 dark:text-gray-300 prose dark:prose-invert max-w-none prose-sm leading-relaxed resize-y min-h-[250px] custom-scrollbar pr-4 py-2">
            {!! str($displayDescription)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
        </div>
    </div>
@endif

@if ($displayObservations)
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-semibold text-gray-400 dark:text-gray-500 uppercase tracking-wider">
                {{ __('activities.observations') }}
            </h3>
            <button onclick="printSection('Observaciones', 'observations-content')" 
                    class="p-1.5 bg-gray-50 dark:bg-gray-800 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 rounded-xl transition-all border border-transparent hover:border-violet-100 dark:hover:border-violet-800 shadow-sm flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest"
                    title="{{ __("html.print_observations") }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Imprimir
            </button>
        </div>
        <div id="observations-content" style="height: 350px; max-height: none; overflow-y: auto;"
            class="text-sm text-gray-700 dark:text-gray-300 prose dark:prose-invert max-w-none prose-sm leading-relaxed resize-y min-h-[250px] custom-scrollbar pr-4 py-2">
            {!! str($displayObservations)->markdown(['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
        </div>
    </div>
@endif
