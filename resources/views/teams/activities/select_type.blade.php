<x-app-layout>
    @section('title', __('New Activity') . ' — ' . $team->name)

    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('teams.activities.index', $team) }}"
                    class="p-1.5 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 rounded-lg transition-all shrink-0"
                    title="{{ __('Back') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                @include('teams.partials.breadcrumb')
                <span class="text-gray-300 dark:text-gray-700 mx-1">/</span>
                <h1 class="text-base font-black text-gray-900 dark:text-white heading truncate select-none tracking-tight flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-violet-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="truncate">{{ __('New Activity') }}</span>
                </h1>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @include('teams.partials.header-toolbar')
            </div>
        </div>

        <div class="mt-2">
            <x-demo-hint>
                {{ __('Select the type of activity you want to add to your team to get started.') }}
            </x-demo-hint>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Tarea / Task -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'task', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-blue-500/10 dark:bg-blue-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-blue-500/10 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.task') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Create a standard task to assign work, track progress, add subtasks, and collaborate in real-time.') }}</p>
            </a>

            <!-- Documento / Document -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'document', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-emerald-500/10 dark:bg-emerald-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.document') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Draft reports, minutes, proposals or collaborative documents directly with the integrated OnlyOffice editor.') }}</p>
            </a>

            <!-- Nota / Note -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'note', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-amber-500/10 dark:bg-amber-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-amber-500/10 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.note') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Save ideas, notes, remarks or relevant details to keep them available for team members.') }}</p>
            </a>

            <!-- Enlace / Link -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'link', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-orange-500/10 dark:bg-orange-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-orange-500/10 dark:bg-orange-500/20 text-orange-600 dark:text-orange-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.link') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Store URLs or external resources such as dashboards, repositories, or spreadsheets important to the team.') }}</p>
            </a>

            <!-- Decisión / Decision -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'agreement', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-purple-500/10 dark:bg-purple-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-purple-500/10 dark:bg-purple-500/20 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.agreement') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Record consensus decisions, agreement minutes, or key team milestones to maintain a clear historical record.') }}</p>
            </a>

            <!-- Reunión / Meeting -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'meeting', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-pink-500/10 dark:bg-pink-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-pink-500/10 dark:bg-pink-500/20 text-pink-600 dark:text-pink-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.meeting') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Schedule virtual or in-person meetings, generate video rooms, and attach agendas or minutes.') }}</p>
            </a>

            <!-- Recordatorio / Reminder -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'reminder', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 md:col-span-2 lg:col-span-1">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-cyan-500/10 dark:bg-cyan-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 dark:bg-cyan-500/20 text-cyan-600 dark:text-cyan-400 flex items-center justify-center mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.reminder') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Set up automatic reminders with timely alerts for team members about important dates or events.') }}</p>
            </a>

            @if(auth()->user()->hasAllowancesEnabledForTeam($team->id))
            <!-- Dietas y desplazamientos / Allowance -->
            <a href="{{ route('teams.activities.create', [$team, 'type' => 'allowance', 'expediente_id' => request('expediente_id')]) }}"
                class="group relative overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 rounded-full bg-teal-500/10 dark:bg-teal-500/5 group-hover:scale-150 transition-all duration-500"></div>
                <div class="w-12 h-12 rounded-2xl bg-teal-500/10 dark:bg-teal-500/20 text-teal-600 dark:text-teal-400 flex items-center justify-center mb-6 text-2xl">
                    💼
                </div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">{{ __('activities.types.allowance') }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ __('Gestiona dietas por viajes, congresos y desplazamientos, sube tickets y justificantes diferenciados, genera el PDF oficial y controla su estado (pendiente, presentada, cobrada).') }}</p>
            </a>
            @endif
        </div>
    </div>
</x-app-layout>
