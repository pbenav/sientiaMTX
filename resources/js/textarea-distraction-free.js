/**
 * Distraction-Free / Fullscreen Mode for Textareas
 * Automatically adds a fullscreen expand button to eligible textareas.
 */
(() => {
    function initTextareaFullscreen(textarea) {
        if (!textarea || textarea.dataset.hasDistractionFree) return;
        
        // Skip hidden, disabled, readonly or excluded textareas
        if (textarea.type === 'hidden' || textarea.readOnly || textarea.disabled) return;
        if (textarea.closest('[data-no-fullscreen]') || textarea.closest('.no-fullscreen') || textarea.closest('.quick-notes-container')) return;
        // Skip markdown editor component textareas (it has its own built-in fullscreen toolbar button)
        if (textarea.closest('[x-data*="md-editor"]') || textarea.closest('.md-editor-container')) return;

        // Skip chat input or quick micro-inputs (e.g. rows <= 1 or chat widgets)
        if (textarea.rows === 1 || textarea.classList.contains('chat-input') || textarea.id === 'chat-input') return;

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

        // Backdrop and modal for fullscreen
        let isFullscreen = false;
        let originalParent = null;
        let originalNextSibling = null;
        let originalClasses = '';
        let originalStyle = '';
        let backdrop = null;
        let topBar = null;

        // Keep wrapper visibility in sync when textarea is toggled via Alpine x-show / display:none
        const syncWrapperVisibility = () => {
            if (isFullscreen) return;
            wrapper.style.display = textarea.style.display === 'none' ? 'none' : '';
        };
        syncWrapperVisibility();
        const styleObserver = new MutationObserver(syncWrapperVisibility);
        styleObserver.observe(textarea, { attributes: true, attributeFilter: ['style', 'hidden'] });

        function enterFullscreen() {
            isFullscreen = true;
            document.body.classList.add('overflow-hidden');

            originalClasses = textarea.className;
            originalStyle = textarea.getAttribute('style') || '';
            originalParent = textarea.parentNode;
            originalNextSibling = textarea.nextSibling;

            // Create backdrop
            backdrop = document.createElement('div');
            backdrop.className = 'fixed inset-0 z-[99999] bg-white/95 dark:bg-gray-950/95 backdrop-blur-md flex flex-col p-4 sm:p-8 md:p-12 transition-all';

            // Create top bar
            topBar = document.createElement('div');
            topBar.className = 'flex items-center justify-between pb-4 mb-4 border-b border-gray-100 dark:border-gray-800/80 max-w-5xl w-full mx-auto shrink-0';

            const title = document.createElement('div');
            title.className = 'flex items-center gap-2';
            title.innerHTML = `
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                    </svg>
                </span>
                <span class="text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                    ${window.__ ? window.__('Distraction-free mode') : 'Modo sin distracciones'}
                </span>
                <span class="hidden sm:inline-block text-[10px] text-gray-400 font-medium ml-2">
                    (${window.__ ? window.__('Press Esc to exit distraction-free mode') : 'Pulsa Esc para salir'})
                </span>
            `;

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 hover:text-red-600 dark:hover:text-red-400 bg-gray-100 hover:bg-red-50 dark:bg-gray-800 dark:hover:bg-red-950/30 transition-all cursor-pointer';
            closeBtn.innerHTML = `
                ${iconCompress}
                <span>${window.__ ? window.__('Exit') : 'Salir'}</span>
            `;
            closeBtn.addEventListener('click', exitFullscreen);

            topBar.appendChild(title);
            topBar.appendChild(closeBtn);
            backdrop.appendChild(topBar);

            // Center container for textarea
            const centerWrap = document.createElement('div');
            centerWrap.className = 'flex-1 flex flex-col max-w-5xl w-full mx-auto min-h-0';
            
            // Adjust textarea styles in fullscreen
            textarea.className += ' flex-1 w-full bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-6 text-base sm:text-lg text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500/20 shadow-2xl resize-none font-sans leading-relaxed';
            textarea.style.minHeight = '300px';

            centerWrap.appendChild(textarea);
            backdrop.appendChild(centerWrap);
            document.body.appendChild(backdrop);

            textarea.focus();

            window.addEventListener('keydown', onKeyDown);
        }

        function exitFullscreen() {
            if (!isFullscreen) return;
            isFullscreen = false;
            document.body.classList.remove('overflow-hidden');

            window.removeEventListener('keydown', onKeyDown);

            // Restore textarea to original place
            if (originalParent) {
                if (originalNextSibling) {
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
                backdrop = null;
            }

            btn.innerHTML = iconExpand;
            btn.title = (window.__ ? window.__('Distraction-free mode') : 'Modo sin distracciones');
            textarea.focus();
        }

        function onKeyDown(e) {
            if (e.key === 'Escape') {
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
