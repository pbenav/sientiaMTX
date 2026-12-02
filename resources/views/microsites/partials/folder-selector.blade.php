@php
    $selectedFolderId = old('folder_id', $microsite->folder_id ?? null);
    $uniqueFolders = ($folders ?? collect())->unique('id')->values();
@endphp

<div x-data="{
        selectedId: @js($selectedFolderId ? (string) $selectedFolderId : ''),
        creating: false,
        saving: false,
        newName: '',
        newIcon: '📁',
        newColor: '#ec4899',
        errorMsg: '',
        icons: ['📁','🌐','📣','🎉','📍','📚','🏛️','🌿','💼','🎨','🏥','🎓'],
        colors: ['#ec4899','#8b5cf6','#3b82f6','#10b981','#f59e0b','#ef4444','#06b6d4','#64748b'],
        async createFolder() {
            if (!this.newName.trim() || this.saving) return;
            this.saving = true;
            this.errorMsg = '';
            try {
                const res = await fetch('{{ route('teams.microsites.folders.store', $team) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        name: this.newName.trim(),
                        icon: this.newIcon,
                        color: this.newColor
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    this.errorMsg = data.message || 'No se pudo crear la carpeta.';
                    return;
                }
                const folder = data.folder;
                const val = String(folder.id);
                const selectEl = this.$refs.folderSelect;
                if (selectEl && !Array.from(selectEl.options).some(opt => opt.value === val)) {
                    const label = `${folder.icon || '📁'} ${folder.name}`;
                    const opt = new Option(label, val, true, true);
                    selectEl.add(opt);
                }
                this.selectedId = val;
                if (selectEl) selectEl.value = val;
                this.newName = '';
                this.creating = false;
            } catch (e) {
                this.errorMsg = 'Error de conexión al crear la carpeta.';
            } finally {
                this.saving = false;
            }
        }
    }">
    <div class="flex items-center justify-between mb-1.5">
        <label for="folder_id" class="block text-sm font-bold text-gray-700 dark:text-gray-300">
            Carpeta temática <span class="text-gray-400 font-normal text-xs ml-1">(Opcional)</span>
        </label>
        <button type="button" @click="creating = !creating; errorMsg = ''"
            class="inline-flex items-center gap-1 text-[11px] font-black uppercase tracking-wider text-pink-600 dark:text-pink-400 hover:underline">
            <span x-text="creating ? 'Cancelar' : '+ Nueva carpeta'"></span>
        </button>
    </div>

    <select x-ref="folderSelect" name="folder_id" id="folder_id" x-model="selectedId"
        class="w-full bg-gray-50/50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-gray-900 dark:text-white focus:ring-2 focus:ring-pink-500/20 focus:border-pink-500 transition-colors text-sm">
        <option value="">— Sin carpeta —</option>
        @foreach($uniqueFolders as $f)
            <option value="{{ $f->id }}" {{ (string) $selectedFolderId === (string) $f->id ? 'selected' : '' }}>
                {{ $f->icon ?: '📁' }} {{ $f->name }}
            </option>
        @endforeach
    </select>

    <div x-show="creating" x-cloak class="mt-3 p-3.5 rounded-2xl bg-pink-50/60 dark:bg-pink-950/20 border border-pink-200/70 dark:border-pink-800/40 space-y-2.5">
        <div class="flex items-center gap-2">
            <input type="text" x-model="newName" @keydown.enter.prevent="createFolder()"
                placeholder="Ej. Eventos, Turismo, Campañas..."
                class="flex-1 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-1.5 text-sm text-gray-900 dark:text-white focus:border-pink-500 outline-none">
            <button type="button" @click="createFolder()" :disabled="saving || !newName.trim()"
                class="px-3.5 py-1.5 rounded-xl bg-pink-600 hover:bg-pink-500 text-white text-xs font-black disabled:opacity-50 transition-all shrink-0">
                <span x-show="!saving">Crear</span>
                <span x-show="saving">...</span>
            </button>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1">
                <template x-for="ic in icons" :key="ic">
                    <button type="button" @click="newIcon = ic"
                        class="w-6 h-6 rounded-lg text-sm flex items-center justify-center transition-all"
                        :class="newIcon === ic ? 'bg-pink-600/20 ring-2 ring-pink-500' : 'hover:bg-white dark:hover:bg-gray-800'">
                        <span x-text="ic"></span>
                    </button>
                </template>
            </div>
            <div class="flex items-center gap-1.5">
                <template x-for="col in colors" :key="col">
                    <button type="button" @click="newColor = col"
                        class="w-5 h-5 rounded-full transition-transform"
                        :style="`background-color: ${col}`"
                        :class="newColor === col ? 'ring-2 ring-offset-2 ring-gray-700 dark:ring-white scale-110' : 'opacity-75 hover:opacity-100'">
                    </button>
                </template>
            </div>
        </div>
        <p x-show="errorMsg" x-text="errorMsg" class="text-xs font-semibold text-red-600 dark:text-red-400"></p>
    </div>
</div>
