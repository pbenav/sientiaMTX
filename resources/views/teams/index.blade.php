<x-app-layout>
    @section('title', __('teams.my_teams'))

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-start gap-3 sm:gap-4 min-w-0 flex-1">
                <a href="{{ route('dashboard') }}"
                    class="p-2.5 bg-gray-50 dark:bg-gray-800/50 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 rounded-2xl transition-all shadow-sm border border-gray-100 dark:border-gray-700/50 shrink-0"
                    title="{{ __('navigation.back') ?? __('Back') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white heading truncate">{{ __('teams.my_teams') }}</h1>
                    <p class="text-[9px] sm:text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em] mt-0.5">
                        {{ __('teams.title') }}
                    </p>
                    <x-demo-hint>
                        {{ __('teams.main_view_desc') }}
                    </x-demo-hint>
                </div>
            </div>
            <a href="{{ route('teams.create') }}"
                class="flex items-center gap-2 bg-violet-600 hover:bg-violet-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all shadow-lg shadow-violet-500/20 active:scale-95 shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span class="hidden sm:inline">{{ __('teams.create') }}</span>
            </a>
        </div>
    </x-slot>

    @if ($teams->isEmpty())
        <div class="flex flex-col items-center justify-center py-24 text-center">
            <div class="w-20 h-20 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-400 dark:text-gray-600"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h2 class="text-lg font-semibold text-gray-700 dark:text-gray-300 heading mb-2">{{ __('teams.no_teams') }}
            </h2>
            <p class="text-gray-500 text-sm max-w-sm mb-6">{{ __('teams.create_first') }}</p>
            <a href="{{ route('teams.create') }}"
                class="bg-violet-600 hover:bg-violet-500 text-white text-sm font-medium px-6 py-2.5 rounded-xl transition-all">
                {{ __('teams.create') }}
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5" id="teams-grid">
            @foreach ($teams as $team)
                @php
                    $total = $team->tasks()->count();
                    $done = $team->tasks()->where('status', 'completed')->count();
                    $progress = $total > 0 ? round(($done / $total) * 100) : 0;
                    $teamColor = $team->getAccentColor();
                    // Calcular versión más oscura para gradientes/hovers
                    $hex = ltrim($teamColor, '#');
                    if (strlen($hex) === 3) {
                        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                    }
                    $r = hexdec(substr($hex, 0, 2));
                    $g = hexdec(substr($hex, 2, 2));
                    $b = hexdec(substr($hex, 4, 2));
                    $teamColorDark = sprintf('#%02x%02x%02x', max(0, (int)($r * 0.82)), max(0, (int)($g * 0.82)), max(0, (int)($b * 0.82)));
                @endphp
                <div data-id="{{ $team->id }}"
                    style="--team-card-color: {{ $teamColor }}; --team-card-color-dark: {{ $teamColorDark }};"
                    class="group bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 flex flex-col gap-4 transition-all hover:shadow-xl hover:shadow-[var(--team-card-color)]/10"
                    onmouseenter="this.style.borderColor = '{{ $teamColor }}'"
                    onmouseleave="this.style.borderColor = ''">
                    <div class="flex items-start justify-between group/header cursor-grab active:cursor-grabbing"
                        data-team-handle>
                        <div
                            style="background: linear-gradient(135deg, {{ $teamColor }}, {{ $teamColorDark }});"
                            class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold text-sm shadow-sm">
                            {{ strtoupper(substr($team->name, 0, 2)) }}
                        </div>
                        <div class="flex items-center gap-2">
                            <button @click.stop="toggleTeamFavorite({{ $team->id }})" 
                                class="group/fav p-1.5 rounded-xl transition-all duration-200 {{ auth()->user()->favorite_team_id === $team->id ? 'bg-amber-50 dark:bg-amber-900/20 text-amber-500' : 'bg-gray-50 dark:bg-gray-800 text-gray-400 hover:text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-900/20' }}"
                                title="{{ __('teams.mark_favorite') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ auth()->user()->favorite_team_id === $team->id ? 'fill-current' : 'group-hover/fav:fill-amber-500/30' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                </svg>
                            </button>

                            <a href="{{ route('teams.members', $team) }}"
                                class="text-xs text-gray-600 dark:text-gray-500 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-gray-300 px-2 py-1 rounded-full transition-colors"
                                title="{{ __('teams.members') }}" @click.stop>
                                {{ __('teams.members_count', ['count' => $team->members->count()]) }}
                            </a>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('teams.dashboard', $team) }}">
                            <h3
                                class="text-base font-semibold text-gray-900 dark:text-white heading transition-colors"
                                onmouseenter="this.style.color = '{{ $teamColor }}'"
                                onmouseleave="this.style.color = ''">
                                {{ $team->name }}</h3>
                        </a>
                        @if ($team->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">
                                {{ $team->description }}</p>
                        @endif
                    </div>
                    <!-- Progress bar -->
                    <div>
                        <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 mb-1.5">
                            <span>{{ __('teams.tasks_count', ['count' => $total]) }}</span>
                            <span>{{ $progress }}%</span>
                        </div>
                        <div class="h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                            <div class="h-full rounded-full"
                                style="width: {{ $progress }}%; background: linear-gradient(to right, {{ $teamColor }}, {{ $teamColorDark }}); transition: none !important;"></div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 pt-1">
                        <!-- Dashboard/Escritorio -->
                        <a href="{{ route('teams.time-reports', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('teams.dashboard') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                            </svg>
                        </a>

                        <!-- Foro -->
                        <a href="{{ route('teams.forum.index', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('teams.forum') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                            </svg>
                        </a>

                        <!-- {{ __("Files") }} -->
                        <a href="{{ route('teams.expedientes.index', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('teams.expedientes') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </a>

                        <!-- Circuitos -->
                        <a href="{{ route('teams.circuits.index', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="Circuitos">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </a>

                        <!-- Tareas -->
                        <a href="{{ route('teams.activities.index', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('navigation.task_list') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </a>

                        <!-- Eisenhower Matrix -->
                        <a href="{{ route('teams.eisenhower', $team) }}" @click.stop
                            style="background-color: {{ $teamColor }}15; color: {{ $teamColor }}; border-color: {{ $teamColor }}30;"
                            class="flex-1 flex items-center justify-center py-2 rounded-xl transition-all border"
                            title="{{ __('teams.eisenhower_matrix') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                        </a>

                        <!-- Gantt -->
                        <a href="{{ route('teams.gantt', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('navigation.gantt') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10M3 14h18M11 18h10M3 6h6" />
                            </svg>
                        </a>

                        <!-- Kanban -->
                        <a href="{{ route('teams.kanban', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('navigation.kanban') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 012 2h2a2 2 0 012-2V7a2 2 0 01-2-2h-2a2 2 0 01-2 2" />
                            </svg>
                        </a>

                        <!-- {{ __("Surveys") }} -->
                        @if($team->settings['surveys_enabled'] ?? false)
                        <a href="{{ route('teams.surveys.index', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('teams.surveys') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </a>
                        @endif

                        <!-- {{ __("Appointments") }} Previas -->
                        @if(auth()->user()->canAccessAppointmentsForTeam($team->id))
                            <a href="{{ route('appointments.index', $team) }}" @click.stop
                                class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                                title="{{ __('teams.appointments') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </a>
                        @endif

                        <!-- Dietas y Desplazamientos -->
                        @if(auth()->user()->hasAllowancesEnabledForTeam($team->id))
                            <a href="{{ route('teams.allowances.reports', $team) }}" @click.stop
                                class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-teal-700 dark:text-teal-300 rounded-xl hover:bg-teal-50 dark:hover:bg-teal-900/30 transition-all border border-gray-200 dark:border-gray-700"
                                title="Dietas y Desplazamientos">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </a>
                        @endif

                        <!-- Miembros -->
                        <a href="{{ route('teams.members', $team) }}" @click.stop
                            class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                            title="{{ __('teams.members') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </a>

                        @can('update', $team)
                            <!-- Config -->
                            <a href="{{ route('teams.edit', $team) }}" @click.stop
                                class="flex-1 flex items-center justify-center py-2 bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition-all border border-gray-200 dark:border-gray-700"
                                title="{{ __('teams.settings') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37a1.724 1.724 0 002.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </a>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-8">{{ $teams->links() }}</div>

        @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const grid = document.getElementById('teams-grid');
                if (!grid) return;

                new Sortable(grid, {
                    animation: 250,
                    ghostClass: 'opacity-40',
                    chosenClass: 'scale-[1.02]',
                    dragClass: 'shadow-2xl',
                    handle: '[data-team-handle]',
                    delay: 200,
                    delayOnTouchOnly: true,
                    touchStartThreshold: 5,
                    onEnd: function() {
                        const order = Array.from(grid.querySelectorAll('[data-id]')).map(el => el.dataset.id);
                        
                        fetch('{{ route('teams.update-order') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ order: order })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Optional: simple success toast or feedback
                                console.log('Orden guardado');
                            }
                        })
                        .catch(err => console.error('Error guardando orden:', err));
                    }
                });
            });

            // Add global handler for favoritism
            window.toggleTeamFavorite = function(teamId) {
                const url = `/teams/${teamId}/favorite`;
                
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Simple reload to update all headers and states consistently
                        window.location.reload();
                    }
                })
                .catch(err => {
                    console.error('Error toggling favorite:', err);
                });
            };
        </script>
        @endpush
    @endif
</x-app-layout>
