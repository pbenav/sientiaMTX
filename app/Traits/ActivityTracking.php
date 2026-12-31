<?php

namespace App\Traits;

/**
 * Trait ActivityTracking
 *
 * Proporciona métodos para calcular el tiempo total rastreado en actividades
 * y sus hijos, tanto en segundos como en formato legible humano.
 */
trait ActivityTracking
{
    /**
     * Calcula el total de segundos rastreados en esta actividad y sus hijos.
     * Suma los registros de tiempo propios (con end_at definido) más los de los hijos.
     */
    public function totalTrackedSeconds(): int
    {
        // Own logs
        if ($this->relationLoaded('timeLogs')) {
            $ownSeconds = (int) $this->timeLogs->filter(fn($log) => $log->end_at !== null)
                ->sum(fn($log) => max(0, $log->start_at->diffInSeconds($log->end_at, false)));
        } elseif ($this->exists) {
            $ownSeconds = (int) $this->timeLogs()->whereNotNull('end_at')->get()
                ->sum(fn($log) => max(0, $log->start_at->diffInSeconds($log->end_at, false)));
        } else {
            $ownSeconds = 0;
        }

        // Children logs
        $childrenSeconds = 0;
        if ($this->relationLoaded('children')) {
            $childrenSeconds = (int) $this->children->sum(fn($child) => $child->totalTrackedSeconds());
        } elseif ($this->exists && $this->children()->exists()) {
             $childrenIds = $this->children()->pluck('id');
             $childrenLogs = \App\Models\TimeLog::whereIn('task_id', $childrenIds)->whereNotNull('end_at')->get();
             $childrenSeconds = (int) $childrenLogs->sum(fn($log) => max(0, $log->start_at->diffInSeconds($log->end_at, false)));
        }

        return $ownSeconds + $childrenSeconds;
    }

    /**
     * Devuelve el tiempo total rastreado en formato legible (ej: "2h 30m" o "45m").
     */
    public function totalTrackedTimeHuman(): string
    {
        $seconds = $this->totalTrackedSeconds();
        if ($seconds === 0) return '0s';

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        
        $parts = [];
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        if ($minutes > 0 || $hours > 0) {
            $parts[] = "{$minutes}m";
        }
        $parts[] = "{$secs}s";
        
        return implode(' ', $parts);
    }

    /**
     * Calcula los segundos rastreados por un usuario específico (por defecto, el autenticado) en esta actividad y sus hijos.
     */
    public function trackedSecondsByUser($userId = null): int
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) return 0;

        // Own logs by this user
        $ownSeconds = (int) $this->timeLogs()->where('user_id', $userId)->whereNotNull('end_at')->get()
            ->sum(fn($log) => max(0, $log->start_at->diffInSeconds($log->end_at, false)));

        // Children logs by this user
        $childrenSeconds = 0;
        if ($this->children()->exists()) {
             $childrenIds = $this->children()->pluck('id');
             $childrenLogs = \App\Models\TimeLog::whereIn('task_id', $childrenIds)->where('user_id', $userId)->whereNotNull('end_at')->get();
             $childrenSeconds = (int) $childrenLogs->sum(fn($log) => max(0, $log->start_at->diffInSeconds($log->end_at, false)));
        }

        return $ownSeconds + $childrenSeconds;
    }

    /**
     * Devuelve el tiempo rastreado por un usuario en formato legible (ej: "2h 30m" o "45m").
     */
    public function trackedTimeHumanByUser($userId = null): string
    {
        $seconds = $this->trackedSecondsByUser($userId);
        if ($seconds === 0) return '0s';

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        
        $parts = [];
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        if ($minutes > 0 || $hours > 0) {
            $parts[] = "{$minutes}m";
        }
        $parts[] = "{$secs}s";
        
        return implode(' ', $parts);
    }

    /**
     * Obtiene el tiempo total rastreado HOY por TODOS los usuarios en esta actividad y sus hijos.
     */
    public function totalTrackedTimeTodaySeconds(): int
    {
        if ($this->relationLoaded('timeLogs')) {
            $own = (int) $this->timeLogs
                ->filter(fn($log) => $log->start_at && $log->start_at->isToday())
                ->sum(fn($log) => $log->end_at ? max(0, $log->start_at->diffInSeconds($log->end_at, false)) : max(0, $log->start_at->diffInSeconds(now(), false)));
        } elseif ($this->exists) {
            $own = (int) $this->timeLogs()
                ->where('start_at', '>=', now()->startOfDay())
                ->get()
                ->sum(fn($log) => $log->end_at ? max(0, $log->start_at->diffInSeconds($log->end_at, false)) : max(0, $log->start_at->diffInSeconds(now(), false)));
        } else {
            $own = 0;
        }

        $childrenSeconds = 0;
        if ($this->relationLoaded('children')) {
            $childrenSeconds = (int) $this->children->sum(fn($child) => $child->totalTrackedTimeTodaySeconds());
        } elseif ($this->exists && $this->children()->exists()) {
            $childrenIds = $this->children()->pluck('id');
            $childrenLogs = \App\Models\TimeLog::whereIn('task_id', $childrenIds)
                ->where('start_at', '>=', now()->startOfDay())
                ->get();
            $childrenSeconds = (int) $childrenLogs->sum(fn($log) => $log->end_at ? max(0, $log->start_at->diffInSeconds($log->end_at, false)) : max(0, $log->start_at->diffInSeconds(now(), false)));
        }

        return $own + $childrenSeconds;
    }

    /**
     * Devuelve el tiempo rastreado HOY en formato legible (ej: "2h 30m", "45m" o "14s").
     */
    public function totalTrackedTimeTodayHuman(): string
    {
        $seconds = $this->totalTrackedTimeTodaySeconds();
        if ($seconds === 0) return '0s';

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return "{$hours}h {$minutes}m";
        }
        if ($minutes > 0) {
            return "{$minutes}m";
        }
        return "{$secs}s";
    }
}
