<div x-data="{ 
    taskId: {{ $activity->id }},
    loading: false,
    
    get isActive() { return (window.Alpine && Alpine.store('timer')) ? Alpine.store('timer').activeTaskId == this.taskId : false },
    get elapsed() { return this.isActive ? (Alpine.store('timer')?.elapsed ?? 0) : 0 },
    humanTime: '{{ $activity->totalTrackedTimeHuman() }}',

    init() {
        window.addEventListener('time-updated', (e) => {
            if (e.detail.taskId == this.taskId && e.detail.humanTime) {
                this.humanTime = e.detail.humanTime;
            }
        });
    },

    toggle() {
        this.loading = true;
        fetch('{{ route('time-logs.toggle-task', $activity, false) }}', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}' 
            },
            body: JSON.stringify({ intent: this.isActive ? 'stop' : 'start' })
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.status === 'error' || data.success === false) {
                const msg = data.message || 'Error al actualizar el contador';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Ups...', text: msg });
                } else {
                    alert(msg);
                }
            } else if (data.status === 'started') {
                window.dispatchEvent(new CustomEvent('task-started', { 
                    detail: { 
                        taskId: this.taskId, 
                        initialSeconds: data.total_elapsed || 0,
                        totalHumanTime: data.total_human_time,
                        totalTodayHuman: data.total_today_human,
                        userSeconds: data.user_task_seconds
                    } 
                }));
                if (data.workday_started) {
                    window.dispatchEvent(new CustomEvent('workday-toggled', { detail: { working: true } }));
                }
            } else {
                if (data.total_human_time) {
                    this.humanTime = data.total_human_time;
                    window.dispatchEvent(new CustomEvent('time-updated', { detail: { taskId: this.taskId, humanTime: data.total_human_time } }));
                }
                if (window.Alpine && Alpine.store('timer')) Alpine.store('timer').stop();
                window.dispatchEvent(new CustomEvent('task-stopped', { 
                    detail: { 
                        taskId: this.taskId,
                        totalHumanTime: data.total_human_time,
                        totalTodayHuman: data.total_today_human,
                        userSeconds: data.user_task_seconds
                    } 
                }));
            }
            this.loading = false;
        })
        .catch(err => {
            console.error('Error toggling task:', err);
            this.loading = false;
        });
    },

    formatTime(seconds) {
        if (!seconds) return '0s';
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;
        return (h > 0 ? h + 'h ' : '') + (m > 0 || h > 0 ? m + 'm ' : '') + s + 's';
    }
}" 
class="flex flex-col items-end gap-1">
    
    <div class="flex items-center gap-1.5">
        <!-- Human Time Accumulator (Static or Dynamic) -->
        <template x-if="!isActive">
            <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500" title="{{ __('Tiempo total acumulado') }}" x-text="humanTime"></span>
        </template>
        <template x-if="isActive && Alpine.store('timer')?.timer">
            <span class="text-[10px] font-bold text-violet-500 animate-pulse" x-cloak x-text="formatTime(elapsed)"></span>
        </template>

        <!-- Toggle Button -->
        <button @click.stop="toggle()" :disabled="loading"
                class="p-1.5 rounded-lg transition-all duration-300 shadow-sm border group relative overflow-hidden"
                :title="isActive ? '{{ __('tasks.stop_task_tracking') }}' : '{{ __('tasks.start_task_tracking') }}'"
                :class="isActive 
                    ? 'bg-red-600 border-red-500 text-white hover:bg-red-700 animate-pulse-subtle shadow-lg shadow-red-500/20' 
                    : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400 hover:border-violet-500 hover:text-violet-500'">
            
            <template x-if="!loading">
                <div class="flex items-center justify-center gap-1.5 relative z-10">
                    <svg x-show="!isActive" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    
                    <svg x-show="isActive" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        <rect x="9" y="9" width="6" height="6" rx="1" stroke-width="2.5" />
                    </svg>

                    <!-- Recording Dot inside button when running -->
                    <div x-show="isActive" class="w-1 h-1 rounded-full bg-white animate-ping ml-0.5" x-cloak></div>
                </div>
            </template>

            <template x-if="loading">
                <svg class="animate-spin h-3.5 w-3.5 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </template>
        </button>
    </div>
</div>

