{{-- CodeMirror 5: Editor de código profesional, ligero y ampliado para HTML y CSS --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/theme/dracula.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/dialog/dialog.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/fold/foldgutter.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/hint/show-hint.min.css">

<style>
    .cm-editor-shell {
        display: flex;
        flex-direction: column;
        border-radius: 0.75rem;
        overflow: hidden;
        border: 1px solid #374151;
        background-color: #18181b;
        box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.25);
    }
    .cm-editor-shell.is-fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100dvh !important;
        max-width: none !important;
        max-height: none !important;
        margin: 0 !important;
        border-radius: 0 !important;
        border: none !important;
        z-index: 999999 !important;
        box-shadow: none !important;
    }
    .cm-editor-shell .CodeMirror {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
        font-size: 13px !important;
        line-height: 1.6 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        border: none !important;
        resize: vertical;
        width: 100% !important;
    }
    .cm-css-wrapper .CodeMirror {
        height: 240px !important;
        min-height: 160px;
    }
    .cm-html-wrapper .CodeMirror {
        height: 580px !important;
        min-height: 350px;
    }
    /* En pantalla completa la altura SIEMPRE ocupa todo el espacio restante */
    .cm-editor-shell.is-fullscreen .CodeMirror {
        flex: 1 1 auto !important;
        height: 100% !important;
        min-height: 0 !important;
        resize: none !important;
        font-size: 14px !important;
    }
    .cm-s-dracula.CodeMirror {
        background-color: #18181b !important;
        color: #f3f4f6 !important;
    }
    .cm-s-dracula .CodeMirror-gutters {
        background-color: #121215 !important;
        border-right: 1px solid #27272a !important;
        padding-right: 4px !important;
    }
    .cm-s-dracula .CodeMirror-linenumber {
        color: #71717a !important;
        font-size: 11px !important;
    }
    .cm-s-dracula .CodeMirror-activeline-background {
        background: rgba(236, 72, 153, 0.08) !important;
    }
    .CodeMirror-cursor {
        border-left: 2px solid #ec4899 !important;
    }
    .CodeMirror-focused .CodeMirror-selected {
        background: rgba(236, 72, 153, 0.28) !important;
    }
    .CodeMirror-matchingbracket {
        text-decoration: underline !important;
        color: #ec4899 !important;
        font-weight: bold !important;
    }
    .cm-matchhighlight {
        background-color: rgba(236, 72, 153, 0.22) !important;
        border-bottom: 1px dashed #ec4899 !important;
    }
    .cm-toolbar-match {
        background-color: rgba(250, 204, 21, 0.25) !important;
        border-bottom: 1px solid rgba(250, 204, 21, 0.7) !important;
        border-radius: 2px;
    }
    .cm-toolbar-match-active {
        background-color: rgba(236, 72, 153, 0.55) !important;
        color: #ffffff !important;
        outline: 1px solid #f472b6 !important;
        border-radius: 2px;
    }
    .CodeMirror-dialog {
        background-color: #27272a !important;
        color: #f3f4f6 !important;
        border-bottom: 1px solid #3f3f46 !important;
        padding: 6px 12px !important;
        font-size: 12px !important;
    }
    .CodeMirror-dialog input {
        background-color: #18181b !important;
        color: #f3f4f6 !important;
        border: 1px solid #52525b !important;
        border-radius: 6px !important;
        padding: 3px 8px !important;
        outline: none !important;
    }
    .CodeMirror-foldmarker {
        color: #ec4899 !important;
        text-shadow: none !important;
        cursor: pointer;
    }
    .CodeMirror-foldgutter {
        width: 14px;
    }
    .CodeMirror-foldgutter-open,
    .CodeMirror-foldgutter-folded {
        cursor: pointer;
        color: #71717a;
        line-height: 1;
    }
    .CodeMirror-foldgutter-open:after {
        content: "▾";
    }
    .CodeMirror-foldgutter-folded:after {
        content: "▸";
        color: #ec4899;
    }
    .CodeMirror-hints {
        position: absolute;
        z-index: 1000005 !important;
        overflow: hidden;
        list-style: none;
        margin: 0;
        padding: 4px;
        border-radius: 0.75rem !important;
        border: 1px solid #3f3f46 !important;
        background: #18181b !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        font-size: 12px !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.6), 0 8px 10px -6px rgba(0, 0, 0, 0.6) !important;
        max-height: 20em;
        overflow-y: auto;
    }
    .CodeMirror-hint {
        margin: 0;
        padding: 4px 8px;
        border-radius: 0.375rem;
        white-space: pre;
        color: #d1d5db;
        cursor: pointer;
    }
    li.CodeMirror-hint-active {
        background: #ec4899 !important;
        color: #ffffff !important;
    }
