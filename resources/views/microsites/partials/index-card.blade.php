<div x-show="search === '' || {{ \Illuminate\Support\Js::from(mb_strtolower($microsite->title)) }}.includes(search.toLowerCase()) || {{ \Illuminate\Support\Js::from(mb_strtolower($microsite->slug)) }}.includes(search.toLowerCase()) || {{ \Illuminate\Support\Js::from(mb_strtolower($microsite->folder->name ?? '')) }}.includes(search.toLowerCase())"
    data-microsite-card-id="{{ $microsite->id }}"
    draggable="true"
    @dragstart="startDrag($event, {{ $microsite->id }}, {{ \Illuminate\Support\Js::from($microsite->title) }})"
    @dragend="endDrag()"
    @dragover.prevent="onCardDragOver($event, {{ $microsite->id }})"
    @dragleave="if (dragOverCard === {{ $microsite->id }}) dragOverCard = null"
    @drop.prevent="dropOnCard($event, {{ $microsite->id }})"
    :class="[
        dragOverCard === {{ $microsite->id }}
            ? 'ring-2 ring-pink-500 ring-offset-2 dark:ring-offset-gray-950 border-pink-500 scale-[1.01] shadow-xl'
            : (isSelected({{ $microsite->id }})
                ? 'ring-2 ring-pink-500 border-pink-400 dark:border-pink-600 bg-pink-50/20 dark:bg-pink-950/15 shadow-md'
                : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900'),
        draggingIds.includes({{ $microsite->id }}) ? 'opacity-50 scale-[0.98]' : ''
    ]"
    class="border rounded-3xl overflow-hidden shadow-sm hover:shadow-lg transition-all group flex flex-col h-full cursor-grab active:cursor-grabbing relative">

    <!-- Header de la tarjeta -->
    <div class="p-6 pb-4 border-b border-gray-100 dark:border-gray-800/60 relative">
        <!-- Fila superior: Checkbox selección + Grip arrastre + Estado -->
        <div class="flex items-center justify-between gap-2 mb-4">
            <div class="flex items-center gap-2.5">
                <label class="inline-flex items-center cursor-pointer" @click.stop title="Seleccionar micrositio (para mover o eliminar en lote)">
                    <input type="checkbox"
                           :checked="isSelected({{ $microsite->id }})"
                           @change="toggleSelect({{ $microsite->id }})"
                           class="w-4 h-4 rounded-md border-gray-300 dark:border-gray-600 text-pink-600 accent-pink-600 focus:ring-pink-500/30 cursor-pointer">
                </label>

                <div class="w-11 h-11 bg-pink-50 dark:bg-pink-500/10 rounded-2xl flex items-center justify-center text-pink-600 dark:text-pink-400 border border-pink-100 dark:border-pink-500/20 shrink-0">
                    @if($microsite->folder)
                        <span class="text-xl leading-none">{{ $microsite->folder->icon ?: '📁' }}</span>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                        </svg>
                    @endif
                </div>

                <span class="text-gray-300 dark:text-gray-600 group-hover:text-pink-400 transition-colors" title="Arrastra sobre una carpeta para mover">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M7 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm-1.5 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm9-13.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm-1.5 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/>
                    </svg>
                </span>
            </div>

            <div>
                @if($microsite->is_published)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-black uppercase tracking-wider rounded-lg border border-emerald-100 dark:border-emerald-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        {{ __("Public") }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 text-[10px] font-black uppercase tracking-wider rounded-lg border border-gray-200 dark:border-gray-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                        {{ __("Hidden") }}
                    </span>
                @endif
            </div>
        </div>

        <h3 class="text-lg font-bold text-gray-900 dark:text-white line-clamp-1 mb-1" title="{{ $microsite->title }}">
            {{ $microsite->title }}
        </h3>
        <div class="flex flex-wrap items-center gap-1.5 mt-1">
            <p class="text-xs text-gray-500 dark:text-gray-400 font-mono bg-gray-50 dark:bg-gray-800/50 px-2 py-1 rounded-lg inline-block break-all max-w-full truncate">
                /p/{{ $microsite->slug }}
            </p>
            @if($microsite->folder)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold border"
                      style="background-color: {{ $microsite->folder->color }}18; border-color: {{ $microsite->folder->color }}40; color: {{ $microsite->folder->color }};">
                    <span>{{ $microsite->folder->icon ?: '📁' }}</span>
                    <span class="truncate max-w-[140px]">{{ $microsite->folder->name }}</span>
                </span>
            @endif
        </div>
    </div>

    <!-- Metadatos -->
    <div class="px-6 py-4 flex-1 flex flex-col gap-3">
        @if($microsite->city)
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span class="truncate">{{ $microsite->city }}</span>
            </div>
        @endif

        <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span>{{ number_format($microsite->views) }} {{ __("visits") }}</span>
        </div>

        <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 mt-auto pt-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ __("Last active:") }} {{ $microsite->updated_at->diffForHumans() }}</span>
        </div>
    </div>

    <!-- Acciones -->
    <div class="p-4 border-t border-gray-100 dark:border-gray-800/60 bg-gray-50/50 dark:bg-gray-800/20 flex items-center justify-between">
        <a href="{{ route('teams.microsites.edit', [$team, $microsite]) }}" draggable="false" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-bold text-gray-700 dark:text-gray-300 hover:text-pink-600 dark:hover:text-pink-400 bg-white dark:bg-gray-800 hover:bg-pink-50 dark:hover:bg-pink-900/20 rounded-xl border border-gray-200 dark:border-gray-700 hover:border-pink-200 dark:hover:border-pink-800 transition-all shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            {{ __('Edit') }}
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('public.microsites.show', $microsite->slug) }}" target="_blank" draggable="false" class="p-2 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 transition-colors" title="{{ __("View microsite") }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>

            <form action="{{ route('teams.microsites.destroy', [$team, $microsite]) }}" method="POST" class="inline" id="delete-form-{{ $microsite->id }}">
                @csrf
                @method('DELETE')
                <button type="button" onclick="confirmDelete({{ $microsite->id }}, '{{ addslashes($microsite->title) }}')" class="p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors" title="{{ __("Delete") }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>
