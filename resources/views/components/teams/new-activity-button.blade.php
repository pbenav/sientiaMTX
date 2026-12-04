<div class="relative inline-flex shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <div class="inline-flex items-stretch rounded-xl shadow-lg shadow-violet-500/20 overflow-hidden">
        <a href="{{ $selectTypeUrl }}"
           class="inline-flex items-center gap-1.5 text-xs bg-violet-600 hover:bg-violet-500 text-white pl-4 pr-3 py-2.5 transition-all font-bold active:scale-[0.98] group">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span class="{{ $labelVisibilityClass }}">{{ $label }}</span>
        </a>
        <button type="button" @click="open = !open" aria-label="Elegir tipo de actividad"
                class="inline-flex items-center justify-center px-2.5 bg-violet-700/90 hover:bg-violet-500 text-white border-l border-violet-400/30 transition-all">
            <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>
    </div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         style="display: none;"
         @click="open = false"
         class="absolute z-50 {{ $align === 'right' ? 'right-0' : 'left-0' }} top-full mt-2 w-72 sm:w-80 rounded-2xl shadow-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-700 overflow-hidden ring-1 ring-black/5 text-left">

        <div class="px-3.5 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            <span>{{ __('Creation Actions') }}</span>
            <a href="{{ $selectTypeUrl }}" class="text-violet-600 dark:text-violet-400 hover:underline normal-case font-bold">Ver todas →</a>
        </div>

        <div class="py-1 max-h-[65vh] overflow-y-auto divide-y divide-gray-50 dark:divide-gray-800/60">
            @foreach($activityTypes as $item)
                <a href="{{ $item['url'] }}" class="flex items-center gap-3 py-2.5 px-3.5 {{ $item['hover_classes'] }} transition-colors">
                    <span class="w-8 h-8 rounded-lg {{ $item['badge_classes'] }} flex items-center justify-center text-sm shrink-0">
                        {{ $item['emoji'] }}
                    </span>
                    <div class="min-w-0">
                        <div class="font-bold text-gray-900 dark:text-white text-xs">{{ $item['label'] }}</div>
                        <div class="text-[10px] text-gray-500 truncate">{{ $item['short_description'] }}</div>
                    </div>
                </a>
            @endforeach
        </div>

        @if($showImport)
            <div class="border-t border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40 py-1">
                <button type="button" onclick="openImportTaskModal('file')" class="w-full flex items-center gap-3 py-2 px-3.5 text-start hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <div class="p-1.5 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 rounded-lg shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-gray-900 dark:text-white text-xs">{{ __('teams.load_file') }}</span>
                        <span class="text-[9px] text-gray-500 font-medium tracking-tight">{{ __('teams.import_from_local_storage') }}</span>
                    </div>
                </button>

                <button type="button" onclick="openImportTaskModal('paste')" class="w-full flex items-center gap-3 py-2 px-3.5 text-start hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <div class="p-1.5 bg-teal-100 dark:bg-teal-900/40 text-teal-600 dark:text-teal-400 rounded-lg shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-gray-900 dark:text-white text-xs">{{ __('teams.paste_json') }}</span>
                        <span class="text-[9px] text-gray-500 font-medium tracking-tight">{{ __('teams.import_from_clipboard') }}</span>
                    </div>
                </button>
            </div>
        @endif
    </div>
</div>
