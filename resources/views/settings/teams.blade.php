<x-app-layout>
    @section('title', __('teams.team_title'))

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-violet-100 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 rounded-xl shadow-sm border border-violet-200 dark:border-violet-800/30">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white heading">{{ __('teams.team') }}</h1>
                <x-demo-hint>
                    {{ __('teams.team_management_desc') }}
                </x-demo-hint>
                </div>
            </div>
            <div>
                <a href="{{ route('teams.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white text-sm font-bold rounded-xl transition-all shadow-lg shadow-violet-500/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    {{ __('teams.new_team') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12 px-4" x-data="{ 
        tab: '{{ request('tab', 'list') }}',
        saveTab() {
            sessionStorage.setItem('settingsTeamsTab', this.tab);
        },
        init() {
            const savedTab = sessionStorage.getItem('settingsTeamsTab');
            if (savedTab) {
                this.tab = savedTab;
            }
        }
    }">
        <div class="w-full max-w-[1920px] mx-auto">
            @include('settings.partials.tabs')

            <!-- Pestañas Internas -->
            <div class="-mx-4 sm:mx-0 mb-8 overflow-hidden">
                <div class="overflow-x-auto px-4 sm:px-0 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                    <div class="flex items-center gap-2 bg-gray-100/50 dark:bg-gray-800/50 p-1.5 rounded-2xl border border-gray-200/50 dark:border-gray-700/50 w-max min-w-full sm:min-w-0 sm:w-fit">
                <button @click="tab = 'list'; saveTab()" 
                    :class="tab === 'list' ? 'bg-white dark:bg-gray-900 text-violet-600 dark:text-violet-400 shadow-sm border border-gray-100 dark:border-gray-800' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                    {{ __('Teams Directory') }}
                </button>
                <button @click="tab = 'authorizations'; saveTab()" 
                    :class="tab === 'authorizations' ? 'bg-white dark:bg-gray-900 text-violet-600 dark:text-violet-400 shadow-sm border border-gray-100 dark:border-gray-800' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                    {{ __('Authorizations & Modules') }}
                </button>
                    </div>
                </div>
            </div>

            <!-- TAB: DIRECTORIO -->
            <div x-show="tab === 'list'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                <div class="mb-6 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-4 shadow-sm">
                    <form action="{{ route('settings.teams') }}" method="GET" class="flex flex-wrap items-center gap-3">
                        <div class="relative flex-1 min-w-[250px]">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text" name="search" value="{{ request('search') }}" 
                                class="block w-full pl-9 pr-3 py-2 text-sm border border-gray-100 dark:border-gray-800 rounded-xl bg-gray-50/50 dark:bg-gray-800/50 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 transition-all"
                                placeholder="{{ __('teams.search_placeholder') }}">
                        </div>
                        
                        <select name="per_page" onchange="this.form.submit()"
                            class="text-sm bg-gray-50/50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800 rounded-xl px-3 pr-12 py-2 focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 outline-none text-gray-700 dark:text-gray-300 cursor-pointer">
                            <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                            <option value="25" {{ request('per_page', 25) == 25 || request('per_page') == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                        </select>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="px-5 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-black uppercase tracking-widest rounded-xl transition-all shadow-lg shadow-violet-500/20">
                                {{ __('Filter') }}
                            </button>
                            @if(request()->anyFilled(['search', 'per_page']))
                                <a href="{{ route('settings.teams') }}" class="px-4 py-2 text-xs font-bold text-gray-500 hover:text-red-500 transition-colors uppercase tracking-widest">
                                    {{ __('Clear') }}
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800">
                                    @foreach([
                                        'name' => __('teams.team'),
                                        'created_at' => __('auth.created_at')
                                    ] as $field => $label)
                                        <th class="px-6 py-4">
                                            <a href="{{ request()->fullUrlWithQuery(['sort' => $field, 'direction' => $sort === $field && $direction === 'asc' ? 'desc' : 'asc']) }}" 
                                            class="flex items-center gap-1.5 text-xs font-black uppercase tracking-widest leading-none {{ $sort === $field ? 'text-violet-600 dark:text-violet-400' : 'text-gray-500 dark:text-gray-400' }} hover:text-violet-500 transition-colors group">
                                                {{ $label }}
                                                <div class="flex flex-col {{ $sort === $field ? 'opacity-100' : 'opacity-0 group-hover:opacity-50' }} transition-opacity">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2 {{ $sort === $field && $direction === 'asc' ? 'text-violet-600' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
                                                    </svg>
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2 -mt-1 {{ $sort === $field && $direction === 'desc' ? 'text-violet-600' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                            </a>
                                        </th>
                                    @endforeach
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">{{ __('Creator') }}</th>
                                    <th class="px-6 py-4">
                                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'members_count', 'direction' => $sort === 'members_count' && $direction === 'asc' ? 'desc' : 'asc']) }}" 
                                        class="flex items-center gap-1.5 text-xs font-black uppercase tracking-widest leading-none {{ $sort === 'members_count' ? 'text-violet-600 dark:text-violet-400' : 'text-gray-500 dark:text-gray-400' }} hover:text-violet-500 transition-colors group">
                                            {{ __('Members') }}
                                            <div class="flex flex-col {{ $sort === 'members_count' ? 'opacity-100' : 'opacity-0 group-hover:opacity-50' }} transition-opacity">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2 {{ $sort === 'members_count' && $direction === 'asc' ? 'text-violet-600' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
                                                </svg>
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2 -mt-1 {{ $sort === 'members_count' && $direction === 'desc' ? 'text-violet-600' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        </a>
                                    </th>
                                    <th class="px-6 py-4">
                                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'tasks_count', 'direction' => $sort === 'tasks_count' && $direction === 'asc' ? 'desc' : 'asc']) }}" 
                                        class="flex items-center gap-1.5 text-xs font-black uppercase tracking-widest leading-none {{ $sort === 'tasks_count' ? 'text-violet-600 dark:text-violet-400' : 'text-gray-500 dark:text-gray-400' }} hover:text-violet-500 transition-colors group">
                                            {{ __('Tasks') }}
                                            <div class="flex flex-col {{ $sort === 'tasks_count' ? 'opacity-100' : 'opacity-0 group-hover:opacity-50' }} transition-opacity">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2 {{ $sort === 'tasks_count' && $direction === 'asc' ? 'text-violet-600' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd" />
                                                </svg>
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2 -mt-1 {{ $sort === 'tasks_count' && $direction === 'desc' ? 'text-violet-600' : 'text-gray-300' }}" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        </a>
                                    </th>
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($teams as $team)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-2xl bg-violet-100 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 flex items-center justify-center font-black text-xs uppercase shadow-sm">
                                                    {{ substr($team->name, 0, 2) }}
                                                </div>
                                                <div>
                                                    <a href="{{ auth()->user()->can('view', $team) ? route('teams.show', $team) : route('teams.edit', $team) }}" class="text-sm font-bold text-gray-900 dark:text-white hover:text-violet-600 transition-colors inline-flex items-center gap-2">
                                                        <span>{{ $team->name }}</span>
                                                    </a>
                                                    <div class="text-[10px] text-gray-400 uppercase font-black tracking-tight mt-0.5">
                                                        {{ $team->slug }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $team->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $team->creator->name ?? __('System') }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                                {{ $team->members_count }} {{ __('members') }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-100 text-violet-800 dark:bg-violet-900/30 dark:text-violet-400 border border-violet-200 dark:border-violet-800">
                                                {{ $team->tasks_count }} {{ __('tasks') }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1">
                                                <a href="{{ route('teams.edit', $team) }}" class="inline-flex items-center p-2 text-gray-400 hover:text-violet-600 dark:hover:text-violet-400 transition-all">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>
                                                
                                                <form action="{{ route('teams.destroy', $team) }}" method="POST" class="inline" id="delete-team-{{ $team->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" 
                                                        onclick="confirmDelete({{ $team->id }}, '{{ addslashes($team->name) }}')"
                                                        class="inline-flex items-center p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-all">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($teams->hasPages())
                        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                            {{ $teams->appends(['tab' => 'list'])->links() }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- TAB: AUTORIZACIONES Y MODULOS -->
            <div x-show="tab === 'authorizations'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" style="display: none;">
                <!-- Bulk Actions -->
                <div class="mb-8">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="p-1.5 bg-violet-100 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 rounded-xl">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </span>
                        <h2 class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase tracking-widest">{{ __('teams.global_bulk_actions') }}</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                        <!-- WhatsApp -->
                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-600 dark:text-gray-300">{{ __('WhatsApp Premium') }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-auto">
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="has_whatsapp">
                                    <input type="hidden" name="value" value="1">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/30 border border-emerald-150 dark:border-emerald-800/80 rounded-xl text-[9px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400 transition-all shadow-sm">
                                        {{ __('teams.enable_all') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="has_whatsapp">
                                    <input type="hidden" name="value" value="0">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-gray-50 hover:bg-gray-100 dark:bg-gray-850 border border-gray-200 dark:border-gray-700/85 rounded-xl text-[9px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 transition-all shadow-sm">
                                        {{ __('teams.disable') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Encuestas -->
                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-600 dark:text-gray-300">{{ __('teams.surveys') }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-auto">
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="surveys_enabled">
                                    <input type="hidden" name="value" value="1">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/30 border border-blue-150 dark:border-blue-800/80 rounded-xl text-[9px] font-black uppercase tracking-wider text-blue-600 dark:text-blue-400 transition-all shadow-sm">
                                        {{ __('teams.enable_all') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="surveys_enabled">
                                    <input type="hidden" name="value" value="0">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-gray-50 hover:bg-gray-100 dark:bg-gray-850 border border-gray-200 dark:border-gray-700/85 rounded-xl text-[9px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 transition-all shadow-sm">
                                        {{ __('teams.disable') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Citas Previas -->
                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-violet-500"></span>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-600 dark:text-gray-300">{{ __('teams.appointments') }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-auto">
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="has_appointments">
                                    <input type="hidden" name="value" value="1">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-violet-50 hover:bg-violet-100 dark:bg-violet-950/30 border border-violet-150 dark:border-violet-800/80 rounded-xl text-[9px] font-black uppercase tracking-wider text-violet-600 dark:text-violet-400 transition-all shadow-sm">
                                        {{ __('teams.enable_all') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="has_appointments">
                                    <input type="hidden" name="value" value="0">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-gray-50 hover:bg-gray-100 dark:bg-gray-850 border border-gray-200 dark:border-gray-700/85 rounded-xl text-[9px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 transition-all shadow-sm">
                                        {{ __('teams.disable') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Micrositios -->
                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-pink-500"></span>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-600 dark:text-gray-300">{{ __('teams.microsites') }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-auto">
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="microsites_enabled">
                                    <input type="hidden" name="value" value="1">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-pink-50 hover:bg-pink-100 dark:bg-pink-950/30 border border-pink-150 dark:border-pink-800/80 rounded-xl text-[9px] font-black uppercase tracking-wider text-pink-600 dark:text-pink-400 transition-all shadow-sm">
                                        {{ __('teams.enable_all') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="microsites_enabled">
                                    <input type="hidden" name="value" value="0">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-gray-50 hover:bg-gray-100 dark:bg-gray-850 border border-gray-200 dark:border-gray-700/85 rounded-xl text-[9px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 transition-all shadow-sm">
                                        {{ __('teams.disable') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Dietas y Desplazamientos -->
                        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl p-5 shadow-sm flex flex-col justify-between gap-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-600 dark:text-gray-300">Dietas</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 mt-auto">
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="allowances_enabled">
                                    <input type="hidden" name="value" value="1">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-teal-50 hover:bg-teal-100 dark:bg-teal-950/30 border border-teal-150 dark:border-teal-800/80 rounded-xl text-[9px] font-black uppercase tracking-wider text-teal-600 dark:text-teal-400 transition-all shadow-sm">
                                        {{ __('teams.enable_all') }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('settings.teams.bulk-settings') }}" class="w-full">
                                    @csrf
                                    <input type="hidden" name="setting" value="allowances_enabled">
                                    <input type="hidden" name="value" value="0">
                                    <button type="submit" class="w-full px-2 py-2.5 bg-gray-50 hover:bg-gray-100 dark:bg-gray-850 border border-gray-200 dark:border-gray-700/85 rounded-xl text-[9px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 transition-all shadow-sm">
                                        {{ __('teams.disable') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Toggles individuales por equipo -->
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-3xl overflow-hidden shadow-sm mt-8">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-transparent">
                        <h3 class="text-sm font-black text-gray-800 dark:text-gray-200">{{ __('Individual Authorizations') }}</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-gray-800/20 border-b border-gray-200 dark:border-gray-800">
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">{{ __('Team') }}</th>
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 text-center">{{ __('WhatsApp') }}</th>
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 text-center">{{ __('Surveys') }}</th>
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 text-center">{{ __('Appointments') }}</th>
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 text-center">{{ __('Microsites') }}</th>
                                    <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400 text-center">Dietas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach ($teams as $team)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-xl bg-violet-100 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 flex items-center justify-center font-black text-[10px] uppercase shadow-sm">
                                                    {{ substr($team->name, 0, 2) }}
                                                </div>
                                                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $team->name }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <form method="POST" action="{{ route('settings.teams.toggle-setting', $team) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="setting" value="has_whatsapp">
                                                <label class="relative inline-flex items-center cursor-pointer" title="{{ __('Toggle :module', ['module' => 'WhatsApp']) }}">
                                                    <input type="checkbox" onchange="this.form.submit()" class="sr-only peer" {{ ($team->settings['has_whatsapp'] ?? false) ? 'checked' : '' }}>
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                                                </label>
                                            </form>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <form method="POST" action="{{ route('settings.teams.toggle-setting', $team) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="setting" value="surveys_enabled">
                                                <label class="relative inline-flex items-center cursor-pointer" title="{{ __('Toggle :module', ['module' => __('Surveys')]) }}">
                                                    <input type="checkbox" onchange="this.form.submit()" class="sr-only peer" {{ ($team->settings['surveys_enabled'] ?? false) ? 'checked' : '' }}>
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-blue-500"></div>
                                                </label>
                                            </form>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <form method="POST" action="{{ route('settings.teams.toggle-setting', $team) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="setting" value="has_appointments">
                                                <label class="relative inline-flex items-center cursor-pointer" title="{{ __('Toggle :module', ['module' => __('Appointments')]) }}">
                                                    <input type="checkbox" onchange="this.form.submit()" class="sr-only peer" {{ ($team->settings['has_appointments'] ?? false) ? 'checked' : '' }}>
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-violet-500"></div>
                                                </label>
                                            </form>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <form method="POST" action="{{ route('settings.teams.toggle-setting', $team) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="setting" value="microsites_enabled">
                                                <label class="relative inline-flex items-center cursor-pointer" title="{{ __('Toggle :module', ['module' => __('Microsites')]) }}">
                                                    <input type="checkbox" onchange="this.form.submit()" class="sr-only peer" {{ ($team->settings['microsites_enabled'] ?? false) ? 'checked' : '' }}>
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-pink-500"></div>
                                                </label>
                                            </form>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <form method="POST" action="{{ route('settings.teams.toggle-setting', $team) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="setting" value="allowances_enabled">
                                                <label class="relative inline-flex items-center cursor-pointer" title="Activar/Desactivar Dietas y Desplazamientos">
                                                    <input type="checkbox" onchange="this.form.submit()" class="sr-only peer" {{ ($team->settings['allowances_enabled'] ?? false) ? 'checked' : '' }}>
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-teal-500"></div>
                                                </label>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($teams->hasPages())
                        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/50">
                            {{ $teams->appends(['tab' => 'authorizations'])->links() }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        function confirmDelete(teamId, teamName) {
            Swal.fire({
                title: '{{ __('teams.delete_team_confirm') }}',
                text: "{{ __('teams.delete_team_message', ['team' => '{team}']) }}".replace('{team}', teamName),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: '{{ __('teams.confirm_delete') }}',
                cancelButtonText: '{{ __('teams.cancel') }}',
                background: document.documentElement.classList.contains('dark') ? '#111827' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#ffffff' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-team-' + teamId).submit();
                }
            });
        }

        // Persist scroll position across form submissions
        document.addEventListener('DOMContentLoaded', function() {
            const scrollPos = sessionStorage.getItem('settingsTeamsScrollPos');
            if (scrollPos) {
                setTimeout(() => window.scrollTo({ top: parseInt(scrollPos), behavior: 'instant' }), 10);
            }
        });
        window.addEventListener('beforeunload', () => {
            sessionStorage.setItem('settingsTeamsScrollPos', window.scrollY);
        });
    </script>
    @endpush
</x-app-layout>
