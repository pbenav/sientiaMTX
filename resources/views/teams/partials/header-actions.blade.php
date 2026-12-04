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
@endphp

<div class="flex items-center gap-2 sm:gap-3 flex-wrap">
    @if(!$toolsOnly && $shouldShowCreateTask)
        <x-teams.new-activity-button :team="$team" :show-import="true" />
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
