<?php

namespace App\Observers;

use App\Models\Activity;
use App\Models\Task;

class ActivityObserver
{
    /** Indica si se está ejecutando una sincronización en curso para evitar recursión */
    public static bool $isSyncing = false;

    /**
     * Sincroniza el porcentaje de progreso y el estado antes de guardar.
     */
    public function saving(Activity $activity): void
    {
        // Garantizar que toda actividad hija herede estrictamente el expediente de su padre.
        if (!empty($activity->parent_id)) {
            $parent = $activity->parent ?? \App\Models\Activity::find($activity->parent_id);
            if ($parent && $activity->expediente_id !== $parent->expediente_id) {
                $activity->expediente_id = $parent->expediente_id;
            }
        }

        $completedStatuses = array_unique(array_merge(Activity::ALL_CONCLUDED_STATUSES, ['done', 'accepted', 'finished']));
        $pendingStatuses = ['pending', 'todo', 'draft', 'scheduled', 'proposed'];
        $inProgressStatuses = ['in_progress', 'review', 'submitted'];

        $statusChanged = $activity->isDirty('status');
        $progressChanged = $activity->isDirty('progress_percentage');

        if ($statusChanged || $progressChanged) {
            $statusValue = $activity->status_value;
            $progress = $activity->progress_percentage;

            if ($statusChanged && !$progressChanged) {
                // Cambio explícito de estado (ej. bulk update o selector): ajustar progreso, nunca revertir el nuevo estado
                if (in_array($statusValue, $completedStatuses) && $progress < 100) {
                    $activity->progress_percentage = 100;
                } elseif (in_array($statusValue, $pendingStatuses) && $progress > 0) {
                    $activity->progress_percentage = 0;
                } elseif (in_array($statusValue, $inProgressStatuses) && ($progress == 100 || ($activity->type === 'allowance' && $statusValue === 'submitted' && $progress === 0))) {
                    $activity->progress_percentage = 50;
                }
            } elseif ($progressChanged && !$statusChanged) {
                // Cambio explícito de progreso (ej. slider): ajustar estado, nunca revertir el nuevo progreso
                if ($progress == 100 && !in_array($statusValue, $completedStatuses)) {
                    $this->updateStatusValue($activity, $activity->type === 'allowance' ? 'paid' : 'completed');
                } elseif ($progress > 0 && $progress < 100 && in_array($statusValue, $pendingStatuses)) {
                    $this->updateStatusValue($activity, $activity->type === 'allowance' ? 'submitted' : 'in_progress');
                } elseif ($progress == 0 && in_array($statusValue, array_merge($inProgressStatuses, $completedStatuses))) {
                    $this->updateStatusValue($activity, 'pending');
                }
            } else {
                // Ambos cambiaron simultáneamente
                if (in_array($statusValue, $completedStatuses) && $progress < 100) {
                    $activity->progress_percentage = 100;
                    $progress = 100;
                }
                if ($activity->type === 'allowance' && $statusValue === 'submitted' && $progress === 0) {
                    $activity->progress_percentage = 50;
                    $progress = 50;
                }

                if ($progress == 100 && !in_array($statusValue, $completedStatuses)) {
                    $this->updateStatusValue($activity, $activity->type === 'allowance' ? 'paid' : 'completed');
                } elseif ($progress > 0 && $progress < 100 && in_array($statusValue, $pendingStatuses)) {
                    $this->updateStatusValue($activity, $activity->type === 'allowance' ? 'submitted' : 'in_progress');
                } elseif ($progress == 0 && in_array($statusValue, array_merge($inProgressStatuses, $completedStatuses))) {
                    $this->updateStatusValue($activity, 'pending');
                }
            }
        }

        // Sincronizar estado archivado: si no es un estado concluido, no debe estar archivado
        if (!in_array($activity->status_value, $completedStatuses) && $activity->is_archived) {
            $activity->is_archived = false;
        }
    }

    private function updateStatusValue(Activity $activity, string $newValue): void
    {
        $status = $activity->status;
        if (is_array($status)) {
            $status['value'] = $newValue;
            $activity->status = $status;
        } else {
            $activity->status = ['value' => $newValue];
        }
    }

