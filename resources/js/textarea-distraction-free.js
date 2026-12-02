/**
 * Distraction-Free / Fullscreen Mode for Textareas
 * Automatically adds a fullscreen expand button to eligible textareas,
 * with a clean full-viewport modal and built-in search (prev/next).
 */
(() => {
    function isExcludedTextarea(textarea) {
        if (!textarea || textarea.dataset.hasDistractionFree) return true;
        if (textarea.type === 'hidden' || textarea.readOnly || textarea.disabled) return true;
        if (textarea.rows === 1 || textarea.classList.contains('chat-input') || textarea.id === 'chat-input') return true;

        // Explicit exclusions & specialized editors (CodeMirror, Markdown, Post-its)
        if (
            textarea.hasAttribute('data-no-fullscreen') ||
            textarea.hasAttribute('data-code-editor') ||
            textarea.closest('[data-no-fullscreen]') ||
            textarea.closest('.no-fullscreen') ||
            textarea.closest('.quick-notes-container') ||
            textarea.closest('.CodeMirror') ||
            textarea.closest('.cm-editor-shell') ||
            textarea.closest('[x-data*="md-editor"]') ||
            textarea.closest('.md-editor-container')
        ) {
            return true;
        }

        // Skip textareas already replaced by a sibling CodeMirror instance
        if (textarea.nextElementSibling && textarea.nextElementSibling.classList.contains('CodeMirror')) {
            return true;
        }

        return false;
    }

    function scrollTextareaToPosition(textarea, charIndex) {
        try {
            const textBefore = textarea.value.slice(0, charIndex);
            const linesBefore = textBefore.split('\n').length - 1;
            const computed = window.getComputedStyle(textarea);
            const lineHeight = parseFloat(computed.lineHeight) || (parseFloat(computed.fontSize) * 1.5) || 24;
            const targetScrollTop = Math.max(0, (linesBefore * lineHeight) - (textarea.clientHeight / 3));
            textarea.scrollTop = targetScrollTop;
        } catch (e) {}
    }

    function initTextareaFullscreen(textarea) {
        if (isExcludedTextarea(textarea)) return;

        // Mark as initialized
        textarea.dataset.hasDistractionFree = 'true';

        // Wrap textarea in a relative container
        let wrapper = textarea.closest('.textarea-df-wrapper');
        if (!wrapper) {
            wrapper = document.createElement('div');
            const isFlexItem = textarea.classList.contains('flex-1') || window.getComputedStyle(textarea).flexGrow === '1';
            wrapper.className = 'relative textarea-df-wrapper w-full' + (isFlexItem ? ' flex-1 h-full min-h-0 flex flex-col' : '');
            textarea.parentNode.insertBefore(wrapper, textarea);
            wrapper.appendChild(textarea);
        }

        // Add padding right to textarea so text doesn't overlap the button
        textarea.style.paddingRight = '2.75rem';

        // Create the fullscreen toggle button
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'textarea-df-btn absolute top-2.5 right-2.5 z-10 flex items-center justify-center w-7 h-7 rounded-lg text-gray-500 hover:text-violet-600 dark:hover:text-violet-400 bg-white/90 dark:bg-gray-800/90 backdrop-blur-sm border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow transition-all group cursor-pointer';
        btn.title = (window.__ ? window.__('Distraction-free mode') : 'Modo sin distracciones');
        btn.setAttribute('aria-label', btn.title);

        const iconExpand = `<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 transition-transform group-hover:scale-110 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
        </svg>`;

        const iconCompress = `<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 transition-transform group-hover:scale-110 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>`;

        btn.innerHTML = iconExpand;
        wrapper.appendChild(btn);

        // Fullscreen state (declared BEFORE syncWrapperVisibility to avoid TDZ)
        let isFullscreen = false;
        let originalParent = null;
        let originalNextSibling = null;
        let originalClasses = '';
        let originalStyle = '';
        let backdrop = null;
        let searchInput = null;
        let matchCounter = null;
        let statsEl = null;
        let matches = [];
        let activeMatchIdx = -1;
        let caseSensitive = false;

        // Keep wrapper visibility in sync when textarea is toggled via Alpine x-show / display:none
        const syncWrapperVisibility = () => {
            if (isFullscreen) return;
            wrapper.style.display = (textarea.style.display === 'none' || textarea.hidden) ? 'none' : '';
        };
        syncWrapperVisibility();
        const styleObserver = new MutationObserver(syncWrapperVisibility);
        styleObserver.observe(textarea, { attributes: true, attributeFilter: ['style', 'hidden'] });

        function updateStats() {
            if (!statsEl) return;
            const val = textarea.value || '';
            const lines = val.length === 0 ? 0 : val.split('\n').length;
            const words = val.trim() ? val.trim().split(/\s+/).length : 0;
            statsEl.textContent = `${lines} líneas · ${words} palabras · ${val.length} caracteres`;
        }

        function computeMatches() {
            const query = searchInput ? searchInput.value : '';
            matches = [];
            if (!query) {
                activeMatchIdx = -1;
                updateMatchCounter();
                return;
            }
            const source = caseSensitive ? textarea.value : textarea.value.toLowerCase();
            const needle = caseSensitive ? query : query.toLowerCase();
            let pos = 0;
            while (pos <= source.length - needle.length) {
                const idx = source.indexOf(needle, pos);
                if (idx === -1) break;
                matches.push({ start: idx, end: idx + needle.length });
                pos = idx + Math.max(1, needle.length);
            }
            if (matches.length === 0) {
                activeMatchIdx = -1;
            } else if (activeMatchIdx < 0 || activeMatchIdx >= matches.length) {
                activeMatchIdx = 0;
            }
            updateMatchCounter();
        }

        function updateMatchCounter() {
            if (!matchCounter) return;
            const query = searchInput ? searchInput.value : '';
            if (!query) {
                matchCounter.textContent = '';
                matchCounter.className = 'text-[11px] font-mono text-gray-400 px-1.5 shrink-0';
                return;
            }
            if (matches.length === 0) {
                matchCounter.textContent = '0/0';
                matchCounter.className = 'text-[11px] font-mono font-bold text-rose-500 px-1.5 shrink-0';
            } else {
                matchCounter.textContent = `${activeMatchIdx + 1}/${matches.length}`;
                matchCounter.className = 'text-[11px] font-mono font-bold text-violet-600 dark:text-violet-400 px-1.5 shrink-0';
            }
        }

        function selectMatch(idx, focusEditor = false) {
            if (matches.length === 0) return;
            activeMatchIdx = ((idx % matches.length) + matches.length) % matches.length;
            const m = matches[activeMatchIdx];
            updateMatchCounter();
            textarea.focus();
            textarea.setSelectionRange(m.start, m.end);
            scrollTextareaToPosition(textarea, m.start);
            if (!focusEditor && searchInput) {
                // Keep quick keyboard navigation smooth when typing inside search box
            }
        }

        function navigateMatch(delta) {
            computeMatches();
            if (matches.length === 0) return;
            const nextIdx = activeMatchIdx === -1 ? (delta > 0 ? 0 : matches.length - 1) : activeMatchIdx + delta;
            selectMatch(nextIdx, true);
        }

        function enterFullscreen() {
            if (isFullscreen) return;
            isFullscreen = true;

            const savedSelStart = textarea.selectionStart;
            const savedSelEnd = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;
            const wasMono = textarea.classList.contains('font-mono') ||
                (window.getComputedStyle(textarea).fontFamily || '').toLowerCase().includes('mono');

            document.body.classList.add('overflow-hidden');

            originalClasses = textarea.className;
            originalStyle = textarea.getAttribute('style') || '';
            originalParent = textarea.parentNode;
            originalNextSibling = textarea.nextSibling;

            // Create full-viewport backdrop mounted directly on body
            backdrop = document.createElement('div');
            backdrop.className = 'textarea-df-backdrop bg-gray-50/98 dark:bg-gray-950/98 backdrop-blur-md flex flex-col p-3 sm:p-6 md:p-8';
            backdrop.style.cssText = 'position:fixed;inset:0;width:100vw;height:100dvh;z-index:999999;display:flex;flex-direction:column;';

            // Top bar with title, search controls, and exit button
            const topBar = document.createElement('div');
            topBar.className = 'flex flex-wrap items-center justify-between gap-3 pb-3 mb-3 border-b border-gray-200 dark:border-gray-800 max-w-6xl w-full mx-auto shrink-0';

            const title = document.createElement('div');
            title.className = 'flex items-center gap-2 min-w-0';
            title.innerHTML = `
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                    </svg>
                </span>
                <span class="text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 truncate">
                    ${window.__ ? window.__('Distraction-free mode') : 'Modo sin distracciones'}
                </span>
            `;

            // Search bar inside fullscreen toolbar
            const searchBar = document.createElement('div');
            searchBar.className = 'flex items-center gap-1 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-2 py-1 shadow-sm flex-1 max-w-md min-w-[200px]';

            searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.placeholder = 'Buscar en el texto (Ctrl+F)...';
            searchInput.className = 'flex-1 min-w-0 bg-transparent border-none text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-0 px-1.5 py-0.5';

            matchCounter = document.createElement('span');
            matchCounter.className = 'text-[11px] font-mono text-gray-400 px-1.5 shrink-0';

            const caseBtn = document.createElement('button');
            caseBtn.type = 'button';
            caseBtn.textContent = 'Aa';
            caseBtn.title = 'Distinguir mayúsculas y minúsculas';
            caseBtn.className = 'px-1.5 py-0.5 rounded-md text-[10px] font-black text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0';
            caseBtn.addEventListener('click', () => {
                caseSensitive = !caseSensitive;
                caseBtn.className = caseSensitive
                    ? 'px-1.5 py-0.5 rounded-md text-[10px] font-black bg-violet-100 dark:bg-violet-900/40 text-violet-700 dark:text-violet-300 cursor-pointer shrink-0'
                    : 'px-1.5 py-0.5 rounded-md text-[10px] font-black text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0';
                activeMatchIdx = -1;
                computeMatches();
            });

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.title = 'Coincidencia anterior (Shift+Enter)';
            prevBtn.className = 'p-1 rounded-lg text-gray-500 hover:text-violet-600 dark:hover:text-violet-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors cursor-pointer shrink-0';
            prevBtn.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>`;
            prevBtn.addEventListener('click', () => navigateMatch(-1));

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.title = 'Siguiente coincidencia (Enter)';
            nextBtn.className = 'p-1 rounded-lg text-gray-500 hover:text-violet-600 dark:hover:text-violet-400 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors cursor-pointer shrink-0';
            nextBtn.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>`;
            nextBtn.addEventListener('click', () => navigateMatch(1));

            searchInput.addEventListener('input', () => {
                activeMatchIdx = -1;
                computeMatches();
            });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    navigateMatch(e.shiftKey ? -1 : 1);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (searchInput.value) {
                        searchInput.value = '';
                        computeMatches();
                        textarea.focus();
                    } else {
                        exitFullscreen();
                    }
                }
            });

            searchBar.appendChild(searchInput);
            searchBar.appendChild(matchCounter);
            searchBar.appendChild(caseBtn);
            searchBar.appendChild(prevBtn);
            searchBar.appendChild(nextBtn);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 hover:text-red-600 dark:hover:text-red-400 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-red-300 shadow-sm transition-all cursor-pointer shrink-0';
            closeBtn.innerHTML = `
                ${iconCompress}
                <span>${window.__ ? window.__('Exit') : 'Salir'}</span>
                <kbd class="hidden sm:inline-block ml-1 px-1.5 py-0.5 text-[10px] font-mono rounded bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300">Esc</kbd>
            `;
            closeBtn.addEventListener('click', exitFullscreen);

            topBar.appendChild(title);
            topBar.appendChild(searchBar);
            topBar.appendChild(closeBtn);
            backdrop.appendChild(topBar);

            // Center container for textarea (fills all remaining viewport height)
            const centerWrap = document.createElement('div');
            centerWrap.className = 'flex-1 flex flex-col max-w-6xl w-full mx-auto min-h-0';

            // Deterministic fullscreen styling (no conflicting original height/bg classes!)
            textarea.className = `w-full flex-1 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 sm:p-6 ${wasMono ? 'font-mono text-sm' : 'font-sans text-base sm:text-lg'} text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-500 shadow-xl leading-relaxed custom-scrollbar`;
            textarea.style.cssText = 'display:block;flex:1 1 auto;width:100%;height:100%;min-height:0;max-height:none;resize:none;box-sizing:border-box;';

            centerWrap.appendChild(textarea);
            backdrop.appendChild(centerWrap);

            // Footer status bar
            const footer = document.createElement('div');
            footer.className = 'flex items-center justify-between pt-2.5 mt-2.5 max-w-6xl w-full mx-auto text-[11px] text-gray-400 dark:text-gray-500 shrink-0';
            statsEl = document.createElement('span');
            statsEl.className = 'font-mono';
            const hintEl = document.createElement('span');
            hintEl.className = 'hidden sm:inline';
            hintEl.textContent = 'Ctrl+F para buscar · Esc para salir';
            footer.appendChild(statsEl);
            footer.appendChild(hintEl);
            backdrop.appendChild(footer);

            document.body.appendChild(backdrop);

            updateStats();
            textarea.addEventListener('input', updateStats);
            textarea.focus();
            try {
                textarea.setSelectionRange(savedSelStart, savedSelEnd);
                textarea.scrollTop = savedScrollTop;
            } catch (e) {}

            window.addEventListener('keydown', onKeyDown, true);
        }

        function exitFullscreen() {
            if (!isFullscreen) return;
            isFullscreen = false;

            const savedSelStart = textarea.selectionStart;
            const savedSelEnd = textarea.selectionEnd;
            const savedScrollTop = textarea.scrollTop;

            document.body.classList.remove('overflow-hidden');
            window.removeEventListener('keydown', onKeyDown, true);
            textarea.removeEventListener('input', updateStats);

            // Restore textarea to original place
            if (originalParent) {
                if (originalNextSibling && originalNextSibling.parentNode === originalParent) {
                    originalParent.insertBefore(textarea, originalNextSibling);
                } else {
                    originalParent.appendChild(textarea);
                }
            }

            textarea.className = originalClasses;
            if (originalStyle) {
                textarea.setAttribute('style', originalStyle);
            } else {
                textarea.removeAttribute('style');
            }
            textarea.style.paddingRight = '2.75rem';

            if (backdrop && backdrop.parentNode) {
                backdrop.parentNode.removeChild(backdrop);
            }
            backdrop = null;
            searchInput = null;
            matchCounter = null;
            statsEl = null;
            matches = [];
            activeMatchIdx = -1;

            btn.innerHTML = iconExpand;
            btn.title = (window.__ ? window.__('Distraction-free mode') : 'Modo sin distracciones');
            textarea.focus();
            try {
                textarea.setSelectionRange(savedSelStart, savedSelEnd);
                textarea.scrollTop = savedScrollTop;
            } catch (e) {}
        }

        function onKeyDown(e) {
            if (!isFullscreen) return;
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') {
                e.preventDefault();
                e.stopPropagation();
                if (searchInput) {
                    const sel = textarea.value.slice(textarea.selectionStart, textarea.selectionEnd);
                    if (sel && !sel.includes('\n') && sel.length <= 80) {
                        searchInput.value = sel;
                        activeMatchIdx = -1;
                        computeMatches();
                    }
                    searchInput.focus();
                    searchInput.select();
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                exitFullscreen();
            }
        }

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (isFullscreen) {
                exitFullscreen();
            } else {
                enterFullscreen();
            }
        });
    }

    function scanAndInit() {
        const textareas = document.querySelectorAll('textarea');
        textareas.forEach(initTextareaFullscreen);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scanAndInit);
    } else {
        scanAndInit();
    }

    document.addEventListener('turbo:load', scanAndInit);
    window.addEventListener('contentChanged', scanAndInit);

    // Mutation observer for dynamically added textareas
    const observer = new MutationObserver((mutations) => {
        let shouldScan = false;
        for (const mutation of mutations) {
            if (mutation.addedNodes.length > 0) {
                shouldScan = true;
                break;
            }
        }
        if (shouldScan) scanAndInit();
    });

    observer.observe(document.body || document.documentElement, {
        childList: true,
        subtree: true
    });
})();
