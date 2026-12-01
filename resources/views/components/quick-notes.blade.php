<div x-data="sientiaQuickNotes()" 
     @pointerdown.window="handleWindowBlur($event)"
     @pointermove.window="handleMouseMove($event)" 
     @pointerup.window="stopAllDragging()"
     @keydown.escape.window="hideAll()"
     @quicknote-create.window="createNote()"
     @quicknote-toggle-all.window="toggleAll(typeof $event.detail?.hide === 'boolean' ? $event.detail.hide : null)"
     @quicknote-refresh.window="refreshNotes()"
     class="fixed inset-0 pointer-events-none z-[9999] print-hide quick-notes-container"
     style="touch-action: none;"
     x-init="window.addEventListener('blur', () => hideAll())">

    <style>
        .swal2-container { z-index: 100000 !important; }
    </style>
    
    <!-- Notes Container -->
    <template x-for="(note, index) in notes" :key="note.id">
        <div 
            x-show="!note.is_hidden"
            class="absolute pointer-events-auto transition-shadow duration-300"
            :class="{'shadow-2xl z-[8889]': activeNoteId === note.id, 'shadow-lg z-[8888]': activeNoteId !== note.id}"
            :style="getNoteStyle(note, index)"
            @pointerdown="focusNote(note.id)"
        >
            <!-- Note Card -->
            <div 
                class="flex flex-col h-full rounded-2xl border border-black/5 overflow-hidden backdrop-blur-sm"
                :style="`background-color: ${note.color || '#fef3c7'}; opacity: ${note.is_minimized ? '0.8' : '1'};`"
            >
                <!-- Drag Handle / Toolbar -->
                <div 
                    class="h-10 shrink-0 px-4 flex items-center justify-between cursor-move select-none border-b border-black/5 bg-black/5"
                    @pointerdown="startDrag($event, note)"
                    style="touch-action: none;"
                >
                    <div class="flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full bg-black/20"></div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-black/40">Post-it</span>
                    </div>
                    
                    <div class="flex items-center gap-1">
                        <button @click="toggleMinimize(note)" class="p-1 hover:bg-black/10 rounded-md transition-colors text-black/60" title="{{ __('Minimize') }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" :d="note.is_minimized ? 'M12 4v16m8-8H4' : 'M20 12H4'" /></svg>
                        </button>

                        <button @click="sendToAi(note)" class="p-1 hover:bg-indigo-500/20 hover:text-indigo-700 rounded-md transition-colors text-black/60" title="{{ __('Send to Ax.ia') }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        </button>
                        <button @click="soundEnabled = !soundEnabled; localStorage.setItem('notes_sound_enabled', soundEnabled ? '1' : '0')" 
                                class="p-1 hover:bg-black/10 rounded-md transition-colors"
                                :class="soundEnabled ? 'text-indigo-600' : 'text-black/30'"
                                :title="soundEnabled ? '{{ __('Disable sound') }}' : '{{ __('Enable sound') }}'">
                            <svg x-show="soundEnabled" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path></svg>
                            <svg x-show="!soundEnabled" style="display:none;" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15zM17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"></path></svg>
                        </button>
                        <button @click.stop="hideNote(note)" class="p-1 hover:bg-black/10 rounded-md transition-colors text-black/60" title="{{ __('Hide') }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        </button>
                        <button @click.stop="deleteNote(note)" class="p-1 hover:bg-red-500/20 hover:text-red-700 rounded-md transition-colors text-black/60" title="{{ __('Delete') }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <!-- Content Area -->
                <div x-show="!note.is_minimized" data-no-fullscreen class="flex-1 min-h-0 flex flex-col p-4 overflow-hidden">
                    <div class="flex-1 min-h-0 flex flex-col overflow-hidden relative">
                        <textarea 
                            x-show="!note.is_preview"
                            x-ref="textarea"
                            x-model="note.content"
                            @blur="note.is_preview = true; updateNote(note)"
                            @input.debounce.1000ms="updateNote(note)"
                            @paste="handlePaste($event, note)"
                            class="flex-1 h-full min-h-0 w-full bg-transparent border-none focus:ring-0 p-0 text-sm text-black/80 font-medium leading-relaxed resize-none placeholder:text-black/20 overflow-y-auto"
                            placeholder="{{ __('Write something here... (Markdown supported)') }}"
                        ></textarea>
                        
                        <div 
                            x-show="note.is_preview"
                            @click="note.is_preview = false; $nextTick(() => { ($refs.textarea || $el.parentElement.querySelector('textarea'))?.focus(); })"
                            class="flex-1 h-full min-h-0 w-full prose prose-sm max-w-none text-black/80 font-medium leading-relaxed overflow-y-auto select-text prose-p:my-1 prose-headings:my-2 prose-li:my-0 prose-ul:my-1 [&>*:first-child]:mt-0 [&>*:last-child]:mb-0 cursor-text"
                            x-html="renderMarkdown(note.content || '*{{ __('Write something here...') }}*')"
                        ></div>
                    </div>

                    <!-- Attachments Strip -->
                    <template x-if="note.attachments && note.attachments.length > 0">
                        <div class="shrink-0 mt-3 flex flex-wrap gap-2 pt-3 border-t border-black/5 max-h-36 overflow-y-auto">
                            <template x-for="att in note.attachments" :key="att.id || att.path">
                                <div class="group relative">
                                    <template x-if="att.type.startsWith('image/')">
                                        <img :src="att.url" class="w-12 h-12 rounded-lg object-cover shadow-sm border border-white/50">
                                    </template>
                                    <template x-if="att.type && (att.type.startsWith('audio/') || att.type.includes('audio') || att.type.includes('webm') || att.type.includes('mp4') || att.name.includes('note_recording'))">
                                        <div class="flex flex-col gap-2 bg-black/5 p-3 rounded-2xl border border-white/50 w-full group/att relative">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs">🎤</span>
                                                    <audio controls class="h-8 w-40" :src="att.url"></audio>
                                                </div>
                                                <div class="flex items-center gap-1">
                                                    <button @click.stop="transcribe(note, att)" 
                                                            :disabled="att.transcribing"
                                                            class="p-2 hover:bg-indigo-600 hover:text-white rounded-lg transition-all text-indigo-600/60 bg-indigo-50/50" 
                                                            title="{{ __('Transcribe with Ax.ia') }}">
                                                        <svg x-show="!att.transcribing" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 5h12M9 3v2m1.042 11.35a.75.75 0 001.251-.248L12 12l.707 2.102a.75.75 0 001.251.248l3-3a.75.75 0 10-1.06-1.06l-2.189 2.189-.504-1.511a.75.75 0 00-1.41 0l-.504 1.511-2.189-2.189a.75.75 0 00-1.06 1.06l3 3z" /></svg>
                                                        <svg x-show="att.transcribing" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83" stroke-width="2" stroke-linecap="round"/></svg>
                                                    </button>
                                                    <button @click="removeAttachment(note, att)" 
                                                            class="p-1.5 hover:bg-red-600 hover:text-white rounded-lg transition-all text-black/40" 
                                                            title="{{ __('Delete Audio') }}">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </div>
                                            </div>
                                            <div x-show="att.transcription" x-text="att.transcription" class="text-[10px] bg-white/50 p-2 rounded-lg border border-black/5 italic text-gray-700 leading-tight"></div>
                                            
                                            <!-- Transcribing indicator -->
                                            <div x-show="att.transcribing" class="flex items-center gap-2 text-[9px] font-black uppercase tracking-tighter text-indigo-600 animate-pulse bg-indigo-50/80 px-2.5 py-1 rounded-full w-max border border-indigo-100">
                                                <span class="w-1.5 h-1.5 bg-indigo-600 rounded-full animate-ping"></span>
                                                {{ __('Transcribing...') }}
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Bottom Actions -->
                    <div class="shrink-0 mt-3 flex items-center justify-between gap-2 pr-6">
                        <div class="flex items-center gap-1">
                            <template x-for="c in ['#fef3c7', '#dcfce7', '#dbeafe', '#f3e8ff', '#fee2e2']">
                                <button 
                                    @click="note.color = c; updateNote(note)" 
                                    class="w-4 h-4 rounded-full border border-black/5 transition-transform hover:scale-125"
                                    :style="`background-color: ${c}`"
                                    :class="{'ring-2 ring-black/20 ring-offset-1': note.color === c}"
                                ></button>
                            </template>
                        </div>

                        <div class="flex items-center gap-2">
                            <button @click="startRecording(note)" 
                                    class="p-1.5 hover:bg-black/5 rounded-full transition-all duration-300 relative group"
                                    :class="isRecording && recordingNoteId === note.id ? 'text-red-600 bg-red-50' : 'text-black/60 hover:text-indigo-600'"
                                    :disabled="isRecording && recordingNoteId !== note.id"
                                    :title="isRecording && recordingNoteId === note.id ? '{{ __('html.stop_recording') }}' : '{{ __('html.record_audio') }}'">
                                
                                <!-- Icono Micro (normal) -->
                                <svg x-show="!(isRecording && recordingNoteId === note.id)" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-20a3 3 0 013 3v10a3 3 0 01-3 3 3 3 0 01-3-3V7a3 3 0 013-3z" />
                                </svg>
                                
                                <!-- Icono Stop (grabando) -->
                                <div x-show="isRecording && recordingNoteId === note.id" class="flex items-center justify-center">
                                    <div class="w-3 h-3 bg-red-600 rounded-sm animate-pulse"></div>
                                </div>

                                <!-- Tooltip dinámico -->
                                <span x-show="isRecording && recordingNoteId === note.id" class="absolute right-full mr-2 px-2 py-1 bg-red-600 text-white text-[8px] font-black rounded-md uppercase tracking-widest whitespace-nowrap animate-pulse flex items-center gap-1 shadow-lg">
                                    <span class="w-1.5 h-1.5 bg-white rounded-full animate-ping"></span>
                                    {{ __('Recording') }} <span class="ml-1 opacity-80 font-bold" x-text="`${recordingTime}s`"></span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Resizer Handle -->
                <div 
                    @pointerdown="startResize($event, note)" 
                    class="absolute bottom-0 right-0 w-8 h-8 cursor-nwse-resize flex items-end justify-end p-1 z-10"
                    style="touch-action: none;"
                >
                    <div class="w-3 h-3 border-r-2 border-b-2 border-black/20 rounded-br-sm group-hover:border-black/40 transition-colors"></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Global Toggle Button -->
    <button 
        id="quick-notes-toggle"
        x-show="notes.length > 0"
        @mousedown.stop
        @pointerdown="startButtonDrag($event)"
        @click="if(!wasButtonDragged) toggleAll()"
        :title="notes.some(n => !n.is_hidden) ? '{{ __('Hide all notes') }}' : '{{ __('View all notes') }}'"
        class="fixed pointer-events-auto p-4 bg-amber-400 text-amber-900 rounded-full shadow-2xl hover:scale-110 transition-transform active:scale-95 flex items-center gap-2 font-black uppercase tracking-widest text-[10px] z-[9999] select-none border-4 border-white/40 backdrop-blur-sm"
        :style="`right: ${buttonPos.right}px; bottom: ${buttonPos.bottom}px; touch-action: none;`"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
        <span x-text="notes.length"></span> {{ __('Notes') }}
    </button>
