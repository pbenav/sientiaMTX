@props(['initialLinks' => []])

<div x-data="linkCrud(@js($initialLinks))" class="space-y-4">
    <!-- Sugerencia de ordenación cuando hay varios enlaces -->
    <div x-show="links.length > 1" x-cloak class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400 px-1">
        <span class="flex items-center gap-1.5">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
            </svg>
            {{ __('Arrastra los enlaces o usa las flechas para priorizar su orden. El primero será el enlace principal.') }}
        </span>
    </div>

    <!-- Lista de Enlaces -->
    <div class="space-y-2.5" x-show="links.length > 0" x-cloak>
        <template x-for="(link, index) in links" :key="link._uid || (index + '-' + link.url)">
            <div draggable="true"
                 @dragstart="onDragStart($event, index)"
                 @dragover.prevent="onDragOver($event, index)"
                 @dragleave="onDragLeave(index)"
                 @drop.prevent="onDrop($event, index)"
                 @dragend="onDragEnd()"
                 :class="{
                    'opacity-50 scale-[0.99] border-dashed border-violet-400': draggingIndex === index,
                    'border-violet-500 ring-2 ring-violet-300/60 dark:ring-violet-700/60 bg-violet-50/40 dark:bg-violet-950/20': dragOverIndex === index && draggingIndex !== index,
                    'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-violet-300 dark:hover:border-violet-600': draggingIndex !== index && dragOverIndex !== index
                 }"
                 class="group flex items-center justify-between gap-2 p-3 border rounded-xl transition-all shadow-sm">
                
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <!-- Tirador de arrastre -->
                    <div x-show="links.length > 1"
                         class="cursor-grab active:cursor-grabbing text-gray-300 hover:text-violet-500 dark:text-gray-600 dark:hover:text-violet-400 p-1 -ml-1 shrink-0 transition-colors"
                         title="{{ __('Arrastrar para reordenar') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                            <circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" />
                            <circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" />
                            <circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" />
                        </svg>
                    </div>

                    <div class="w-9 h-9 rounded-lg bg-violet-50 dark:bg-violet-900/30 flex items-center justify-center text-violet-600 dark:text-violet-400 shrink-0 border border-violet-100 dark:border-violet-800 font-bold text-xs">
                        <span x-text="index + 1"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-bold text-gray-900 dark:text-white truncate" x-text="link.title"></p>
                            <span x-show="index === 0 && links.length > 1"
                                  class="shrink-0 text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-violet-100 dark:bg-violet-900/50 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-800/50">
                                {{ __('Principal') }}
                            </span>
                        </div>
                        <a :href="link.url" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-600 dark:text-blue-400 truncate hover:underline block" x-text="link.url"></a>
                    </div>
                </div>

                <!-- Controles de orden y eliminación -->
                <div class="flex items-center gap-1 shrink-0">
                    <div x-show="links.length > 1" class="flex items-center gap-0.5">
                        <button type="button"
                                @click="moveLink(index, index - 1)"
                                :disabled="index === 0"
                                class="p-1.5 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 hover:bg-violet-50 dark:hover:bg-violet-900/20 rounded-lg transition-colors disabled:opacity-25 disabled:cursor-not-allowed"
                                title="{{ __('Subir posición') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                            </svg>
                        </button>
                        <button type="button"
                                @click="moveLink(index, index + 1)"
                                :disabled="index === links.length - 1"
                                class="p-1.5 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 hover:bg-violet-50 dark:hover:bg-violet-900/20 rounded-lg transition-colors disabled:opacity-25 disabled:cursor-not-allowed"
                                title="{{ __('Bajar posición') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </div>

                    <button type="button" @click="removeLink(index)" class="p-1.5 text-red-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors opacity-60 group-hover:opacity-100 focus:opacity-100 shrink-0" title="{{ __('Delete Link') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>

                <!-- Hidden inputs for Laravel to capture the array in exact order -->
                <input type="hidden" :name="'metadata[links][' + index + '][title]'" :value="link.title">
                <input type="hidden" :name="'metadata[links][' + index + '][url]'" :value="link.url">
            </div>
        </template>
    </div>
    
    <div x-show="links.length === 0" class="text-center p-6 border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-2xl bg-gray-50/50 dark:bg-gray-800/30" x-cloak>
        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">{{ __('No links added') }}</p>
    </div>

    <!-- Formulario para añadir -->
    <div class="bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-2xl p-4 flex flex-col md:flex-row gap-3 items-start md:items-end">
        <div class="flex-1 w-full">
            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">{{ __('Link Title') }}</label>
            <input type="text" x-model="newTitle" @keydown.enter.prevent="addLink" placeholder="{{ __('e.g. Project Documentation') }}" class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-3 py-2 text-sm outline-none transition-all dark:text-white">
        </div>
        <div class="flex-1 w-full">
            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1.5">{{ __('URL') }}</label>
            <input type="url" x-model="newUrl" @keydown.enter.prevent="addLink" placeholder="https://..." class="w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 focus:border-violet-500 rounded-xl px-3 py-2 text-sm outline-none transition-all dark:text-white">
        </div>
        <button type="button" @click="addLink" :disabled="!isValid" class="w-full md:w-auto px-4 py-2 bg-violet-600 hover:bg-violet-700 disabled:bg-violet-300 disabled:cursor-not-allowed text-white text-xs font-bold uppercase tracking-widest rounded-xl transition-all shadow-md">
            {{ __('Add') }}
        </button>
    </div>
