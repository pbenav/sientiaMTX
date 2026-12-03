{{--
    Acciones de cabecera del equipo (creación, integraciones, mantenimiento).
    Preferir en vistas:
    - teams.partials.header-toolbar  → esquina superior derecha
    - teams.partials.team-view-nav   → menú de vistas + creación opcional
--}}
@php
    $toolsOnly = $toolsOnly ?? false;
    $createOnly = $createOnly ?? false;
    $teamId = $team->id;
    $isMatrix = request()->routeIs('teams.dashboard') || request()->routeIs('teams.eisenhower');
    $isTaskList = request()->routeIs('teams.tasks.index') || request()->routeIs('teams.tasks.show') || request()->routeIs('teams.activities.*');
    $isGantt = request()->routeIs('teams.gantt');
    $isKanban = request()->routeIs('teams.kanban');
    $isForum = request()->routeIs('teams.forum.*');
    $isMembers = request()->routeIs('teams.members');
    $isSettings = request()->routeIs('teams.edit');
    $isTimeReports = request()->routeIs('teams.time-reports');
    $isAllowances = request()->routeIs('teams.allowances.*');

    $shouldShowCreateTask = !$toolsOnly && ($isTaskList || $isMatrix || $isGantt || $isKanban || $isAllowances);
    $canUseAllowances = auth()->user()->hasAllowancesEnabledForTeam($team->id);
@endphp