</div>

<script>
(function() {
    const initQuickNotes = () => {
        if (typeof Alpine !== 'undefined' && !Alpine.data('sientiaQuickNotes')) {
            Alpine.data('sientiaQuickNotes', () => ({
        notes: [],
        activeNoteId: null,
        isDragging: false,
        isResizing: false,
        dragTarget: null,
        resizeTarget: null,
        isRecording: false,
        recordingNoteId: null,
        mediaRecorder: null,
        audioChunks: [],
        recordingTime: 0,
        recordingInterval: null,
        maxRecordingTime: {{ \App\Models\Setting::get('quick_notes_audio_max_duration', 30) }},
        soundEnabled: localStorage.getItem('notes_sound_enabled') !== '0',
        
        windowWidth: window.innerWidth,
        buttonPos: { right: 16, bottom: 24 },
        isDraggingButton: false,
        wasButtonDragged: false,
        buttonDragOffset: { x: 0, y: 0 },
        
        async init() {
            window.addEventListener('resize', () => {
                this.windowWidth = window.innerWidth;
                this.ensureAllInBounds();
            });
            await this.refreshNotes();
            
            // On initial load, we DO NOT force adaptNotesToMobile if we want to respect hidden state
            // but we need to ensure they are at least in bounds.
            
            this.$watch('notes', (val) => {
                const anyVisible = val.some(n => !n.is_hidden);
                window.__quickNotesAnyVisible = anyVisible;
                window.dispatchEvent(new CustomEvent('quicknote-state-changed', { detail: { anyVisible } }));
            });
        },

        getNoteStyle(note, index) {
            const isActive = this.activeNoteId === note.id;
            const zIndex = (isActive ? 9000 : 8888) + index;
            
            return `left: ${note.position_x}px; top: ${note.position_y}px; width: ${note.width}px; height: ${note.is_minimized ? '40px' : note.height + 'px'}; z-index: ${zIndex};`;
        },

        ensureAllInBounds() {
            if (!this.notes) return;
            const isMobile = window.innerWidth < 768;
            
            this.notes.forEach(note => {
                // CRÍTICO: No tocamos la nota si está oculta.
                if (note.is_hidden) return;

                const maxX = window.innerWidth - (isMobile ? 40 : 100);
                const maxY = window.innerHeight - (note.is_minimized ? 50 : 100);
                
                if (note.position_x > maxX) note.position_x = Math.max(0, maxX);
                if (note.position_y > maxY) note.position_y = Math.max(0, maxY);
                
                if (note.width > window.innerWidth) {
                    note.width = window.innerWidth - 20;
                    note.position_x = 10;
                }
            });
        },

        adaptNotesToMobile() {
            // Esta función ahora solo se usa para RE-UBICAR notas que estarían perdidas
            // cuando se pulsa el botón de mostrar.
            let visibleIndex = 0;
            this.notes.forEach((note) => {
                if (note.is_hidden) return;
                
                const isOffScreen = note.position_x > window.innerWidth - 50 || 
                                   note.position_y > window.innerHeight - 50 ||
                                   note.width > window.innerWidth - 20;

                if (isOffScreen || window.innerWidth < 768) {
                    // En móvil o si está fuera, forzamos posición limpia
                    note.position_x = 10 + (visibleIndex * 5);
                    note.position_y = 80 + (visibleIndex * 40);
                    if (window.innerWidth < 768) {
                        note.width = Math.min(window.innerWidth - 20, 350);
                    }
                }
                visibleIndex++;
            });
            this.ensureAllInBounds();
        },

        renderMarkdown(content) {
            if (!content) return '';
            try {
                return marked.parse(content, { breaks: true, gfm: true });
            } catch (e) {
                return content;
            }
        },

        processAttachments(attachments) {
            if (!attachments) return [];
            return attachments.map(att => ({
                ...att,
                transcribing: false,
                transcription: att.transcription || null
            }));
        },

        async refreshNotes() {
            try {
                const response = await fetch('/quick-notes');
                const data = await response.json();
                this.notes = data.map(n => {
                    n.attachments = this.processAttachments(n.attachments);
                    n.is_preview = true;
                    // Ensure is_hidden is a boolean, even if it comes as 0/1 from DB
                    n.is_hidden = !!n.is_hidden;
                    return n;
                });
                const anyVisible = this.notes.some(n => !n.is_hidden);
                window.__quickNotesAnyVisible = anyVisible;
                window.dispatchEvent(new CustomEvent('quicknote-state-changed', { detail: { anyVisible } }));
            } catch (e) {
                console.error('Error fetching notes:', e);
            }
        },

        sendToAi(note) {
            window.dispatchEvent(new CustomEvent('ai:inject-note', { detail: { content: note.content } }));
        },

        async createNote() {
            try {
                const response = await fetch('/quick-notes', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        position_x: Math.max(20, (window.innerWidth / 2) - 150 + (this.notes.length * 20 % 100)),
                        position_y: Math.max(20, (window.innerHeight / 2) - 150 + (this.notes.length * 20 % 100)),
                        width: 300,
                        height: 300,
                        color: '#fef3c7'
                    })
                });
                const newNote = await response.json();
                newNote.attachments = this.processAttachments(newNote.attachments);
                newNote.is_hidden = false;
                newNote.is_preview = false; // Start new notes in edit mode
                this.notes.push(newNote);
                this.focusNote(newNote.id);
                window.__quickNotesAnyVisible = true;
                window.dispatchEvent(new CustomEvent('quicknote-state-changed', { detail: { anyVisible: true } }));
            } catch (e) {
                console.error('Error creating note:', e);
            }
        },

        async updateNote(note) {
            try {
                await fetch(`/quick-notes/${note.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(note)
                });
            } catch (e) {
                console.error('Error updating note:', e);
            }
        },

        async deleteNote(note) {
            const isDark = document.documentElement.classList.contains('dark');
            const result = await Swal.fire({
                title: '<span class="text-xs font-black uppercase tracking-widest text-red-600">{{ __('Delete Note?') }}</span>',
                text: "{{ __("This action cannot be undone") }}.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: isDark ? '#1e293b' : '#94a3b8',
                confirmButtonText: '{{ __('Yes, delete') }}',
                cancelButtonText: '{{ __("Cancel") }}',
                background: isDark ? '#0f172a' : '#ffffff',
                color: isDark ? '#f1f5f9' : '#1e293b',
                customClass: { popup: 'rounded-[2rem] border-none shadow-2xl' }
            });

            if (!result.isConfirmed) return;
            
            try {
                await fetch(`/quick-notes/${note.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                this.notes = this.notes.filter(n => n.id !== note.id);
            } catch (e) {
                console.error('Error deleting note:', e);
            }
        },

        hideNote(note) {
            const target = this.notes.find(n => n.id === note.id) || note;
            target.is_hidden = true;
            this.updateNote(target);
            this.notes = [...this.notes]; // Force reactivity
            const anyVisible = this.notes.some(n => !n.is_hidden);
            window.__quickNotesAnyVisible = anyVisible;
            window.dispatchEvent(new CustomEvent('quicknote-state-changed', { 
                detail: { anyVisible } 
            }));
        },

        showAll() {
            this.toggleAll(false);
        },

        toggleAll(forceState = null) {
            if (!this.notes || this.notes.length === 0) return;

            const hasAnyVisible = this.notes.some(n => !n.is_hidden);
            // El estado del botón manda: si está activado (hide === true o hay notas visibles),
            // TODAS pasan a ocultas (true). Si está desactivado (hide === false o todas ocultas),
            // TODAS pasan a visibles (false).
            const newState = typeof forceState === 'boolean' ? forceState : hasAnyVisible;
            
            this.notes.forEach(n => {
                n.is_hidden = newState;
            });
            this.notes = [...this.notes];

            // Si las estamos mostrando, forzamos que aparezcan dentro de la pantalla
            if (!newState) {
                this.adaptNotesToMobile();
            }
            
            // Dispatch event for other components (like AI Assistant)
            window.__quickNotesAnyVisible = !newState;
            window.dispatchEvent(new CustomEvent('quicknote-state-changed', { detail: { anyVisible: !newState } }));
            
            // Persist to server
            fetch('{{ route('quick-notes.bulk-update') }}', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    ids: this.notes.map(n => n.id),
                    is_hidden: newState
                })
            }).catch(e => console.error('Error in bulk update:', e));
        },

        focusNote(id) {
            this.activeNoteId = id;
        },

        startDrag(e, note) {
            if (e.target.closest('button') || e.target.closest('textarea') || e.target.closest('audio')) return;
            this.isDragging = true;
            this.dragTarget = note;
            this.focusNote(note.id);
            this.dragOffset = {
                x: e.clientX - note.position_x,
                y: e.clientY - note.position_y
            };
            if (e.target.setPointerCapture) e.target.setPointerCapture(e.pointerId);
        },

        startResize(e, note) {
            e.stopPropagation();
            this.isResizing = true;
            this.resizeTarget = note;
            this.initialSize = {
                width: note.width,
                height: note.height,
                x: e.clientX,
                y: e.clientY
            };
            if (e.target.setPointerCapture) e.target.setPointerCapture(e.pointerId);
        },

        startButtonDrag(e) {
            this.isDraggingButton = true;
            this.wasButtonDragged = false;
            this.buttonDragOffset = {
                x: window.innerWidth - e.clientX - this.buttonPos.right,
                y: window.innerHeight - e.clientY - this.buttonPos.bottom
            };
            if (e.target.setPointerCapture) e.target.setPointerCapture(e.pointerId);
        },

        handleMouseMove(e) {
            // Notes Dragging
            if (this.isDragging && this.dragTarget) {
                this.dragTarget.position_x = Math.round(e.clientX - this.dragOffset.x);
                this.dragTarget.position_y = Math.round(e.clientY - this.dragOffset.y);
                
                // Keep inside screen
                this.dragTarget.position_x = Math.max(0, Math.min(this.dragTarget.position_x, window.innerWidth - this.dragTarget.width));
                this.dragTarget.position_y = Math.max(0, Math.min(this.dragTarget.position_y, window.innerHeight - (this.dragTarget.is_minimized ? 40 : this.dragTarget.height)));
            }

            // Notes Resizing
            if (this.isResizing && this.resizeTarget) {
                const deltaX = e.clientX - this.initialSize.x;
                const deltaY = e.clientY - this.initialSize.y;
                
                this.resizeTarget.width = Math.max(250, Math.min(this.initialSize.width + deltaX, window.innerWidth - this.resizeTarget.position_x - 20));
                this.resizeTarget.height = Math.max(150, Math.min(this.initialSize.height + deltaY, window.innerHeight - this.resizeTarget.position_y - 20));
            }

            // Floating Button Dragging
            if (this.isDraggingButton) {
                const newRight = window.innerWidth - e.clientX - this.buttonDragOffset.x;
                const newBottom = window.innerHeight - e.clientY - this.buttonDragOffset.y;
                
                if (Math.abs(newRight - this.buttonPos.right) > 5 || Math.abs(newBottom - this.buttonPos.bottom) > 5) {
                    this.wasButtonDragged = true;
                }

                this.buttonPos.right = Math.max(10, Math.min(newRight, window.innerWidth - 60));
                this.buttonPos.bottom = Math.max(10, Math.min(newBottom, window.innerHeight - 60));
            }
        },

        stopAllDragging() {
            if (this.isDragging || this.isResizing) {
                if (this.dragTarget) this.updateNote(this.dragTarget);
                if (this.resizeTarget) this.updateNote(this.resizeTarget);
            }
            this.isDragging = false;
            this.isResizing = false;
            this.dragTarget = null;
            this.resizeTarget = null;
            
            this.isDraggingButton = false;
            setTimeout(() => {
                this.wasButtonDragged = false;
            }, 50);
        },

        toggleMinimize(note) {
            note.is_minimized = !note.is_minimized;
            this.updateNote(note);
        },


        closeAll() {
            this.activeNoteId = null;
        },

        hideAll() {
            const anyVisible = this.notes.some(n => !n.is_hidden);
            if (anyVisible) {
                this.toggleAll(true);
            }
        },

        handleWindowBlur(e) {
            // Check if there are any visible notes
            const anyVisible = this.notes.some(n => !n.is_hidden);
            if (!anyVisible) return;

            // Use composedPath() to be sure we find the triggers even if DOM changes
            const path = e.composedPath();
            const isClickInsideExcluded = path.some(el => {
                if (!el || !el.classList) return false;
                return el.classList.contains('quick-notes-trigger') || 
                       el.id === 'quick-notes-toggle' || 
                       el.classList.contains('ai-assistant-container') ||
                       el.id === 'ai-assistant-button' ||
                       el.classList.contains('swal2-container') ||
                       (el.classList.contains('absolute') && el.style.zIndex >= 8888);
            });

            if (isClickInsideExcluded) return;

            // Auto-hide all notes
            this.hideAll();
        },

        async handlePaste(e, note) {
            const items = (e.clipboardData || e.originalEvent.clipboardData).items;
            for (let index in items) {
                const item = items[index];
                if (item.kind === 'file') {
                    const blob = item.getAsFile();
                    if (!blob) continue;
                    
                    const formData = new FormData();
                    formData.append('file', blob);
                    
                    try {
                        const response = await fetch(`/quick-notes/${note.id}/attachment`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: formData
                        });
                        const updatedNote = await response.json();
                        const processed = this.processAttachments(updatedNote.attachments);
                        
                        const nIdx = this.notes.findIndex(n => n.id === note.id);
                        if (nIdx !== -1) {
                            this.notes[nIdx].attachments = processed;
                            this.notes = [...this.notes];
                        }
                    } catch (e) {
                        console.error('Error uploading paste:', e);
                    }
                }
            }
        },

        async startRecording(note) {
            if (this.isRecording) {
                this.stopRecording(note);
                return;
            }

            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                
                // Detect supported mime type for mobile compatibility (iOS/Android)
                const mimeType = ['audio/webm', 'audio/mp4', 'audio/ogg', 'audio/wav']
                    .find(type => MediaRecorder.isTypeSupported(type)) || '';
                
                this.mediaRecorder = new MediaRecorder(stream, mimeType ? { mimeType } : {});
                this.audioChunks = [];
                this.recordingNoteId = note.id;
                this.recordingTime = this.maxRecordingTime;

                // Timer interval
                this.recordingInterval = setInterval(() => {
                    this.recordingTime--;
                    if (this.recordingTime <= 0) {
                        this.stopRecording(note);
                    }
                }, 1000);

                this.mediaRecorder.ondataavailable = (event) => {
                    this.audioChunks.push(event.data);
                };

                this.mediaRecorder.onstop = async () => {
                    console.log("QuickNotes: Grabación detenida. Chunks:", this.audioChunks.length);
                    const finalMimeType = this.mediaRecorder.mimeType || 'audio/webm';
                    console.log("QuickNotes: MIME Type detectado:", finalMimeType);
                    
                    const extension = finalMimeType.includes('mp4') ? 'm4a' : 
                                     (finalMimeType.includes('webm') ? 'webm' : 
                                     (finalMimeType.includes('ogg') ? 'ogg' : 'wav'));
                    
                    try {
                        const audioBlob = new Blob(this.audioChunks, { type: finalMimeType });
                        const audioFile = new File([audioBlob], `note_recording.${extension}`, { type: finalMimeType });
                        console.log("QuickNotes: Archivo creado:", audioFile.name, audioFile.size, "bytes");
                        
                        const formData = new FormData();
                        formData.append('file', audioFile);
                        
                        const response = await fetch(`/quick-notes/${note.id}/attachment`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: formData
                        });
                        
                        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                        
                        const updatedNote = await response.json();
                        const processed = this.processAttachments(updatedNote.attachments);
                        
                        const index = this.notes.findIndex(n => n.id === note.id);
                        if (index !== -1) {
                            this.notes[index].attachments = processed;
                            this.notes = [...this.notes];
                        }
                        console.log("QuickNotes: Subida completada.");
                    } catch (e) {
                        console.error('QuickNotes: Error en subida de grabación:', e);
                    } finally {
                        this.recordingNoteId = null;
                        if (stream) {
                            stream.getTracks().forEach(track => track.stop());
                        }
                    }
                };

                this.mediaRecorder.start(1000);
                this.isRecording = true;
            } catch (err) {
                console.error('Error recording:', err);
            }
        },

        stopRecording(note) {
            if (this.mediaRecorder && this.isRecording) {
                this.mediaRecorder.stop();
                this.isRecording = false;
                if (this.recordingInterval) {
                    clearInterval(this.recordingInterval);
                    this.recordingInterval = null;
                }
            }
        },

        async transcribe(note, att) {
            const isDark = document.documentElement.classList.contains('dark');
            
            if (!att.id) {
                Swal.fire({
                    icon: 'info',
                    title: '<span class="text-xs font-black uppercase tracking-widest text-indigo-600">{{ __('Update Required') }}</span>',
                    text: '{{ __('This audio needs synchronization. Please refresh the page (F5) and try again.') }}',
                    background: isDark ? '#0f172a' : '#ffffff',
                    color: isDark ? '#f1f5f9' : '#1e293b',
                    customClass: { popup: 'rounded-[2rem]' }
                });
                return;
            }

            if (att.transcribing) return;
            att.transcribing = true;

            // Feedback inmediato
            const toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: isDark ? '#0f172a' : '#ffffff',
                color: isDark ? '#f1f5f9' : '#1e293b',
            });
            toast.fire({
                icon: 'info',
                title: '{{ __('Ax.ia is listening to your audio...') }}'
            });
            
            try {
                const url = window.location.origin + `/quick-notes/${note.id}/attachment/${att.id}/transcribe`;
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                if (!response.ok) {
                    const errorData = await response.json();
                    throw new Error(errorData.message || '{{ __('Server error') }}');
                }

                const data = await response.json();
                
                // Play notification sound if enabled
                if (this.soundEnabled && this.notificationSound) {
                    this.notificationSound.play().catch(e => console.log("Sound play prevented"));
                }

                if (data.transcription) {
                    att.transcription = data.transcription;
                    
                    const result = await Swal.fire({
                        title: '<span class="text-xs font-black uppercase tracking-widest text-indigo-600">{{ __('Transcription Ready') }}</span>',
                        html: `<div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-2xl text-left italic text-sm text-gray-700 dark:text-gray-300 border border-indigo-100 dark:border-indigo-800/30">${data.transcription}</div><p class="mt-4 text-[10px] font-black text-gray-500 text-center uppercase tracking-widest">{{ __('What would you like to do?') }}</p>`,
                        icon: 'success',
                        showCancelButton: true,
                        showDenyButton: true,
                        confirmButtonText: '{{ __('Add and Keep') }}',
                        denyButtonText: '{{ __('Add and DELETE AUDIO') }}',
                        cancelButtonText: '{{ __('Close') }}',
                        confirmButtonColor: '#4f46e5',
                        denyButtonColor: '#ef4444',
                        background: isDark ? '#0f172a' : '#ffffff',
                        color: isDark ? '#f1f5f9' : '#1e293b',
                        customClass: { popup: 'rounded-[2.5rem]' }
                    });

                    if (result.isConfirmed || result.isDenied) {
                        note.content = (note.content || '') + '\n\n[{{ __('Transcription') }}]: ' + data.transcription;
                        await this.updateNote(note);
                        
                        if (result.isDenied) {
                            // Borrar audio directamente si se eligió esa opción
                            this.performDeleteAttachment(note, att);
                        }
                    }
                } else {
                    Swal.fire({ icon: 'error', title: '{{ __('Error') }}', text: '{{ __('Could not retrieve transcription.') }}', background: isDark ? '#0f172a' : '#ffffff' });
                }
            } catch (e) {
                console.error('Transcription error:', e);
                Swal.fire({ 
                    icon: 'error', 
                    title: '{{ __('Transcription Failed') }}', 
                    text: e.message || '{{ __('Connection error') }}',
                    background: isDark ? '#0f172a' : '#ffffff',
                    color: isDark ? '#f1f5f9' : '#1e293b'
                });
            } finally {
                att.transcribing = false;
            }
        },

        async removeAttachment(note, att) {
            const isDark = document.documentElement.classList.contains('dark');
            const result = await Swal.fire({
                title: '<span class="text-xs font-black uppercase tracking-widest text-red-600">{{ __('Delete Audio?') }}</span>',
                text: "{{ __('Are you sure you want to delete this audio file?') }}",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: isDark ? '#1e293b' : '#94a3b8',
                confirmButtonText: '{{ __('Yes, delete') }}',
                cancelButtonText: '{{ __("Cancel") }}',
                background: isDark ? '#0f172a' : '#ffffff',
                color: isDark ? '#f1f5f9' : '#1e293b',
                customClass: { popup: 'rounded-[2rem]' }
            });

            if (!result.isConfirmed) return;
            this.performDeleteAttachment(note, att);
        },

        async performDeleteAttachment(note, att) {
            try {
                await fetch(`/quick-notes/${note.id}/attachment/${att.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                
                // Force reactivity
                const idx = this.notes.findIndex(n => n.id === note.id);
                if (idx !== -1) {
                    this.notes[idx].attachments = this.notes[idx].attachments.filter(a => a.id !== att.id);
                    this.notes = [...this.notes];
                }
            } catch (e) {
                console.error('Error removing attachment:', e);
            }
        }
    }));
        }
    };

    if (window.Alpine && window.Alpine.data) {
        initQuickNotes();
    } else {
        document.addEventListener('alpine:init', initQuickNotes);
    }
})();
</script>