</div>

<script>
    (function() {
        let uidCounter = 1;
        const initLinkCrud = () => {
            if (typeof Alpine !== 'undefined' && !Alpine.data('linkCrud')) {
                Alpine.data('linkCrud', (initial) => ({
                    links: Array.isArray(initial)
                        ? initial.map(item => ({ title: item.title || '', url: item.url || '', _uid: 'lnk_' + (uidCounter++) }))
                        : [],
                    newTitle: '',
                    newUrl: '',
                    draggingIndex: null,
                    dragOverIndex: null,
                    
                    get isValid() {
                        return this.newTitle.trim().length > 0 && this.isValidUrl(this.newUrl);
                    },
                    
                    isValidUrl(string) {
                        try {
                            new URL(string);
                            return true;
                        } catch (_) {
                            return false;  
                        }
                    },
                    
                    addLink() {
                        if (this.isValid) {
                            this.links.push({
                                title: this.newTitle.trim(),
                                url: this.newUrl.trim(),
                                _uid: 'lnk_' + (uidCounter++)
                            });
                            this.newTitle = '';
                            this.newUrl = '';
                        }
                    },
                    
                    removeLink(index) {
                        this.links.splice(index, 1);
                    },

                    moveLink(fromIndex, toIndex) {
                        if (toIndex < 0 || toIndex >= this.links.length || fromIndex === toIndex) return;
                        const updated = [...this.links];
                        const [moved] = updated.splice(fromIndex, 1);
                        updated.splice(toIndex, 0, moved);
                        this.links = updated;
                    },

                    onDragStart(e, index) {
                        this.draggingIndex = index;
                        e.dataTransfer.effectAllowed = 'move';
                        try {
                            e.dataTransfer.setData('text/plain', String(index));
                        } catch (_) {}
                    },

                    onDragOver(e, index) {
                        if (this.draggingIndex === null || this.draggingIndex === index) return;
                        e.dataTransfer.dropEffect = 'move';
                        this.dragOverIndex = index;
                    },

                    onDragLeave(index) {
                        if (this.dragOverIndex === index) {
                            this.dragOverIndex = null;
                        }
                    },

                    onDrop(e, index) {
                        if (this.draggingIndex !== null && this.draggingIndex !== index) {
                            this.moveLink(this.draggingIndex, index);
                        }
                        this.draggingIndex = null;
                        this.dragOverIndex = null;
                    },

                    onDragEnd() {
                        this.draggingIndex = null;
                        this.dragOverIndex = null;
                    }
                }));
            }
        };

        if (window.Alpine && window.Alpine.data) {
            initLinkCrud();
        } else {
            document.addEventListener('alpine:init', initLinkCrud);
        }
    })();
</script>