<div class="flex items-center gap-2 sm:gap-3 flex-wrap">
    @if(!$toolsOnly && $shouldShowCreateTask)
        <!-- Split Button único y coherente: clic principal → selector visual completo; flecha ▾ → acceso rápido a todos los tipos -->
        <div class="relative inline-flex shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <div class="inline-flex items-stretch rounded-xl shadow-lg shadow-violet-500/20 overflow-hidden">
                <a href="{{ route('teams.activities.create', $team) }}"
                   class="inline-flex items-center gap-1.5 text-xs bg-violet-600 hover:bg-violet-500 text-white pl-4 pr-3 py-2.5 transition-all font-bold active:scale-[0.98] group">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="hidden sm:inline">{{ __('teams.new_activity') }}</span>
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
                 class="absolute z-50 left-0 top-full mt-2 w-72 sm:w-80 rounded-2xl shadow-xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-700 overflow-hidden ring-1 ring-black/5">

                <div class="px-3.5 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <span>{{ __('Creation Actions') }}</span>
                    <a href="{{ route('teams.activities.create', $team) }}" class="text-violet-600 dark:text-violet-400 hover:underline normal-case font-bold">Ver todas →</a>
                </div>

                <div class="py-1 max-h-[65vh] overflow-y-auto divide-y divide-gray-50 dark:divide-gray-800/60">
                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'task']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center text-sm shrink-0">📋</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.task') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">{{ __('teams.plan_new_assignable_task') }}</div>
                        </div>
                    </a>

                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'document']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-sm shrink-0">📄</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.document') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">Informes, actas y documentos colaborativos</div>
                        </div>
                    </a>

                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'meeting']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-pink-100 dark:bg-pink-900/40 text-pink-600 dark:text-pink-400 flex items-center justify-center text-sm shrink-0">🎥</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.meeting') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">Reuniones presenciales o videoconferencia</div>
                        </div>
                    </a>

                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'note']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center text-sm shrink-0">📝</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.note') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">Ideas, notas y apuntes de equipo</div>
                        </div>
                    </a>

                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'agreement']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center text-sm shrink-0">✅</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.agreement') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">Acuerdos, decisiones e hitos del equipo</div>
                        </div>
                    </a>

                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'link']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-900/40 text-orange-600 dark:text-orange-400 flex items-center justify-center text-sm shrink-0">🔗</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.link') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">URLs y recursos externos importantes</div>
                        </div>
                    </a>

                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'reminder']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-cyan-100 dark:bg-cyan-900/40 text-cyan-600 dark:text-cyan-400 flex items-center justify-center text-sm shrink-0">🔔</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.reminder') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">Avisos y recordatorios programados</div>
                        </div>
                    </a>

                    @if($canUseAllowances)
                    <a href="{{ route('teams.activities.create', [$team, 'type' => 'allowance']) }}" class="flex items-center gap-3 py-2.5 px-3.5 hover:bg-teal-50/70 dark:hover:bg-teal-950/30 transition-colors">
                        <span class="w-8 h-8 rounded-lg bg-teal-100 dark:bg-teal-900/40 text-teal-600 dark:text-teal-400 flex items-center justify-center text-sm shrink-0">💼</span>
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white text-xs">{{ __('activities.types.allowance') }}</div>
                            <div class="text-[10px] text-gray-500 truncate">Viajes, congresos, tickets, km e informes</div>
                        </div>
                    </a>
                    @endif
                </div>

                @if($team->isCoordinator(auth()->user()) || auth()->user()->is_admin)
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
    @endif

    @if(!$toolsOnly && request()->routeIs('teams.tasks.index') && ($team->isCoordinator(auth()->user()) || auth()->user()->is_admin))
        <button type="button" onclick="confirmPurgeTrash()"
            class="flex items-center gap-1.5 text-[13px] bg-red-100 hover:bg-red-200 text-red-600 dark:bg-red-900/30 dark:hover:bg-red-900/40 dark:text-red-400 px-5 py-2.5 rounded-full transition-all font-bold active:scale-95">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            <span class="hidden sm:inline">{{ __('teams.empty_trash') }}</span>
        </button>
    @endif

    @if(!$createOnly)
        @php
            $isGoogleConnected = auth()->user()->teams()->where('team_id', $team->id)->wherePivotNotNull('google_token')->exists();
        @endphp

        @if(!$isForum && $isGoogleConnected)
            <x-dropdown align="left" width="80">
                <x-slot name="trigger">
                    <button type="button" class="flex items-center gap-1.5 text-xs bg-white dark:bg-white/5 border border-gray-200 dark:border-gray-800 text-gray-700 dark:text-gray-300 px-4 py-2.5 rounded-xl transition-all font-bold hover:bg-gray-50 dark:hover:bg-white/10 active:scale-95 shadow-sm shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-violet-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4a2 2 0 114 0v1a2 2 0 01-2 2h-1a2 2 0 01-2-2V4zm-5 6a2 2 0 114 0v1a2 2 0 01-2 2H7a2 2 0 01-2-2v-1zm10 0a2 2 0 114 0v1a2 2 0 01-2 2h-1a2 2 0 01-2-2v-1zM6 20a2 2 0 114 0v1a2 2 0 01-2 2H7a2 2 0 01-2-2v-1zm10 0a2 2 0 114 0v1a2 2 0 01-2 2h-1a2 2 0 01-2-2v-1z" />
                        </svg>
                        <span class="hidden sm:inline">{{ __('teams.integrations') }}</span>
                        <svg class="h-3 w-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-50 dark:border-gray-700/50 mb-1">
                        {{ __('Workspace & Tools') }}
                    </div>
                    
                    @if($isGoogleConnected)
                        <x-dropdown-link :href="route('google.sync', ['team_id' => $team->id])" class="flex items-center gap-4 py-4 px-5">
                            <div class="shrink-0 p-2 bg-emerald-50 dark:bg-emerald-500/10 rounded-xl text-emerald-600 group-hover:scale-110 transition-transform">
                                <svg class="h-5 w-5" viewBox="0 0 48 48">
                                    <path fill="#FFC107" d="M17 6H11L2 22l3 5h6l9-16z"/><path fill="#2196F3" d="M37 42H11l-9-15 4-7h26l9 16z"/><path fill="#4CAF50" d="M15 6l9 16 9-16H15z"/>
                                </svg>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-white text-sm">{{ __('teams.sync_google') }}</span>
                                <span class="text-[10px] text-gray-500 font-medium tracking-normal mt-0.5">{{ __('teams.full_sync_tasks_calendar') }}</span>
                            </div>
                        </x-dropdown-link>
                    @endif
                </x-slot>
            </x-dropdown>
        @endif

        @if(auth()->user()->is_admin || $team->isCoordinator(auth()->user()))
            <a href="{{ route('teams.storage.index', $team) }}" 
               class="flex items-center gap-1.5 text-xs bg-white dark:bg-white/5 border border-amber-200 dark:border-amber-800/50 text-amber-700 dark:text-amber-400 px-4 py-2.5 rounded-xl transition-all font-bold hover:bg-amber-50 dark:hover:bg-amber-900/20 active:scale-95 shadow-sm shrink-0"
               title="{{ __("html.space_management") }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <span class="hidden sm:inline">{{ __('teams.maintenance') }}</span>
            </a>
        @endif
    @endif
</div>

@if(!$toolsOnly)
    @include('tasks.partials.import-modal-script')
@endif