    /**
     * Sincroniza los cambios de una actividad con su tarea asociada en activity_task_mapping.
     * Actualiza datos, asignaciones y etiquetas de la tarea.
     */
    public function saved(Activity $activity): void
    {
        // Si el expediente de un padre cambia, propagarlo a todos sus hijos directos
        if ($activity->wasChanged('expediente_id') || $activity->wasChanged('parent_id')) {
            foreach ($activity->children as $child) {
                if ($child->expediente_id !== $activity->expediente_id) {
                    $child->expediente_id = $activity->expediente_id;
                    $child->save(); // Esto disparará su propio observer (y sincronización legacy)
                }
            }
        }

        if (static::$isSyncing || TaskObserver::$isSyncing) {
            return;
        }

        static::$isSyncing = true;

        try {
            if ($activity->type === 'task') {
                $mapping = \DB::table('activity_task_mapping')
                    ->where('activity_id', $activity->id)
                    ->first();

                if ($mapping) {
                    $task = Task::withTrashed()->find($mapping->task_id);
                    if ($task) {
                        $taskParentId = null;
                        if ($activity->parent_id) {
                            $parentMap = \DB::table('activity_task_mapping')
                                ->where('activity_id', $activity->parent_id)
                                ->first();
                            if ($parentMap) {
                                $taskParentId = $parentMap->task_id;
                            }
                        }

                        $taskData = [
                            'team_id'             => $activity->team_id,
                            'created_by_id'       => $activity->created_by_id,
                            'parent_id'           => $taskParentId,
                            'expediente_id'       => $activity->expediente_id,
                            'title'               => $activity->title,
                            'description'         => $activity->description,
                            'status'              => $activity->status_value,
                            'visibility'          => $activity->visibility === 'private' ? 'private' : 'public',
                            'due_date'            => $activity->due_date,
                            'scheduled_date'      => $activity->scheduled_date,
                            'original_due_date'   => $activity->original_due_date,
                            'priority'            => $activity->priority,
                            'auto_priority'       => $activity->auto_priority ?? false,
                            'progress_percentage' => $activity->progress_percentage ?? 0,
                            'kanban_column_id'    => $activity->kanban_column_id,
                            'kanban_order'        => $activity->kanban_order ?? 0,
                            'matrix_order'        => $activity->matrix_order ?? 0,
                            'is_archived'         => $activity->is_archived ?? false,
                            'is_template'         => $activity->is_template ?? false,
                            'is_autoprogrammable' => (bool) data_get($activity->metadata, 'is_autoprogrammable', false),
                            'is_timeline_locked'  => (bool) data_get($activity->metadata, 'is_timeline_locked', false),
                            'google_task_id'      => $activity->google_task_id,
                            'google_task_list_id' => $activity->google_task_list_id,
                            'google_calendar_event_id' => $activity->google_calendar_event_id,
                            'google_calendar_id'  => $activity->google_calendar_id,
                            'google_synced_at'    => $activity->google_synced_at,
                            'urgency'              => data_get($activity->metadata, 'urgency', 'medium'),
                            'cognitive_load'       => data_get($activity->metadata, 'cognitive_load', 1),
                            'is_out_of_skill_tree' => data_get($activity->metadata, 'is_out_of_skill_tree', false),
                            'autoprogram_settings' => data_get($activity->metadata, 'autoprogram_settings'),
                            'service_id'           => data_get($activity->metadata, 'service_id'),
                            'skill_id'             => data_get($activity->metadata, 'skill_id'),
                            'impact_human_metric'  => data_get($activity->metadata, 'impact_human_metric', 0),
                        ];

                        $task->fill($taskData);
                        $task->saveQuietly();

                        // Sincronizar asignaciones
                        $task->assignments()->delete();
                        foreach ($activity->assignments as $a) {
                            $task->assignments()->create([
                                'user_id' => $a->user_id,
                                'group_id' => $a->group_id,
                                'assigned_by_id' => $a->assigned_by_id ?? 1,
                                'assigned_at' => $a->assigned_at ?? now(),
                            ]);
                        }

                        // Sincronizar etiquetas
                        $task->tags()->delete();
                        foreach ($activity->tags as $t) {
                            $task->tags()->create([
                                'tag' => $t->tag,
                                'color_hex' => $t->color_hex ?? '#6b7280',
                            ]);
                        }
                    }
                }
            }
        } finally {
            static::$isSyncing = false;
        }
    }

    /**
     * Elimina la tarea asociada cuando se elimina la actividad.
     * Realiza soft delete o hard delete según el tipo de eliminación.
     */
    public function deleted(Activity $activity): void
    {
        if ($activity->type === 'allowance'
            && class_exists(\App\Jobs\SyncAllowanceWithCth::class)
            && !\App\Jobs\SyncAllowanceWithCth::$suppressOutbound
        ) {
            $email = $activity->creator?->email ?? auth()->user()?->email;
            if ($email && $activity->uuid) {
                \App\Jobs\SyncAllowanceWithCth::dispatch(null, 'delete', $activity->uuid, $email);
            }
        }

        if (static::$isSyncing || TaskObserver::$isSyncing) {
            return;
        }

        static::$isSyncing = true;

        try {
            $mapping = \DB::table('activity_task_mapping')
                ->where('activity_id', $activity->id)
                ->first();

            if ($mapping) {
                $task = Task::withTrashed()->find($mapping->task_id);
                if ($task) {
                    if ($activity->isForceDeleting()) {
                        $task->forceDelete();
                        \DB::table('activity_task_mapping')
                            ->where('activity_id', $activity->id)
                            ->delete();
                    } else {
                        $task->delete();
                    }
                }
            }
        } finally {
            static::$isSyncing = false;
        }
    }

    /**
     * Restaura la tarea asociada cuando se restaura la actividad eliminada.
     */
    public function restored(Activity $activity): void
    {
        if (static::$isSyncing || TaskObserver::$isSyncing) {
            return;
        }

        static::$isSyncing = true;

        try {
            $mapping = \DB::table('activity_task_mapping')
                ->where('activity_id', $activity->id)
                ->first();

            if ($mapping) {
                $task = Task::onlyTrashed()->find($mapping->task_id);
                if ($task) {
                    $task->restore();
                }
            }
        } finally {
            static::$isSyncing = false;
        }
    }
}