</style>

{{-- Core & Modes --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/mode/htmlmixed/htmlmixed.min.js"></script>

{{-- Addons: Edición, etiquetas y corchetes --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/edit/closetag.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/edit/closebrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/edit/matchbrackets.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/selection/active-line.min.js"></script>

{{-- Addons: Búsqueda, Reemplazo y Resaltado de coincidencias --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/dialog/dialog.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/search/searchcursor.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/search/search.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/search/match-highlighter.min.js"></script>

{{-- Addons: Comentar (Ctrl+/) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/comment/comment.min.js"></script>

{{-- Addons: Plegado de código (Folding) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/fold/foldcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/fold/foldgutter.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/fold/brace-fold.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/fold/xml-fold.min.js"></script>

{{-- Addons: Autocompletado (Ctrl+Espacio) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/hint/show-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/hint/xml-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/hint/html-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/hint/css-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/addon/hint/anyword-hint.min.js"></script>

<script>
    (function () {
        const searchState = {
            css: { query: '', caseSensitive: false, matches: [], activeIndex: -1, marks: [], activeMark: null },
            html: { query: '', caseSensitive: false, matches: [], activeIndex: -1, marks: [], activeMark: null },
        };

        const fullscreenState = {
            activeType: null,
            placeholder: null,
        };

        function getEditor(type) {
            return type === 'css' ? window.cssCodeMirrorEditor : window.htmlCodeMirrorEditor;
        }

        function getShell(type) {
            return document.getElementById(`cm-shell-${type}`);
        }

        function clearMarks(type) {
            const st = searchState[type];
            st.marks.forEach(m => m.clear());
            st.marks = [];
            if (st.activeMark) {
                st.activeMark.clear();
                st.activeMark = null;
            }
        }

        function updateCounterUI(type) {
            const st = searchState[type];
            const countEl = document.getElementById(`cm-search-count-${type}`);
            const clearEl = document.getElementById(`cm-search-clear-${type}`);
            if (clearEl) {
                clearEl.style.display = st.query ? 'inline-flex' : 'none';
            }
            if (!countEl) return;
            if (!st.query) {
                countEl.textContent = '';
                countEl.className = 'text-[11px] font-mono text-zinc-400 px-1 shrink-0 whitespace-nowrap';
                return;
            }
            if (st.matches.length === 0) {
                countEl.textContent = '0/0';
                countEl.className = 'text-[11px] font-mono font-bold text-rose-400 px-1 shrink-0 whitespace-nowrap';
            } else {
                countEl.textContent = `${st.activeIndex + 1}/${st.matches.length}`;
                countEl.className = 'text-[11px] font-mono font-bold text-pink-400 px-1 shrink-0 whitespace-nowrap';
            }
        }

        function performSearch(type, jumpToFirst = true) {
            const cm = getEditor(type);
            if (!cm) return;
            const st = searchState[type];
            const input = document.getElementById(`cm-search-input-${type}`);
            st.query = input ? input.value : '';

            clearMarks(type);
            st.matches = [];

            if (!st.query) {
                st.activeIndex = -1;
                updateCounterUI(type);
                return;
            }

            const cursor = cm.getSearchCursor(st.query, { line: 0, ch: 0 }, { caseFold: !st.caseSensitive });
            let safety = 0;
            while (cursor.findNext() && safety < 2500) {
                const from = cursor.from();
                const to = cursor.to();
                st.matches.push({ from, to });
                st.marks.push(cm.markText(from, to, { className: 'cm-toolbar-match' }));
                safety++;
            }

            if (st.matches.length === 0) {
                st.activeIndex = -1;
                updateCounterUI(type);
                return;
            }

            if (jumpToFirst) {
                const curPos = cm.getCursor();
                let startIdx = st.matches.findIndex(m =>
                    m.from.line > curPos.line || (m.from.line === curPos.line && m.from.ch >= curPos.ch)
                );
                if (startIdx === -1) startIdx = 0;
                highlightActiveMatch(type, startIdx, false);
            } else {
                st.activeIndex = Math.min(Math.max(st.activeIndex, 0), st.matches.length - 1);
                highlightActiveMatch(type, st.activeIndex, false);
            }
        }

        function highlightActiveMatch(type, index, focusEditor = true) {
            const cm = getEditor(type);
            const st = searchState[type];
            if (!cm || st.matches.length === 0) return;

            st.activeIndex = ((index % st.matches.length) + st.matches.length) % st.matches.length;
            const match = st.matches[st.activeIndex];

            if (st.activeMark) {
                st.activeMark.clear();
                st.activeMark = null;
            }
            st.activeMark = cm.markText(match.from, match.to, { className: 'cm-toolbar-match-active' });

            cm.setSelection(match.from, match.to);
            cm.scrollIntoView({ from: match.from, to: match.to }, 100);
            if (focusEditor) {
                cm.focus();
            }
            updateCounterUI(type);
        }

        window.findCodeMirrorMatch = function (type, delta = 1) {
            const st = searchState[type];
            const input = document.getElementById(`cm-search-input-${type}`);
            const currentQuery = input ? input.value : '';
            if (!currentQuery) {
                if (input) input.focus();
                return;
            }
            if (currentQuery !== st.query || st.matches.length === 0) {
                performSearch(type, false);
            }
            if (st.matches.length === 0) return;
            const nextIdx = st.activeIndex === -1 ? (delta > 0 ? 0 : st.matches.length - 1) : st.activeIndex + delta;
            highlightActiveMatch(type, nextIdx, false);
        };

        window.toggleCodeMirrorCase = function (type) {
            const st = searchState[type];
            st.caseSensitive = !st.caseSensitive;
            const btn = document.getElementById(`cm-search-case-${type}`);
            if (btn) {
                btn.className = st.caseSensitive
                    ? 'px-1.5 py-0.5 rounded text-[10px] font-black bg-pink-600/30 text-pink-300 border border-pink-500/40 cursor-pointer shrink-0'
                    : 'px-1.5 py-0.5 rounded text-[10px] font-black text-zinc-400 hover:text-white hover:bg-zinc-700/70 transition-colors cursor-pointer shrink-0';
            }
            performSearch(type, true);
        };

        window.clearCodeMirrorSearch = function (type) {
            const input = document.getElementById(`cm-search-input-${type}`);
            if (input) input.value = '';
            performSearch(type, false);
            const cm = getEditor(type);
            if (cm) cm.focus();
        };

        window.focusCodeMirrorSearch = function (type) {
            const cm = getEditor(type);
            const input = document.getElementById(`cm-search-input-${type}`);
            if (!input) return;
            if (cm) {
                const selected = cm.getSelection();
                if (selected && !selected.includes('\n') && selected.length <= 80) {
                    input.value = selected;
                    performSearch(type, true);
                }
            }
            input.focus();
            input.select();
        };

        window.copyCodeMirrorContent = async function (type) {
            const cm = getEditor(type);
            if (!cm) return;
            const text = cm.getValue();
            try {
                await navigator.clipboard.writeText(text);
                const btn = document.getElementById(`cm-copy-btn-${type}`);
                const label = btn ? btn.querySelector('[data-copy-label]') : null;
                if (label) {
                    const prev = label.textContent;
                    label.textContent = '¡Copiado!';
                    setTimeout(() => { label.textContent = prev; }, 1600);
                }
            } catch (e) {}
        };

        function updateFullscreenButtonUI(type, isFull) {
            const btn = document.getElementById(`cm-fs-btn-${type}`);
            if (!btn) return;
            const label = btn.querySelector('[data-fs-label]');
            if (label) {
                label.textContent = isFull ? 'Salir (Esc)' : 'Pantalla completa';
            }
            if (isFull) {
                btn.classList.add('bg-pink-600', 'border-pink-500');
                btn.classList.remove('bg-zinc-800', 'border-zinc-700');
            } else {
                btn.classList.remove('bg-pink-600', 'border-pink-500');
                btn.classList.add('bg-zinc-800', 'border-zinc-700');
            }
        }

        function exitActiveFullscreen() {
            const type = fullscreenState.activeType;
            if (!type) return;
            const shell = getShell(type);
            const cm = getEditor(type);

            if (shell) {
                shell.classList.remove('is-fullscreen');
                if (fullscreenState.placeholder && fullscreenState.placeholder.parentNode) {
                    fullscreenState.placeholder.parentNode.insertBefore(shell, fullscreenState.placeholder);
                    fullscreenState.placeholder.parentNode.removeChild(fullscreenState.placeholder);
                }
            }

            fullscreenState.activeType = null;
            fullscreenState.placeholder = null;
            document.body.classList.remove('overflow-hidden');
            updateFullscreenButtonUI(type, false);

            if (cm) {
                setTimeout(() => {
                    cm.refresh();
                    cm.focus();
                }, 30);
            }
        }

        // Alternar pantalla completa (portal real en document.body con la barra de búsqueda integrada)
        window.toggleCodeMirrorFullscreen = function (type) {
            if (fullscreenState.activeType === type) {
                exitActiveFullscreen();
                return;
            }
            if (fullscreenState.activeType && fullscreenState.activeType !== type) {
                exitActiveFullscreen();
            }

            const shell = getShell(type);
            const cm = getEditor(type);
            if (!shell || !cm) return;

            const placeholder = document.createElement('div');
            placeholder.style.display = 'none';
            shell.parentNode.insertBefore(placeholder, shell);

            fullscreenState.activeType = type;
            fullscreenState.placeholder = placeholder;

            document.body.appendChild(shell);
            shell.classList.add('is-fullscreen');
            document.body.classList.add('overflow-hidden');
            updateFullscreenButtonUI(type, true);

            setTimeout(() => {
                cm.refresh();
                cm.focus();
            }, 30);
        };

        // Auto-indentar todo el documento
        window.formatCodeMirrorEditor = function (type) {
            const editor = getEditor(type);
            if (editor) {
                const totalLines = editor.lineCount();
                editor.operation(() => {
                    for (let i = 0; i < totalLines; i++) {
                        editor.indentLine(i);
                    }
                });
                editor.focus();
            }
        };

        // Función global invocada por los botones de guardar (barra flotante y formulario)
        window.submitMicrositeForm = function () {
            if (fullscreenState.activeType) {
                exitActiveFullscreen();
            }
            if (window.cssCodeMirrorEditor) window.cssCodeMirrorEditor.save();
            if (window.htmlCodeMirrorEditor) window.htmlCodeMirrorEditor.save();
            const form = document.getElementById('microsite-form');
            if (form) form.submit();
        };

        function bindToolbarEvents(type, cm) {
            const input = document.getElementById(`cm-search-input-${type}`);
            if (input) {
                input.addEventListener('input', () => performSearch(type, true));
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        window.findCodeMirrorMatch(type, e.shiftKey ? -1 : 1);
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        e.stopPropagation();
                        if (input.value) {
                            window.clearCodeMirrorSearch(type);
                        } else if (fullscreenState.activeType === type) {
                            exitActiveFullscreen();
                        } else {
                            cm.focus();
                        }
                    }
                });
            }

            // Actualizar indicador de línea y columna
            const posEl = document.getElementById(`cm-cursor-pos-${type}`);
            if (posEl) {
                cm.on('cursorActivity', () => {
                    const cur = cm.getCursor();
                    posEl.textContent = `Ln ${cur.line + 1}, Col ${cur.ch + 1}`;
                });
            }

            // Re-indexar coincidencias si cambia el contenido mientras hay búsqueda activa
            let debounceTimer = null;
            cm.on('change', () => {
                if (!searchState[type].query) return;
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => performSearch(type, false), 180);
            });
        }

        function initCodeMirrorEditors() {
            if (typeof CodeMirror === 'undefined') return;

            const makeConfig = (type, extra) => Object.assign({
                theme: 'dracula',
                lineNumbers: true,
                lineWrapping: true,
                matchBrackets: true,
                autoCloseBrackets: true,
                styleActiveLine: true,
                highlightSelectionMatches: { showToken: /\w/, annotateScrollbar: false },
                foldGutter: true,
                gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter'],
                tabSize: 2,
                indentUnit: 2,
                extraKeys: {
                    'Ctrl-F': function () { window.focusCodeMirrorSearch(type); },
                    'Cmd-F': function () { window.focusCodeMirrorSearch(type); },
                    'Ctrl-/': 'toggleComment',
                    'Cmd-/': 'toggleComment',
                    'Ctrl-Space': function (cm) { cm.showHint({ completeSingle: false }); },
                    'Cmd-Space': function (cm) { cm.showHint({ completeSingle: false }); },
                    'F11': function () { window.toggleCodeMirrorFullscreen(type); },
                    'Esc': function () {
                        if (fullscreenState.activeType === type) {
                            exitActiveFullscreen();
                        }
                    }
                }
            }, extra);

            // Editor de CSS
            const cssEl = document.getElementById('css_content');
            if (cssEl && !window.cssCodeMirrorEditor) {
                window.cssCodeMirrorEditor = CodeMirror.fromTextArea(cssEl, makeConfig('css', {
                    mode: 'css'
                }));
                bindToolbarEvents('css', window.cssCodeMirrorEditor);
            }

            // Editor de HTML
            const htmlEl = document.getElementById('html_content');
            if (htmlEl && !window.htmlCodeMirrorEditor) {
                window.htmlCodeMirrorEditor = CodeMirror.fromTextArea(htmlEl, makeConfig('html', {
                    mode: 'htmlmixed',
                    autoCloseTags: true
                }));
                bindToolbarEvents('html', window.htmlCodeMirrorEditor);
            }

            // Sincronización automática antes del envío del formulario
            const form = document.getElementById('microsite-form');
            if (form) {
                form.addEventListener('submit', function () {
                    if (fullscreenState.activeType) exitActiveFullscreen();
                    if (window.cssCodeMirrorEditor) window.cssCodeMirrorEditor.save();
                    if (window.htmlCodeMirrorEditor) window.htmlCodeMirrorEditor.save();
                });
            }

            // Escape global por si el foco está fuera de CodeMirror estando en pantalla completa
            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && fullscreenState.activeType) {
                    const activeEl = document.activeElement;
                    if (activeEl && activeEl.dataset && activeEl.dataset.cmSearch) {
                        return; // Lo gestiona el input de búsqueda
                    }
                    e.preventDefault();
                    exitActiveFullscreen();
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initCodeMirrorEditors);
        } else {
            initCodeMirrorEditors();
        }
    })();
</script>
