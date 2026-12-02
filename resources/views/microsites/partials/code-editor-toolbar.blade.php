@php
    $editorType = $type; // 'css' or 'html'
    $isHtml = $editorType === 'html';
    $badgeClass = $isHtml
        ? 'bg-orange-500/20 text-orange-300 border-orange-500/30'
        : 'bg-sky-500/20 text-sky-300 border-sky-500/30';
    $badgeLabel = $isHtml ? 'HTML' : 'CSS';
@endphp

<div class="cm-editor-toolbar flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-[#121215] border-b border-zinc-800 text-zinc-300 select-none"
     data-editor-toolbar="{{ $editorType }}">

    {{-- Izquierda: Etiqueta + Buscador + Anterior/Siguiente --}}
    <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[240px]">
        <span class="px-2 py-0.5 rounded-md border text-[10px] font-black uppercase tracking-wider {{ $badgeClass }}">
            {{ $badgeLabel }}
        </span>

        <div class="flex items-center gap-1 bg-[#1e1e24] border border-zinc-700/80 focus-within:border-pink-500 rounded-lg px-2 py-1 flex-1 max-w-sm min-w-[180px] transition-colors">
            <svg class="w-3.5 h-3.5 text-zinc-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text"
                   id="cm-search-input-{{ $editorType }}"
                   data-cm-search="{{ $editorType }}"
                   placeholder="Buscar en {{ $badgeLabel }} (Ctrl+F)..."
                   autocomplete="off"
                   class="flex-1 min-w-0 bg-transparent border-none text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:ring-0 px-1 py-0">

            <span id="cm-search-count-{{ $editorType }}"
                  class="text-[11px] font-mono text-zinc-400 px-1 shrink-0 whitespace-nowrap"></span>

            <button type="button"
                    id="cm-search-case-{{ $editorType }}"
                    onclick="toggleCodeMirrorCase('{{ $editorType }}')"
                    title="Distinguir mayúsculas y minúsculas"
                    class="px-1.5 py-0.5 rounded text-[10px] font-black text-zinc-400 hover:text-white hover:bg-zinc-700/70 transition-colors cursor-pointer shrink-0">
                Aa
            </button>

            <button type="button"
                    onclick="findCodeMirrorMatch('{{ $editorType }}', -1)"
                    title="Coincidencia anterior (Shift+Enter)"
                    class="p-1 rounded text-zinc-400 hover:text-white hover:bg-zinc-700/70 transition-colors cursor-pointer shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>
                </svg>
            </button>

            <button type="button"
                    onclick="findCodeMirrorMatch('{{ $editorType }}', 1)"
                    title="Siguiente coincidencia (Enter)"
                    class="p-1 rounded text-zinc-400 hover:text-white hover:bg-zinc-700/70 transition-colors cursor-pointer shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <button type="button"
                    id="cm-search-clear-{{ $editorType }}"
                    onclick="clearCodeMirrorSearch('{{ $editorType }}')"
                    title="Limpiar búsqueda"
                    style="display: none;"
                    class="p-1 rounded text-zinc-400 hover:text-rose-400 hover:bg-zinc-700/70 transition-colors cursor-pointer shrink-0">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Derecha: Línea/Columna + Auto-indentar + Copiar + Pantalla completa --}}
    <div class="flex items-center gap-1.5 flex-wrap">
        <span id="cm-cursor-pos-{{ $editorType }}"
              class="hidden sm:inline-block text-[11px] font-mono text-zinc-500 px-1.5">
            Ln 1, Col 1
        </span>

        <button type="button"
                onclick="formatCodeMirrorEditor('{{ $editorType }}')"
                class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-bold text-zinc-300 hover:text-white hover:bg-zinc-800 rounded-lg transition-colors cursor-pointer"
                title="Auto-indentar código {{ $badgeLabel }}">
            <svg class="w-3.5 h-3.5 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/>
            </svg>
            <span class="hidden md:inline">Auto-indentar</span>
        </button>

        <button type="button"
                id="cm-copy-btn-{{ $editorType }}"
                onclick="copyCodeMirrorContent('{{ $editorType }}')"
                class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-bold text-zinc-300 hover:text-white hover:bg-zinc-800 rounded-lg transition-colors cursor-pointer"
                title="Copiar todo el código {{ $badgeLabel }}">
            <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <span class="hidden md:inline" data-copy-label>Copiar</span>
        </button>

        <button type="button"
                id="cm-fs-btn-{{ $editorType }}"
                onclick="toggleCodeMirrorFullscreen('{{ $editorType }}')"
                class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-white bg-zinc-800 hover:bg-pink-600 border border-zinc-700 hover:border-pink-500 rounded-lg transition-all cursor-pointer"
                title="Pantalla completa (F11 / Esc)">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
            </svg>
            <span data-fs-label>Pantalla completa</span>
        </button>
    </div>
</div>
